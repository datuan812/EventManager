<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollAdjustment;
use App\Models\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollAdjustmentController extends Controller
{
    public function store(Request $request, PayrollPeriod $period): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-adjustments.create', 'SELF'), 403);
        abort_unless($period->status === 'LOCKED', 409, 'Chỉ kỳ đã khóa hỗ trợ điều chỉnh tham chiếu.');
        $employee = $request->user()->employee()->firstOrFail();
        $data = $request->validate(['source_attendance_record_id' => ['nullable', 'integer', 'exists:attendance_records,id'], 'amount' => ['nullable', 'numeric'], 'reason' => ['required', 'string', 'max:2000'], 'proposed_snapshot' => ['nullable', 'array']]);

        $adjustment = PayrollAdjustment::create([...$data, 'payroll_period_id' => $period->id, 'employee_id' => $employee->id, 'requested_by' => $request->user()->id, 'status' => 'PENDING']);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'payroll.adjustment_requested', 'subject_type' => PayrollAdjustment::class, 'subject_id' => $adjustment->id, 'changes' => ['status' => 'PENDING'], 'ip_address' => $request->ip()]);

        return response()->json($adjustment, 201);
    }

    public function index(Request $request, PayrollPeriod $period): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-adjustments.approve', 'ALL') || $request->user()->hasPermissionScope('payroll-adjustments.create', 'SELF'), 403);
        $query = $period->adjustments()->with('employee:id,code,name');
        if (! $request->user()->hasPermissionScope('payroll-adjustments.approve', 'ALL')) {
            $query->where('employee_id', $request->user()->employee()->value('id'));
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function approve(Request $request, PayrollAdjustment $adjustment): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-adjustments.approve', 'ALL'), 403);
        abort_if($adjustment->status !== 'PENDING', 409, 'Yêu cầu đã được xử lý.');
        $data = $request->validate(['status' => ['required', 'in:APPROVED,REJECTED'], 'approval_note' => ['nullable', 'string', 'max:2000']]);
        $adjustment->update([...$data, 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'payroll.adjustment_'.$data['status'], 'subject_type' => PayrollAdjustment::class, 'subject_id' => $adjustment->id, 'changes' => ['status' => $data['status']], 'ip_address' => $request->ip()]);

        return response()->json($adjustment->refresh());
    }
}
