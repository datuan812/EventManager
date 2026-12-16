<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import TaskForm from '@/features/work/TaskForm.vue';
import BlockedReasonDialog from '@/features/work/BlockedReasonDialog.vue';
import WorkActivity from '@/features/work/WorkActivity.vue';
import EventPicker from '@/features/work/EventPicker.vue';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { formatTime, request } from '@/features/events/api';
import { index as allTasks } from '@/routes/management/tasks';
import {
    index as myTasks,
    status as myStatus,
} from '@/routes/management/my-tasks';
import {
    status as taskStatus,
    activity as taskActivity,
} from '@/routes/management/events/tasks';
import { index as eventSchedules } from '@/routes/management/events/schedules';
import { attendance } from '@/routes/workspace';
type Task = {
    id: number;
    event_id: number;
    employee_id?: number | null;
    name: string;
    code: string | null;
    event_schedule_id: number | null;
    starts_at: string | null;
    description: string | null;
    notes: string | null;
    priority: string;
    status: string | null;
    due_at: string | null;
    event?: { name: string };
    employee?: { id: number; name: string } | null;
    abilities?: {
        update: boolean;
        status: boolean;
        cancel: boolean;
        activity: boolean;
    };
};
const props = defineProps<{ personal: boolean }>();
const auth = usePage().props.auth;
const has = (key: string) =>
    auth.permissions?.[key]?.some((s) =>
        ['ALL', 'SELF', 'MANAGED', 'ASSIGNED'].includes(s),
    ) ?? false;
