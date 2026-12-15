<?php

namespace App\Services;

use App\Models\EmployeePayRate;
use App\Models\PayPolicy;
use App\Models\PayPolicyVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayConfigurationService
{
    public function saveRate(User $actor, array $data, ?EmployeePayRate $rate = null): EmployeePayRate
    {
        $this->authorize($actor, $rate ? 'pay-rates.update' : 'pay-rates.create');

        return DB::transaction(function () use ($actor, $data, $rate): EmployeePayRate {
            $from = CarbonImmutable::parse($data['effective_from'])->startOfDay();
            $to = ! empty($data['effective_to']) ? CarbonImmutable::parse($data['effective_to'])->endOfDay() : null;
            $overlap = EmployeePayRate::where('employee_id', $data['employee_id'])->when($rate, fn ($q) => $q->whereKeyNot($rate->id))->where('effective_from', '<=', $to ?? '9999-12-31')->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from))->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['effective_from' => 'Khoảng hiệu lực đơn giá bị chồng lấn.']);
            }
            $record = $rate ?? new EmployeePayRate;
            $record->fill($data)->forceFill(['created_by' => $record->created_by ?: $actor->id, 'updated_by' => $actor->id])->save();

            return $record->fresh('employee:id,name,code');
        });
    }

    public function savePolicy(User $actor, array $data, ?PayPolicy $policy = null): PayPolicy
    {
        $this->authorize($actor, $policy ? 'pay-policies.update' : 'pay-policies.create');

        return DB::transaction(function () use ($actor, $data, $policy): PayPolicy {
            $record = $policy ?? new PayPolicy;
            $record->fill($data)->forceFill(['created_by' => $record->created_by ?: $actor->id])->save();
            if (! $policy) {
                $record->versions()->create(['version' => 1, 'status' => 'DRAFT', 'effective_from' => $data['effective_from'] ?? now()->toDateString()]);
            }

            return $record->fresh('versions');
        });
    }

    public function publishVersion(User $actor, PayPolicyVersion $version): PayPolicyVersion
    {
        $this->authorize($actor, 'pay-policies.publish');

        return DB::transaction(function () use ($actor, $version): PayPolicyVersion {
            $version = PayPolicyVersion::with('timeBands')->lockForUpdate()->findOrFail($version->id);
            $this->validateBands($version);
            $version->update(['status' => 'ACTIVE', 'confirmed_by' => $actor->id, 'confirmed_at' => now()]);
            PayPolicyVersion::where('pay_policy_id', $version->pay_policy_id)->whereKeyNot($version->id)->where('status', 'ACTIVE')->update(['status' => 'ARCHIVED']);

            return $version->fresh('timeBands');
        });
    }

    public function preview(array $data): array
    {
        $start = CarbonImmutable::parse($data['starts_at']);
        $end = CarbonImmutable::parse($data['ends_at']);
        if ($end <= $start) {
            throw ValidationException::withMessages(['ends_at' => 'Thời gian kết thúc phải sau thời gian bắt đầu.']);
        }
        $version = PayPolicyVersion::with('timeBands')->find($data['pay_policy_version_id']);
        if (! $version) {
            throw ValidationException::withMessages(['pay_policy_version_id' => 'Không tìm thấy phiên bản chính sách.']);
        }
        $base = (float) ($data['base_hourly_rate'] ?? 0);
        $segments = [];
        $total = 0.0;
        foreach ($version->timeBands as $band) {
            $cursor = $start;
            while ($cursor < $end) {
                $dayStart = $cursor->startOfDay();
                $bandStart = $dayStart->setTimeFromTimeString($band->starts_at);
                $bandEnd = $dayStart->setTimeFromTimeString($band->ends_at);
                if ($bandEnd <= $bandStart) {
                    $bandEnd = $bandEnd->addDay();
                }
                $left = $cursor->max($bandStart);
                $right = $end->min($bandEnd);
                if ($right > $left) {
                    $hours = $left->diffInSeconds($right) / 3600;
                    $rate = $band->rate_method === 'FIXED_RATE' ? (float) $band->fixed_rate : $base * (float) $band->multiplier;
                    $amount = $hours * $rate;
                    $segments[] = ['band' => $band->name, 'starts_at' => $left, 'ends_at' => $right, 'hours' => round($hours, 4), 'rate' => round($rate, 2), 'amount' => round($amount, 2)];
                    $total += $amount;
                }
                $cursor = $dayStart->addDay();
            }
        }

        return ['is_preview' => true, 'total_seconds' => $start->diffInSeconds($end), 'segments' => $segments, 'total_amount' => round($total, 2), 'notice' => 'Đây chỉ là mô phỏng cấu hình, chưa phải bảng lương chính thức.'];
    }

    private function validateBands(PayPolicyVersion $version): void
    {
        if (! $version->timeBands->count()) {
            throw ValidationException::withMessages(['time_bands' => 'Chính sách phải có khung giờ trước khi phát hành.']);
        }
        $coverage = array_fill(0, 1440, false);
        foreach ($version->timeBands as $band) {
            if ($band->rate_method === 'FIXED_RATE' && (float) $band->fixed_rate < 0 || $band->rate_method === 'BASE_MULTIPLIER' && (float) $band->multiplier <= 0) {
                throw ValidationException::withMessages(['time_bands' => 'Đơn giá hoặc hệ số khung giờ không hợp lệ.']);
            }
            [$startHour, $startMinute] = array_map('intval', explode(':', substr((string) $band->starts_at, 0, 5)));
            [$endHour, $endMinute] = array_map('intval', explode(':', substr((string) $band->ends_at, 0, 5)));
            $start = ($startHour * 60) + $startMinute;
            $end = ($endHour * 60) + $endMinute;
            if ($start === $end) {
                throw ValidationException::withMessages(['time_bands' => 'Khung giờ không được có độ dài bằng 0.']);
            }
            $end += $end <= $start ? 1440 : 0;
            for ($minute = $start; $minute < $end; $minute++) {
                $slot = $minute % 1440;
                if ($coverage[$slot]) {
                    throw ValidationException::withMessages(['time_bands' => 'Các khung giờ bị chồng lấn.']);
                }
                $coverage[$slot] = true;
            }
        }
        if (in_array(false, $coverage, true)) {
            throw ValidationException::withMessages(['time_bands' => 'Các khung giờ chưa phủ đủ 24 giờ.']);
        }
    }

    private function authorize(User $actor, string $permission): void
    {
        abort_unless($actor->hasPermissionScope($permission, 'ALL'), 403);
    }
}
