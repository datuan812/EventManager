<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\AttendanceQrCode;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Models\WorkType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function checkIn(User $user, array $data): AttendanceRecord
    {
        abort_unless($user->hasPermissionScope('attendance.check-in', 'SELF'), 403);

        return DB::transaction(function () use ($user, $data): AttendanceRecord {
            $employee = Employee::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->status === 'ACTIVE' && $employee->status === 'ACTIVE', 403);
            if (AttendanceRecord::where('employee_id', $employee->id)->whereNull('ends_at')->exists()) {
                throw ValidationException::withMessages(['attendance' => 'Bạn đang có khoảng làm việc chưa kết thúc.']);
            }
            $type = WorkType::whereKey($data['work_type_id'])->where('status', 'ACTIVE')->firstOrFail();
            $event = ! empty($data['event_id']) ? app(EventVisibility::class)->query($user)->whereKey($data['event_id'])->firstOrFail() : null;
            if ($type->requires_event && ! $event) {
                throw ValidationException::withMessages(['event_id' => 'Vui lòng chọn sự kiện.']);
            }
            $this->validateLinks($user, $employee, $event, $data);
            if (! empty($data['event_schedule_id'])) {
                $scheduleLocation = $event->schedules()->whereKey($data['event_schedule_id'])->value('event_location_id');
                if (! empty($data['event_location_id']) && $scheduleLocation && (int) $data['event_location_id'] !== (int) $scheduleLocation) {
                    throw ValidationException::withMessages(['event_location_id' => 'Địa điểm không khớp lịch trình.']);
                }
                $data['event_location_id'] ??= $scheduleLocation;
            }
            $warnings = [];
            if ($event && ! $event->activeEmployees()->whereKey($employee->id)->exists()) {
                $warnings[] = 'UNASSIGNED';
            }
            $time = now()->utc();
            if (AttendanceRecord::where('employee_id', $employee->id)->where('starts_at', '<=', $time)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $time))->exists()) {
                throw ValidationException::withMessages(['attendance' => 'Thời gian hiện tại trùng với khoảng làm việc đã ghi nhận.']);
            }
            $verification = $this->verify($event, $data);
            if ($verification['verification_result'] !== 'VERIFIED') {
                $warnings[] = 'VERIFICATION';
            }
            $record = AttendanceRecord::create(array_merge(collect($data)->only(['work_type_id', 'event_id', 'event_schedule_id', 'event_assignment_id', 'event_task_id', 'event_location_id', 'location_name', 'notes'])->all(), ['employee_id' => $employee->id, 'starts_at' => $time, 'status' => 'OPEN', 'source' => 'DIRECT', 'warnings' => $warnings]));
            AttendanceLog::create(array_merge($verification, ['attendance_record_id' => $record->id, 'employee_id' => $employee->id, 'action' => 'CHECK_IN', 'recorded_at' => $time]));
            $this->audit($user, $record, 'attendance.check_in');

            return $record;
        }, 3);
    }

    public function checkOut(User $user, array $data): AttendanceRecord
    {
        abort_unless($user->hasPermissionScope('attendance.check-out', 'SELF'), 403);

        return DB::transaction(function () use ($user, $data): AttendanceRecord {
            $employee = Employee::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->status === 'ACTIVE' && $employee->status === 'ACTIVE', 403);
            $record = AttendanceRecord::where('employee_id', $employee->id)->whereNull('ends_at')->lockForUpdate()->first();
            if (! $record) {
                throw ValidationException::withMessages(['attendance' => 'Không có khoảng làm việc đang mở; bạn có thể gửi khai báo bổ sung.']);
            }
            if (PayrollPeriod::where('status', 'LOCKED')->where('starts_at', '<', now())->where('ends_at', '>', $record->starts_at)->exists()) {
                throw ValidationException::withMessages(['attendance' => 'Khoảng làm việc thuộc kỳ công đã khóa.']);
            }
            $time = now()->utc();
            if (AttendanceRecord::where('employee_id', $employee->id)->whereKeyNot($record->id)->where('starts_at', '<', $time)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $record->starts_at))->exists()) {
                throw ValidationException::withMessages(['attendance' => 'Khoảng làm việc trùng dữ liệu đã ghi nhận và cần được xử lý.']);
            }
            $verification = $this->verify($record->event, array_merge($data, ['event_location_id' => $record->event_location_id]));
            $warnings = $record->warnings ?? [];
            if ($verification['verification_result'] !== 'VERIFIED') {
                $warnings[] = 'VERIFICATION';
            }
            $setting = $record->event_id ? AttendanceSetting::where('event_id', $record->event_id)->first() : null;
            if ($setting?->long_duration_seconds && $record->starts_at->diffInSeconds($time) > $setting->long_duration_seconds) {
                $warnings[] = 'LONG_DURATION';
            }
            $record->update(['ends_at' => $time, 'status' => 'PENDING_MANAGER', 'warnings' => array_values(array_unique($warnings))]);
            AttendanceLog::create(array_merge($verification, ['attendance_record_id' => $record->id, 'employee_id' => $employee->id, 'action' => 'CHECK_OUT', 'recorded_at' => $time]));
            $this->audit($user, $record, 'attendance.check_out');

            return $record;
        }, 3);
    }

    private function validateLinks(User $user, Employee $employee, ?Event $event, array $data): void
    {
        if (! empty($data['event_location_id']) && ! $user->hasPermissionScope('venues.view', 'ALL')) {
            abort(403);
        }
        foreach (['event_schedule_id' => 'schedules', 'event_task_id' => 'tasks', 'event_location_id' => 'locations'] as $field => $relation) {
            if (! empty($data[$field]) && (! $event || ! $event->{$relation}()->whereKey($data[$field])->exists())) {
                throw ValidationException::withMessages([$field => 'Thông tin không thuộc sự kiện được chọn.']);
            }
        }
        if (! empty($data['event_schedule_id']) && $event->schedules()->whereKey($data['event_schedule_id'])->where('status', 'CANCELLED')->exists()) {
            throw ValidationException::withMessages(['event_schedule_id' => 'Lịch trình đã hủy.']);
        }
        if (! empty($data['event_assignment_id']) && (! $event || ! $event->assignments()->whereKey($data['event_assignment_id'])->where('employee_id', $employee->id)->exists())) {
            throw ValidationException::withMessages(['event_assignment_id' => 'Phân công không hợp lệ.']);
        }
        if (! empty($data['event_task_id'])) {
            $visibleTask = app(WorkVisibility::class)->tasks($user)->whereKey($data['event_task_id'])->exists();
            $ownTask = $user->hasPermissionScope('my-tasks.view', 'SELF') && $event->tasks()->whereKey($data['event_task_id'])->where('employee_id', $employee->id)->exists();
            abort_unless($visibleTask || $ownTask, 403);
        }
    }

    private function verify(?Event $event, array $data): array
    {
        $setting = $event ? AttendanceSetting::where('event_id', $event->id)->first() : null;
        $method = $setting?->method ?? 'FREE';
        $verified = true;
        $distance = null;
        if (in_array($method, ['GPS', 'GPS_AND_QR'], true)) {
            $verified = isset($data['latitude'], $data['longitude'], $data['accuracy_meters'], $setting->latitude, $setting->longitude, $setting->radius_meters);
            if ($verified) {
                $lat = deg2rad((float) $data['latitude'] - (float) $setting->latitude);
                $lon = deg2rad((float) $data['longitude'] - (float) $setting->longitude);
                $a = sin($lat / 2) ** 2 + cos(deg2rad((float) $setting->latitude)) * cos(deg2rad((float) $data['latitude'])) * sin($lon / 2) ** 2;
                $distance = 12742000 * asin(min(1, sqrt($a)));
                $verified = $distance <= $setting->radius_meters && (! $setting->max_accuracy_meters || $data['accuracy_meters'] <= $setting->max_accuracy_meters);
            }
        }
        if (in_array($method, ['QR_CODE', 'GPS_AND_QR'], true)) {
            $qr = ! empty($data['qr_token']) && AttendanceQrCode::where('event_id', $event->id)->where('token_hash', hash('sha256', $data['qr_token']))->whereNull('revoked_at')->where('expires_at', '>', now())->where(fn ($q) => $q->whereNull('event_location_id')->when(! empty($data['event_location_id']), fn ($q) => $q->orWhere('event_location_id', $data['event_location_id'])))->exists();
            $verified = $verified && $qr;
        }

        $usesGps = in_array($method, ['GPS', 'GPS_AND_QR'], true);

        return ['verification_method' => $method, 'verification_result' => $verified ? 'VERIFIED' : 'NEEDS_REVIEW', 'latitude' => $usesGps ? ($data['latitude'] ?? null) : null, 'longitude' => $usesGps ? ($data['longitude'] ?? null) : null, 'accuracy_meters' => $usesGps ? ($data['accuracy_meters'] ?? null) : null, 'distance_meters' => $distance];
    }

    private function audit(User $user, AttendanceRecord $record, string $action): void
    {
        AuditLog::create(['user_id' => $user->id, 'subject_type' => AttendanceRecord::class, 'subject_id' => $record->id, 'action' => $action, 'changes' => ['status' => $record->status], 'ip_address' => request()->ip()]);
    }
}
