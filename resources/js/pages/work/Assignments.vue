<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AssignmentForm from '@/features/work/AssignmentForm.vue';
import AssignmentEditor from '@/features/work/AssignmentEditor.vue';
import WorkActivity from '@/features/work/WorkActivity.vue';
import EventPicker from '@/features/work/EventPicker.vue';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { formatTime, request } from '@/features/events/api';
import { index } from '@/routes/management/assignments';
import { cancel, activity } from '@/routes/management/events/assignments';
import { cancel as cancelSchedule } from '@/routes/management/events/assignments/schedules';
type Assignment = {
    id: number;
    event_id: number;
    employee: { name: string; code: string };
    event: { name: string };
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    role_name: string | null;
    notes?: string | null;
    has_event_assignment: boolean;
    event_location_id?: number | null;
    abilities?: { update: boolean; cancel: boolean };
    department?: { name: string } | null;
    position?: { name: string } | null;
    assigned_by?: number | null;
    assigner?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    schedules: {
        id: number;
        status: string;
        starts_at: string;
        ends_at: string;
        role_name: string | null;
        notes: string | null;
        schedule: { name: string };
    }[];
};
const auth = usePage().props.auth;
const can = (key: string) =>
    auth.permissions?.['event-assignments.' + key]?.some((s) =>
        ['ALL', 'MANAGED', 'ASSIGNED', 'SELF'].includes(s),
    ) ?? false;
