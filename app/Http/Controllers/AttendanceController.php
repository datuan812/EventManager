<?php

namespace App\Http\Controllers;

use App\Models\AttendanceAdjustment;
use App\Models\AttendanceQrCode;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\PayrollPeriod;
use App\Models\WorkType;
use App\Services\AttendanceApprovalService;
use App\Services\AttendanceService;
use App\Services\EventVisibility;
use App\Services\WorkVisibility;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance.view-own', 'SELF'), 403);
        $employee = $request->user()->employee;
        $open = $employee ? AttendanceRecord::with(['workType', 'event', 'eventSchedule:id,name', 'eventLocation.venue:id,name'])->where('employee_id', $employee->id)->whereNull('ends_at')->first() : null;
        $openMethod = $open?->event_id ? (AttendanceSetting::where('event_id', $open->event_id)->value('method') ?? 'FREE') : 'FREE';
        if ($open) {
            if ($open->event_task_id && $this->canViewTask($request, $open)) {
                $open->load('eventTask:id,name');
            }
            $this->redactRelated($request, $open);
            $open->setAttribute('verification_result', $open->logs()->where('action', 'CHECK_IN')->latest('id')->value('verification_result'));
        }
        $now = now()->utc();
        $monthStart = $now->copy()->setTimezone('Asia/Ho_Chi_Minh')->startOfMonth()->utc();
        $dayStart = $now->copy()->setTimezone('Asia/Ho_Chi_Minh')->startOfDay()->utc();
        $weekStart = $now->copy()->setTimezone('Asia/Ho_Chi_Minh')->startOfWeek()->utc();
        $earliest = $weekStart->lessThan($monthStart) ? $weekStart : $monthStart;
        $intervals = $employee ? AttendanceRecord::where('employee_id', $employee->id)->where('starts_at', '<', $now)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $earliest))->get(['starts_at', 'ends_at', 'status', 'warnings']) : collect();
        $seconds = function ($records, $from) use ($now): int {
            return (int) $records->sum(function ($record) use ($now, $from): int {
                $start = $record->starts_at->greaterThan($from) ? $record->starts_at : $from;
                $end = $record->ends_at && $record->ends_at->lessThan($now) ? $record->ends_at : $now;

                return $end->greaterThan($start) ? (int) $start->diffInSeconds($end) : 0;
            });
        };
        $completed = $intervals->whereNotNull('ends_at');
        $statistics = [
            'today_seconds' => $seconds($completed, $dayStart),
            'week_seconds' => $seconds($completed, $weekStart),
            'month_seconds' => $seconds($completed, $monthStart),
            'pending_month_seconds' => $seconds($completed->whereIn('status', ['PENDING_MANAGER', 'PENDING_HR']), $monthStart),
            'approved_month_seconds' => $seconds($completed->where('status', 'APPROVED'), $monthStart),
            'open_month_seconds' => $seconds($intervals->whereNull('ends_at'), $monthStart),
            'month_records' => $intervals->filter(fn ($record) => $record->starts_at->lessThan($now) && (! $record->ends_at || $record->ends_at->greaterThan($monthStart)))->count(),
            'month_abnormal' => $intervals->filter(fn ($record) => ! empty($record->warnings) && (! $record->ends_at || $record->ends_at->greaterThan($monthStart)))->count(),
            'pending_adjustments' => $employee ? AttendanceAdjustment::where('employee_id', $employee->id)->where('status', 'PENDING')->count() : 0,
        ];

        return response()->json(['employee' => $employee?->only(['id', 'name']), 'open' => $open, 'open_verification_method' => $openMethod, 'server_time' => $now->toISOString(), 'statistics' => $statistics, 'work_types' => WorkType::where('status', 'ACTIVE')->orderBy('sort_order')->get()]);
    }

    public function checkIn(Request $request, AttendanceService $service): JsonResponse
    {
        $data = $request->validate($this->verificationRules() + ['work_type_id' => ['required', 'integer', 'exists:work_types,id'], 'event_id' => ['nullable', 'integer'], 'event_schedule_id' => ['nullable', 'integer'], 'event_task_id' => ['nullable', 'integer'], 'event_assignment_id' => ['nullable', 'integer'], 'event_location_id' => ['nullable', 'integer'], 'location_name' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:2000']]);

        $record = $service->checkIn($request->user(), $data);
        $this->redactRelated($request, $record);

        return response()->json($record, 201);
    }

    public function checkOut(Request $request, AttendanceService $service): JsonResponse
    {
        $record = $service->checkOut($request->user(), $request->validate($this->verificationRules()));
        $this->redactRelated($request, $record);

        return response()->json($record);
    }

    public function history(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance.view-own', 'SELF'), 403);
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'status' => ['nullable', 'string', 'max:30'], 'work_type_id' => ['nullable', 'integer'], 'event_id' => ['nullable', 'integer'], 'search' => ['nullable', 'string', 'max:255']]);
        if (! empty($data['event_id'])) {
            abort_unless(app(EventVisibility::class)->query($request->user())->whereKey($data['event_id'])->exists(), 403);
        }
        $employeeId = $request->user()->employee()->value('id');
        $query = AttendanceRecord::where('employee_id', $employeeId ?: 0)->with(['workType', 'event:id,name', 'eventSchedule:id,event_id,name', 'logs:id,attendance_record_id,action,recorded_at,verification_method,verification_result']);
        if ($request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $query->with('eventLocation.venue:id,name');
        }
        $records = $query->when($data['from'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', Carbon::parse($v)->utc())))->when($data['to'] ?? null, fn ($q, $v) => $q->where('starts_at', '<', Carbon::parse($v)->utc()))->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['work_type_id'] ?? null, fn ($q, $v) => $q->where('work_type_id', $v))->when($data['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))->when($data['search'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('location_name', 'like', '%'.$v.'%')->orWhereHas('workType', fn ($q) => $q->where('name', 'like', '%'.$v.'%'))))->orderByDesc('starts_at')->paginate(15);
        $eventIds = $records->getCollection()->pluck('event_id')->filter()->unique()->all();
        $visibleIds = app(EventVisibility::class)->query($request->user())->whereKey($eventIds)->pluck('id')->all();
        $records->getCollection()->each(fn (AttendanceRecord $record) => $this->redactRelated($request, $record, $visibleIds));

        return response()->json($records);
    }

    public function ownDetail(Request $request, AttendanceRecord $record): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance.view-own', 'SELF') && $request->user()->employee()->whereKey($record->employee_id)->exists(), 403);
        $record->load(['workType', 'event:id,name', 'eventSchedule:id,name', 'eventLocation.venue:id,name']);
        if ($record->event_task_id && $this->canViewTask($request, $record)) {
            $record->load('eventTask:id,name');
        } else {
            $record->makeHidden('event_task_id');
        }
        $this->redactRelated($request, $record);
        $logs = $record->logs()->orderByDesc('recorded_at')->get(['id', 'action', 'recorded_at', 'verification_method', 'verification_result']);
        $activity = [];
        if ($this->canViewRecord($request, $record, 'attendance.view-activity')) {
            $query = AuditLog::where('subject_type', AttendanceRecord::class)->where('subject_id', $record->id)->latest('id');
            if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
                $query->with('user:id,name');
            }
            $activity = $query->paginate(15)->through(fn ($log) => ['id' => $log->id, 'action' => $log->action, 'created_at' => $log->created_at, 'actor' => $request->user()->hasPermissionScope('users.view', 'ALL') ? $log->user?->name : null]);
        }

        return response()->json(['record' => $record, 'logs' => $logs, 'activity' => $activity]);
    }

    public function adjust(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance-adjustments.create', 'SELF'), 403);
        $data = $request->validate(['type' => ['required', Rule::in(['MISSING_IN', 'MISSING_OUT', 'MISSING_BOTH', 'OFFLINE', 'CORRECTION', 'OTHER'])], 'attendance_record_id' => ['nullable', 'integer'], 'work_type_id' => ['required', 'integer', 'exists:work_types,id'], 'event_id' => ['nullable', 'integer'], 'event_schedule_id' => ['nullable', 'integer'], 'starts_at' => ['required', 'date', 'before:ends_at'], 'ends_at' => ['required', 'date', 'before_or_equal:now'], 'location_name' => ['nullable', 'string', 'max:255'], 'reason' => ['required', 'string', 'max:2000'], 'notes' => ['nullable', 'string', 'max:2000']]);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $employee = Employee::where('user_id', $request->user()->id)->where('status', 'ACTIVE')->lockForUpdate()->firstOrFail();
            if (! empty($data['attendance_record_id']) && ! AttendanceRecord::where('employee_id', $employee->id)->whereKey($data['attendance_record_id'])->exists()) {
                abort(403);
            }
            $event = ! empty($data['event_id']) ? app(EventVisibility::class)->query($request->user())->whereKey($data['event_id'])->firstOrFail() : null;
            if (! empty($data['event_schedule_id']) && (! $event || ! $event->schedules()->whereKey($data['event_schedule_id'])->exists())) {
                throw ValidationException::withMessages(['event_schedule_id' => 'Lịch trình không thuộc sự kiện.']);
            }
            if (WorkType::whereKey($data['work_type_id'])->where('requires_event', true)->exists() && ! $event) {
                throw ValidationException::withMessages(['event_id' => 'Vui lòng chọn sự kiện.']);
            }
            if (! WorkType::whereKey($data['work_type_id'])->where('status', 'ACTIVE')->exists()) {
                throw ValidationException::withMessages(['work_type_id' => 'Loại công việc không hoạt động.']);
            }
            $data['starts_at'] = Carbon::parse($data['starts_at'])->utc();
            $data['ends_at'] = Carbon::parse($data['ends_at'])->utc();
            abort_if(PayrollPeriod::where('status', 'LOCKED')->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists(), 409, 'Khoảng thời gian thuộc kỳ công đã khóa.');
            if (AttendanceAdjustment::where('employee_id', $employee->id)->where('status', 'PENDING')->where('starts_at', $data['starts_at'])->where('ends_at', $data['ends_at'])->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'Yêu cầu này đang chờ xử lý.']);
            }
            $data['has_overlap'] = AttendanceRecord::where('employee_id', $employee->id)->when($data['attendance_record_id'] ?? null, fn ($q, $id) => $q->whereKeyNot($id))->where('starts_at', '<', $data['ends_at'])->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $data['starts_at']))->exists();
            $adjustment = AttendanceAdjustment::create($data + ['employee_id' => $employee->id, 'status' => 'PENDING']);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.adjustment_created', 'subject_type' => AttendanceAdjustment::class, 'subject_id' => $adjustment->id, 'changes' => ['status' => 'PENDING'], 'ip_address' => $request->ip()]);

            return response()->json($adjustment, 201);
        }, 3);
    }

    public function adjustments(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance-adjustments.view-own', 'SELF'), 403);

        $items = $this->filterAdjustments(AttendanceAdjustment::where('employee_id', $request->user()->employee()->value('id') ?: 0), $request)->latest('id')->paginate(15);
        $visibleEvents = app(EventVisibility::class)->query($request->user())->whereKey($items->getCollection()->pluck('event_id')->filter()->unique()->all())->pluck('id')->all();
        $items->getCollection()->each(function (AttendanceAdjustment $item) use ($visibleEvents): void {
            if ($item->event_id && ! in_array($item->event_id, $visibleEvents, true)) {
                $item->makeHidden(['event_id', 'event_schedule_id']);
            }
        });

        return response()->json($items);
    }

    public function managementAdjustments(Request $request): JsonResponse
    {
        $scopes = $request->user()->effectivePermissions()['attendance-adjustments.view'] ?? [];
        abort_if(! array_intersect($scopes, ['ALL', 'MANAGED', 'SELF']), 403);
        $employee = $request->user()->employee()->value('id');
        $query = AttendanceAdjustment::query();
        if (! in_array('ALL', $scopes, true)) {
            $query->where(function ($q) use ($scopes, $employee): void {
                $q->whereRaw('1=0');
                if ($employee && in_array('SELF', $scopes, true)) {
                    $q->orWhere('employee_id', $employee);
                }
                if ($employee && in_array('MANAGED', $scopes, true)) {
                    $q->orWhereIn('employee_id', Employee::where('manager_id', $employee)->select('id'))
                        ->orWhereIn('event_id', Event::whereHas('managers', fn ($q) => $q->where('employees.id', $employee))->select('id'));
                }
            });
        }
        $filters = $request->validate(['employee_id' => ['nullable', 'integer'], 'event_id' => ['nullable', 'integer']]);
        if (! empty($filters['event_id'])) {
            abort_unless(app(EventVisibility::class)->query($request->user())->whereKey($filters['event_id'])->exists(), 403);
        }
        $query->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['event_id'] ?? null, fn ($q, $id) => $q->where('event_id', $id));
        $items = $this->filterAdjustments($query, $request)->latest('id')->paginate(15, ['id', 'employee_id', 'attendance_record_id', 'type', 'starts_at', 'ends_at', 'reason', 'notes', 'status', 'has_overlap', 'created_at']);
        $employees = Employee::whereIn('id', $items->getCollection()->pluck('employee_id'));
        if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $employees->with('department:id,name');
        }
        $employees = $employees->get(['id', 'name', 'department_id'])->keyBy('id');
        $recordScopes = $request->user()->effectivePermissions()['attendance.view'] ?? [];
        $originals = AttendanceRecord::whereIn('id', $items->getCollection()->pluck('attendance_record_id')->filter());
        if (! in_array('ALL', $recordScopes, true)) {
            $originals->where(function ($q) use ($recordScopes, $employee): void {
                $q->whereRaw('1=0');
                if ($employee && in_array('SELF', $recordScopes, true)) {
                    $q->orWhere('employee_id', $employee);
                }
                if ($employee && in_array('MANAGED', $recordScopes, true)) {
                    $q->orWhereHas('employee', fn ($q) => $q->where('manager_id', $employee))
                        ->orWhereHas('event.managers', fn ($q) => $q->where('employees.id', $employee));
                }
            });
        }
        $originals = $originals->get(['id', 'starts_at', 'ends_at'])->keyBy('id');
        $items->getCollection()->each(function ($item) use ($employees, $originals, $request): void {
            $person = $employees[$item->employee_id] ?? null;
            $item->setAttribute('employee_name', $person?->name ?? 'Không còn hoạt động');
            if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
                $item->setAttribute('department_name', $person?->department?->name);
            }
            $item->setAttribute('original', $originals[$item->attendance_record_id] ?? null);
        });

        return response()->json($items);
    }

    public function adjustmentDetail(Request $request, AttendanceAdjustment $adjustment): JsonResponse
    {
        $own = $request->user()->hasPermissionScope('attendance-adjustments.view-own', 'SELF') && $request->user()->employee()->whereKey($adjustment->employee_id)->exists();
        $scopes = $request->user()->effectivePermissions()['attendance-adjustments.view'] ?? [];
        $viewer = $request->user()->employee()->value('id');
        $managed = $viewer && in_array('MANAGED', $scopes, true) && (Employee::whereKey($adjustment->employee_id)->where('manager_id', $viewer)->exists() || ($adjustment->event_id && Event::whereKey($adjustment->event_id)->whereHas('managers', fn ($q) => $q->where('employees.id', $viewer))->exists()));
        abort_unless($own || in_array('ALL', $scopes, true) || (in_array('SELF', $scopes, true) && $viewer === $adjustment->employee_id) || $managed, 403);
        $record = $adjustment->attendance_record_id ? AttendanceRecord::find($adjustment->attendance_record_id) : null;
        if ($record && ! (($own && $request->user()->hasPermissionScope('attendance.view-own', 'SELF')) || $this->canViewRecord($request, $record, 'attendance.view'))) {
            $record = null;
        }
        if ($record) {
            $record->load(['workType', 'event:id,name', 'eventSchedule:id,event_id,name', 'eventLocation.venue:id,name']);
            $this->redactRelated($request, $record);
        }
        $adjustment->load(['workType', 'event:id,name', 'eventSchedule:id,event_id,name']);
        if ($adjustment->event_id && ! app(EventVisibility::class)->query($request->user())->whereKey($adjustment->event_id)->exists()) {
            $adjustment->makeHidden(['event_id', 'event_schedule_id']);
            $adjustment->unsetRelation('event');
            $adjustment->unsetRelation('eventSchedule');
        }
        $activity = [];
        if (($own && $request->user()->hasPermissionScope('attendance.view-activity', 'SELF')) || ($record && $this->canViewRecord($request, $record, 'attendance.view-activity'))) {
            $query = AuditLog::where('subject_type', AttendanceAdjustment::class)->where('subject_id', $adjustment->id)->latest('id');
            if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
                $query->with('user:id,name');
            }
            $activity = $query->paginate(15)->through(fn ($log) => ['id' => $log->id, 'action' => $log->action, 'created_at' => $log->created_at, 'actor' => $request->user()->hasPermissionScope('users.view', 'ALL') ? $log->user?->name : null]);
        }

        return response()->json(['adjustment' => $adjustment, 'original' => $record, 'activity' => $activity]);
    }

    private function filterAdjustments(Builder $query, Request $request): Builder
    {
        $data = $request->validate(['type' => ['nullable', 'string', 'max:30'], 'status' => ['nullable', 'string', 'max:30'], 'search' => ['nullable', 'string', 'max:255'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return $query->when($data['type'] ?? null, fn ($q, $value) => $q->where('type', $value))
            ->when($data['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($data['search'] ?? null, fn ($q, $value) => $q->where(fn ($q) => $q->where('reason', 'like', '%'.$value.'%')->orWhereIn('employee_id', Employee::where('name', 'like', '%'.$value.'%')->select('id'))))
            ->when($data['from'] ?? null, fn ($q, $value) => $q->where('ends_at', '>', Carbon::parse($value)->utc()))
            ->when($data['to'] ?? null, fn ($q, $value) => $q->where('starts_at', '<', Carbon::parse($value)->utc()));
    }

    public function management(Request $request): JsonResponse
    {
        $scopes = $request->user()->effectivePermissions()['attendance.view'] ?? [];
        abort_if(! array_intersect($scopes, ['ALL', 'MANAGED', 'SELF']), 403);
        $employee = $request->user()->employee()->value('id');
        $query = AttendanceRecord::with(['employee:id,name,code,department_id,position_id', 'workType', 'event:id,name', 'eventSchedule:id,event_id,name', 'logs:id,attendance_record_id,action,recorded_at,verification_method,verification_result']);
        if ($request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $query->with('eventLocation.venue:id,name');
        }
        if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $query->with('employee.department:id,name');
        }
        if ($request->user()->hasPermissionScope('positions.view', 'ALL')) {
            $query->with('employee.position:id,name');
        }
        if (! in_array('ALL', $scopes, true)) {
            $query->where(function ($q) use ($employee, $scopes): void {
                $q->whereRaw('1=0');
                if ($employee && in_array('SELF', $scopes, true)) {
                    $q->orWhere('employee_id', $employee);
                }
                if ($employee && in_array('MANAGED', $scopes, true)) {
                    $q->orWhereHas('employee', fn ($q) => $q->where('manager_id', $employee))
                        ->orWhereHas('event.managers', fn ($q) => $q->where('employees.id', $employee));
                }
            });
        }
        $data = $request->validate(['status' => ['nullable', 'string', 'max:30'], 'employee_id' => ['nullable', 'integer'], 'event_id' => ['nullable', 'integer'], 'event_schedule_id' => ['nullable', 'integer'], 'work_type_id' => ['nullable', 'integer'], 'department_id' => ['nullable', 'integer'], 'position_id' => ['nullable', 'integer'], 'search' => ['nullable', 'string', 'max:255'], 'abnormal' => ['nullable', 'boolean'], 'open' => ['nullable', 'boolean'], 'verification_method' => ['nullable', Rule::in(['FREE', 'GPS', 'QR_CODE', 'GPS_AND_QR'])], 'verification_result' => ['nullable', Rule::in(['VERIFIED', 'NEEDS_REVIEW'])], 'sort' => ['nullable', Rule::in(['newest', 'oldest'])], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        if (! empty($data['from']) && ! empty($data['to']) && Carbon::parse($data['from'])->greaterThanOrEqualTo(Carbon::parse($data['to']))) {
            throw ValidationException::withMessages(['to' => 'Thời gian kết thúc phải sau thời gian bắt đầu.']);
        }
        abort_if(! empty($data['department_id']) && ! $request->user()->hasPermissionScope('departments.view', 'ALL'), 403);
        abort_if(! empty($data['position_id']) && ! $request->user()->hasPermissionScope('positions.view', 'ALL'), 403);
        abort_if(! empty($data['event_id']) && ! app(EventVisibility::class)->query($request->user())->whereKey($data['event_id'])->exists(), 403);
        if (! empty($data['event_schedule_id'])) {
            abort_unless(! empty($data['event_id']) && Event::whereKey($data['event_id'])->whereHas('schedules', fn ($q) => $q->whereKey($data['event_schedule_id']))->exists(), 403);
        }
        $query->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))->when($data['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))->when($data['work_type_id'] ?? null, fn ($q, $v) => $q->where('work_type_id', $v))->when($data['from'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', Carbon::parse($v)->utc())))->when($data['to'] ?? null, fn ($q, $v) => $q->where('starts_at', '<', Carbon::parse($v)->utc()));
        $query->when($data['search'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($q) => $q->where('name', 'like', '%'.$v.'%')->orWhere('code', 'like', '%'.$v.'%')))
            ->when($data['department_id'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($q) => $q->where('department_id', $v)))
            ->when($data['position_id'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($q) => $q->where('position_id', $v)))
            ->when($data['abnormal'] ?? false, fn ($q) => $q->whereNotNull('warnings')->whereRaw('JSON_LENGTH(warnings) > 0'))
            ->when($data['open'] ?? false, fn ($q) => $q->whereNull('ends_at'))
            ->when($data['event_schedule_id'] ?? null, fn ($q, $v) => $q->where('event_schedule_id', $v))
            ->when($data['verification_method'] ?? null, fn ($q, $v) => $q->whereHas('logs', fn ($q) => $q->where('verification_method', $v)))
            ->when($data['verification_result'] ?? null, fn ($q, $v) => $q->whereHas('logs', fn ($q) => $q->where('verification_result', $v)));

        $totals = (clone $query)->selectRaw('COUNT(*) as records, COUNT(DISTINCT CASE WHEN ends_at IS NULL THEN employee_id END) as working_employees, SUM(CASE WHEN ends_at IS NULL THEN 1 ELSE 0 END) as open_records, SUM(CASE WHEN JSON_LENGTH(warnings) > 0 THEN 1 ELSE 0 END) as abnormal_records')->first();
        $periodStart = ! empty($data['from']) ? Carbon::parse($data['from'])->utc()->format('Y-m-d H:i:s') : '1000-01-01 00:00:00';
        $periodEnd = ! empty($data['to']) ? Carbon::parse($data['to'])->utc()->format('Y-m-d H:i:s') : now()->utc()->format('Y-m-d H:i:s');
        $durationSql = 'GREATEST(0, TIMESTAMPDIFF(SECOND, GREATEST(starts_at, ?), LEAST(ends_at, ?)))';
        $durationTotals = (clone $query)->selectRaw("SUM(CASE WHEN ends_at IS NOT NULL THEN $durationSql ELSE 0 END) as recorded_seconds, SUM(CASE WHEN ends_at IS NOT NULL AND status IN ('PENDING_MANAGER', 'PENDING_HR') THEN $durationSql ELSE 0 END) as pending_seconds, SUM(CASE WHEN ends_at IS NOT NULL AND status = 'APPROVED' THEN $durationSql ELSE 0 END) as approved_seconds", [$periodStart, $periodEnd, $periodStart, $periodEnd, $periodStart, $periodEnd])->first();
        $adjustmentScopes = $request->user()->effectivePermissions()['attendance-adjustments.view'] ?? [];
        $pendingAdjustments = null;
        if (array_intersect($adjustmentScopes, ['ALL', 'SELF', 'MANAGED'])) {
            $adjustmentQuery = AttendanceAdjustment::where('status', 'PENDING');
            if (! in_array('ALL', $adjustmentScopes, true)) {
                $adjustmentQuery->where(function ($q) use ($adjustmentScopes, $employee): void {
                    $q->whereRaw('1=0');
                    if ($employee && in_array('SELF', $adjustmentScopes, true)) {
                        $q->orWhere('employee_id', $employee);
                    }
                    if ($employee && in_array('MANAGED', $adjustmentScopes, true)) {
                        $q->orWhereIn('employee_id', Employee::where('manager_id', $employee)->select('id'))
                            ->orWhereIn('event_id', Event::whereHas('managers', fn ($q) => $q->where('employees.id', $employee))->select('id'));
                    }
                });
            }
            if (! in_array('ALL', $scopes, true)) {
                $adjustmentQuery->where(function ($q) use ($scopes, $employee): void {
                    $q->whereRaw('1=0');
                    if ($employee && in_array('SELF', $scopes, true)) {
                        $q->orWhere('employee_id', $employee);
                    }
                    if ($employee && in_array('MANAGED', $scopes, true)) {
                        $q->orWhereIn('employee_id', Employee::where('manager_id', $employee)->select('id'))
                            ->orWhereIn('event_id', Event::whereHas('managers', fn ($q) => $q->where('employees.id', $employee))->select('id'));
                    }
                });
            }
            $adjustmentQuery->when($data['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))
                ->when($data['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))
                ->when($data['work_type_id'] ?? null, fn ($q, $v) => $q->where('work_type_id', $v))
                ->when($data['search'] ?? null, fn ($q, $v) => $q->whereIn('employee_id', Employee::where(fn ($q) => $q->where('name', 'like', '%'.$v.'%')->orWhere('code', 'like', '%'.$v.'%'))->select('id')))
                ->when($data['department_id'] ?? null, fn ($q, $v) => $q->whereIn('employee_id', Employee::where('department_id', $v)->select('id')))
                ->when($data['position_id'] ?? null, fn ($q, $v) => $q->whereIn('employee_id', Employee::where('position_id', $v)->select('id')))
                ->when($data['abnormal'] ?? false, fn ($q) => $q->where('has_overlap', true));
            if (empty($data['status']) && empty($data['verification_method']) && empty($data['verification_result']) && empty($data['event_schedule_id']) && empty($data['open'])) {
                $pendingAdjustments = $adjustmentQuery->when($data['from'] ?? null, fn ($q, $v) => $q->where('ends_at', '>', Carbon::parse($v)->utc()))->when($data['to'] ?? null, fn ($q, $v) => $q->where('starts_at', '<', Carbon::parse($v)->utc()))->count();
            }
        }

        $records = $query->orderBy('starts_at', ($data['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')->orderBy('id')->paginate(15);
        $eventIds = $records->getCollection()->pluck('event_id')->filter()->unique()->all();
        $visibleIds = app(EventVisibility::class)->query($request->user())->whereKey($eventIds)->pluck('id')->all();
        $records->getCollection()->each(function (AttendanceRecord $record) use ($request, $visibleIds): void {
            $this->redactRelated($request, $record, $visibleIds);
            if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
                $record->employee?->makeHidden('department_id');
            }
            if (! $request->user()->hasPermissionScope('positions.view', 'ALL')) {
                $record->employee?->makeHidden('position_id');
            }
        });

        return response()->json($records->toArray() + ['statistics' => $totals->toArray() + $durationTotals->toArray() + ['pending_adjustments' => $pendingAdjustments]]);
    }

    public function managementDetail(Request $request, AttendanceRecord $record): JsonResponse
    {
        abort_unless($this->canViewRecord($request, $record, 'attendance.view'), 403);
        $record->load(['workType', 'event:id,name', 'eventSchedule:id,event_id,name', 'eventLocation.venue:id,name', 'employee:id,name,code,department_id,position_id']);
        if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $record->load('employee.department:id,name');
        }
        if ($request->user()->hasPermissionScope('positions.view', 'ALL')) {
            $record->load('employee.position:id,name');
        }
        if ($record->event_task_id && $this->canViewTask($request, $record)) {
            $record->load('eventTask:id,name');
        }
        $this->redactRelated($request, $record);
        if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $record->employee?->makeHidden('department_id');
        }
        if (! $request->user()->hasPermissionScope('positions.view', 'ALL')) {
            $record->employee?->makeHidden('position_id');
        }
        $logs = $record->logs()->orderByDesc('recorded_at')->get(['id', 'action', 'recorded_at', 'verification_method', 'verification_result']);
        $adjustments = $this->canViewRecord($request, $record, 'attendance-adjustments.view') ? AttendanceAdjustment::where('attendance_record_id', $record->id)->latest('id')->get(['id', 'type', 'starts_at', 'ends_at', 'reason', 'status', 'has_overlap']) : [];
        $activity = [];
        if ($this->canViewRecord($request, $record, 'attendance.view-activity')) {
            $query = AuditLog::where('subject_type', AttendanceRecord::class)->where('subject_id', $record->id)->latest('id');
            if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
                $query->with('user:id,name');
            }
            $activity = $query->paginate(15)->through(fn ($log) => ['id' => $log->id, 'action' => $log->action, 'created_at' => $log->created_at, 'actor' => $request->user()->hasPermissionScope('users.view', 'ALL') ? $log->user?->name : null, 'status' => $log->changes['status'] ?? null]);
        }
        $approvalHistory = $this->canViewRecord($request, $record, 'attendance-approvals.view')
            ? $record->approvalHistory()->with('actor:id,name')->latest('id')->get()
            : [];

        return response()->json(['record' => $record, 'logs' => $logs, 'activity' => $activity, 'approval_history' => $approvalHistory, 'adjustments' => $adjustments]);
    }

    public function settings(Request $request, Event $event): JsonResponse
    {
        abort_unless(app(WorkVisibility::class)->canEvent($request->user(), $event, 'attendance-settings.view'), 403);

        return response()->json(AttendanceSetting::firstOrNew(['event_id' => $event->id], ['method' => 'FREE']));
    }

    public function verificationMethod(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('attendance.check-in', 'SELF') || $request->user()->hasPermissionScope('attendance.check-out', 'SELF'), 403);
        abort_unless(app(EventVisibility::class)->query($request->user())->whereKey($event->id)->exists(), 403);

        return response()->json(['method' => AttendanceSetting::where('event_id', $event->id)->value('method') ?? 'FREE']);
    }

    public function updateSettings(Request $request, Event $event): JsonResponse
    {
        abort_unless(app(WorkVisibility::class)->canEvent($request->user(), $event, 'attendance-settings.update'), 403);
        $data = $request->validate(['method' => ['required', Rule::in(['FREE', 'GPS', 'QR_CODE', 'GPS_AND_QR'])], 'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'], 'radius_meters' => ['nullable', 'integer', 'min:1'], 'max_accuracy_meters' => ['nullable', 'integer', 'min:1'], 'long_duration_seconds' => ['nullable', 'integer', 'min:1']]);
        if (in_array($data['method'], ['GPS', 'GPS_AND_QR'], true) && (! isset($data['latitude'], $data['longitude'], $data['radius_meters']))) {
            throw ValidationException::withMessages(['latitude' => 'Cấu hình GPS cần tọa độ và bán kính.']);
        }

        return DB::transaction(function () use ($request, $event, $data): JsonResponse {
            $setting = AttendanceSetting::firstOrNew(['event_id' => $event->id]);
            $before = $setting->only(['method', 'radius_meters', 'max_accuracy_meters', 'long_duration_seconds']);
            $setting->fill($data)->save();
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.settings_updated', 'subject_type' => Event::class, 'subject_id' => $event->id, 'changes' => ['before' => $before, 'after' => $setting->only(['method', 'radius_meters', 'max_accuracy_meters', 'long_duration_seconds'])], 'ip_address' => $request->ip()]);

            return response()->json($setting);
        }, 3);
    }

    public function createQr(Request $request, Event $event): JsonResponse
    {
        abort_unless(app(WorkVisibility::class)->canEvent($request->user(), $event, 'attendance-settings.manage-qr'), 403);
        if ($request->filled('event_location_id')) {
            abort_unless($request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        }
        $data = $request->validate(['expires_at' => ['required', 'date', 'after:now'], 'event_location_id' => ['nullable', 'integer', Rule::exists('event_locations', 'id')->where('event_id', $event->id)]]);

        return DB::transaction(function () use ($request, $event, $data): JsonResponse {
            $token = Str::random(64);
            $code = AttendanceQrCode::create(['event_id' => $event->id, 'event_location_id' => $data['event_location_id'] ?? null, 'token_hash' => hash('sha256', $token), 'expires_at' => Carbon::parse($data['expires_at'])->utc(), 'created_by' => $request->user()->id]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.qr_created', 'subject_type' => AttendanceQrCode::class, 'subject_id' => $code->id, 'changes' => ['event_id' => $event->id, 'expires_at' => $code->expires_at], 'ip_address' => $request->ip()]);

            return response()->json(['id' => $code->id, 'token' => $token, 'expires_at' => $code->expires_at], 201);
        }, 3);
    }

    public function qrCodes(Request $request, Event $event): JsonResponse
    {
        abort_unless(app(WorkVisibility::class)->canEvent($request->user(), $event, 'attendance-settings.manage-qr'), 403);

        $codes = AttendanceQrCode::where('event_id', $event->id)->latest('id')->paginate(15, ['id', 'event_id', 'event_location_id', 'expires_at', 'revoked_at', 'created_at']);
        if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $codes->getCollection()->makeHidden('event_location_id');
        }

        return response()->json($codes);
    }

    public function workTypes(Request $request): JsonResponse
    {
        $canManage = $request->user()->hasPermissionScope('work-types.view', 'ALL');
        abort_unless($canManage || $request->user()->hasPermissionScope('attendance-adjustments.create', 'SELF'), 403);

        $data = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);

        return response()->json(WorkType::when(! $canManage, fn ($q) => $q->where('status', 'ACTIVE'))->when($data['search'] ?? null, fn ($q, $value) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$value.'%')->orWhere('code', 'like', '%'.$value.'%')))->orderBy('sort_order')->orderBy('id')->paginate($data['per_page'] ?? 15));
    }

    public function saveWorkType(Request $request, ?WorkType $workType = null): JsonResponse
    {
        $permission = $workType ? 'work-types.update' : 'work-types.create';
        abort_unless($request->user()->hasPermissionScope($permission, 'ALL'), 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:40', Rule::unique('work_types', 'code')->ignore($workType?->id)], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'sort_order' => ['required', 'integer', 'min:0'], 'requires_event' => ['required', 'boolean']]);

        return DB::transaction(function () use ($request, $workType, $data): JsonResponse {
            $record = $workType ?? new WorkType;
            $before = $record->only(['code', 'name', 'description', 'sort_order', 'requires_event']);
            $record->fill($data)->save();
            AuditLog::create(['user_id' => $request->user()->id, 'action' => $workType ? 'work_type.updated' : 'work_type.created', 'subject_type' => WorkType::class, 'subject_id' => $record->id, 'changes' => ['before' => $before, 'after' => $record->only(['code', 'name', 'description', 'sort_order', 'requires_event'])], 'ip_address' => $request->ip()]);

            return response()->json($record, $workType ? 200 : 201);
        }, 3);
    }

    public function workTypeStatus(Request $request, WorkType $workType): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('work-types.status', 'ALL'), 403);
        $data = $request->validate(['status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])]]);

        return DB::transaction(function () use ($request, $workType, $data): JsonResponse {
            $before = $workType->status;
            $workType->update($data);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'work_type.status_changed', 'subject_type' => WorkType::class, 'subject_id' => $workType->id, 'changes' => ['before' => $before, 'after' => $workType->status], 'ip_address' => $request->ip()]);

            return response()->json($workType);
        }, 3);
    }

    public function revokeQr(Request $request, Event $event, AttendanceQrCode $qrCode): JsonResponse
    {
        abort_unless($qrCode->event_id === $event->id && app(WorkVisibility::class)->canEvent($request->user(), $event, 'attendance-settings.manage-qr'), 403);

        return DB::transaction(function () use ($request, $qrCode): JsonResponse {
            $before = $qrCode->revoked_at;
            $qrCode->update(['revoked_at' => now()]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.qr_revoked', 'subject_type' => AttendanceQrCode::class, 'subject_id' => $qrCode->id, 'changes' => ['before' => $before, 'after' => $qrCode->revoked_at], 'ip_address' => $request->ip()]);

            return response()->json(['revoked' => true]);
        }, 3);
    }

    public function approvalHistory(Request $request, AttendanceRecord $record): JsonResponse
    {
        abort_unless($this->canViewRecord($request, $record, 'attendance-approvals.view') || $this->canViewRecord($request, $record, 'attendance.view'), 403);

        return response()->json($record->approvalHistory()->with('actor:id,name')->latest('id')->paginate(30));
    }

    public function confirm(Request $request, AttendanceRecord $record, AttendanceApprovalService $service): JsonResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['confirm', 'correction', 'reject'])], 'reason' => ['nullable', 'string', 'max:2000']]);

        return response()->json(['record' => $service->confirmRecord($request->user(), $record, $data['action'], $data['reason'] ?? null)]);
    }

    public function approve(Request $request, AttendanceRecord $record, AttendanceApprovalService $service): JsonResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['approve', 'correction', 'return', 'reject'])], 'reason' => ['nullable', 'string', 'max:2000']]);

        return response()->json(['record' => $service->approveRecord($request->user(), $record, $data['action'], $data['reason'] ?? null)]);
    }

    public function batchConfirm(Request $request, AttendanceApprovalService $service): JsonResponse
    {
        $data = $request->validate(['record_ids' => ['required', 'array', 'min:1', 'max:100'], 'record_ids.*' => ['integer', 'distinct', 'exists:attendance_records,id']]);

        return DB::transaction(function () use ($request, $data, $service): JsonResponse {
            $records = [];
            foreach ($data['record_ids'] as $id) {
                $records[] = $service->confirmRecord($request->user(), AttendanceRecord::findOrFail($id), 'confirm');
            }

            return response()->json(['processed' => count($records), 'records' => $records]);
        }, 3);
    }

    public function adjustmentApproval(Request $request, AttendanceAdjustment $adjustment, AttendanceApprovalService $service): JsonResponse
    {
        $data = $request->validate(['step' => ['required', Rule::in(['manager', 'hr'])], 'action' => ['required', Rule::in(['confirm', 'approve', 'correction', 'return', 'reject'])], 'reason' => ['nullable', 'string', 'max:2000']]);

        return response()->json(['adjustment' => $service->actOnAdjustment($request->user(), $adjustment, $data['step'], $data['action'], $data['reason'] ?? null)]);
    }

    private function verificationRules(): array
    {
        return ['latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'], 'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:1000000'], 'qr_token' => ['nullable', 'string', 'max:255']];
    }

    private function canViewRecord(Request $request, AttendanceRecord $record, string $permission): bool
    {
        $scopes = $request->user()->effectivePermissions()[$permission] ?? [];
        if (in_array('ALL', $scopes, true)) {
            return true;
        }
        $employeeId = $request->user()->employee()->value('id');
        if (! $employeeId) {
            return false;
        }
        if (in_array('SELF', $scopes, true) && $record->employee_id === $employeeId) {
            return true;
        }

        return in_array('MANAGED', $scopes, true) && (Employee::whereKey($record->employee_id)->where('manager_id', $employeeId)->exists() || ($record->event_id && Event::whereKey($record->event_id)->whereHas('managers', fn ($q) => $q->where('employees.id', $employeeId))->exists()));
    }

    private function canViewTask(Request $request, AttendanceRecord $record): bool
    {
        if (app(WorkVisibility::class)->tasks($request->user())->whereKey($record->event_task_id)->exists()) {
            return true;
        }

        return $request->user()->hasPermissionScope('my-tasks.view', 'SELF')
            && $request->user()->employee()->whereKey($record->employee_id)->exists()
            && EventTask::whereKey($record->event_task_id)->where('employee_id', $record->employee_id)->where('event_id', $record->event_id)->exists();
    }

    private function redactRelated(Request $request, AttendanceRecord $record, ?array $visibleIds = null): void
    {
        if (! $request->user()->hasPermissionScope('event-tasks.view', 'ALL')) {
            $record->makeHidden('event_task_id');
        }
        $visible = ! $record->event_id || ($visibleIds === null ? app(EventVisibility::class)->query($request->user())->whereKey($record->event_id)->exists() : in_array($record->event_id, $visibleIds, true));
        if (! $visible) {
            $record->setAttribute('event_restricted', true);
            $record->unsetRelation('event');
            $record->unsetRelation('eventSchedule');
            $record->unsetRelation('eventTask');
            $record->unsetRelation('eventLocation');
            $record->makeHidden(['event_id', 'event_schedule_id', 'event_assignment_id', 'event_task_id', 'event_location_id']);
        } elseif (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $record->unsetRelation('eventLocation');
            $record->makeHidden('event_location_id');
        }
    }
}
