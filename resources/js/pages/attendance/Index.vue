<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import EventPicker from '@/features/work/EventPicker.vue';
import QrScanner from '@/features/attendance/QrScanner.vue';
import { index as eventSchedules } from '@/routes/management/events/schedules';
import { index as allTasks } from '@/routes/management/tasks';
import { index as personalTasks } from '@/routes/management/my-tasks';
import { attendanceVerification } from '@/routes/management/events';
import { show as eventDetail } from '@/routes/management/events';
import { formatTime, request } from '@/features/events/api';
import {
    adjust,
    adjustments,
    checkIn,
    checkOut,
    current,
    history,
} from '@/routes/management/attendance';

type WorkType = { id: number; name: string; requires_event: boolean };
type RecordItem = {
    id: number;
    starts_at: string;
    ends_at: string | null;
    status: string;
    work_type?: { name: string };
    event?: { name: string } | null;
    event_restricted?: boolean;
    event_schedule?: { name: string } | null;
    event_task?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    location_name?: string | null;
    verification_result?: string | null;
    warnings: string[] | null;
    event_id?: number | null;
};
type Current = {
    employee: { name: string } | null;
    open: RecordItem | null;
    open_verification_method: string;
    server_time: string;
    work_types: WorkType[];
    statistics: {
        today_seconds: number;
        week_seconds: number;
        month_seconds: number;
        pending_month_seconds: number;
        approved_month_seconds: number;
        open_month_seconds: number;
        month_records: number;
        month_abnormal: number;
        pending_adjustments: number;
    };
};
const state = ref<Current | null>(null);
const records = ref<RecordItem[]>([]);
const type = ref<number | null>(null);
const event = ref<number | null>(null);
const location = ref('');
const notes = ref('');
const schedule = ref<number | null>(null);
const eventLocation = ref<number | null>(null);
const eventLocations = ref<{ id: number; venue: { name: string } }[]>([]);
const task = ref<number | null>(null);
const schedules = ref<{ id: number; name: string }[]>([]);
const tasks = ref<{ id: number; name: string }[]>([]);
const method = ref('FREE');
const qr = ref('');
const adjustment = ref({
    type: 'MISSING_BOTH',
    starts_at: '',
    ends_at: '',
    reason: '',
});
const requests = ref<
    {
        id: number;
        starts_at: string;
        ends_at: string;
        status: string;
        has_overlap: boolean;
    }[]
