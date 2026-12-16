<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AccountPanel from '@/features/employees/AccountPanel.vue';
import EmployeeWorkPanel from '@/features/work/EmployeeWorkPanel.vue';
import AttendancePanel from '@/features/attendance/AttendancePanel.vue';
import EmployeeTimesheetPanel from '@/features/payroll/EmployeeTimesheetPanel.vue';
import { csrfToken, writeEmployee } from '@/features/employees/api';
import { activity, show, status } from '@/routes/management/employees';
import { upload } from '@/routes/management/employees/avatar';
import { employees } from '@/routes/workspace';
import { edit } from '@/routes/workspace/employees';

type Employee = {
    id: number;
    code: string | null;
    name: string;
    email: string | null;
    phone: string | null;
    gender: string | null;
    date_of_birth: string | null;
    address: string | null;
    notes: string | null;
    status: string | null;
    employee_type: string | null;
    started_at: string | null;
    ended_at: string | null;
    avatar_url: string | null;
    department?: { name: string } | null;
    position?: { name: string } | null;
    user?: {
        id: number;
        username: string | null;
        email: string;
        status: string;
        roles?: { id: number; name: string }[];
    } | null;
};
type Activity = {
    id: number;
    action: string;
    created_at: string;
    user?: { name: string } | null;
    changes: { fields?: string[]; from?: string; to?: string } | null;
};
const props = defineProps<{ employeeId: number }>();
const auth = usePage().props.auth;
const employee = ref<Employee | null>(null);
const loading = ref(true);
const error = ref('');
const tab = ref<
    | 'overview'
    | 'work'
    | 'account'
    | 'activity'
    | 'assignments'
    | 'tasks'
    | 'attendance'
    | 'payroll'
>('overview');
const logs = ref<Activity[]>([]);
const logPage = ref(1);
const logLastPage = ref(1);
const logLoading = ref(false);
const statusOpen = ref(false);
const nextStatus = ref('ACTIVE');
const saving = ref(false);
const avatarVersion = ref(Date.now());
const can = (permission: string) =>
    auth.permissions?.[permission]?.includes('ALL') ?? false;
const canLink = computed(() => can('employees.link-user') && can('users.view'));
const tabs = computed<
    {
        id:
            | 'overview'
            | 'work'
            | 'account'
            | 'activity'
            | 'assignments'
            | 'tasks'
            | 'attendance'
            | 'payroll';
        label: string;
    }[]
