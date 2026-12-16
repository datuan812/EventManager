<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { CalendarCheck, Clock3, Filter } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatTime, request } from '@/features/events/api';
import {
    adjustmentsManagement,
    records,
    recordsDetail,
} from '@/routes/management/attendance';
import AdjustmentDetails from '@/features/attendance/AdjustmentDetails.vue';
const props = defineProps<{ eventId?: number; employeeId?: number }>();
type Row = {
    id: number;
    employee?: { name: string } | null;
    starts_at: string;
    ends_at: string | null;
    status: string;
    warnings: string[] | null;
    work_type?: { name: string } | null;
};
const items = ref<Row[]>([]);
const page = ref(1);
const last = ref(1);
const loading = ref(true);
const error = ref('');
const totalSeconds = ref(0);
const from = ref('');
const to = ref('');
const employeeFilter = ref('');
const selected = ref<number | null>(null);
const detail = ref<{
    logs: {
        id: number;
        action: string;
        recorded_at: string;
        verification_method: string;
        verification_result: string;
    }[];
} | null>(null);
const adjustments = ref<{ id: number; reason: string; status: string }[]>([]);
const canAdjust =
    usePage().props.auth.permissions?.['attendance-adjustments.view']?.some(
        (scope) => ['ALL', 'MANAGED', 'SELF'].includes(scope),
    ) ?? false;
