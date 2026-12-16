<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatTime, request } from '@/features/events/api';
import AssignmentForm from './AssignmentForm.vue';
import TaskForm from './TaskForm.vue';
import BlockedReasonDialog from './BlockedReasonDialog.vue';
import AssignmentEditor from './AssignmentEditor.vue';
import { index as assignments } from '@/routes/management/assignments';
import { index as tasks } from '@/routes/management/tasks';
import { cancel as cancelAssignment } from '@/routes/management/events/assignments';
import { cancel as cancelSchedule } from '@/routes/management/events/assignments/schedules';
import { status as taskStatus } from '@/routes/management/events/tasks';
const props = defineProps<{ eventId: number; kind: 'assignments' | 'tasks' }>();
const auth = usePage().props.auth;
const has = (key: string) =>
    auth.permissions?.[key]?.some((s) =>
        ['ALL', 'SELF', 'MANAGED', 'ASSIGNED'].includes(s),
    ) ?? false;
type Row = {
    id: number;
    name?: string;
    status: string;
    role_name?: string;
    starts_at?: string;
    due_at?: string;
    ends_at?: string | null;
    notes?: string | null;
    has_event_assignment?: boolean;
    event_location_id?: number | null;
    schedules?: {
        id: number;
        status: string;
        starts_at: string;
        ends_at: string;
        role_name: string | null;
        notes: string | null;
        schedule: { name: string };
    }[];
    employee?: { name: string } | null;
    employee_id?: number | null;
    department_id?: number | null;
    department?: { name: string } | null;
    position?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    code?: string | null;
    event_schedule_id?: number | null;
    priority?: string;
    description?: string | null;
    abilities?: {
        update: boolean;
        status?: boolean;
        cancel: boolean;
        activity?: boolean;
    };
};
const rows = ref<Row[]>([]);
const page = ref(1);
const last = ref(1);
const total = ref(0);
const loading = ref(true);
const open = ref(false);
const error = ref('');
const search = ref('');
const statusFilter = ref('');
const priorityFilter = ref('');
const board = ref(false);
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController;
const statuses: Record<string, string> = {
    TODO: 'Chưa thực hiện',
    IN_PROGRESS: 'Đang thực hiện',
    BLOCKED: 'Gặp trở ngại',
    COMPLETED: 'Hoàn thành',
    CANCELLED: 'Đã hủy',
};
const displayStatus = (value: string) =>
    ({ ACTIVE: 'Đang phân công', ...statuses })[value] || value;
