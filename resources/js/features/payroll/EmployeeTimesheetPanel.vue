<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { request } from '@/features/events/api';
const props = defineProps<{ employeeId: number }>();
const month = ref(new Date().toISOString().slice(0, 7)); const data = ref<any>(null); const loading = ref(false); const error = ref('');
const hours = (s: number) => `${Math.floor(s / 3600)} giờ ${Math.floor((s % 3600) / 60)} phút`;
const money = (v: unknown) => v === null || v === undefined ? 'Chưa xác định' : new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(Number(v));
const statusLabels: Record<string, string> = {
    UNCALCULATED: 'Chưa tính tiền',
    PROVISIONAL: 'Tạm tính',
    COMPLETED: 'Đã tính',
    CALCULATED: 'Đã tính',
    ERROR: 'Có lỗi',
    FAILED: 'Tính không thành công',
    STALE: 'Cần tính lại',
    SUPERSEDED: 'Đã thay thế',
    OPEN: 'Đang làm việc',
    PENDING_MANAGER: 'Chờ quản lý xác nhận',
    MANAGER_CONFIRMED: 'Quản lý đã xác nhận',
    PENDING_HR: 'Chờ nhân sự duyệt',
    APPROVED: 'Đã duyệt',
    NEEDS_CORRECTION: 'Cần điều chỉnh',
    REJECTED: 'Không được duyệt',
    LOCKED: 'Đã khóa',
};
const statusLabel = (value: string | null | undefined): string => value ? (statusLabels[value] ?? 'Trạng thái chưa xác định') : 'Chưa xác định';
async function load(): Promise<void> { loading.value = true; error.value = ''; try { data.value = await request(`/management/timesheets/${props.employeeId}?month=${month.value}`); } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải bảng công.'; } finally { loading.value = false; } }
onMounted(load);
</script>
<template>
    <div class="space-y-5 p-5 sm:p-6"><div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-semibold">Bảng công & thu nhập</h2><input v-model="month" aria-label="Chọn tháng bảng công" type="month" class="rounded-md border border-border bg-input p-2 text-sm" @change="load" /></div><p v-if="error" class="text-sm text-destructive">{{ error }} <button class="underline" @click="load">Thử lại</button></p><div v-if="loading" class="h-24 animate-pulse rounded-xl bg-muted" /><template v-else-if="data"><div class="grid gap-3 sm:grid-cols-4"><div v-for="(value, label) in { 'Đã ghi nhận': data.timesheet.summary.recorded_seconds, 'Đã duyệt': data.timesheet.summary.approved_seconds, 'Chờ duyệt': data.timesheet.summary.pending_seconds, 'Khoảng mở': data.timesheet.summary.open_count }" :key="label" class="rounded-lg border border-border p-3"><p class="text-xs text-muted-foreground">{{ label }}</p><strong>{{ label === 'Khoảng mở' ? value : hours(value) }}</strong></div></div><div v-if="data.earnings" class="rounded-lg border border-border p-4"><div class="flex justify-between"><span>Trạng thái tính tiền</span><strong>{{ statusLabel(data.earnings.status) }}</strong></div><div class="mt-2 flex justify-between"><span>Thu nhập đã xác định</span><strong>{{ money(data.earnings.earnings?.total_amount) }}</strong></div><p v-if="data.earnings.calculation?.warnings?.length" class="mt-2 text-sm text-amber-600">Có khoản cần bổ sung cấu hình.</p></div><div class="overflow-x-auto rounded-lg border border-border"><table class="w-full text-left text-sm"><thead class="bg-muted text-muted-foreground"><tr class="border-b border-border"><th class="p-3">Bắt đầu</th><th class="p-3">Kết thúc</th><th class="p-3">Trạng thái</th><th class="p-3">Thời lượng</th><th class="p-3">Điều chỉnh</th></tr></thead><tbody><tr v-for="record in data.timesheet.records" :key="record.id" class="border-b border-border"><td class="p-3">{{ record.starts_at }}</td><td class="p-3">{{ record.ends_at || 'Đang mở' }}</td><td class="p-3">{{ statusLabel(record.status) }}</td><td class="p-3">{{ hours(record.duration_seconds) }}</td><td class="p-3"><a href="/workspace/attendance-adjustments" class="text-primary hover:underline">Gửi yêu cầu</a></td></tr></tbody></table></div></template></div>
</template>
