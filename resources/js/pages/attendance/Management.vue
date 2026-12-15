<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { formatTime, request } from '@/features/events/api';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import EventPicker from '@/features/work/EventPicker.vue';
import AdjustmentDetails from '@/features/attendance/AdjustmentDetails.vue';
import { index as eventSchedules } from '@/routes/management/events/schedules';
import { index as workTypes } from '@/routes/management/work-types';
import { records, recordsDetail, confirm as confirmRecord, approve as approveRecord, batchConfirm } from '@/routes/management/attendance';
type Row = {
    id: number;
    employee: {
        name: string;
        code: string | null;
        department?: { name: string };
        position?: { name: string };
    } | null;
    event?: { name: string } | null;
    event_restricted?: boolean;
    event_schedule?: { name: string } | null;
    event_task?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    location_name?: string | null;
    source: string;
    logs: {
        id: number;
        verification_method: string;
        verification_result: string;
    }[];
    work_type?: { name: string } | null;
    starts_at: string;
    ends_at: string | null;
    status: string;
    warnings: string[] | null;
};
const items = ref<Row[]>([]);
const page = ref(1);
const last = ref(1);
const loading = ref(true);
const error = ref('');
const selectedAdjustment = ref<number | null>(null);
const filterStatus = ref('');
const search = ref('');
const from = ref('');
const to = ref('');
const abnormal = ref(false);
const verification = ref('');
const verificationResult = ref('');
const onlyOpen = ref(false);
const sort = ref('newest');
const department = ref<number | null>(null);
const position = ref<number | null>(null);
const event = ref<number | null>(null);
const schedule = ref<number | null>(null);
const workType = ref<number | null>(null);
const schedules = ref<{ id: number; name: string }[]>([]);
const typeOptions = ref<{ id: number; name: string }[]>([]);
const permissions = usePage().props.auth.permissions;
const can = (key: string) => permissions?.[key]?.includes('ALL') ?? false;
function duration(row: Row): string {
    if (!row.ends_at) return 'Đang làm việc (tạm tính)';
    const seconds = Math.max(
        0,
        Math.floor(
            (Date.parse(row.ends_at) - Date.parse(row.starts_at)) / 1000,
        ),
    );
    return `${Math.floor(seconds / 3600)} giờ ${Math.floor((seconds % 3600) / 60)} phút`;
}
watch(event, async (id) => {
    schedule.value = null;
    schedules.value = [];
    if (!id) return;
    try {
        schedules.value = await request<typeof schedules.value>(
            eventSchedules.url(id),
        );
    } catch {
        error.value = 'Không thể tải lịch trình.';
    }
});
const statistics = ref<{
    records: number;
    working_employees: number;
    open_records: number;
    abnormal_records: number;
    recorded_seconds: number | null;
    pending_seconds: number | null;
    approved_seconds: number | null;
    pending_adjustments: number | null;
} | null>(null);
const detail = ref<{
    record: Row;
    logs: {
        id: number;
        action: string;
        recorded_at: string;
        verification_method: string;
        verification_result: string;
    }[];
    activity: {
        data?: {
            id: number;
            action: string;
            created_at: string;
            actor: string | null;
        }[];
    };
    adjustments: { id: number; reason: string; status: string }[];
} | null>(null);
async function showDetail(item: Row) {
    try {
        detail.value = await request<typeof detail.value>(
            recordsDetail.url(item.id),
        );
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải chi tiết.';
    }
}
async function processRecord(item: Row, action: 'confirm' | 'correction' | 'reject' | 'approve' | 'return') {
    const isManager = item.status === 'PENDING_MANAGER';
    const reason = ['correction', 'reject', 'return'].includes(action) ? window.prompt('Nhập lý do xử lý:') : null;
    if (['correction', 'reject', 'return'].includes(action) && !reason?.trim()) return;
    try {
        await request(isManager ? confirmRecord.url(item.id) : approveRecord.url(item.id), 'POST', { action, reason });
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể xử lý bản ghi.';
    }
}
async function confirmSelected() {
    const ids = items.value.filter((item) => item.status === 'PENDING_MANAGER').map((item) => item.id);
    if (!ids.length || !window.confirm(`Xác nhận ${ids.length} bản ghi?`)) return;
    try {
        await request(batchConfirm.url(), 'POST', { record_ids: ids });
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể xác nhận hàng loạt.';
    }
}
const statusLabels: Record<string, string> = {
    OPEN: 'Đang làm việc',
    PENDING_MANAGER: 'Chờ quản lý xác nhận',
    PENDING_HR: 'Chờ HR duyệt',
    APPROVED: 'Đã duyệt',
    NEEDS_CORRECTION: 'Cần điều chỉnh',
    REJECTED: 'Không được duyệt',
    LOCKED: 'Đã khóa kỳ công',
};
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            data: Row[];
            last_page: number;
            statistics: typeof statistics.value;
        }>(
            records.url({
                query: {
                    page: page.value,
                    status: filterStatus.value || undefined,
                    search: search.value || undefined,
                    from: from.value
                        ? `${from.value}T00:00:00+07:00`
                        : undefined,
                    to: to.value ? `${to.value}T00:00:00+07:00` : undefined,
                    abnormal: abnormal.value ? 1 : undefined,
                    verification_method: verification.value || undefined,
                    verification_result: verificationResult.value || undefined,
                    open: onlyOpen.value ? 1 : undefined,
                    sort: sort.value,
                    department_id: department.value || undefined,
                    position_id: position.value || undefined,
                    event_id: event.value || undefined,
                    event_schedule_id: schedule.value || undefined,
                    work_type_id: workType.value || undefined,
                },
            }),
        );
        items.value = result.data;
        last.value = result.last_page;
        statistics.value = result.statistics;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải chấm công.';
    } finally {
        loading.value = false;
    }
}
let searchTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
onBeforeUnmount(() => clearTimeout(searchTimer));
onMounted(async () => {
    void load();
    if (can('work-types.view')) {
        try {
            typeOptions.value = (
                await request<{ data: typeof typeOptions.value }>(
                    workTypes.url(),
                )
            ).data;
        } catch {
            /* filters remain optional */
        }
    }
});
</script>