>(() => [
    { id: 'overview', label: 'Tổng quan' },
    { id: 'work', label: 'Thông tin công việc' },
    { id: 'account', label: 'Tài khoản' },
    ...(can('employees.view-activity')
        ? [{ id: 'activity' as const, label: 'Hoạt động' }]
        : []),
    ...(auth.permissions?.['employees.view']?.some((scope) =>
        ['ALL', 'SELF', 'MANAGED'].includes(scope),
    ) &&
    auth.permissions?.['event-assignments.view']?.some((scope) =>
        ['ALL', 'SELF', 'MANAGED', 'ASSIGNED'].includes(scope),
    )
        ? [{ id: 'assignments' as const, label: 'Sự kiện' }]
        : []),
    ...(auth.permissions?.['employees.view']?.some((scope) =>
        ['ALL', 'SELF', 'MANAGED'].includes(scope),
    ) &&
    auth.permissions?.['event-tasks.view']?.some((scope) =>
        ['ALL', 'SELF', 'MANAGED', 'ASSIGNED'].includes(scope),
    )
        ? [{ id: 'tasks' as const, label: 'Công việc' }]
        : []),
    ...(auth.permissions?.['attendance.view']?.some((scope) =>
        ['ALL', 'MANAGED', 'SELF'].includes(scope),
    )
        ? [{ id: 'attendance' as const, label: 'Chấm công' }]
        : []),
    ...(auth.permissions?.['timesheets.view-detail']?.includes('ALL')
        ? [{ id: 'payroll' as const, label: 'Bảng công & thu nhập' }]
        : []),
]);
const labels: Record<string, string> = {
    ACTIVE: 'Đang làm việc',
    ON_LEAVE: 'Tạm nghỉ',
    LEFT: 'Đã nghỉ việc',
    FULL_TIME: 'Chính thức',
    SEASONAL: 'Thời vụ',
    CONTRACTOR: 'Cộng tác viên',
    MALE: 'Nam',
    FEMALE: 'Nữ',
    OTHER: 'Khác',
};
const actions: Record<string, string> = {
    'employee.created': 'Tạo hồ sơ',
    'employee.updated': 'Cập nhật hồ sơ',
    'employee.status_changed': 'Thay đổi trạng thái',
    'employee.user_linked': 'Thay đổi liên kết tài khoản',
    'employee.avatar_updated': 'Cập nhật ảnh đại diện',
};
const fieldNames: Record<string, string> = {
    code: 'Mã nhân viên',
    name: 'Họ tên',
    department_id: 'Phòng ban',
    position_id: 'Chức vụ',
    manager_id: 'Quản lý trực tiếp',
    status: 'Trạng thái',
    employee_type: 'Loại nhân viên',
    user_id: 'Tài khoản',
    avatar_path: 'Ảnh đại diện',
    email: 'Email',
    phone: 'Điện thoại',
    address: 'Địa chỉ',
    notes: 'Ghi chú',
    date_of_birth: 'Ngày sinh',
    started_at: 'Ngày bắt đầu',
    ended_at: 'Ngày nghỉ việc',
    gender: 'Giới tính',
};
function displayDate(value: string | null | undefined) {
    return value ? value.slice(0, 10).split('-').reverse().join('/') : '—';
}
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(show.url(props.employeeId), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải hồ sơ nhân viên.');
        employee.value = (await response.json()) as Employee;
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải hồ sơ.';
    } finally {
        loading.value = false;
    }
}
async function loadActivity() {
    if (!can('employees.view-activity')) return;
    logLoading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            activity.url(props.employeeId, { query: { page: logPage.value } }),
            { headers: { Accept: 'application/json' } },
        );
        if (!response.ok) throw new Error('Không thể tải lịch sử.');
        const result = (await response.json()) as {
            data: Activity[];
            last_page: number;
        };
        logs.value = result.data;
        logLastPage.value = result.last_page;
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải lịch sử.';
    } finally {
        logLoading.value = false;
    }
}
watch(tab, (value) => {
    if (value === 'activity') void loadActivity();
});
function changeLogPage(next: number) {
    logPage.value = next;
    void loadActivity();
}
function openStatus() {
    nextStatus.value = employee.value?.status ?? 'ACTIVE';
    error.value = '';
    statusOpen.value = true;
}
async function saveStatus() {
    saving.value = true;
    error.value = '';
    try {
        await writeEmployee(status.url(props.employeeId), 'PATCH', {
            status: nextStatus.value,
        });
        statusOpen.value = false;
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể đổi trạng thái.';
    } finally {
        saving.value = false;
    }
}
async function changeAvatar(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    saving.value = true;
    error.value = '';
    try {
        const data = new FormData();
        data.append('avatar', file);
        const response = await fetch(upload.url(props.employeeId), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: data,
        });
        if (!response.ok) {
            const result = (await response.json()) as { message?: string };
            throw new Error(result.message ?? 'Không thể cập nhật ảnh.');
        }
        avatarVersion.value = Date.now();
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể cập nhật ảnh.';
    } finally {
        saving.value = false;
        input.value = '';
    }
}
onMounted(load);
</script>