>([]);
const position = ref<{
    latitude: number;
    longitude: number;
    accuracy_meters: number;
} | null>(null);
const error = ref('');
const busy = ref(false);
const loading = ref(true);
const now = ref(Date.now());
const offset = ref(0);
const permissions = usePage().props.auth.permissions;
const requiresEvent = computed(
    () => state.value?.work_types.find((item) => item.id === type.value)?.requires_event ?? false,
);
const canViewEvents = computed(() => !!permissions?.['events.view']?.length);
const statusLabels: Record<string, string> = {
    OPEN: 'Đang làm việc',
    PENDING: 'Chờ xử lý',
    PENDING_MANAGER: 'Chờ quản lý xác nhận',
    PENDING_HR: 'Chờ HR duyệt',
    APPROVED: 'Đã duyệt',
    NEEDS_CORRECTION: 'Cần điều chỉnh',
    REJECTED: 'Không được duyệt',
    LOCKED: 'Đã khóa kỳ công',
};
const duration = computed(() => {
    if (!state.value?.open) return '';
    const seconds = Math.max(
        0,
        Math.floor(
            (now.value +
                offset.value -
                Date.parse(state.value.open.starts_at)) /
                1000,
        ),
    );
    return [
        Math.floor(seconds / 3600),
        Math.floor(seconds / 60) % 60,
        seconds % 60,
    ]
        .map((v) => String(v).padStart(2, '0'))
        .join(':');
});
const timer = setInterval(() => {
    now.value = Date.now();
}, 1000);
onBeforeUnmount(() => clearInterval(timer));
watch(event, async (id) => {
    schedule.value = null;
    eventLocation.value = null;
    eventLocations.value = [];
    task.value = null;
    schedules.value = [];
    tasks.value = [];
    method.value = id ? 'UNKNOWN' : 'FREE';
    if (!id) return;
    try {
        const result = await request<{ method: string }>(
            attendanceVerification.url(id),
        );
        if (event.value !== id) return;
        method.value = result.method;
        schedules.value = await request<typeof schedules.value>(
            eventSchedules.url(id),
        );
        if (permissions?.['venues.view']?.includes('ALL')) {
            eventLocations.value =
                (
                    await request<{ locations?: typeof eventLocations.value }>(
                        eventDetail.url(id),
                    )
                ).locations ?? [];
        }
        if (permissions?.['event-tasks.view']?.length)
            tasks.value = (
                await request<{ data: typeof tasks.value }>(
                    allTasks.url({ query: { event_id: id, per_page: 100 } }),
                )
            ).data;
        else if (
            permissions?.['my-tasks.view']?.some((scope) =>
                ['ALL', 'SELF'].includes(scope),
            )
        ) {
            tasks.value = (
                await request<{ data: typeof tasks.value }>(
                    personalTasks.url({
                        query: { event_id: id, per_page: 100 },
                    }),
                )
            ).data;
        }
    } catch {
        if (event.value === id) method.value = 'UNKNOWN';
        error.value = 'Không tải được thông tin sự kiện; vui lòng thử lại.';
    }
});
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const [next, page] = await Promise.all([
            request<Current>(current.url()),
            request<{ data: RecordItem[] }>(history.url()),
        ]);
        state.value = next;
        if (next.open) method.value = next.open_verification_method;
        records.value = page.data;
        if (
            permissions?.['attendance-adjustments.view-own']?.some((scope) =>
                ['ALL', 'SELF'].includes(scope),
            )
        ) {
            requests.value = (
                await request<{ data: typeof requests.value }>(
                    adjustments.url(),
                )
            ).data;
        }
        offset.value = Date.parse(next.server_time) - Date.now();
        type.value ??= next.work_types[0]?.id ?? null;
        return true;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải chấm công.';
        return false;
    } finally {
        loading.value = false;
    }
}
async function sendAdjustment() {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await request(adjust.url(), 'POST', {
            ...adjustment.value,
            starts_at: new Date(
                adjustment.value.starts_at + ':00+07:00',
            ).toISOString(),
            ends_at: new Date(
                adjustment.value.ends_at + ':00+07:00',
            ).toISOString(),
            work_type_id: type.value,
            event_id: event.value,
            location_name: location.value || null,
        });
        toast.success('Đã gửi khai báo bổ sung.');
        adjustment.value = {
            type: 'MISSING_BOTH',
            starts_at: '',
            ends_at: '',
            reason: '',
        };
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể gửi khai báo.';
    } finally {
        busy.value = false;
    }
}
function locate() {
    if (!navigator.geolocation) {
        error.value = 'Thiết bị không hỗ trợ xác định vị trí.';
        return;
    }
    navigator.geolocation.getCurrentPosition(
        (result) => {
            position.value = {
                latitude: result.coords.latitude,
                longitude: result.coords.longitude,
                accuracy_meters: result.coords.accuracy,
            };
        },
        () => {
            error.value = 'Không lấy được vị trí; bản ghi sẽ cần xác minh.';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
}
async function submit() {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        if (
            ['GPS', 'GPS_AND_QR'].includes(method.value) &&
            !position.value &&
            navigator.geolocation &&
            window.isSecureContext
        ) {
            await new Promise<void>((resolve) =>
                navigator.geolocation.getCurrentPosition(
                    (result) => {
                        position.value = {
                            latitude: result.coords.latitude,
                            longitude: result.coords.longitude,
                            accuracy_meters: result.coords.accuracy,
                        };
                        resolve();
                    },
                    () => resolve(),
                    { enableHighAccuracy: true, timeout: 10000 },
                ),
            );
        }
        const verification = {
            ...position.value,
            qr_token: qr.value || null,
        };
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            await request(
                state.value?.open ? checkOut.url() : checkIn.url(),
                'POST',
                state.value?.open
                    ? verification
                    : {
                          ...verification,
                          work_type_id: type.value,
                          event_id: event.value,
                          event_schedule_id: schedule.value,
                          event_location_id: eventLocation.value,
                          event_task_id: task.value,
                          location_name: location.value || null,
                          notes: notes.value || null,
                      },
                controller.signal,
            );
        } finally {
            clearTimeout(timeout);
        }
        toast.success(
            state.value?.open
                ? 'Đã kết thúc làm việc.'
                : 'Đã bắt đầu làm việc.',
        );
        position.value = null;
        qr.value = '';
        await load();
    } catch (reason) {
        const message =
            reason instanceof Error
                ? reason.message
                : 'Không thể ghi nhận chấm công.';
        const refreshed = await load();
        error.value = refreshed
            ? `Không xác nhận được thao tác: ${message}. Trạng thái đã được tải lại; hãy kiểm tra trước khi thử lại.`
            : `Không xác nhận được thao tác: ${message}. Không thể tải lại trạng thái; hãy kết nối lại trước khi thử.`;
    } finally {
        busy.value = false;
    }
}
onMounted(async () => {
    const params = new URLSearchParams(window.location.search);
    const eventId = Number(params.get('event_id'));
    if (Number.isSafeInteger(eventId) && eventId > 0) event.value = eventId;
    await load();
    const scheduleId = Number(params.get('schedule_id'));
    const taskId = Number(params.get('task_id'));
    if (Number.isSafeInteger(scheduleId) && scheduleId > 0)
        schedule.value = scheduleId;
    if (Number.isSafeInteger(taskId) && taskId > 0) task.value = taskId;
});
</script>