const statuses: Record<string, string> = {
    TODO: 'Chưa thực hiện',
    IN_PROGRESS: 'Đang thực hiện',
    BLOCKED: 'Gặp trở ngại',
    COMPLETED: 'Hoàn thành',
    CANCELLED: 'Đã hủy',
};
const priorities: Record<string, string> = {
    LOW: 'Thấp',
    NORMAL: 'Bình thường',
    HIGH: 'Cao',
    URGENT: 'Khẩn cấp',
};
const items = ref<Task[]>([]);
const page = ref(1);
const last = ref(1);
const total = ref(0);
const loading = ref(true);
const saving = ref(false);
const blockedTask = ref<Task | null>(null);
const open = ref(false);
const selected = ref<Task | null>(null);
const detail = ref<Task | null>(null);
function showDetail(task: Task) {
    detail.value = task;
}
const board = ref(false);
const error = ref('');
const search = ref('');
const filterStatus = ref('');
const filterPriority = ref('');
const overdue = ref(false);
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController;
const filterEvent = ref<number | null>(null);
const filterEmployee = ref<number | null>(null);
const filterDepartment = ref<number | null>(null);
const filterSchedule = ref<number | null>(null);
const scheduleOptions = ref<{ id: number; name: string }[]>([]);
watch(filterEvent, async (id) => {
    filterSchedule.value = null;
    scheduleOptions.value = [];
    if (id) {
        try {
            scheduleOptions.value = await request<typeof scheduleOptions.value>(
                eventSchedules.url(id),
            );
        } catch {
            error.value = 'Không thể tải lịch trình.';
        }
    }
});
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            data: Task[];
            last_page: number;
            total: number;
        }>(
            (props.personal ? myTasks : allTasks).url({
                query: {
                    page: page.value,
                    search: search.value || undefined,
                    status: filterStatus.value || undefined,
                    priority: filterPriority.value || undefined,
                    overdue: overdue.value ? 1 : undefined,
                    ...(!props.personal
                        ? {
                              event_id: filterEvent.value ?? undefined,
                              event_schedule_id:
                                  filterSchedule.value ?? undefined,
                              employee_id: filterEmployee.value ?? undefined,
                              department_id:
                                  filterDepartment.value ?? undefined,
                          }
                        : {}),
                },
            }),
            'GET',
            undefined,
            current.signal,
        );
        items.value = result.data;
        last.value = result.last_page;
        total.value = result.total;
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải công việc.';
    } finally {
        if (!current.signal.aborted) loading.value = false;
    }
}
async function change(item: Task, element: HTMLSelectElement) {
    const value = element.value;
    element.value = item.status || 'TODO';
    if (saving.value || value === item.status) return;
    if (value === 'CANCELLED' && !window.confirm('Hủy công việc?')) return;
    if (value === 'BLOCKED') { blockedTask.value = item; return; }
    await updateStatus(item, value, '');
}
async function updateStatus(item: Task, value: string, notes: string) {
    saving.value = true;
    error.value = '';
    try {
        await request(
            props.personal
                ? myStatus.url(item.id)
                : taskStatus.url([item.event_id, item.id]),
            'PATCH',
            { status: value, notes },
        );
        blockedTask.value = null;
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể cập nhật.';
    } finally {
        saving.value = false;
    }
}
function turn(n: number) {
    page.value = n;
    void load();
}
onMounted(load);
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch([filterStatus, filterPriority, overdue], () => {
    page.value = 1;
    void load();
});
watch([filterEvent, filterSchedule, filterEmployee, filterDepartment], () => {
    page.value = 1;
    void load();
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8">
        <Head :title="personal ? 'Công việc của tôi' : 'Quản lý công việc'" />
        <p class="text-xs font-semibold text-primary uppercase">
            {{ personal ? 'Công việc cá nhân' : 'Quản lý sự kiện' }}
        </p>
        <div class="mt-3 flex flex-wrap justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold">
                    {{ personal ? 'Công việc của tôi' : 'Quản lý công việc' }}
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Theo dõi tiến độ công việc.
                </p>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" @click="board = !board">{{
                    board ? 'Danh sách' : 'Kanban'
                }}</Button
                ><Button
                    v-if="!personal && has('event-tasks.create')"
                    @click="
                        selected = null;
                        open = true;
                    "
                    >Tạo công việc</Button
                >
            </div>
        </div>
        <p v-if="error" role="alert" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
            <Input
                v-model="search"
                aria-label="Tìm công việc"
                placeholder="Tìm tên hoặc mã công việc"
            /><select
                v-model="filterStatus"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả trạng thái</option>
                <option
                    v-for="(label, key) in statuses"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option></select
            ><select
                v-model="filterPriority"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả ưu tiên</option>
                <option
                    v-for="(label, key) in priorities"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option></select
            ><label class="flex items-center gap-2 text-sm"
                ><input v-model="overdue" type="checkbox" />Quá hạn</label
            >
        </div>
        <details v-if="!personal" class="mt-3">
            <summary class="cursor-pointer text-sm text-primary">
                Lọc sự kiện, lịch trình, nhân viên và phòng ban
            </summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <div class="text-sm">
                    Sự kiện<EventPicker v-model="filterEvent" />
                </div>
                <label class="text-sm"
                    >Lịch trình<select
                        v-model="filterSchedule"
                        :disabled="!filterEvent"
                        class="block w-full rounded-md border border-border bg-input p-2"
                    >
                        <option :value="null">Tất cả lịch trình</option>
                        <option
                            v-for="schedule in scheduleOptions"
                            :key="schedule.id"
                            :value="schedule.id"
                        >
                            {{ schedule.name }}
                        </option>
                    </select></label
                >
                <div
                    v-if="auth.permissions?.['employees.view']?.includes('ALL')"
                    class="text-sm"
                >
                    Nhân viên<EntityPicker
                        v-model="filterEmployee"
                        kind="employees"
                    />
                </div>
                <div
                    v-if="
                        auth.permissions?.['departments.view']?.includes('ALL')
                    "
                    class="text-sm"
                >
                    Phòng ban<EntityPicker
                        v-model="filterDepartment"
                        kind="departments"
                    />
                </div>
            </div>
        </details>
        <p v-if="board" class="mt-3 text-sm text-muted-foreground">
            Bảng hiển thị công việc của trang hiện tại.
        </p>
        <div
            v-if="loading"
            class="mt-8 h-24 animate-pulse rounded-xl bg-muted"
        />
        <p
            v-else-if="!items.length"
            class="mt-8 rounded-xl border border-border bg-card p-12 text-center text-muted-foreground"
        >
            Chưa có công việc.
        </p>
        <div
            v-else
            class="mt-8 grid gap-3"
            :class="board ? 'sm:grid-cols-2 lg:grid-cols-5' : 'grid-cols-1'"
        >
            <section
                v-for="column in board ? Object.keys(statuses) : ['all']"
                :key="column"
                class="space-y-3 rounded-xl border border-border bg-card p-4"
            >
                <h2 v-if="board" class="font-semibold">
                    {{ statuses[column] }}
                </h2>
                <article
                    v-for="task in items.filter(
                        (v) => column === 'all' || v.status === column,
                    )"
                    :key="task.id"
                    class="space-y-2 rounded-lg border border-border p-4"
                >
                    <h3 class="font-semibold">
                        <button
                            class="text-primary hover:underline"
                            @click="showDetail(task)"
                        >
                            {{ task.name }}
                        </button>
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        {{ task.event?.name || '' }}
                        {{ task.employee?.name || '' }}
                    </p>
                    <button
                        v-if="!personal && task.abilities?.update"
                        class="text-sm text-primary hover:underline"
                        @click="
                            selected = task;
                            open = true;
                        "
                    >
                        Chỉnh sửa
                    </button>
                    <p class="text-sm">
                        {{ priorities[task.priority] || task.priority }} ·
                        {{
                            task.due_at
                                ? formatTime(task.due_at)
                                : 'Chưa có hạn'
                        }}
                        <strong
                            v-if="
                                task.due_at &&
                                new Date(task.due_at).getTime() < Date.now() &&
                                !['COMPLETED', 'CANCELLED'].includes(
                                    task.status || '',
                                )
                            "
                            >· Quá hạn</strong
                        >
                    </p>
                    <label class="text-sm"
                        >Trạng thái
                        <select
                            :value="task.status || 'TODO'"
                            :disabled="
                                saving ||
                                (personal && task.status === 'CANCELLED') ||
                                !(personal
                                    ? has('my-tasks.status')
                                    : task.abilities?.status ||
                                      task.abilities?.cancel)
                            "
                            class="rounded-md border border-border bg-input p-2"
                            @change="
                                change(task, $event.target as HTMLSelectElement)
                            "
                        >
                            <option
                                v-for="(label, key) in statuses"
                                v-show="
                                    key === (task.status || 'TODO') ||
                                    (key === 'CANCELLED'
                                        ? !personal && task.abilities?.cancel
                                        : personal
                                          ? has('my-tasks.status')
                                          : task.abilities?.status)
                                "
                                :key="key"
                                :value="key"
                            >
                                {{ label }}
                            </option>
                        </select></label
                    >
                </article>
            </section>
        </div>
        <div class="mt-4 flex justify-between text-sm">
            <span>{{ total }} công việc</span
            ><span class="flex gap-3"
                ><button :disabled="page <= 1" @click="turn(page - 1)">
                    Trước</button
                >{{ page }} / {{ last
                }}<button :disabled="page >= last" @click="turn(page + 1)">
                    Sau
                </button></span
            >
        </div>
        <Dialog v-model:open="open"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>{{
                        selected ? 'Chỉnh sửa công việc' : 'Tạo công việc'
                    }}</DialogTitle></DialogHeader
                ><TaskForm
                    :task="selected || undefined"
                    :can-assign="
                        has('event-tasks.assign') &&
                        auth.permissions?.['employees.view']?.includes('ALL')
                    "
                    @saved="
                        open = false;
                        selected = null;
                        load();
                    " /></DialogContent
        ></Dialog>
        <Dialog :open="!!detail" @update:open="!$event && (detail = null)"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>{{ detail?.name }}</DialogTitle></DialogHeader
                >
                <div v-if="detail" class="space-y-2 text-sm">
                    <p>Mã: {{ detail.code || '—' }}</p>
                    <p>Trạng thái: {{ statuses[detail.status || 'TODO'] }}</p>
                    <p>Mô tả: {{ detail.description || '—' }}</p>
                    <p>Ghi chú: {{ detail.notes || '—' }}</p>
                    <p>
                        Hạn hoàn thành:
                        {{ detail.due_at ? formatTime(detail.due_at) : '—' }}
                    </p>
                    <Link
                        v-if="personal && has('attendance.view-own')"
                        :href="
                            attendance.url({
                                query: {
                                    event_id: detail.event_id,
                                    task_id: detail.id,
                                    schedule_id:
                                        detail.event_schedule_id || undefined,
                                },
                            })
                        "
                        class="text-primary"
                        >Chấm công cho công việc</Link
                    >
                    <WorkActivity
                        v-if="!personal && detail.abilities?.activity"
                        :url="taskActivity.url([detail.event_id, detail.id])"
                    /></div></DialogContent
        ></Dialog>
        <BlockedReasonDialog :open="!!blockedTask" :saving="saving" :error="error" @update:open="!$event && (blockedTask = null)" @confirm="blockedTask && updateStatus(blockedTask, 'BLOCKED', $event)" />
    </div>
</template>
