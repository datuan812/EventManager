<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { formatTime, request } from '@/features/events/api';
import { current, detail, history } from '@/routes/management/attendance';
import { attendanceAdjustments } from '@/routes/workspace';
import EventPicker from '@/features/work/EventPicker.vue';
const canViewEvents =
    !!usePage().props.auth.permissions?.['events.view']?.length;
const canAdjust =
    usePage().props.auth.permissions?.['attendance-adjustments.create']?.some(
        (scope) => ['ALL', 'SELF'].includes(scope),
    ) ?? false;
type Row = {
    id: number;
    starts_at: string;
    ends_at: string | null;
    status: string;
    source: string;
    location_name: string | null;
    warnings: string[] | null;
    work_type: { name: string } | null;
    event: { name: string } | null;
    event_restricted?: boolean;
    event_schedule?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    logs?: Log[];
};
type Log = {
    id: number;
    action: string;
    recorded_at: string;
    verification_method: string;
    verification_result: string;
};
const records = ref<Row[]>([]);
const types = ref<{ id: number; name: string }[]>([]);
const selected = ref<Row | null>(null);
const logs = ref<Log[]>([]);
const activity = ref<
    { id: number; action: string; created_at: string; actor: string | null }[]
>([]);
const from = ref('');
const to = ref('');
const month = ref('');
const event = ref<number | null>(null);
const status = ref('');
const type = ref<number | null>(null);
const search = ref('');
const page = ref(1);
const last = ref(1);
const loading = ref(true);
const error = ref('');
const labels: Record<string, string> = {
    OPEN: 'Đang làm việc',
    PENDING_MANAGER: 'Chờ quản lý',
    PENDING_HR: 'Chờ HR',
    APPROVED: 'Đã duyệt',
    REJECTED: 'Không được duyệt',
    NEEDS_CORRECTION: 'Cần điều chỉnh',
    LOCKED: 'Đã khóa',
};
function duration(row: Row) {
    if (!row.ends_at) return 'Đang làm việc';
    const seconds = Math.max(
        0,
        Math.floor(
            (Date.parse(row.ends_at) - Date.parse(row.starts_at)) / 1000,
        ),
    );
    return `${Math.floor(seconds / 3600)} giờ ${Math.floor((seconds % 3600) / 60)} phút`;
}
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{ data: Row[]; last_page: number }>(
            history.url({
                query: {
                    page: page.value,
                    from: from.value
                        ? `${from.value}T00:00:00+07:00`
                        : undefined,
                    to: to.value ? `${to.value}T00:00:00+07:00` : undefined,
                    status: status.value || undefined,
                    work_type_id: type.value || undefined,
                    search: search.value || undefined,
                    event_id: event.value || undefined,
                },
            }),
        );
        records.value = result.data;
        last.value = result.last_page;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể tải lịch sử.';
    } finally {
        loading.value = false;
    }
}
async function open(row: Row) {
    try {
        const result = await request<{
            record: Row;
            logs: Log[];
            activity: { data?: typeof activity.value };
        }>(detail.url(row.id));
        selected.value = result.record;
        logs.value = result.logs;
        activity.value = result.activity.data ?? [];
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải chi tiết.';
    }
}
let timer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch(month, (value) => {
    if (!value) return;
    const [year, monthNumber] = value.split('-').map(Number);
    const next = new Date(Date.UTC(year, monthNumber, 1));
    from.value = `${value}-01`;
    to.value = next.toISOString().slice(0, 10);
});
watch([from, to, status, type, event], () => {
    page.value = 1;
    void load();
});
onMounted(async () => {
    void load();
    try {
        types.value = (
            await request<{ work_types: typeof types.value }>(current.url())
        ).work_types;
    } catch {
        /* history remains usable */
    }
});
</script>
<template>
    <div class="mx-auto w-full max-w-5xl space-y-5 px-5 py-8 sm:px-8">
        <Head title="Lịch sử chấm công" />
        <h1 class="text-3xl font-bold">Lịch sử chấm công</h1>
        <div class="grid gap-3 sm:grid-cols-3">
            <label
                >Tháng<input
                    v-model="month"
                    type="month"
                    class="block w-full rounded-md border border-border bg-input p-2"
            /></label>
            <div v-if="canViewEvents">
                Sự kiện<EventPicker v-model="event" />
            </div>
            <label
                >Từ ngày<input
                    v-model="from"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                >Đến trước ngày<input
                    v-model="to"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                >Tìm kiếm<input
                    v-model="search"
                    placeholder="Loại công việc, địa điểm"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                >Loại công việc<select
                    v-model="type"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option :value="null">Tất cả</option>
                    <option
                        v-for="item in types"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.name }}
                    </option>
                </select></label
            ><label
                >Trạng thái<select
                    v-model="status"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="">Tất cả</option>
                    <option
                        v-for="(label, key) in labels"
                        :key="key"
                        :value="key"
                    >
                        {{ label }}
                    </option>
                </select></label
            >
        </div>
        <p v-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-lg bg-muted" />
        <p v-else-if="!records.length" class="text-muted-foreground">
            Chưa có lịch sử trong khoảng chọn.
        </p>
        <article
            v-for="row in records"
            v-else
            :key="row.id"
            class="space-y-1 rounded-xl border border-border bg-card p-5"
        >
            <button class="font-semibold text-primary" @click="open(row)">
                {{ formatTime(row.starts_at) }} –
                {{ row.ends_at ? formatTime(row.ends_at) : 'Đang làm việc' }}
            </button>
            <p>
                {{ duration(row) }} · {{ row.work_type?.name || '—' }} ·
                {{
                    row.event?.name ||
                    (row.event_restricted
                        ? 'Sự kiện ngoài phạm vi'
                        : 'Ngoài sự kiện')
                }}
            </p>
            <p class="text-sm text-muted-foreground">
                {{ labels[row.status] || row.status }} ·
                {{ row.event_schedule?.name || '—' }} ·
                {{
                    row.event_location?.venue?.name || row.location_name || '—'
                }}
                ·
                {{
                    row.source === 'DIRECT' ? 'Chấm công trực tiếp' : row.source
                }}
                <span v-if="row.warnings?.length">· Cần xác minh</span>
            </p>
            <p class="text-sm text-muted-foreground">
                {{
                    row.logs
                        ?.map(
                            (log) =>
                                `${log.verification_method}: ${log.verification_result === 'VERIFIED' ? 'Đã xác minh' : 'Cần xác minh'}`,
                        )
                        .join(' · ') || 'Không có nhật ký'
                }}
            </p>
        </article>
        <div class="flex justify-between">
            <button
                :disabled="page <= 1"
                @click="
                    page--;
                    load();
                "
            >
                Trước</button
            ><span>{{ page }} / {{ last }}</span
            ><button
                :disabled="page >= last"
                @click="
                    page++;
                    load();
                "
            >
                Sau
            </button>
        </div>
        <section
            v-if="selected"
            class="space-y-2 rounded-xl border border-border bg-card p-5"
        >
            <div class="flex justify-between">
                <h2 class="font-semibold">Chi tiết khoảng làm việc</h2>
                <button class="text-primary" @click="selected = null">
                    Đóng
                </button>
            </div>
            <p>
                {{ formatTime(selected.starts_at) }} –
                {{
                    selected.ends_at
                        ? formatTime(selected.ends_at)
                        : 'Đang làm việc'
                }}
                · {{ duration(selected) }}
            </p>
            <p>
                Nguồn:
                {{
                    selected.source === 'DIRECT'
                        ? 'Chấm công trực tiếp'
                        : selected.source
                }}
            </p>
            <Link
                v-if="canAdjust"
                :href="
                    attendanceAdjustments.url({
                        query: { record_id: selected.id },
                    })
                "
                class="text-primary underline"
                >Gửi yêu cầu điều chỉnh</Link
            >
            <h3 class="font-semibold">Nhật ký gốc</h3>
            <p v-if="!logs.length">Không có nhật ký.</p>
            <p v-for="log in logs" :key="log.id" class="text-sm">
                {{ formatTime(log.recorded_at) }} ·
                {{
                    log.action === 'CHECK_IN'
                        ? 'Bắt đầu làm việc'
                        : 'Kết thúc làm việc'
                }}
                · {{ log.verification_method }} ·
                {{
                    log.verification_result === 'VERIFIED'
                        ? 'Đã xác minh'
                        : 'Cần xác minh'
                }}
            </p>
            <h3 v-if="activity.length" class="font-semibold">
                Lịch sử hoạt động
            </h3>
            <p v-for="log in activity" :key="log.id" class="text-sm">
                {{ formatTime(log.created_at) }} ·
                {{ log.actor || 'Người thực hiện' }} ·
                {{
                    log.action === 'attendance.check_in'
                        ? 'Bắt đầu làm việc'
                        : 'Kết thúc làm việc'
                }}
            </p>
        </section>
    </div>
</template>
