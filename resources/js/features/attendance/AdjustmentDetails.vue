<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { formatTime, request } from '@/features/events/api';
import { adjustmentDetail } from '@/routes/management/attendance';
type Interval = {
    starts_at: string;
    ends_at: string | null;
    work_type?: { name: string } | null;
    event?: { name: string } | null;
    event_schedule?: { name: string } | null;
    event_location?: { venue?: { name: string } | null } | null;
    location_name?: string | null;
};
type Data = {
    adjustment: Interval & {
        type: string;
        reason: string;
        notes: string | null;
        status: string;
        has_overlap: boolean;
    };
    original: Interval | null;
    activity: {
        data?: {
            id: number;
            action: string;
            actor: string | null;
            created_at: string;
        }[];
    };
};
const props = defineProps<{ id: number }>();
const emit = defineEmits<{ close: [] }>();
const item = ref<Data | null>(null);
const error = ref('');
const loading = ref(true);
const typeLabels: Record<string, string> = {
    MISSING_IN: 'Quên bắt đầu',
    MISSING_OUT: 'Quên kết thúc',
    MISSING_BOTH: 'Quên cả hai',
    OFFLINE: 'Mất mạng hoặc không xác minh được',
    CORRECTION: 'Điều chỉnh thông tin',
    OTHER: 'Khác',
};
function seconds(interval: Interval | null) {
    return interval?.ends_at
        ? Math.floor(
              (Date.parse(interval.ends_at) - Date.parse(interval.starts_at)) /
                  1000,
          )
        : null;
}
function duration(value: number | null) {
    if (value === null) return 'Chưa kết thúc';
    const sign = value < 0 ? '−' : '';
    const absolute = Math.abs(value);
    return `${sign}${Math.floor(absolute / 3600)} giờ ${Math.floor((absolute % 3600) / 60)} phút`;
}
async function load() {
    loading.value = true;
    error.value = '';
    try {
        item.value = await request<Data>(adjustmentDetail.url(props.id));
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải chi tiết.';
    } finally {
        loading.value = false;
    }
}
watch(() => props.id, load);
onMounted(load);
</script>
<template>
    <section class="space-y-3 rounded-xl border border-border bg-card p-5">
        <div class="flex justify-between">
            <h2 class="font-semibold">Chi tiết yêu cầu điều chỉnh</h2>
            <button class="text-primary" @click="emit('close')">Đóng</button>
        </div>
        <p v-if="error" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-16 animate-pulse rounded-lg bg-muted" />
        <template v-else-if="item"
            ><p>
                Loại yêu cầu:
                {{ typeLabels[item.adjustment.type] || item.adjustment.type }}
            </p>
            <p v-if="item.original">
                Dữ liệu gốc: {{ formatTime(item.original.starts_at) }} –
                {{
                    item.original.ends_at
                        ? formatTime(item.original.ends_at)
                        : 'Đang làm việc'
                }}
                · {{ duration(seconds(item.original)) }}
            </p>
            <p v-else>Không có bản ghi gốc được phép xem.</p>
            <p v-if="item.original" class="text-sm">
                Công việc gốc: {{ item.original.work_type?.name || '—' }} ·
                {{ item.original.event?.name || '—' }} ·
                {{ item.original.event_schedule?.name || '—' }} ·
                {{
                    item.original.event_location?.venue?.name ||
                    item.original.location_name ||
                    '—'
                }}
            </p>
            <p>
                Đề xuất: {{ formatTime(item.adjustment.starts_at) }} –
                {{
                    item.adjustment.ends_at
                        ? formatTime(item.adjustment.ends_at)
                        : '—'
                }}
                · {{ duration(seconds(item.adjustment)) }}
            </p>
            <p class="text-sm">
                Thông tin đề xuất:
                {{ item.adjustment.work_type?.name || '—' }} ·
                {{ item.adjustment.event?.name || '—' }} ·
                {{ item.adjustment.event_schedule?.name || '—' }} ·
                {{ item.adjustment.location_name || '—' }}
            </p>
            <p
                v-if="
                    seconds(item.original) !== null &&
                    seconds(item.adjustment) !== null
                "
            >
                Chênh lệch:
                {{
                    duration(
                        seconds(item.adjustment)! - seconds(item.original)!,
                    )
                }}
            </p>
            <p>Lý do: {{ item.adjustment.reason }}</p>
            <p v-if="item.adjustment.notes">
                Ghi chú: {{ item.adjustment.notes }}
            </p>
            <p>
                Trạng thái:
                {{
                    item.adjustment.status === 'PENDING'
                        ? 'Chờ xử lý'
                        : item.adjustment.status
                }}
            </p>
            <p v-if="item.adjustment.has_overlap" class="text-destructive">
                Khoảng đề xuất trùng dữ liệu hiện có và cần xử lý.
            </p>
            <p
                v-for="log in item.activity?.data || []"
                :key="log.id"
                class="text-sm"
            >
                {{ formatTime(log.created_at) }} ·
                {{ log.actor || 'Người thực hiện' }} · Gửi yêu cầu điều chỉnh
            </p></template
        >
    </section>
</template>
