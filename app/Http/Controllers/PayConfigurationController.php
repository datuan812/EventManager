<?php

namespace App\Http\Controllers;

use App\Models\AllowancePolicy;
use App\Models\BonusPolicy;
use App\Models\EmployeePayRate;
use App\Models\OvertimePolicy;
use App\Models\PayPolicy;
use App\Models\PayPolicyTimeBand;
use App\Models\PayPolicyVersion;
use App\Models\WorkCalendar;
use App\Services\PayConfigurationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayConfigurationController extends Controller
{
    public function rates(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('pay-rates.view', 'ALL'), 403);

        return response()->json(EmployeePayRate::with('employee:id,name,code')->latest('id')->paginate(20));
    }

    public function rateHistory(Request $request, int $employee): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('pay-rates.view-history', 'ALL'), 403);

        return response()->json(EmployeePayRate::where('employee_id', $employee)->orderByDesc('effective_from')->paginate(50));
    }

    public function saveRate(Request $request, PayConfigurationService $service, ?EmployeePayRate $rate = null): JsonResponse
    {
        $data = $request->validate(['employee_id' => ['required', 'integer', 'exists:employees,id'], 'hourly_rate' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3'], 'effective_from' => ['required', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])], 'reason' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string']]);

        return response()->json($service->saveRate($request->user(), $data, $rate), $rate ? 200 : 201);
    }

    public function policies(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('pay-policies.view', 'ALL'), 403);

        return response()->json(PayPolicy::with('versions')->latest('id')->paginate(20));
    }

    public function savePolicy(Request $request, PayConfigurationService $service, ?PayPolicy $policy = null): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50', Rule::unique('pay_policies', 'code')->ignore($policy?->id)], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'scope_type' => ['required', Rule::in(['COMPANY', 'DEPARTMENT', 'POSITION', 'EMPLOYEE'])], 'scope_id' => ['nullable', 'integer'], 'priority' => ['required', 'integer', 'min:0'], 'status' => ['required', Rule::in(['DRAFT', 'ACTIVE', 'ARCHIVED'])], 'effective_from' => ['nullable', 'date']]);

        return response()->json($service->savePolicy($request->user(), $data, $policy), $policy ? 200 : 201);
    }

    public function timeBand(Request $request, PayPolicyVersion $version, ?PayPolicyTimeBand $band = null): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('pay-policies.update', 'ALL'), 403);
        abort_unless($band === null || $band->pay_policy_version_id === $version->id, 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'], 'rate_method' => ['required', Rule::in(['FIXED_RATE', 'BASE_MULTIPLIER'])], 'fixed_rate' => ['nullable', 'numeric', 'min:0'], 'multiplier' => ['nullable', 'numeric', 'gt:0'], 'day_type' => ['required', 'string', 'max:30'], 'sort_order' => ['required', 'integer', 'min:0'], 'notes' => ['nullable', 'string']]);
        $record = $band ?? new PayPolicyTimeBand(['pay_policy_version_id' => $version->id]);
        $record->fill($data)->save();

        return response()->json($record, $band ? 200 : 201);
    }

    public function publish(Request $request, PayPolicyVersion $version, PayConfigurationService $service): JsonResponse
    {
        return response()->json($service->publishVersion($request->user(), $version));
    }

    public function preview(Request $request, PayConfigurationService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-preview.use', 'ALL'), 403);
        $data = $request->validate(['pay_policy_version_id' => ['required', 'integer', 'exists:pay_policy_versions,id'], 'base_hourly_rate' => ['required', 'numeric', 'min:0'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);

        return response()->json($service->preview($data));
    }

    public function catalogs(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('overtime-policies.view', 'ALL') || $request->user()->hasPermissionScope('bonus-policies.view', 'ALL') || $request->user()->hasPermissionScope('allowance-policies.view', 'ALL') || $request->user()->hasPermissionScope('work-calendars.view', 'ALL'), 403);

        return response()->json(['overtime' => OvertimePolicy::latest('id')->get(), 'bonus' => BonusPolicy::latest('id')->get(), 'allowance' => AllowancePolicy::latest('id')->get(), 'calendars' => WorkCalendar::withCount('days')->latest('id')->get()]);
    }

    public function saveOvertime(Request $request, ?OvertimePolicy $policy = null): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('overtime-policies.manage', 'ALL'), 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:50', Rule::unique('overtime_policies', 'code')->ignore($policy?->id)], 'name' => ['required', 'string', 'max:255'], 'status' => ['required', Rule::in(['DRAFT', 'ACTIVE', 'ARCHIVED'])], 'effective_from' => ['required', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'workday_multiplier' => ['nullable', 'numeric', 'gt:0'], 'weekly_off_multiplier' => ['nullable', 'numeric', 'gt:0'], 'holiday_multiplier' => ['nullable', 'numeric', 'gt:0'], 'night_starts_at' => ['nullable', 'date_format:H:i'], 'night_ends_at' => ['nullable', 'date_format:H:i'], 'night_addition' => ['nullable', 'numeric', 'min:0'], 'night_overtime_addition' => ['nullable', 'numeric', 'min:0'], 'requires_confirmation' => ['required', 'boolean'], 'legal_basis' => ['nullable', 'string']]);
        $record = $policy ?? new OvertimePolicy;
        $record->fill($data)->forceFill(['created_by' => $record->created_by ?: $request->user()->id])->save();

        return response()->json($record, $policy ? 200 : 201);
    }

    public function saveBonus(Request $request, ?BonusPolicy $policy = null): JsonResponse
    {
        return $this->saveSimplePolicy($request, $policy, BonusPolicy::class, 'bonus-policies.manage', 'bonus_policies');
    }

    public function saveAllowance(Request $request, ?AllowancePolicy $policy = null): JsonResponse
    {
        return $this->saveSimplePolicy($request, $policy, AllowancePolicy::class, 'allowance-policies.manage', 'allowance_policies');
    }

    private function saveSimplePolicy(Request $request, ?Model $policy, string $modelClass, string $permission, string $table): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope($permission, 'ALL'), 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:50', Rule::unique($table, 'code')->ignore($policy->id ?? null)], 'name' => ['required', 'string', 'max:255'], 'status' => ['required', Rule::in(['DRAFT', 'ACTIVE', 'ARCHIVED'])], 'calculation_type' => ['required', 'string', 'max:30'], 'amount' => ['nullable', 'numeric', 'min:0'], 'rate' => ['nullable', 'numeric', 'min:0'], 'rules' => ['nullable', 'array'], 'effective_from' => ['nullable', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'notes' => ['nullable', 'string']]);
        $record = $policy ?? new $modelClass;
        $record->fill($data)->forceFill(['created_by' => $record->created_by ?: $request->user()->id])->save();

        return response()->json($record, $policy->exists ? 200 : 201);
    }
}
