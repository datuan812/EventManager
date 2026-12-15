<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayrollCalculation;
use App\Models\TeamInvitation;
use App\Services\TimesheetQueryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TimesheetQueryService $timesheets): Response
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $payroll = null;
        if ($request->user()->hasPermissionScope('timesheets.view', 'ALL')) {
            $payroll = ['pending_attendance' => AttendanceRecord::whereIn('status', ['PENDING_MANAGER', 'MANAGER_CONFIRMED', 'PENDING_HR'])->count(), 'employees' => Employee::whereHas('attendanceRecords', fn ($query) => $query->where('starts_at', '>=', now()->startOfMonth()))->count(), 'uncalculated' => Employee::whereDoesntHave('payrollCalculations', fn ($query) => $query->whereNotIn('status', ['STALE', 'SUPERSEDED', 'FAILED', 'ERROR']))->count(), 'stale' => PayrollCalculation::whereIn('status', ['STALE', 'ERROR', 'FAILED'])->distinct('employee_id')->count('employee_id')];
        } elseif ($request->user()->hasPermissionScope('timesheets.view-own', 'SELF') || $request->user()->hasPermissionScope('timesheets.view-own', 'ALL')) {
            $employee = Employee::where('user_id', $request->user()->id)->first();
            if ($employee) {
                $from = CarbonImmutable::now(config('app.timezone'))->startOfMonth()->utc();
                $to = $from->addMonth();
                $summary = $timesheets->timesheet($employee, $from, $to)['summary'];
                $earnings = null;
                if ($request->user()->hasPermissionScope('earnings.view-own', 'SELF') || $request->user()->hasPermissionScope('earnings.view-own', 'ALL')) {
                    $earnings = $timesheets->earnings($employee, $from, $to);
                }
                $payroll = ['summary' => $summary, 'earnings' => $earnings];
            }
        }

        return Inertia::render('Dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'payroll' => $payroll,
        ]);
    }
}
