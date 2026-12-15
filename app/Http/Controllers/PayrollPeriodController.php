<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollPeriod;
use App\Services\PayrollCalculationService;
use App\Services\PayrollExportService;
use App\Services\PayrollPeriodService;
use App\Services\TimesheetQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollPeriodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-periods.view', 'ALL'), 403);

        return response()->json(PayrollPeriod::withCount('records')->with('locker:id,name')->latest('year')->latest('month')->paginate(20));
    }

    public function show(Request $request, PayrollPeriod $period, PayrollPeriodService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-periods.view', 'ALL'), 403);

        return response()->json(['period' => $period->load('records.employee', 'locker:id,name', 'confirmer:id,name'), 'reconciliation' => $service->reconcile($period)]);
    }

    public function store(Request $request, PayrollPeriodService $service): JsonResponse
    {
        $data = $request->validate(['year' => ['required', 'integer', 'between:2020,2100'], 'month' => ['required', 'integer', 'between:1,12'], 'notes' => ['nullable', 'string', 'max:2000']]);

        return response()->json($service->create($request->user(), $data['year'], $data['month'], $data['notes'] ?? null), 201);
    }

    public function reconcile(Request $request, PayrollPeriod $period, PayrollPeriodService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-periods.reconcile', 'ALL'), 403);

        return response()->json($service->reconcile($period));
    }

    public function calculate(Request $request, PayrollPeriod $period, PayrollPeriodService $service, PayrollCalculationService $calculator): JsonResponse
    {
        return response()->json($service->calculate($request->user(), $period, $calculator));
    }

    public function approve(Request $request, PayrollPeriod $period, PayrollPeriodService $service): JsonResponse
    {
        return response()->json($service->approve($request->user(), $period));
    }

    public function lock(Request $request, PayrollPeriod $period, PayrollPeriodService $service): JsonResponse
    {
        return response()->json($service->lock($request->user(), $period));
    }

    public function export(Request $request, PayrollPeriod $period, PayrollExportService $exporter)
    {
        abort_unless($request->user()->hasPermissionScope('payroll-periods.export', 'ALL'), 403);
        abort_unless($period->status === 'LOCKED' || $request->boolean('reconciliation'), 409, 'Chỉ kỳ đã khóa hoặc báo cáo đối soát mới được xuất.');
        $path = $exporter->summary($period);

        return response()->download($path, 'EventManager_BangTienCong_'.$period->year.'-'.str_pad((string) $period->month, 2, '0', STR_PAD_LEFT).'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function payments(Request $request, PayrollPeriod $period): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-payments.view', 'ALL'), 403);

        return response()->json($period->payments()->with('employee:id,code,name')->latest()->paginate(20));
    }

    public function recordPayment(Request $request, PayrollPeriod $period): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-payments.record', 'ALL'), 403);
        abort_unless($period->status === 'LOCKED', 409, 'Chỉ được ghi nhận thanh toán cho kỳ đã khóa.');
        $data = $request->validate(['employee_id' => ['required', 'integer', 'exists:employees,id'], 'amount' => ['required', 'numeric', 'gt:0'], 'paid_on' => ['required', 'date'], 'method' => ['required', 'string', 'max:30'], 'reference' => ['nullable', 'string', 'max:100'], 'notes' => ['nullable', 'string', 'max:2000']]);
        abort_unless($period->records()->where('employee_id', $data['employee_id'])->exists(), 422, 'Nhân viên không thuộc kỳ công.');
        $payment = $period->payments()->create([...$data, 'recorded_by' => $request->user()->id]);
        $record = $period->records()->where('employee_id', $data['employee_id'])->firstOrFail();
        $paid = (string) $period->payments()->where('employee_id', $data['employee_id'])->sum('amount');
        $total = (string) ($record->total_amount ?? '0');
        $record->update(['payment_status' => $record->total_amount !== null && bccomp($paid, $total, 2) >= 0 ? 'PAID' : 'PARTIALLY_PAID']);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'payroll.payment_recorded', 'subject_type' => get_class($payment), 'subject_id' => $payment->id, 'changes' => ['period_id' => $period->id, 'employee_id' => $data['employee_id'], 'amount' => $data['amount']], 'ip_address' => $request->ip()]);

        return response()->json($payment->load('employee:id,code,name'), 201);
    }

    public function ownPayslip(Request $request, TimesheetQueryService $timesheets): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-records.view-own', 'SELF') || $request->user()->hasPermissionScope('payroll-records.view-own', 'ALL'), 403);
        $employee = $timesheets->employeeForUser($request->user()->id);
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $period = PayrollPeriod::where('year', substr($month, 0, 4))->where('month', substr($month, 5, 2))->where('status', 'LOCKED')->firstOrFail();
        $record = $period->records()->where('employee_id', $employee->id)->firstOrFail();

        return response()->json(['period' => $period->only(['id', 'code', 'name', 'status', 'locked_at']), 'record' => $record->only(['employee_id', 'approved_seconds', 'calculated_seconds', 'hourly_amount', 'bonus_amount', 'allowance_amount', 'total_amount', 'payment_status', 'snapshot'])]);
    }
}