<template>
    <div class="mx-auto w-full max-w-4xl space-y-6 px-5 py-8 sm:px-8">
        <Head title="Chấm công" />
        <h1 class="text-3xl font-bold">Chấm công</h1>
        <p class="text-muted-foreground">
            Ghi nhận thời gian làm việc thực tế.
        </p>
        <p v-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-32 animate-pulse rounded-xl bg-muted" />
        <template v-else-if="state">
            <section
                class="space-y-4 rounded-xl border border-border bg-card p-6"
            >
                <p>
                    {{
                        state.employee?.name || 'Chưa liên kết hồ sơ nhân viên'
                    }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ formatTime(new Date(now + offset).toISOString()) }}
                </p>
                <p class="text-sm text-muted-foreground">
                    Đã ghi nhận hôm nay:
                    {{ Math.floor(state.statistics.today_seconds / 60) }} phút ·
                    Tuần này:
                    {{ Math.floor(state.statistics.week_seconds / 60) }} phút ·
                    Tháng này:
                    {{ Math.floor(state.statistics.month_seconds / 60) }} phút.
                    Chờ xác nhận:
                    {{
                        Math.floor(state.statistics.pending_month_seconds / 60)
                    }}
                    phút · Đã duyệt:
                    {{
                        Math.floor(state.statistics.approved_month_seconds / 60)
                    }}
                    phút · Đang làm việc tạm tính:
                    {{ Math.floor(state.statistics.open_month_seconds / 60) }}
                    phút. {{ state.statistics.month_records }} khoảng ·
                    {{ state.statistics.month_abnormal }} cảnh báo ·
                    {{ state.statistics.pending_adjustments }} yêu cầu chờ.
                </p>
                <template v-if="state.open">
                    <h2 class="text-xl font-semibold">Đang làm việc</h2>
                    <p class="text-4xl font-bold tabular-nums">
                        {{ duration }}
                    </p>
                    <p>Bắt đầu: {{ formatTime(state.open.starts_at) }}</p>
                    <p>
                        {{ state.open.work_type?.name }} ·
                        {{
                            state.open.event?.name ||
                            (state.open.event_restricted
                                ? 'Sự kiện ngoài phạm vi'
                                : 'Ngoài sự kiện')
                        }}
                    </p>
                    <p v-if="state.open.event_schedule">
                        Lịch trình: {{ state.open.event_schedule.name }}
                    </p>
                    <p v-if="state.open.event_task">
                        Công việc: {{ state.open.event_task.name }}
                    </p>
                    <p
                        v-if="
                            state.open.event_location?.venue ||
                            state.open.location_name
                        "
                    >
                        Địa điểm:
                        {{
                            state.open.event_location?.venue?.name ||
                            state.open.location_name
                        }}
                    </p>
                    <p v-if="state.open.verification_result">
                        Xác minh lúc bắt đầu:
                        {{
                            state.open.verification_result === 'VERIFIED'
                                ? 'Đã xác minh'
                                : 'Cần xác minh'
                        }}
                    </p>
                    <p
                        v-if="state.open.warnings?.length"
                        class="text-destructive"
                    >
                        Khoảng làm việc cần được xác minh.
                    </p>
                </template>
                <template v-else>
                    <h2 class="text-xl font-semibold">Chưa bắt đầu làm việc</h2>
                    <label class="block space-y-1"
                        >Loại công việc<select
                            v-model="type"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option
                                v-for="item in state.work_types"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }}
                            </option>
                        </select></label
                    >
                    <div v-if="canViewEvents" class="space-y-1">
                        <span>{{ requiresEvent ? 'Sự kiện (bắt buộc)' : 'Sự kiện (nếu có)' }}</span
                        ><EventPicker v-model="event" />
                        <p v-if="requiresEvent && !event" class="text-sm text-muted-foreground">
                            Vui lòng chọn sự kiện để bắt đầu làm việc.
                        </p>
                    </div>
                    <p v-else-if="requiresEvent" class="text-sm text-destructive">
                        Loại công việc này yêu cầu chọn sự kiện, nhưng tài khoản chưa có quyền xem sự kiện. Vui lòng liên hệ quản trị viên cấp quyền hoặc chọn loại công việc khác phù hợp.
                    </p>
                    <label v-if="event && schedules.length" class="block"
                        >Lịch trình<select
                            v-model="schedule"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option :value="null">Không chọn</option>
                            <option
                                v-for="item in schedules"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }}
                            </option>
                        </select></label
                    >
                    <label v-if="event && tasks.length" class="block"
                        >Công việc<select
                            v-model="task"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option :value="null">Không chọn</option>
                            <option
                                v-for="item in tasks"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }}
                            </option>
                        </select></label
                    >
                    <label class="block space-y-1"
                        >Địa điểm<input
                            v-model="location"
                            class="block w-full rounded-md border border-border bg-input p-2"
                    /></label>
                    <label class="block"
                        >Ghi chú<textarea
                            v-model="notes"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        />
                    </label>
                    <label v-if="event && eventLocations.length" class="block"
                        >Địa điểm sự kiện<select
                            v-model="eventLocation"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option :value="null">
                                Theo lịch trình hoặc không chọn
                            </option>
                            <option
                                v-for="item in eventLocations"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.venue.name }}
                            </option>
                        </select></label
                    >
                </template>
                <p class="text-sm">
                    Phương thức xác minh:
                    {{
                        method === 'FREE'
                            ? 'Không giới hạn vị trí'
                            : method === 'GPS_AND_QR'
                              ? 'GPS và mã QR'
                              : method === 'QR_CODE'
                                ? 'Mã QR'
                                : method === 'GPS'
                                  ? 'GPS'
                                  : 'Chưa tải được cấu hình'
                    }}
                </p>
                <label
                    v-if="['QR_CODE', 'GPS_AND_QR'].includes(method)"
                    class="block space-y-1"
                    >Mã xác minh (nếu được yêu cầu)<input
                        v-model="qr"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <QrScanner
                    v-if="['QR_CODE', 'GPS_AND_QR'].includes(method)"
                    @scanned="qr = $event"
                />
                <button
                    v-if="['GPS', 'GPS_AND_QR'].includes(method)"
                    class="text-sm text-primary underline"
                    @click="locate"
                >
                    Lấy vị trí khi cần xác minh
                </button>
                <p v-if="position" class="text-sm text-muted-foreground">
                    Đã lấy vị trí cho thao tác này.
                </p>
                <Button
                    class="min-h-12 w-full"
                    :disabled="
                        busy ||
                        method === 'UNKNOWN' ||
                        !state.employee ||
                        (!state.open && (!type || (requiresEvent && !event)))
                    "
                    @click="submit"
                    >{{
                        busy
                            ? 'Đang xử lý…'
                            : state.open
                              ? 'Kết thúc làm việc'
                              : 'Bắt đầu làm việc'
                    }}</Button
                >
            </section>
            <section
                v-if="
                    permissions?.['attendance-adjustments.create']?.some(
                        (scope) => ['ALL', 'SELF'].includes(scope),
                    )
                "
                class="space-y-3 rounded-xl border border-border bg-card p-6"
            >
                <h2 class="text-xl font-semibold">Khai báo bổ sung</h2>
                <p class="text-sm text-muted-foreground">
                    Chọn loại công việc và sự kiện ở phần trên trước khi gửi.
                </p>
                <form class="space-y-3" @submit.prevent="sendAdjustment">
                    <label class="block"
                        >Loại yêu cầu<select
                            v-model="adjustment.type"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option value="MISSING_BOTH">
                                Quên cả hai lần
                            </option>
                            <option value="MISSING_IN">Quên bắt đầu</option>
                            <option value="MISSING_OUT">Quên kết thúc</option>
                            <option value="OFFLINE">Mất mạng</option>
                            <option value="CORRECTION">
                                Điều chỉnh thông tin
                            </option>
                            <option value="OTHER">Khác</option>
                        </select></label
                    >
                    <label class="block"
                        >Bắt đầu<input
                            v-model="adjustment.starts_at"
                            type="datetime-local"
                            required
                            class="block w-full rounded-md border border-border bg-input p-2"
                    /></label>
                    <label class="block"
                        >Kết thúc<input
                            v-model="adjustment.ends_at"
                            type="datetime-local"
                            required
                            class="block w-full rounded-md border border-border bg-input p-2"
                    /></label>
                    <label class="block"
                        >Lý do<textarea
                            v-model="adjustment.reason"
                            required
                            class="block w-full rounded-md border border-border bg-input p-2"
                        />
                    </label>
                    <Button :disabled="busy || !type">Gửi khai báo</Button>
                </form>
                <p v-for="item in requests" :key="item.id" class="text-sm">
                    {{ formatTime(item.starts_at) }} –
                    {{ formatTime(item.ends_at) }} ·
                    {{ statusLabels[item.status] || item.status }}
                    <span v-if="item.has_overlap">· Có thời gian trùng</span>
                </p>
            </section>
            <section
                class="space-y-3 rounded-xl border border-border bg-card p-6"
            >
                <h2 class="text-xl font-semibold">Lịch sử chấm công</h2>
                <p v-if="!records.length" class="text-muted-foreground">
                    Chưa có dữ liệu chấm công.
                </p>
                <article
                    v-for="item in records"
                    :key="item.id"
                    class="border-t border-border py-3 text-sm"
                >
                    <p>
                        {{ formatTime(item.starts_at) }} –
                        {{
                            item.ends_at
                                ? formatTime(item.ends_at)
                                : 'Đang làm việc'
                        }}
                    </p>
                    <p>
                        {{ item.work_type?.name || '—' }} ·
                        {{ item.event?.name || 'Ngoài sự kiện' }} ·
                        {{ statusLabels[item.status] || item.status }}
                    </p>
                </article>
            </section>
        </template>
    </div>
</template>
