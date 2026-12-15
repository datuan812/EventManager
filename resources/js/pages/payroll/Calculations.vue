<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { onMounted, ref } from 'vue';
import { request } from '@/features/events/api';
type Result = { id: number; employee?: { name: string; code?: string | null }; period_starts_at: string; period_ends_at: string; status: string; total_seconds: number; hourly_amount: string; total_amount: string; warnings?: { message: string }[] | null; errors?: { message: string }[] | null };
const results = ref<Result[]>([]); const loading = ref(true); const error = ref('');
const permissions = usePage().props.auth.permissions;
const form = ref<{ employee_id: number | null; starts_at: string; ends_at: string }>({ employee_id: null, starts_at: '', ends_at: '' }); const selected = ref<Result | null>(null); const processing = ref(false);
const money = (value: string | number) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(Number(value));
const hours = (seconds: number) => `${Math.floor(seconds / 3600)} giờ ${Math.floor((seconds % 3600) / 60)} phút`;
async function load() { loading.value = true; try { results.value = (await request<{ data: Result[] }>('/management/payroll/calculations')).data; } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải kết quả.'; } finally { loading.value = false; } }
async function calculate() { if (!form.value.employee_id) { error.value = 'Vui lòng chọn nhân viên.'; return; } processing.value = true; error.value = ''; try { await request('/management/payroll/calculations', 'POST', { ...form.value, employee_id: Number(form.value.employee_id) }); await load(); } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tính tiền công.'; } finally { processing.value = false; } }
async function detail(item: Result) { try { selected.value = await request<Result>(`/management/payroll/calculations/${item.id}`); } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải chi tiết.'; } }
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-6xl space-y-6 px-5 py-8 sm:px-8">
        <Head title="Tính tiền công" />
        <div><h1 class="text-3xl font-bold">Tính tiền công</h1><p class="text-muted-foreground">Chỉ sử dụng khoảng làm việc đã HR duyệt. Kết quả chưa phải kỳ công đã chốt.</p></div>
        <p v-if="error" role="alert" class="rounded-md border border-destructive p-3 text-destructive">{{ error }}</p>
        <form class="grid gap-3 rounded-xl border border-border bg-card p-5 sm:grid-cols-4" @submit.prevent="calculate"><div><span class="text-sm font-medium">Nhân viên</span><EntityPicker v-if="permissions?.['employees.view']?.some((scope) => ['ALL', 'MANAGED', 'SELF'].includes(scope))" v-model="form.employee_id" kind="employees" /><p v-else class="text-sm text-muted-foreground">Bạn cần quyền xem nhân viên để chọn nhân viên.</p></div><label class="grid gap-2 text-sm font-medium">Bắt đầu kỳ tính công<input v-model="form.starts_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /></label><label class="grid gap-2 text-sm font-medium">Kết thúc kỳ tính công<input v-model="form.ends_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /></label><button :disabled="processing" class="rounded-md bg-primary px-3 py-2 text-primary-foreground">{{ processing ? 'Đang tính…' : 'Chạy tính toán' }}</button></form>
        <div v-if="loading" class="h-40 animate-pulse rounded-xl bg-muted" /><p v-else-if="!results.length" class="rounded-xl border border-border p-8 text-muted-foreground">Chưa có kết quả tính tiền công.</p>
        <div v-else class="space-y-3"><article v-for="item in results" :key="item.id" class="rounded-xl border border-border bg-card p-5"><button class="w-full text-left" @click="detail(item)"><div class="flex flex-wrap justify-between gap-2"><strong>{{ item.employee?.name || 'Nhân viên' }}</strong><span>{{ item.status }}</span></div><p class="text-sm text-muted-foreground">{{ item.period_starts_at }} – {{ item.period_ends_at }} · {{ hours(item.total_seconds) }}</p><p class="mt-2 font-semibold">{{ money(item.total_amount) }}</p><p v-if="item.warnings?.length" class="mt-2 text-sm text-amber-600">Có {{ item.warnings.length }} cảnh báo cần xem xét.</p><p v-if="item.errors?.length" class="mt-2 text-sm text-destructive">Có lỗi cấu hình.</p></button></article></div>
        <section v-if="selected" class="space-y-3 rounded-xl border border-border bg-card p-5"><div class="flex justify-between"><h2 class="font-semibold">Chi tiết kết quả #{{ selected.id }}</h2><button class="text-primary" @click="selected = null">Đóng</button></div><p>Trạng thái: {{ selected.status }} · Tiền theo khung giờ: {{ money(selected.hourly_amount) }}</p><p class="text-sm text-muted-foreground">Snapshot được lưu cùng kết quả để phục vụ tính lại và đối soát.</p></section>
    </div>
</template>
