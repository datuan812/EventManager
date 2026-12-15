<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import SchedulePanel from '@/features/events/SchedulePanel.vue';
import RelationsPanel from '@/features/events/RelationsPanel.vue';
import EventWorkPanel from '@/features/work/EventWorkPanel.vue';
import EventWorkSummary from '@/features/work/EventWorkSummary.vue';
import EventSettings from '@/features/attendance/EventSettings.vue';
import AttendancePanel from '@/features/attendance/AttendancePanel.vue';
import EventLaborCostPanel from '@/features/payroll/EventLaborCostPanel.vue';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    formatTime,
    request,
    statuses,
    type EventRecord,
} from '@/features/events/api';
import {
    show,
    status,
    activity,
    statusHistory,
} from '@/routes/management/events';
import { events } from '@/routes/workspace';
import { edit } from '@/routes/workspace/events';
const props = defineProps<{ eventId: number }>();
const auth = usePage().props.auth;
const relationDialog = ref<'venues' | 'managers' | null>(null);
const item = ref<EventRecord | null>(null);
const can = (key: string) => item.value?.abilities?.[key] ?? false;
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const tab = ref('overview');
const logs = ref<
    {
        id: number;
        action: string;
        created_at: string;
        user?: { name: string } | null;
        changes?: { from?: string; to?: string; fields?: string[] };
    }[]
>([]);
const history = ref<
    {
        id: number;
        previous_status: string | null;
        status: string;
        notes: string | null;
        created_at: string;
        user?: { name: string } | null;
    }[]