const items = ref<Assignment[]>([]);
const page = ref(1);
const last = ref(1);
const total = ref(0);
const loading = ref(true);
const error = ref('');
const open = ref(false);
const saving = ref(false);
const filterEvent = ref<number | null>(null);
const filterEmployee = ref<number | null>(null);
const filterDepartment = ref<number | null>(null);
const filterPosition = ref<number | null>(null);
const from = ref('');
const to = ref('');
const detail = ref<Assignment | null>(null);
const editTarget = ref<{
    id: number;
    starts_at: string | null;
    ends_at: string | null;
    role_name: string | null;
    notes?: string | null;
    event_location_id?: number | null;
} | null>(null);
const editSchedule = ref(false);
function showDetail(item: Assignment) {
    detail.value = item;
}
async function cancelChild(item: Assignment, id: number) {
    if (saving.value || !window.confirm('Hủy phân công lịch trình?')) return;
    saving.value = true;
    try {
        await request(
            cancelSchedule.url([item.event_id, item.id, id]),
            'PATCH',
            {},
        );
        detail.value = null;
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể hủy.';
    } finally {
        saving.value = false;
    }
}
const search = ref('');
const status = ref('');
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController;
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            data: Assignment[];
            last_page: number;
            total: number;
        }>(
            index.url({
                query: {
                    page: page.value,
                    search: search.value || undefined,
                    status: status.value || undefined,
                    event_id: filterEvent.value ?? undefined,
                    employee_id: filterEmployee.value ?? undefined,
                    department_id: filterDepartment.value ?? undefined,
                    position_id: filterPosition.value ?? undefined,
                    from: from.value
                        ? new Date(from.value + 'T00:00:00+07:00').toISOString()
                        : undefined,
                    to: to.value
                        ? new Date(to.value + 'T23:59:59+07:00').toISOString()
                        : undefined,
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
                    : 'Không thể tải phân công.';
    } finally {
        if (!current.signal.aborted) loading.value = false;
    }
}
async function cancelItem(item: Assignment) {
    if (
        saving.value ||
        !window.confirm('Hủy phân công và các lịch trình liên quan?')
    )
        return;
    saving.value = true;
    try {
        await request(cancel.url([item.event_id, item.id]), 'PATCH', {});
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể hủy.';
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
watch(status, () => {
    page.value = 1;
    void load();
});
watch(
    [filterEvent, filterEmployee, filterDepartment, filterPosition, from, to],
    () => {
        page.value = 1;
        void load();
    },
);
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8">
        <Head title="Phân công nhân sự" />
        <p class="text-xs font-semibold text-primary uppercase">
            Quản lý sự kiện
        </p>
        <div class="mt-3 flex flex-wrap justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold">Phân công nhân sự</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Thời gian dự kiến, không phải chấm công thực tế.
                </p>
            </div>
            <Button
                v-if="
                    can('create') &&
                    auth.permissions?.['employees.view']?.includes('ALL')
                "
                @click="open = true"
                >Phân công nhân sự</Button
            >
        </div>
        <p v-if="error" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <Input
                v-model="search"
                placeholder="Tìm nhân viên"
                aria-label="Tìm nhân viên"
            /><select
                v-model="status"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả trạng thái</option>
                <option value="ACTIVE">Đang phân công</option>
                <option value="CANCELLED">Đã hủy</option>
            </select>
        </div>
        <details class="mt-3">
            <summary class="cursor-pointer text-sm text-primary">
                Lọc sự kiện, nhân viên, phòng ban và thời gian
            </summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <div class="text-sm">
                    Sự kiện<EventPicker v-model="filterEvent" />
                </div>
                <div class="text-sm">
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
                <div
                    v-if="auth.permissions?.['positions.view']?.includes('ALL')"
                    class="text-sm"
                >
                    Chức vụ<EntityPicker
                        v-model="filterPosition"
                        kind="positions"
                    />
                </div>
                <label class="text-sm"
                    >Từ ngày<Input v-model="from" type="date" /></label
                ><label class="text-sm"
                    >Đến ngày<Input v-model="to" type="date"
                /></label>
            </div>
        </details>
        <div class="mt-8 rounded-2xl border border-border bg-card">
            <div
                v-if="loading"
                class="m-5 h-24 animate-pulse rounded-xl bg-muted"
            />
            <p
                v-else-if="!items.length"
                class="p-12 text-center text-muted-foreground"
            >
                Chưa có phân công.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-muted">
                        <tr>
                            <th class="p-4">Nhân viên</th>
                            <th class="p-4">Sự kiện</th>
                            <th class="p-4">Vai trò</th>
                            <th class="p-4">Thời gian dự kiến</th>
                            <th class="p-4">Lịch trình</th>
                            <th class="p-4">Trạng thái</th>
                            <th class="p-4"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="item in items" :key="item.id">
                            <td class="p-4">{{ item.employee?.name }}</td>
                            <td class="p-4">{{ item.event?.name }}</td>
                            <td class="p-4">{{ item.role_name || '—' }}</td>
                            <td class="p-4">
                                <button
                                    class="mr-3 text-primary"
                                    @click="showDetail(item)"
                                >
                                    Chi tiết
                                </button>
                                <template v-if="item.has_event_assignment"
                                    >{{
                                        item.starts_at
                                            ? formatTime(item.starts_at)
                                            : '—'
                                    }}
                                    –
                                    {{
                                        item.ends_at
                                            ? formatTime(item.ends_at)
                                            : '—'
                                    }}</template
                                >
                                <template v-else>Theo lịch trình</template>
                            </td>
                            <td class="p-4">
                                {{
                                    item.schedules
                                        .filter((s) => s.status === 'ACTIVE')
                                        .map((s) => s.schedule?.name)
                                        .join(', ') || '—'
                                }}
                            </td>
                            <td class="p-4">
                                {{
                                    item.status === 'ACTIVE'
                                        ? 'Đang phân công'
                                        : 'Đã hủy'
                                }}
                            </td>
                            <td class="p-4">
                                <button
                                    v-if="
                                        item.abilities?.cancel &&
                                        item.status === 'ACTIVE'
                                    "
                                    class="text-primary"
                                    :disabled="saving"
                                    @click="cancelItem(item)"
                                >
                                    Hủy
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex justify-between border-t border-border p-4 text-sm"
            >
                <span>{{ total }} phân công</span
                ><span class="flex gap-3"
                    ><button :disabled="page <= 1" @click="turn(page - 1)">
                        Trước</button
                    >{{ page }} / {{ last
                    }}<button :disabled="page >= last" @click="turn(page + 1)">
                        Sau
                    </button></span
                >
            </div>
        </div>
        <Dialog v-model:open="open"
            ><DialogContent class="max-h-[95dvh] overflow-y-auto sm:max-w-4xl"
                ><DialogHeader
                    ><DialogTitle>Phân công nhân sự</DialogTitle></DialogHeader
                ><AssignmentForm
                    @saved="
                        open = false;
                        load();
                    " /></DialogContent
        ></Dialog>
        <Dialog :open="!!detail" @update:open="!$event && (detail = null)"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>Chi tiết phân công</DialogTitle></DialogHeader
                >
                <div v-if="detail" class="space-y-3 text-sm">
                    <p>
                        {{ detail.employee?.name }} · {{ detail.event?.name }}
                    </p>
                    <p>Vai trò: {{ detail.role_name || '—' }}</p>
                    <p v-if="detail.department">
                        Phòng ban: {{ detail.department.name }}
                    </p>
                    <p v-if="detail.position">
                        Chức vụ: {{ detail.position.name }}
                    </p>
                    <p v-if="detail.event_location?.venue">
                        Địa điểm: {{ detail.event_location.venue.name }}
                    </p>
                    <p v-if="detail.assigner">
                        Người phân công: {{ detail.assigner.name }}
                    </p>
                    <p>Ghi chú: {{ detail.notes || '—' }}</p>
                    <Button
                        v-if="
                            detail.abilities?.update &&
                            detail.status === 'ACTIVE' &&
                            detail.has_event_assignment
                        "
                        variant="outline"
                        @click="
                            editTarget = detail;
                            editSchedule = false;
                        "
                        >Sửa phân công sự kiện</Button
                    >
                    <div
                        v-for="child in detail.schedules"
                        :key="child.id"
                        class="space-y-2 rounded-lg border border-border p-3"
                    >
                        <p class="font-semibold">
                            {{ child.schedule?.name }} ·
                            {{
                                child.status === 'ACTIVE'
                                    ? 'Đang phân công'
                                    : 'Đã hủy'
                            }}
                        </p>
                        <p>
                            {{ formatTime(child.starts_at) }} –
                            {{ formatTime(child.ends_at) }} ·
                            {{ child.role_name || '—' }}
                        </p>
                        <div
                            v-if="child.status === 'ACTIVE'"
                            class="flex gap-3"
                        >
                            <button
                                v-if="detail.abilities?.update"
                                class="text-primary"
                                @click="
                                    editTarget = child;
                                    editSchedule = true;
                                "
                            >
                                Sửa</button
                            ><button
                                v-if="detail.abilities?.cancel"
                                class="text-primary"
                                :disabled="saving"
                                @click="cancelChild(detail, child.id)"
                            >
                                Hủy
                            </button>
                        </div>
                    </div>
                    <WorkActivity
                        :url="activity.url([detail.event_id, detail.id])"
                    /></div></DialogContent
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
                    v-if="detail && editTarget"
                    :event-id="detail.event_id"
                    :assignment-id="detail.id"
                    :target="editTarget"
                    :schedule="editSchedule"
                    @saved="
                        editTarget = null;
                        detail = null;
                        load();
                    " /></DialogContent
        ></Dialog>
    </div>
</template>