const priorityLabels: Record<string, string> = {
    LOW: 'Thấp',
    NORMAL: 'Bình thường',
    HIGH: 'Cao',
    URGENT: 'Khẩn cấp',
};
const saving = ref(false);
const blockedTask = ref<Row | null>(null);
const editRow = ref<Row | null>(null);
const editTarget = ref<{
    id: number;
    starts_at: string | null;
    ends_at: string | null;
    role_name: string | null;
    notes?: string | null;
    event_location_id?: number | null;
} | null>(null);
const editSchedule = ref(false);
const editTask = ref<{
    id: number;
    event_id: number;
    name: string;
    code: string | null;
    event_schedule_id: number | null;
    priority: string;
    starts_at: string | null;
    due_at: string | null;
    description: string | null;
    notes: string | null;
    employee_id?: number | null;
    department_id?: number | null;
} | null>(null);
function beginTaskEdit(row: Row) {
    editTask.value = {
        id: row.id,
        event_id: props.eventId,
        name: row.name || '',
        code: row.code ?? null,
        event_schedule_id: row.event_schedule_id ?? null,
        priority: row.priority || 'NORMAL',
        starts_at: row.starts_at || null,
        due_at: row.due_at || null,
        description: row.description ?? null,
        notes: row.notes ?? null,
        employee_id: row.employee_id,
        department_id: row.department_id,
    };
}
async function cancelItem(row: Row, childId?: number) {
    if (saving.value || !window.confirm('Hủy phân công?')) return;
    saving.value = true;
    try {
        await request(
            childId
                ? cancelSchedule.url([props.eventId, row.id, childId])
                : cancelAssignment.url([props.eventId, row.id]),
            'PATCH',
            {},
        );
        toast.success('Đã hủy phân công.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể hủy.';
    } finally {
        saving.value = false;
    }
}
async function changeStatus(row: Row, element: HTMLSelectElement) {
    const value = element.value;
    element.value = row.status || 'TODO';
    if (saving.value || value === row.status) return;
    if (value === 'BLOCKED') { blockedTask.value = row; return; }
    if (value === 'CANCELLED' && !window.confirm('Hủy công việc?')) return;
    await updateTaskStatus(row, value, '');
}
async function updateTaskStatus(row: Row, value: string, notes: string) {
    saving.value = true;
    error.value = '';
    try {
        await request(taskStatus.url([props.eventId, row.id]), 'PATCH', {
            status: value,
            notes,
        });
        blockedTask.value = null;
        toast.success('Đã cập nhật trạng thái công việc.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể cập nhật.';
    } finally {
        saving.value = false;
    }
}
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            data: Row[];
            total: number;
            last_page: number;
        }>(
            (props.kind === 'assignments' ? assignments : tasks).url({
                query: {
                    event_id: props.eventId,
                    page: page.value,
                    search: search.value || undefined,
                    status: statusFilter.value || undefined,
                    ...(props.kind === 'tasks'
                        ? { priority: priorityFilter.value || undefined }
                        : {}),
                },
            }),
            'GET',
            undefined,
            current.signal,
        );
        rows.value = result.data;
        total.value = result.total;
        last.value = result.last_page;
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải dữ liệu.';
    } finally {
        if (!current.signal.aborted) loading.value = false;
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
watch([statusFilter, priorityFilter], () => {
    page.value = 1;
    void load();
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
<template>
    <div class="space-y-4">
        <div class="flex flex-wrap justify-between gap-2">
            <h2 class="font-semibold">
                {{
                    kind === 'assignments'
                        ? 'Nhân sự được phân công'
                        : 'Công việc'
                }}
            </h2>
            <Button
                v-if="
                    kind === 'assignments'
                        ? has('event-assignments.create') &&
                          auth.permissions?.['employees.view']?.includes('ALL')
                        : has('event-tasks.create')
                "
                @click="open = true"
                >{{
                    kind === 'assignments'
                        ? 'Phân công nhân sự'
                        : 'Tạo công việc'
                }}</Button
            >
        </div>
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="search"
                :placeholder="
                    kind === 'tasks' ? 'Tìm công việc' : 'Tìm nhân viên'
                "
            /><select
                v-model="statusFilter"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả trạng thái</option>
                <template v-if="kind === 'tasks'"
                    ><option
                        v-for="(label, key) in statuses"
                        :key="key"
                        :value="key"
                    >
                        {{ label }}
                    </option></template
                ><template v-else
                    ><option value="ACTIVE">Đang phân công</option>
                    <option value="CANCELLED">Đã hủy</option></template
                ></select
            ><select
                v-if="kind === 'tasks'"
                v-model="priorityFilter"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả ưu tiên</option>
                <option
                    v-for="(label, key) in priorityLabels"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option></select
            ><Button
                v-if="kind === 'tasks'"
                variant="outline"
                @click="board = !board"
                >{{ board ? 'Danh sách' : 'Kanban' }}</Button
            >
        </div>
        <p
            v-if="board && kind === 'tasks'"
            class="text-xs text-muted-foreground"
        >
            Bảng hiển thị công việc của trang hiện tại.
        </p>
        <p v-if="error" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-xl bg-muted" />
        <p v-else-if="!rows.length" class="text-sm text-muted-foreground">
            Chưa có dữ liệu.
        </p>
        <div
            v-else
            class="grid gap-3"
            :class="
                board && kind === 'tasks'
                    ? 'sm:grid-cols-2 lg:grid-cols-5'
                    : 'grid-cols-1'
            "
        >
            <section
                v-for="column in board && kind === 'tasks'
                    ? Object.keys(statuses)
                    : ['all']"
                :key="column"
                class="divide-y divide-border"
            >
                <h3 v-if="column !== 'all'" class="py-2 text-sm font-semibold">
                    {{ statuses[column] }}
                </h3>
                <div
                    v-for="row in rows.filter(
                        (item) => column === 'all' || item.status === column,
                    )"
                    :key="row.id"
                    class="space-y-1 py-3 text-sm"
                >
                    <strong>{{ row.name || row.employee?.name || '—' }}</strong>
                    <p class="text-muted-foreground">
                        {{ row.role_name || row.employee?.name || '—' }} ·
                        {{ displayStatus(row.status) }}
                        <template
                            v-if="
                                (kind !== 'assignments' ||
                                    row.has_event_assignment) &&
                                (row.starts_at || row.due_at)
                            "
                            >·
                            {{
                                formatTime((row.starts_at || row.due_at)!)
                            }}</template
                        >
                    </p>
                    <p
                        v-if="kind === 'assignments'"
                        class="text-muted-foreground"
                    >
                        {{ row.department?.name || '—' }} ·
                        {{ row.position?.name || '—'
                        }}<template v-if="row.event_location?.venue">
                            · {{ row.event_location.venue.name }}</template
                        >
                    </p>
                    <p v-else class="text-muted-foreground">
                        Ưu tiên:
                        {{ priorityLabels[row.priority || ''] || '—' }} · Hạn:
                        {{ row.due_at ? formatTime(row.due_at) : '—' }}
                    </p>
                    <template v-if="kind === 'assignments'">
                        <div class="flex gap-3">
                            <button
                                v-if="
                                    row.status === 'ACTIVE' &&
                                    row.has_event_assignment &&
                                    row.abilities?.update
                                "
                                class="text-primary"
                                @click="
                                    editRow = row;
                                    editTarget = {
                                        id: row.id,
                                        starts_at: row.starts_at || null,
                                        ends_at: row.ends_at || null,
                                        role_name: row.role_name || null,
                                        notes: row.notes,
                                        event_location_id:
                                            row.event_location_id,
                                    };
                                    editSchedule = false;
                                "
                            >
                                Sửa</button
                            ><button
                                v-if="
                                    row.status === 'ACTIVE' &&
                                    row.abilities?.cancel
                                "
                                class="text-primary"
                                @click="cancelItem(row)"
                            >
                                Hủy
                            </button>
                        </div>
                        <div
                            v-for="child in row.schedules"
                            :key="child.id"
                            class="ml-4 border-l border-border pl-3"
                        >
                            <p>
                                {{ child.schedule?.name }} ·
                                {{ displayStatus(child.status) }} ·
                                {{ formatTime(child.starts_at) }} –
                                {{ formatTime(child.ends_at) }}
                            </p>
                            <div
                                v-if="child.status === 'ACTIVE'"
                                class="flex gap-3"
                            >
                                <button
                                    v-if="row.abilities?.update"
                                    class="text-primary"
                                    @click="
                                        editRow = row;
                                        editTarget = child;
                                        editSchedule = true;
                                    "
                                >
                                    Sửa</button
                                ><button
                                    v-if="row.abilities?.cancel"
                                    class="text-primary"
                                    @click="cancelItem(row, child.id)"
                                >
                                    Hủy
                                </button>
                            </div>
                        </div>
                    </template>
                    <label
                        v-else-if="
                            row.abilities?.status || row.abilities?.cancel
                        "
                        class="text-sm"
                        >Trạng thái
                        <select
                            :value="row.status || 'TODO'"
                            :disabled="saving"
                            class="rounded-md border border-border bg-input p-2"
                            @change="
                                changeStatus(
                                    row,
                                    $event.target as HTMLSelectElement,
                                )
                            "
                        >
                            <option
                                v-for="(label, key) in statuses"
                                v-show="
                                    key === (row.status || 'TODO') ||
                                    (key === 'CANCELLED'
                                        ? row.abilities?.cancel
                                        : row.abilities?.status)
                                "
                                :key="key"
                                :value="key"
                            >
                                {{ label }}
                            </option>
                        </select></label
                    >
                    <button
                        v-if="kind === 'tasks' && row.abilities?.update"
                        class="ml-3 text-primary"
                        @click="beginTaskEdit(row)"
                    >
                        Chỉnh sửa
                    </button>
                </div>
            </section>
        </div>
        <div class="flex justify-between text-sm">
            <span>{{ total }} kết quả</span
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
            ><DialogContent class="max-h-[95dvh] overflow-y-auto sm:max-w-4xl"
                ><DialogHeader
                    ><DialogTitle>{{
                        kind === 'assignments'
                            ? 'Phân công nhân sự'
                            : 'Tạo công việc'
                    }}</DialogTitle></DialogHeader
                ><AssignmentForm
                    v-if="kind === 'assignments'"
                    :event-id="eventId"
                    @saved="
                        open = false;
                        load();
                    " /><TaskForm
                    v-else
                    :event-id="eventId"
                    :can-assign="
                        has('event-tasks.assign') &&
                        auth.permissions?.['employees.view']?.includes('ALL')
                    "
                    @saved="
                        open = false;
                        load();
                    " /></DialogContent
        ></Dialog>
        <Dialog
            :open="!!editTarget"
            @update:open="!$event && (editTarget = null)"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle
                        >Chỉnh sửa phân công</DialogTitle
                    ></DialogHeader
                ><AssignmentEditor
                    v-if="editRow && editTarget"
                    :event-id="eventId"
                    :assignment-id="editRow.id"
                    :target="editTarget"
                    :schedule="editSchedule"
                    @saved="
                        editTarget = null;
                        load();
                    " /></DialogContent
        ></Dialog>
        <Dialog :open="!!editTask" @update:open="!$event && (editTask = null)"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle
                        >Chỉnh sửa công việc</DialogTitle
                    ></DialogHeader
                ><TaskForm
                    v-if="editTask"
                    :task="editTask"
                    :can-assign="
                        has('event-tasks.assign') &&
                        auth.permissions?.['employees.view']?.includes('ALL')
                    "
                    @saved="
                        editTask = null;
                        load();
                    " /></DialogContent
        ></Dialog>
        <BlockedReasonDialog :open="!!blockedTask" :saving="saving" :error="error" @update:open="!$event && (blockedTask = null)" @confirm="blockedTask && updateTaskStatus(blockedTask, 'BLOCKED', $event)" />
    </div>
</template>