<template>
    <div class="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8 lg:px-10">
        <Head :title="employee?.name || 'Hồ sơ nhân viên'" />
        <Link
            :href="employees()"
            class="text-sm font-semibold text-primary hover:underline"
            >← Danh sách nhân viên</Link
        >
        <p
            v-if="error && !statusOpen"
            role="alert"
            class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div
            v-if="loading"
            class="mt-8 h-48 animate-pulse rounded-2xl bg-muted"
            aria-label="Đang tải"
        />
        <template v-else-if="employee">
            <section
                class="mt-6 flex flex-wrap items-center gap-5 rounded-2xl border border-border bg-card p-6"
            >
                <div
                    class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-secondary text-2xl font-bold text-primary"
                >
                    <img
                        v-if="employee.avatar_url"
                        :src="employee.avatar_url + '?v=' + avatarVersion"
                        alt=""
                        class="size-full object-cover"
                    /><span v-else>{{
                        employee.name.slice(0, 1).toLocaleUpperCase()
                    }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p
                        class="text-xs font-semibold tracking-wide text-primary uppercase"
                    >
                        Hồ sơ nhân viên
                    </p>
                    <h1 class="mt-1 text-2xl font-bold">{{ employee.name }}</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ employee.code || '—' }} ·
                        {{ employee.position?.name || 'Chưa có chức vụ' }} ·
                        {{ employee.department?.name || 'Chưa có phòng ban' }}
                    </p>
                    <p class="mt-2 text-sm">
                        {{
                            labels[employee.employee_type || ''] ||
                            employee.employee_type ||
                            '—'
                        }}
                        ·
                        {{
                            labels[employee.status || ''] ||
                            employee.status ||
                            '—'
                        }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="can('employees.update')"
                        :href="edit(employee.id)"
                        class="rounded-lg border border-[var(--border-strong)] bg-card px-4 py-2 text-sm font-semibold hover:bg-accent"
                        >Chỉnh sửa</Link
                    ><Button
                        v-if="can('employees.status')"
                        variant="outline"
                        class="border-[var(--border-strong)] bg-card text-foreground hover:bg-accent"
                        @click="openStatus"
                        >Đổi trạng thái</Button
                    ><label
                        v-if="can('employees.update')"
                        class="cursor-pointer rounded-lg border border-[var(--border-strong)] bg-card px-4 py-2 text-sm font-semibold hover:bg-accent"
                        >Đổi ảnh<input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            :disabled="saving"
                            @change="changeAvatar"
                    /></label>
                </div>
            </section>
            <section class="mt-6 rounded-2xl border border-border bg-card">
                <div
                    class="flex gap-1 overflow-x-auto border-b border-border px-4 pt-2"
                    role="tablist"
                    aria-label="Hồ sơ nhân viên"
                >
                    <button
                        v-for="item in tabs"
                        :key="item.id"
                        role="tab"
                        :aria-selected="tab === item.id"
                        :class="
                            tab === item.id
                                ? 'border-primary text-primary'
                                : 'border-transparent text-muted-foreground'
                        "
                        class="shrink-0 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition-colors hover:text-foreground"
                        @click="tab = item.id"
                    >
                        {{ item.label }}
                    </button>
                </div>
                <div
                    v-if="tab === 'overview'"
                    class="grid gap-4 p-6 text-sm sm:grid-cols-2"
                >
                    <p><strong>Email:</strong> {{ employee.email || '—' }}</p>
                    <p>
                        <strong>Điện thoại:</strong> {{ employee.phone || '—' }}
                    </p>
                    <p>
                        <strong>Giới tính:</strong>
                        {{
                            labels[employee.gender || ''] ||
                            employee.gender ||
                            '—'
                        }}
                    </p>
                    <p>
                        <strong>Ngày sinh:</strong>
                        {{ displayDate(employee.date_of_birth) }}
                    </p>
                    <p>
                        <strong>Địa chỉ:</strong> {{ employee.address || '—' }}
                    </p>
                    <p><strong>Ghi chú:</strong> {{ employee.notes || '—' }}</p>
                </div>
                <div
                    v-else-if="tab === 'work'"
                    class="grid gap-4 p-6 text-sm sm:grid-cols-2"
                >
                    <p>
                        <strong>Phòng ban:</strong>
                        {{ employee.department?.name || '—' }}
                    </p>
                    <p>
                        <strong>Chức vụ:</strong>
                        {{ employee.position?.name || '—' }}
                    </p>
                    <p>
                        <strong>Ngày bắt đầu:</strong>
                        {{ displayDate(employee.started_at) }}
                    </p>
                    <p>
                        <strong>Ngày nghỉ việc:</strong>
                        {{ displayDate(employee.ended_at) }}
                    </p>
                    <p>
                        <strong>Loại nhân viên:</strong>
                        {{
                            labels[employee.employee_type || ''] ||
                            employee.employee_type ||
                            '—'
                        }}
                    </p>
                    <p>
                        <strong>Trạng thái:</strong>
                        {{
                            labels[employee.status || ''] ||
                            employee.status ||
                            '—'
                        }}
                    </p>
                </div>
                <EmployeeWorkPanel
                    v-else-if="tab === 'assignments' || tab === 'tasks'"
                    :key="tab"
                    :employee-id="employee.id"
                    :kind="tab"
                />
                <AttendancePanel
                    v-else-if="tab === 'attendance'"
                    :employee-id="employee.id"
                />
                <EmployeeTimesheetPanel
                    v-else-if="tab === 'payroll'"
                    :employee-id="employee.id"
                />
                <div v-else-if="tab === 'account'" class="p-6">
                    <AccountPanel
                        :employee-id="employee.id"
                        :account="employee.user"
                        :can-link="canLink"
                        :can-create="can('users.create')"
                        :can-assign-roles="
                            can('users.assign-roles') && can('roles.view')
                        "
                        @changed="load"
                    />
                </div>
                <div v-else class="space-y-3 p-6">
                    <p
                        v-if="logLoading"
                        class="animate-pulse text-sm text-muted-foreground"
                    >
                        Đang tải…
                    </p>
                    <p
                        v-else-if="!logs.length"
                        class="text-sm text-muted-foreground"
                    >
                        Chưa có hoạt động được ghi nhận.
                    </p>
                    <div
                        v-for="log in logs"
                        v-else
                        :key="log.id"
                        class="rounded-xl border border-border p-4 text-sm"
                    >
                        <p class="font-semibold">
                            {{ actions[log.action] || 'Thay đổi hồ sơ' }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{
                                log.user?.name ||
                                'Không có quyền xem người thực hiện'
                            }}
                            ·
                            {{
                                new Date(log.created_at).toLocaleString('vi-VN')
                            }}
                        </p>
                        <p
                            v-if="log.changes?.fields?.length"
                            class="mt-2 text-xs text-muted-foreground"
                        >
                            Trường thay đổi:
                            {{
                                log.changes.fields
                                    .map((field) => fieldNames[field] || field)
                                    .join(', ')
                            }}
                        </p>
                        <p
                            v-if="log.action === 'employee.status_changed'"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{ labels[log.changes?.from || ''] || '—' }} →
                            {{ labels[log.changes?.to || ''] || '—' }}
                        </p>
                    </div>
                    <div v-if="logLastPage > 1" class="flex gap-3 text-sm">
                        <button
                            :disabled="logPage <= 1"
                            @click="changeLogPage(logPage - 1)"
                        >
                            Trước</button
                        ><span>{{ logPage }} / {{ logLastPage }}</span
                        ><button
                            :disabled="logPage >= logLastPage"
                            @click="changeLogPage(logPage + 1)"
                        >
                            Sau
                        </button>
                    </div>
                </div>
            </section>
        </template>
        <Dialog
            :open="statusOpen"
            @update:open="!saving && (statusOpen = $event)"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>Thay đổi trạng thái làm việc</DialogTitle
                    ><DialogDescription
                        >Thay đổi này không tự động thay đổi tài khoản đăng
                        nhập.</DialogDescription
                    ></DialogHeader
                >
                <form class="space-y-4" @submit.prevent="saveStatus">
                    <select
                        v-model="nextStatus"
                        aria-label="Trạng thái làm việc"
                        class="h-9 w-full rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                    >
                        <option value="ACTIVE">Đang làm việc</option>
                        <option value="ON_LEAVE">Tạm nghỉ</option>
                        <option value="LEFT">Đã nghỉ việc</option>
                    </select>
                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ error }}
                    </p>
                    <DialogFooter
                        ><Button :disabled="saving">{{
                            saving ? 'Đang lưu…' : 'Xác nhận'
                        }}</Button></DialogFooter
                    >
                </form></DialogContent
            ></Dialog
        >
    </div>
</template>