>([]);
const actionLabels: Record<string, string> = {
    'event.created': 'Tạo sự kiện',
    'event.updated': 'Cập nhật sự kiện',
    'event.status_changed': 'Thay đổi trạng thái',
    'event.schedule_created': 'Tạo lịch trình',
    'event.schedule_updated': 'Cập nhật lịch trình',
    'event.schedule_cancelled': 'Hủy lịch trình',
    'event.venues_changed': 'Thay đổi địa điểm',
    'event.managers_changed': 'Thay đổi người phụ trách',
};
async function load() {
    loading.value = true;
    error.value = '';
    try {
        item.value = await request<EventRecord>(show.url(props.eventId));
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải sự kiện.';
    } finally {
        loading.value = false;
    }
}
async function openActivity() {
    tab.value = 'activity';
    try {
        const result = await request<{ data: typeof logs.value }>(
            activity.url(props.eventId),
        );
        logs.value = result.data;
        const transitions = await request<{ data: typeof history.value }>(
            statusHistory.url(props.eventId),
        );
        history.value = transitions.data;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải hoạt động.';
    }
}
async function changeStatus(next: string) {
    if (!item.value || next === item.value.status || saving.value) return;
    const notes =
        next === 'CANCELLED'
            ? window.prompt('Nhập lý do hủy sự kiện:')
            : window.prompt(
                  'Ghi chú thay đổi trạng thái (có thể để trống):',
                  '',
              );
    if (notes === null || (next === 'CANCELLED' && !notes.trim())) return;
    saving.value = true;
    try {
        await request(status.url(props.eventId), 'PATCH', {
            status: next,
            notes,
        });
        toast.success('Đã cập nhật trạng thái.');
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
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8">
        <Head title="Hồ sơ sự kiện" />
        <nav class="text-sm text-muted-foreground">
            <Link :href="events.url()">Sự kiện</Link> / Chi tiết
        </nav>
        <div
            v-if="loading"
            class="mt-6 h-40 animate-pulse rounded-xl bg-muted"
        />
        <p v-else-if="error && !item" class="mt-6 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <template v-else-if="item"
            ><div class="mt-6 flex flex-wrap justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold">{{ item.name }}</h1>
                    <p class="mt-2 text-muted-foreground">
                        {{ item.code }} ·
                        {{ statuses[item.status] || item.status }} ·
                        {{ formatTime(item.starts_at) }} –
                        {{ formatTime(item.ends_at) }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ item.customer?.name || '' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button v-if="can('update')" variant="outline" as-child
                        ><Link :href="edit.url(item.id)"
                            >Chỉnh sửa</Link
                        ></Button
                    ><select
                        v-if="can('status') || can('cancel')"
                        :value="item.status"
                        :disabled="saving"
                        class="rounded-md border border-border bg-input px-3 text-sm"
                        aria-label="Thay đổi trạng thái"
                        @change="
                            changeStatus(
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option :value="item.status">
                            {{ statuses[item.status] || item.status }}
                        </option>
                        <option
                            v-for="(label, key) in statuses"
                            v-show="
                                key !== item.status &&
                                (key === 'CANCELLED'
                                    ? can('cancel')
                                    : can('status'))
                            "
                            :key="key"
                            :value="key"
                        >
                            {{ label }}
                        </option>
                    </select>
                </div>
            </div>
            <p v-if="error" role="alert" class="mt-4 text-destructive">
                {{ error }}
            </p>
            <div
                class="mt-8 flex flex-wrap gap-5 border-b border-border text-sm"
            >
                <button
                    v-for="entry in [
                        { key: 'overview', label: 'Tổng quan' },
                        { key: 'schedules', label: 'Lịch trình' },
                        { key: 'managers', label: 'Người phụ trách' },
                        ...(auth.permissions?.['event-assignments.view']?.some(
                            (scope) =>
                                ['ALL', 'MANAGED', 'ASSIGNED', 'SELF'].includes(
                                    scope,
                                ),
                        ) &&
                        auth.permissions?.['employees.view']?.some((scope) =>
                            ['ALL', 'SELF', 'MANAGED'].includes(scope),
                        )
                            ? [{ key: 'assignments', label: 'Nhân sự' }]
                            : []),
                        ...(auth.permissions?.['event-tasks.view']?.some(
                            (scope) =>
                                ['ALL', 'MANAGED', 'ASSIGNED', 'SELF'].includes(
                                    scope,
                                ),
                        )
                            ? [{ key: 'tasks', label: 'Công việc' }]
                            : []),
                        ...(auth.permissions?.['attendance.view']?.some(
                            (scope) =>
                                ['ALL', 'MANAGED', 'SELF'].includes(scope),
                        )
                            ? [{ key: 'attendance', label: 'Chấm công' }]
                            : []),
                        ...(auth.permissions?.['event-labor-costs.view']?.includes('ALL')
                            ? [{ key: 'labor-costs', label: 'Chi phí nhân sự' }]
                            : []),
                        ...(auth.permissions?.[
                            'attendance-settings.view'
                        ]?.some((scope) =>
                            ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope),
                        )
                            ? [
                                  {
                                      key: 'attendance-settings',
                                      label: 'Cấu hình chấm công',
                                  },
                              ]
                            : []),
                        ...(can('view-activity')
                            ? [{ key: 'activity', label: 'Hoạt động' }]
                            : []),
                    ]"
                    :key="entry.key"
                    class="pb-3"
                    :class="
                        tab === entry.key
                            ? 'border-b-2 border-primary font-semibold text-primary'
                            : ''
                    "
                    @click="
                        entry.key === 'activity'
                            ? openActivity()
                            : (tab = entry.key)
                    "
                >
                    {{ entry.label }}
                </button>
            </div>
            <div class="mt-6 rounded-2xl border border-border bg-card p-6">
                <div
                    v-if="tab === 'overview'"
                    class="grid gap-4 text-sm sm:grid-cols-2"
                >
                    <p><strong>Loại:</strong> {{ item.type || '—' }}</p>
                    <p>
                        <strong>Khách hàng:</strong>
                        {{ item.customer?.name || '—' }}
                    </p>
                    <p>
                        <strong>Người liên hệ:</strong>
                        {{ item.customer_contact?.name || '—' }}
                    </p>
                    <p>
                        <strong>Địa điểm:</strong>
                        {{
                            item.locations
                                ?.map((v) => v.venue?.name)
                                .join(', ') || '—'
                        }}
                    </p>
                    <button
                        v-if="
                            can('manage-locations') &&
                            auth.permissions?.['venues.view']?.includes('ALL')
                        "
                        class="text-left text-primary hover:underline"
                        @click="relationDialog = 'venues'"
                    >
                        Thay đổi địa điểm
                    </button>
                    <p><strong>Mô tả:</strong> {{ item.description || '—' }}</p>
                    <p><strong>Ghi chú:</strong> {{ item.notes || '—' }}</p>
                    <p v-if="item.creator">
                        <strong>Người tạo:</strong> {{ item.creator.name }}
                    </p>
                    <p v-if="item.created_at">
                        <strong>Ngày tạo:</strong>
                        {{ formatTime(item.created_at) }}
                    </p>
                    <p v-if="item.updated_at">
                        <strong>Cập nhật:</strong>
                        {{ formatTime(item.updated_at) }}
                    </p>
                    <EventWorkSummary :event-id="eventId" />
                </div>
                <SchedulePanel
                    v-else-if="tab === 'schedules'"
                    :event="item"
                    :can-manage="can('manage-schedules')"
                />
                <EventWorkPanel
                    v-else-if="tab === 'assignments' || tab === 'tasks'"
                    :key="tab"
                    :event-id="eventId"
                    :kind="tab"
                />
                <EventSettings
                    v-else-if="tab === 'attendance-settings'"
                    :event-id="eventId"
                    :locations="item.locations || []"
                    :can-update="
                        !!auth.permissions?.[
                            'attendance-settings.update'
                        ]?.some((scope) =>
                            ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope),
                        )
                    "
                    :can-qr="
                        !!auth.permissions?.[
                            'attendance-settings.manage-qr'
                        ]?.some((scope) =>
                            ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope),
                        )
                    "
                />
                <AttendancePanel
                    v-else-if="tab === 'attendance'"
                    :event-id="eventId"
                />
                <EventLaborCostPanel
                    v-else-if="tab === 'labor-costs'"
                    :event-id="eventId"
                />
                <div v-else-if="tab === 'managers'" class="space-y-3">
                    <p
                        v-if="!item.managers?.length"
                        class="text-sm text-muted-foreground"
                    >
                        Không có thông tin người phụ trách.
                    </p>
                    <p
                        v-for="manager in item.managers"
                        :key="manager.id"
                        class="text-sm"
                    >
                        {{ manager.name }} ·
                        {{ manager.phone || manager.email || '—' }}
                    </p>
                    <Button
                        v-if="
                            can('manage-managers') &&
                            auth.permissions?.['employees.view']?.includes(
                                'ALL',
                            )
                        "
                        variant="outline"
                        @click="relationDialog = 'managers'"
                        >Thay đổi người phụ trách</Button
                    >
                </div>
                <div v-else class="space-y-3">
                    <h2 class="font-semibold">Lịch sử trạng thái</h2>
                    <p
                        v-if="!history.length"
                        class="text-sm text-muted-foreground"
                    >
                        Chưa thay đổi trạng thái.
                    </p>
                    <p v-for="entry in history" :key="entry.id" class="text-sm">
                        {{ formatTime(entry.created_at) }} ·
                        {{ entry.user?.name || 'Người thực hiện' }} ·
                        {{
                            statuses[entry.previous_status || ''] ||
                            entry.previous_status ||
                            '—'
                        }}
                        → {{ statuses[entry.status] || entry.status
                        }}<template v-if="entry.notes">
                            · {{ entry.notes }}</template
                        >
                    </p>
                    <h2 class="pt-3 font-semibold">Hoạt động</h2>
                    <p
                        v-if="!logs.length"
                        class="text-sm text-muted-foreground"
                    >
                        Chưa có hoạt động.
                    </p>
                    <p v-for="log in logs" :key="log.id" class="text-sm">
                        {{ formatTime(log.created_at) }} ·
                        {{ log.user?.name || 'Người thực hiện' }} ·
                        {{ actionLabels[log.action] || 'Cập nhật sự kiện'
                        }}<template v-if="log.changes?.to"
                            >:
                            {{
                                statuses[log.changes.from || ''] ||
                                log.changes.from ||
                                '—'
                            }}
                            →
                            {{
                                statuses[log.changes.to] || log.changes.to
                            }}</template
                        >
                    </p>
                </div>
            </div>
            <Dialog
                :open="!!relationDialog"
                @update:open="!$event && (relationDialog = null)"
                ><DialogContent
                    ><DialogHeader
                        ><DialogTitle>{{
                            relationDialog === 'venues'
                                ? 'Địa điểm sự kiện'
                                : 'Người phụ trách'
                        }}</DialogTitle></DialogHeader
                    ><RelationsPanel
                        v-if="relationDialog"
                        :key="relationDialog"
                        :event="item"
                        :kind="relationDialog"
                        @saved="
                            relationDialog = null;
                            load();
                        " /></DialogContent
            ></Dialog>
        </template>
    </div>
</template>
