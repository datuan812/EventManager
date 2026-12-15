<?php

namespace App\Http\Controllers;

use App\Models\PayrollCalculation;
use App\Services\PayrollCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollCalculationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-calculations.view', 'ALL'), 403);
        $data = $request->validate(['employee_id' => ['nullable', 'integer'], 'status' => ['nullable', 'string'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return response()->json(PayrollCalculation::with('employee:id,name,code')->when($data['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['from'] ?? null, fn ($q, $v) => $q->where('period_ends_at', '>', $v))->when($data['to'] ?? null, fn ($q, $v) => $q->where('period_starts_at', '<', $v))->latest('id')->paginate(20));
    }

    public function show(Request $request, PayrollCalculation $calculation): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-calculations.view-detail', 'ALL'), 403);

        return response()->json($calculation->load(['employee:id,name,code,department_id,position_id', 'items.attendanceRecord:id,employee_id,starts_at,ends_at,status']));
    }

    public function calculate(Request $request, PayrollCalculationService $service): JsonResponse
    {
        $data = $request->validate(['employee_id' => ['required', 'integer', 'exists:employees,id'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);

        return response()->json($service->calculate($request->user(), $data['employee_id'], $data['starts_at'], $data['ends_at']), 201);
    }

    public function batch(Request $request, PayrollCalculationService $service): JsonResponse
    {
        $data = $request->validate(['employee_ids' => ['required', 'array', 'min:1', 'max:100'], 'employee_ids.*' => ['integer', 'distinct', 'exists:employees,id'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);

        return response()->json(['results' => $service->batch($request->user(), $data['employee_ids'], $data['starts_at'], $data['ends_at'])], 201);
    }

    public function recalculate(Request $request, PayrollCalculation $calculation, PayrollCalculationService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('payroll-calculations.recalculate', 'ALL'), 403);

        return response()->json($service->calculate($request->user(), $calculation->employee_id, $calculation->period_starts_at->toIso8601String(), $calculation->period_ends_at->toIso8601String(), $calculation->id), 201);
    }
}
