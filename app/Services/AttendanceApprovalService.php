<?php

namespace App\Services;

use App\Models\AttendanceAdjustment;
use App\Models\AttendanceApprovalHistory;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceApprovalService
{
    public function confirmRecord(User $actor, AttendanceRecord $record, string $action, ?string $reason = null): AttendanceRecord
    {
        return DB::transaction(function () use ($actor, $record, $action, $reason): AttendanceRecord {
            $record = AttendanceRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();
            $this->assertNotLocked($record->starts_at, $record->ends_at);
            $this->assertManager($actor, $record->employee_id, $record->event_id);
            $this->assertNotSelf($actor, $record->employee_id);
            if ($record->status !== 'PENDING_MANAGER') {
                throw ValidationException::withMessages(['status' => 'Bản ghi không còn chờ quản lý xác nhận.']);
            }
            if (! $record->ends_at) {
                throw ValidationException::withMessages(['ends_at' => 'Không thể xác nhận khoảng làm việc đang mở.']);
            }
            $this->requireReason($action, $reason);
            $from = $record->status;
            $to = match ($action) {
                'confirm' => 'PENDING_HR',
                'correction' => 'NEEDS_CORRECTION',
                'reject' => 'REJECTED',
                default => throw ValidationException::withMessages(['action' => 'Thao tác không hợp lệ.']),
            };
            $record->update(['status' => $to, 'manager_confirmed_by' => $action === 'confirm' ? $actor->id : null, 'manager_confirmed_at' => $action === 'confirm' ? now() : null, 'manager_note' => $reason, 'correction_note' => $action === 'correction' ? $reason : null, 'rejection_reason' => $action === 'reject' ? $reason : null]);
            $this->history($actor, $record, null, 'MANAGER_'.$action, $from, $to, $reason);

            return $record->fresh();
        });
    }

    public function approveRecord(User $actor, AttendanceRecord $record, string $action, ?string $reason = null): AttendanceRecord
    {
        return DB::transaction(function () use ($actor, $record, $action, $reason): AttendanceRecord {
            $record = AttendanceRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();
            $this->assertNotLocked($record->starts_at, $record->ends_at);
            abort_unless($actor->hasPermissionScope('attendance.approve', 'ALL') || $actor->hasPermissionScope('attendance.approve', 'MANAGED'), 403);
            $this->assertNotSelf($actor, $record->employee_id);
            if ($record->status !== 'PENDING_HR' || ! $record->manager_confirmed_by) {
                throw ValidationException::withMessages(['status' => 'Bản ghi chưa đủ điều kiện HR duyệt.']);
            }
            if ((int) $record->manager_confirmed_by === (int) $actor->id) {
                throw ValidationException::withMessages(['approver' => 'Một người không được thực hiện cả hai cấp duyệt.']);
            }
            $this->requireReason($action, $reason);
            $from = $record->status;
            $to = match ($action) {
                'approve' => 'APPROVED',
                'correction' => 'NEEDS_CORRECTION',
                'return' => 'PENDING_MANAGER',
                'reject' => 'REJECTED',
                default => throw ValidationException::withMessages(['action' => 'Thao tác không hợp lệ.']),
            };
            if ($to === 'APPROVED') {
                $this->assertNoOverlap($record);
            }
            $record->update(['status' => $to, 'hr_approved_by' => $to === 'APPROVED' ? $actor->id : null, 'hr_approved_at' => $to === 'APPROVED' ? now() : null, 'hr_note' => $reason, 'correction_note' => $action === 'correction' ? $reason : null, 'rejection_reason' => $action === 'reject' ? $reason : null, 'approval_version' => $to === 'APPROVED' ? $record->approval_version + 1 : $record->approval_version]);
            $this->history($actor, $record, null, 'HR_'.$action, $from, $to, $reason);

            return $record->fresh();
        });
    }

    public function actOnAdjustment(User $actor, AttendanceAdjustment $adjustment, string $step, string $action, ?string $reason = null): AttendanceAdjustment
    {
        return DB::transaction(function () use ($actor, $adjustment, $step, $action, $reason): AttendanceAdjustment {
            $adjustment = AttendanceAdjustment::whereKey($adjustment->id)->lockForUpdate()->firstOrFail();
            $this->assertNotLocked($adjustment->starts_at, $adjustment->ends_at);
            $this->assertManager($actor, $adjustment->employee_id, $adjustment->event_id);
            $this->assertNotSelf($actor, $adjustment->employee_id);
            $this->requireReason($action, $reason);
            if ($step === 'manager') {
                abort_unless($actor->hasPermissionScope('attendance-adjustments.confirm', 'ALL') || $actor->hasPermissionScope('attendance-adjustments.confirm', 'MANAGED'), 403);
                if ($adjustment->status !== 'PENDING') {
                    throw ValidationException::withMessages(['status' => 'Yêu cầu không còn chờ quản lý.']);
                }
                $to = $action === 'confirm' ? 'PENDING_HR' : ($action === 'correction' ? 'NEEDS_CORRECTION' : 'REJECTED');
                $adjustment->update(['status' => $to, 'manager_confirmed_by' => $action === 'confirm' ? $actor->id : null, 'manager_confirmed_at' => $action === 'confirm' ? now() : null, 'manager_note' => $reason, 'correction_note' => $action === 'correction' ? $reason : null, 'rejection_reason' => $action === 'reject' ? $reason : null]);
                $this->history($actor, null, $adjustment, 'MANAGER_'.$action, 'PENDING', $to, $reason);
            } else {
                abort_unless($actor->hasPermissionScope('attendance-adjustments.approve', 'ALL') || $actor->hasPermissionScope('attendance-adjustments.approve', 'MANAGED'), 403);
                if ($adjustment->status !== 'PENDING_HR' || (int) $adjustment->manager_confirmed_by === (int) $actor->id) {
                    throw ValidationException::withMessages(['status' => 'Yêu cầu chưa đủ điều kiện HR duyệt.']);
                }
                $to = $action === 'approve' ? 'APPROVED' : ($action === 'return' ? 'PENDING' : ($action === 'correction' ? 'NEEDS_CORRECTION' : 'REJECTED'));
                if ($to === 'APPROVED') {
                    $this->applyAdjustment($adjustment, $actor);
                }
                $adjustment->update(['status' => $to, 'hr_approved_by' => $to === 'APPROVED' ? $actor->id : null, 'hr_approved_at' => $to === 'APPROVED' ? now() : null, 'hr_note' => $reason, 'correction_note' => $action === 'correction' ? $reason : null, 'rejection_reason' => $action === 'reject' ? $reason : null]);
                $this->history($actor, null, $adjustment, 'HR_'.$action, 'PENDING_HR', $to, $reason);
            }

            return $adjustment->fresh();
        });
    }

    private function applyAdjustment(AttendanceAdjustment $adjustment, User $actor): void
    {
        $overlap = AttendanceRecord::where('employee_id', $adjustment->employee_id)->where('starts_at', '<', $adjustment->ends_at)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $adjustment->starts_at))->when($adjustment->attendance_record_id, fn ($q) => $q->whereKeyNot($adjustment->attendance_record_id))->lockForUpdate()->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['time' => 'Khoảng thời gian điều chỉnh bị trùng giờ làm hợp lệ.']);
        }
        $record = $adjustment->attendance_record_id ? AttendanceRecord::whereKey($adjustment->attendance_record_id)->lockForUpdate()->first() : null;
        $adjustment->original_snapshot = $record?->only(['starts_at', 'ends_at', 'work_type_id', 'event_id', 'event_schedule_id', 'location_name', 'status']);
        $adjustment->proposed_snapshot = $adjustment->only(['starts_at', 'ends_at', 'work_type_id', 'event_id', 'event_schedule_id', 'location_name']);
        if ($record) {
            $previousStatus = $record->status;
            $record->update(['starts_at' => $adjustment->starts_at, 'ends_at' => $adjustment->ends_at, 'work_type_id' => $adjustment->work_type_id, 'event_id' => $adjustment->event_id, 'event_schedule_id' => $adjustment->event_schedule_id, 'location_name' => $adjustment->location_name, 'source' => 'ADJUSTMENT', 'status' => 'APPROVED', 'approval_version' => $record->approval_version + 1]);
            $this->history($actor, $record, $adjustment, 'ADJUSTMENT_APPLIED', $previousStatus, 'APPROVED', $adjustment->reason);
        } else {
            $record = AttendanceRecord::create(['employee_id' => $adjustment->employee_id, 'work_type_id' => $adjustment->work_type_id, 'event_id' => $adjustment->event_id, 'event_schedule_id' => $adjustment->event_schedule_id, 'location_name' => $adjustment->location_name, 'starts_at' => $adjustment->starts_at, 'ends_at' => $adjustment->ends_at, 'source' => 'ADJUSTMENT', 'status' => 'APPROVED', 'approval_version' => 1]);
            $adjustment->attendance_record_id = $record->id;
        }
        $adjustment->applied_at = now();
        $adjustment->save();
    }

    private function assertManager(User $actor, int $employeeId, ?int $eventId): void
    {
        $hasScope = $actor->hasPermissionScope('attendance.confirm', 'ALL') || $actor->hasPermissionScope('attendance.confirm', 'MANAGED') || $actor->hasPermissionScope('attendance-adjustments.confirm', 'ALL') || $actor->hasPermissionScope('attendance-adjustments.confirm', 'MANAGED');
        abort_unless($hasScope, 403);
        if ($actor->hasPermissionScope('attendance.confirm', 'ALL') || $actor->hasPermissionScope('attendance-adjustments.confirm', 'ALL')) {
            return;
        }
        $viewer = Employee::where('user_id', $actor->id)->value('id');
        abort_unless($viewer && (Employee::whereKey($employeeId)->where('manager_id', $viewer)->exists() || ($eventId && DB::table('event_managers')->where('event_id', $eventId)->where('employee_id', $viewer)->exists())), 403);
    }

    private function assertNotSelf(User $actor, int $employeeId): void
    {
        abort_unless(! Employee::where('user_id', $actor->id)->whereKey($employeeId)->exists(), 403);
    }

    private function assertNoOverlap(AttendanceRecord $record): void
    {
        if (AttendanceRecord::where('employee_id', $record->employee_id)->whereKeyNot($record->id)->where('status', 'APPROVED')->where('starts_at', '<', $record->ends_at)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $record->starts_at))->exists()) {
            throw ValidationException::withMessages(['time' => 'Khoảng thời gian trùng bản ghi đã được công nhận.']);
        }
    }

    private function assertNotLocked(?\DateTimeInterface $startsAt, ?\DateTimeInterface $endsAt): void
    {
        if ($startsAt && $endsAt && PayrollPeriod::where('status', 'LOCKED')->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists()) {
            throw ValidationException::withMessages(['period' => 'Dữ liệu thuộc kỳ công đã khóa và không thể sửa trực tiếp.']);
        }
    }

    private function requireReason(string $action, ?string $reason): void
    {
        if (in_array($action, ['correction', 'reject', 'return'], true) && blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do xử lý.']);
        }
    }

    private function history(User $actor, ?AttendanceRecord $record, ?AttendanceAdjustment $adjustment, string $action, ?string $from, string $to, ?string $reason): void
    {
        AttendanceApprovalHistory::create(['attendance_record_id' => $record?->id, 'attendance_adjustment_id' => $adjustment?->id, 'actor_id' => $actor->id, 'action' => $action, 'from_status' => $from, 'to_status' => $to, 'version' => $record?->approval_version ?? 0, 'reason' => $reason]);
        AuditLog::create(['user_id' => $actor->id, 'action' => 'attendance.'.$action, 'subject_type' => $record ? AttendanceRecord::class : AttendanceAdjustment::class, 'subject_id' => $record?->id ?? $adjustment?->id, 'changes' => ['from' => $from, 'to' => $to, 'reason' => $reason], 'ip_address' => request()->ip()]);
    }
}
