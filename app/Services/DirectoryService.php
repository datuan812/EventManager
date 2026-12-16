<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DirectoryService
{
    public function save(Department|Position $model, array $data, User $actor): Department|Position
    {
        return DB::transaction(function () use ($model, $data, $actor): Department|Position {
            if ($model->exists) {
                $model = $model->newQuery()->whereKey($model->getKey())->lockForUpdate()->firstOrFail();
            }
            if ($model instanceof Department && ! empty($data['head_employee_id'])) {
                $head = Employee::query()->whereKey($data['head_employee_id'])->lockForUpdate()->first();
                if (! $head || ! $model->exists || $head->department_id !== $model->id || $head->status !== 'ACTIVE') {
                    throw ValidationException::withMessages(['head_employee_id' => 'Trưởng phòng phải thuộc phòng ban này.']);
                }
            }
            $created = ! $model->exists;
            if ($created) {
                $prefix = $model instanceof Department ? 'PB' : 'CV';
                do {
                    $code = $prefix.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                } while ($model->newQuery()->withTrashed()->where('code', $code)->exists());
                $model->code = $code;
            }
            $model->fill($data)->save();
            $this->audit($actor, $model, $created ? 'created' : 'updated', array_keys($data));

            return $model;
        });
    }

    public function changeStatus(Department|Position $model, string $status, User $actor): void
    {
        DB::transaction(function () use ($model, $status, $actor): void {
            $model = $model->newQuery()->whereKey($model->getKey())->lockForUpdate()->firstOrFail();
            $model->update(['status' => $status]);
            $this->audit($actor, $model, 'status_changed', ['status']);
        });
    }

    /** @param list<string> $fields */
    private function audit(User $actor, Department|Position $model, string $action, array $fields): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => ($model instanceof Department ? 'department.' : 'position.').$action,
            'subject_type' => $model::class,
            'subject_id' => $model->id,
            'changes' => ['fields' => $fields],
            'ip_address' => request()->ip(),
        ]);
    }
}