const statusLabels: Record<string, string> = {
    OPEN: 'Đang làm việc',
    PENDING_MANAGER: 'Chờ quản lý xác nhận',
    PENDING_HR: 'Chờ HR duyệt',
    APPROVED: 'Đã duyệt',
    NEEDS_CORRECTION: 'Cần điều chỉnh',
    REJECTED: 'Không được duyệt',
    LOCKED: 'Đã khóa',
};
function duration(item: Row): string {
    if (!item.ends_at) return 'Đang làm việc';
    const seconds = Math.max(
        0,
        Math.floor(
            (Date.parse(item.ends_at) - Date.parse(item.starts_at)) / 1000,
        ),
    );
    return `${Math.floor(seconds / 3600)} giờ ${Math.floor((seconds % 3600) / 60)} phút`;
}
async function showDetail(id: number) {
    try {
        detail.value = await request<typeof detail.value>(
            recordsDetail.url(id),
        );
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải chi tiết.';
    }
}
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            data: Row[];
            last_page: number;
            statistics: { recorded_seconds: number | null };
        }>(
            records.url({
                query: {
                    event_id: props.eventId,
                    employee_id: props.employeeId,
                    page: page.value,
                    search: employeeFilter.value || undefined,
                    from: from.value
                        ? `${from.value}T00:00:00+07:00`
                        : undefined,
                    to: to.value ? `${to.value}T00:00:00+07:00` : undefined,
                },
            }),
        );
        items.value = result.data;
        last.value = result.last_page;
        totalSeconds.value = Number(result.statistics.recorded_seconds || 0);
        if (canAdjust && props.employeeId) {
            adjustments.value = (
                await request<{ data: typeof adjustments.value }>(
                    adjustmentsManagement.url({
                        query: {
                            employee_id: props.employeeId,
                            from: from.value
                                ? `${from.value}T00:00:00+07:00`
                                : undefined,
                            to: to.value
                                ? `${to.value}T00:00:00+07:00`
                                : undefined,
                        },
                    }),
                )
            ).data;
        }
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải chấm công.';
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>
<template>
    <section class="space-y-6 p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold">Thời gian làm việc thực tế</h2>
                <p class="mt-1 text-sm text-muted-foreground">Dữ liệu chấm công độc lập với lịch phân công dự kiến.</p>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-border bg-muted/50 px-4 py-3">
                <Clock3 class="size-5 text-primary" aria-hidden="true" />
                <div><p class="text-xs text-muted-foreground">Tổng thời gian đã ghi nhận</p><p class="mt-0.5 text-sm font-semibold">{{ Math.floor(totalSeconds / 3600) }} giờ {{ Math.floor((totalSeconds % 3600) / 60) }} phút</p></div>
            </div>
        </div>
        <form
            class="flex flex-wrap items-end gap-3 rounded-xl border border-border bg-muted/30 p-4"
            @submit.prevent="
                page = 1;
                load();
            "
        >
            <label class="grid min-w-[180px] flex-1 gap-2 text-sm font-medium"
                >Từ ngày<input
                    v-model="from"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label class="grid min-w-[180px] flex-1 gap-2 text-sm font-medium"
                >Đến trước ngày<input
                    v-model="to"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label v-if="eventId" class="grid min-w-[180px] flex-1 gap-2 text-sm font-medium"
                >Nhân viên<input
                    v-model="employeeFilter"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><Button type="submit"><Filter class="size-4" aria-hidden="true" /> Lọc</Button>
        </form>
        <p v-if="error" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-16 animate-pulse rounded-lg bg-muted" />
        <div v-else-if="!items.length" class="flex flex-col items-center rounded-xl border border-dashed border-border px-4 py-10 text-center">
            <div class="grid size-11 place-items-center rounded-xl bg-muted text-muted-foreground"><CalendarCheck class="size-5" aria-hidden="true" /></div>
            <p class="mt-3 text-sm font-semibold">Chưa có dữ liệu chấm công</p>
            <p class="mt-1 text-sm text-muted-foreground">Không tìm thấy thời gian làm việc trong khoảng đã chọn.</p>
        </div>
        <article
            v-for="item in items"
            :key="item.id"
            class="rounded-lg border border-border p-3"
        >
            <p>
                <button class="text-primary" @click="showDetail(item.id)">
                    {{ item.employee?.name || 'Nhân viên không còn hoạt động' }}
                </button>
                ·
                {{ item.work_type?.name || '—' }}
            </p>
            <p class="text-sm">
                {{ formatTime(item.starts_at) }} –
                {{ item.ends_at ? formatTime(item.ends_at) : 'Đang làm việc' }}
                · {{ duration(item) }} ·
                {{ statusLabels[item.status] || item.status }}
                <span v-if="item.warnings?.length">· Cần xác minh</span>
            </p>
        </article>
        <section
            v-if="detail"
            class="space-y-1 rounded-lg border border-border p-3"
        >
            <div class="flex justify-between">
                <h3 class="font-semibold">Nhật ký chấm công</h3>
                <button class="text-primary" @click="detail = null">
                    Đóng
                </button>
            </div>
            <p v-for="log in detail.logs" :key="log.id" class="text-sm">
                {{ formatTime(log.recorded_at) }} ·
                {{ log.action === 'CHECK_IN' ? 'Bắt đầu' : 'Kết thúc' }} ·
                {{ log.verification_method }} ·
                {{
                    log.verification_result === 'VERIFIED'
                        ? 'Đã xác minh'
                        : 'Cần xác minh'
                }}
            </p>
        </section>
        <section v-if="adjustments.length" class="space-y-1">
            <h3 class="font-semibold">Yêu cầu điều chỉnh</h3>
            <button
                v-for="item in adjustments"
                :key="item.id"
                class="block text-left text-primary"
                @click="selected = item.id"
            >
                {{ item.reason }} ·
                {{ item.status === 'PENDING' ? 'Chờ xử lý' : item.status }}
            </button>
        </section>
        <AdjustmentDetails
            v-if="selected"
            :id="selected"
            @close="selected = null"
        />
        <div v-if="last > 1" class="flex items-center justify-end gap-3 text-sm text-muted-foreground">
            <button class="rounded-md px-2 py-1 hover:bg-accent disabled:opacity-50"
                :disabled="page <= 1"
                @click="
                    page--;
                    load();
                "
            >
                Trước</button
            ><span>{{ page }} / {{ last }}</span
            ><button class="rounded-md px-2 py-1 hover:bg-accent disabled:opacity-50"
                :disabled="page >= last"
                @click="
                    page++;
                    load();
                "
            >
                Sau
            </button>
        </div>
    </section>
</template>