<template>
    <div class="mx-auto w-full max-w-6xl space-y-5 px-5 py-8 sm:px-8">
        <Head title="Quản lý chấm công" />
        <h1 class="text-3xl font-bold">Quản lý chấm công</h1>
        <p class="text-muted-foreground">
            Khoảng làm việc thực tế trong phạm vi được phép.
        </p>
        <p v-if="statistics" class="text-sm">
            {{ statistics.working_employees }} nhân viên đang làm việc ·
            {{ statistics.open_records }} khoảng đang mở ·
            {{ statistics.records }} khoảng trong kết quả ·
            {{ statistics.abnormal_records || 0 }} bản ghi bất thường · Đã ghi
            nhận {{ Math.floor((statistics.recorded_seconds || 0) / 60) }} phút
            · Chờ xác nhận
            {{ Math.floor((statistics.pending_seconds || 0) / 60) }} phút · Đã
            duyệt {{ Math.floor((statistics.approved_seconds || 0) / 60) }} phút
            <template v-if="statistics.pending_adjustments !== null">
                · {{ statistics.pending_adjustments }} yêu cầu đang
                chờ</template
            >
        </p>
        <form
            class="grid gap-3 sm:grid-cols-3"
            @submit.prevent="
                page = 1;
                load();
            "
        >
            <label
                >Nhân viên<input
                    v-model="search"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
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
                >Xác minh<select
                    v-model="verification"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="">Tất cả</option>
                    <option value="FREE">Tự do</option>
                    <option value="GPS">GPS</option>
                    <option value="QR_CODE">QR</option>
                    <option value="GPS_AND_QR">GPS và QR</option>
                </select></label
            ><label
                ><input v-model="abnormal" type="checkbox" /> Chỉ bản ghi bất
                thường</label
            ><label
                ><input v-model="onlyOpen" type="checkbox" /> Đang làm
                việc</label
            >
            <label
                >Kết quả xác minh<select
                    v-model="verificationResult"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="">Tất cả</option>
                    <option value="VERIFIED">Đã xác minh</option>
                    <option value="NEEDS_REVIEW">Cần xác minh</option>
                </select></label
            >
            <label
                >Sắp xếp<select
                    v-model="sort"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="newest">Mới nhất</option>
                    <option value="oldest">Cũ nhất</option>
                </select></label
            >
            <div v-if="can('departments.view')">
                Phòng ban<EntityPicker
                    v-model="department"
                    kind="departments"
                />
            </div>
            <div v-if="can('positions.view')">
                Chức vụ<EntityPicker v-model="position" kind="positions" />
            </div>
            <div v-if="permissions?.['events.view']?.length">
                Sự kiện<EventPicker v-model="event" />
            </div>
            <label v-if="event && schedules.length"
                >Lịch trình<select
                    v-model="schedule"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option :value="null">Tất cả</option>
                    <option
                        v-for="item in schedules"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.name }}
                    </option>
                </select></label
            >
            <label v-if="typeOptions.length"
                >Loại công việc<select
                    v-model="workType"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option :value="null">Tất cả</option>
                    <option
                        v-for="item in typeOptions"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.name }}
                    </option>
                </select></label
            >
            <button type="submit" class="text-left text-primary underline">
                Lọc
            </button>
        </form>
        <label
            >Trạng thái
            <select
                v-model="filterStatus"
                class="rounded-md border border-border bg-input p-2"
                @change="
                    page = 1;
                    load();
                "
            >
                <option value="">Tất cả</option>
                <option value="OPEN">Đang làm việc</option>
                <option value="PENDING_MANAGER">Chờ xác nhận</option>
                <option value="APPROVED">Đã duyệt</option>
            </select></label
        >
        <p v-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <button class="rounded-md bg-primary px-3 py-2 text-primary-foreground" @click="confirmSelected">Xác nhận các bản ghi đang chờ</button>
        <div v-if="loading" class="h-32 animate-pulse rounded-xl bg-muted" />
        <p
            v-else-if="!items.length"
            class="rounded-xl border border-border bg-card p-8 text-muted-foreground"
        >
            Chưa có dữ liệu chấm công.
        </p>
        <div v-else class="space-y-3">
            <article
                v-for="item in items"
                :key="item.id"
                class="space-y-1 rounded-xl border border-border bg-card p-5"
            >
                <h2 class="font-semibold">
                    <button class="text-primary" @click="showDetail(item)">
                        {{
                            item.employee?.name ||
                            'Nhân viên không còn hoạt động'
                        }}
                        {{
                            item.employee?.code
                                ? ` · ${item.employee.code}`
                                : ''
                        }}
                    </button>
                </h2>
                <p>
                    {{ formatTime(item.starts_at) }} –
                    {{
                        item.ends_at
                            ? formatTime(item.ends_at)
                            : 'Đang làm việc'
                    }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ item.work_type?.name || '—' }} ·
                    {{
                        item.event?.name ||
                        (item.event_restricted
                            ? 'Sự kiện ngoài phạm vi'
                            : 'Ngoài sự kiện')
                    }}
                    ·
                    {{ statusLabels[item.status] || item.status }}
                </p>
                <p class="text-sm">
                    {{ item.employee?.department?.name || '—' }} ·
                    {{ item.employee?.position?.name || '—' }} ·
                    {{ item.event_schedule?.name || '—' }} ·
                    {{
                        item.event_location?.venue?.name ||
                        item.location_name ||
                        '—'
                    }}
                </p>
                <p class="text-sm">
                    {{ duration(item) }} ·
                    {{
                        item.source === 'DIRECT'
                            ? 'Chấm công trực tiếp'
                            : item.source
                    }}
                    ·
                    {{
                        item.logs
                            .map(
                                (log) =>
                                    `${log.verification_method}: ${log.verification_result === 'VERIFIED' ? 'Đã xác minh' : 'Cần xác minh'}`,
                            )
                            .join(' · ') || 'Không có nhật ký'
                    }}
                </p>
                <p
                    v-if="item.warnings?.length"
                    class="text-sm text-destructive"
                >
                    Cần kiểm tra thông tin chấm công.
                </p>
                <div v-if="item.status === 'PENDING_MANAGER'" class="flex flex-wrap gap-2 pt-2">
                    <button class="rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground" @click="processRecord(item, 'confirm')">Xác nhận</button>
                    <button class="rounded-md border border-border px-3 py-1 text-sm" @click="processRecord(item, 'correction')">Yêu cầu bổ sung</button>
                    <button class="rounded-md border border-destructive px-3 py-1 text-sm text-destructive" @click="processRecord(item, 'reject')">Từ chối</button>
                </div>
                <div v-else-if="item.status === 'PENDING_HR'" class="flex flex-wrap gap-2 pt-2">
                    <button class="rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground" @click="processRecord(item, 'approve')">Phê duyệt</button>
                    <button class="rounded-md border border-border px-3 py-1 text-sm" @click="processRecord(item, 'return')">Trả về quản lý</button>
                    <button class="rounded-md border border-destructive px-3 py-1 text-sm text-destructive" @click="processRecord(item, 'reject')">Từ chối</button>
                </div>
            </article>
        </div>
        <section
            v-if="detail"
            class="space-y-2 rounded-xl border border-border bg-card p-5"
        >
            <div class="flex justify-between">
                <h2 class="font-semibold">Chi tiết chấm công</h2>
                <button class="text-primary" @click="detail = null">
                    Đóng
                </button>
            </div>
            <p>
                {{ formatTime(detail.record.starts_at) }} –
                {{
                    detail.record.ends_at
                        ? formatTime(detail.record.ends_at)
                        : 'Đang làm việc'
                }}
            </p>
            <p>
                {{ detail.record.employee?.name }} ·
                {{ detail.record.employee?.department?.name || '—' }} ·
                {{ detail.record.employee?.position?.name || '—' }}
            </p>
            <p>
                {{ detail.record.work_type?.name || '—' }} ·
                {{
                    detail.record.event?.name ||
                    (detail.record.event_restricted
                        ? 'Sự kiện ngoài phạm vi'
                        : 'Ngoài sự kiện')
                }}
                · {{ detail.record.event_schedule?.name || '—' }} ·
                {{
                    detail.record.event_location?.venue?.name ||
                    detail.record.location_name ||
                    '—'
                }}
            </p>
            <p v-if="detail.record.event_task">
                Công việc: {{ detail.record.event_task.name }}
            </p>
            <p>
                {{ duration(detail.record) }} ·
                {{ statusLabels[detail.record.status] || detail.record.status }}
            </p>
            <h3 class="font-semibold">Nhật ký gốc</h3>
            <p v-for="log in detail.logs" :key="log.id" class="text-sm">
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
            <h3 v-if="detail.activity?.data?.length" class="font-semibold">
                Hoạt động
            </h3>
            <p
                v-for="log in detail.activity?.data || []"
                :key="log.id"
                class="text-sm"
            >
                {{ formatTime(log.created_at) }} ·
                {{ log.actor || 'Người thực hiện' }} ·
                {{
                    log.action === 'attendance.check_in'
                        ? 'Bắt đầu làm việc'
                        : 'Kết thúc làm việc'
                }}
            </p>
            <p
                v-for="entry in detail.adjustments"
                :key="entry.id"
                class="text-sm"
            >
                Khai báo:
                <button
                    class="text-primary underline"
                    @click="selectedAdjustment = entry.id"
                >
                    {{ entry.reason }}
                </button>
                · {{ entry.status === 'PENDING' ? 'Chờ xử lý' : entry.status }}
            </p>
            <AdjustmentDetails
                v-if="selectedAdjustment"
                :id="selectedAdjustment"
                @close="selectedAdjustment = null"
            />
        </section>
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
    </div>
</template>
