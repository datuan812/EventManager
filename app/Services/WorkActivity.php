<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\EventLocation;
use App\Models\EventSchedule;
use App\Models\User;
use Carbon\Carbon;

class WorkActivity
{
    public function present(AuditLog $log, User $viewer, int $eventId): array
    {
        $changes = $log->changes ?? [];
        $before = $changes['before'] ?? [];
        $after = $changes['after'] ?? [];
        if ($log->action === 'assignment.created' && ! $after) {
            $after = array_intersect_key($changes, array_flip(['event_schedule_id', 'starts_at', 'ends_at']));
        }
        if (isset($changes['from']) || isset($changes['to'])) {
            $before['status'] = $changes['from'] ?? null;
            $after['status'] = $changes['to'] ?? null;
        }
        $labels = [
            'name' => 'Tên công việc', 'code' => 'Mã công việc', 'description' => 'Mô tả', 'notes' => 'Ghi chú',
            'employee_id' => 'Nhân viên', 'event_schedule_id' => 'Lịch trình', 'department_id' => 'Phòng ban',
            'event_location_id' => 'Địa điểm', 'role_name' => 'Vai trò', 'status' => 'Trạng thái',
            'priority' => 'Mức ưu tiên', 'starts_at' => 'Bắt đầu', 'ends_at' => 'Kết thúc', 'due_at' => 'Hạn hoàn thành',
        ];
        $fields = [];
        foreach ($labels as $key => $label) {
            if (! array_key_exists($key, $before) && ! array_key_exists($key, $after)) {
                continue;
            }
            if ($key === 'employee_id' && ! $viewer->hasPermissionScope('employees.view', 'ALL')) {
                continue;
            }
            if ($key === 'department_id' && ! $viewer->hasPermissionScope('departments.view', 'ALL')) {
                continue;
            }
            if ($key === 'event_location_id' && ! $viewer->hasPermissionScope('venues.view', 'ALL')) {
                continue;
            }
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if ($old == $new) {
                continue;
            }
            $fields[] = ['label' => $label, 'before' => $this->value($key, $old, $viewer, $eventId), 'after' => $this->value($key, $new, $viewer, $eventId)];
        }

        return [
            'id' => $log->id, 'action' => $log->action, 'created_at' => $log->created_at,
            'actor' => $viewer->hasPermissionScope('users.view', 'ALL') ? $log->user?->name : null,
            'context' => ! empty($changes['event_schedule_id']) ? $this->value('event_schedule_id', $changes['event_schedule_id'], $viewer, $eventId) : null,
            'fields' => $fields, 'reason' => $changes['reason'] ?? null,
        ];
    }

    private function value(string $key, mixed $value, User $viewer, int $eventId): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $name = match ($key) {
            'employee_id' => app(EmployeeVisibility::class)->query($viewer)->withTrashed()->whereKey($value)->value('name'),
            'department_id' => Department::withTrashed()->whereKey($value)->value('name'),
            'event_schedule_id' => EventSchedule::where('event_id', $eventId)->whereKey($value)->value('name'),
            'event_location_id' => EventLocation::where('event_id', $eventId)->whereKey($value)->with(['venue' => fn ($query) => $query->withTrashed()])->first()?->venue?->name,
            default => null,
        };
        if (str_ends_with($key, '_id')) {
            return $name ?? 'Không còn khả dụng';
        }
        if (in_array($key, ['starts_at', 'ends_at', 'due_at'], true)) {
            return Carbon::parse($value)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
        }

        if (! in_array($key, ['status', 'priority'], true)) {
            return (string) $value;
        }

        return match ((string) $value) {
            'ACTIVE' => 'Đang hoạt động', 'CANCELLED' => 'Đã hủy', 'TODO' => 'Chưa thực hiện',
            'IN_PROGRESS' => 'Đang thực hiện', 'BLOCKED' => 'Gặp trở ngại', 'COMPLETED' => 'Hoàn thành',
            'LOW' => 'Thấp', 'NORMAL' => 'Bình thường', 'HIGH' => 'Cao', 'URGENT' => 'Khẩn cấp',
            default => (string) $value,
        };
    }
}
