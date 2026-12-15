<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { request } from '@/features/events/api';

type Rate = { id: number; employee?: { name: string; code?: string | null }; hourly_rate: string; currency: string; effective_from: string; effective_to?: string | null; status: string };
type Policy = { id: number; code: string; name: string; scope_type: string; priority: number; status: string; versions?: { id: number; version: number; status: string; effective_from: string }[] };
const tab = ref<'rates' | 'policies' | 'preview'>('rates');
const rates = ref<Rate[]>([]);
const policies = ref<Policy[]>([]);
const loading = ref(true);
const error = ref('');
const rateForm = ref({ employee_id: '', hourly_rate: '', currency: 'VND', effective_from: '', effective_to: '', status: 'ACTIVE', reason: '', notes: '' });
const policyForm = ref({ code: '', name: '', description: '', scope_type: 'COMPANY', priority: 0, status: 'DRAFT', effective_from: '' });
const previewForm = ref({ pay_policy_version_id: '', base_hourly_rate: '', starts_at: '', ends_at: '' });
const preview = ref<{ segments: { band: string; hours: number; rate: number; amount: number }[]; total_amount: number; notice: string } | null>(null);
const money = (value: string | number) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(Number(value));
async function load() {
    loading.value = true;
    try {
        const [rateResult, policyResult] = await Promise.all([
            request<{ data: Rate[] }>('/management/pay/rates'),
            request<{ data: Policy[] }>('/management/pay/policies'),
        ]);
        rates.value = rateResult.data;
        policies.value = policyResult.data;
    } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải cấu hình tiền công.'; }
    finally { loading.value = false; }
}
async function saveRate() {
    try { await request('/management/pay/rates', 'POST', { ...rateForm.value, employee_id: Number(rateForm.value.employee_id), hourly_rate: Number(rateForm.value.hourly_rate), priority: undefined }); await load(); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể lưu đơn giá.'; }
}
async function savePolicy() {
    try { await request('/management/pay/policies', 'POST', { ...policyForm.value, priority: Number(policyForm.value.priority) }); await load(); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể lưu chính sách.'; }
}
async function simulate() {
    try { preview.value = await request('/management/pay/preview', 'POST', { ...previewForm.value, pay_policy_version_id: Number(previewForm.value.pay_policy_version_id), base_hourly_rate: Number(previewForm.value.base_hourly_rate) }); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể mô phỏng.'; }
}
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-6xl space-y-6 px-5 py-8 sm:px-8">
        <Head title="Cấu hình tiền công" />
        <div><h1 class="text-3xl font-bold">Cấu hình tiền công</h1><p class="text-muted-foreground">Cấu hình nền tảng Hourly Payroll; chưa tạo bảng lương hay thanh toán.</p></div>
        <p v-if="error" role="alert" class="rounded-md border border-destructive p-3 text-destructive">{{ error }}</p>
        <nav class="flex flex-wrap gap-2 border-b border-border pb-2">
            <button v-for="item in [{ key: 'rates', label: 'Đơn giá nhân viên' }, { key: 'policies', label: 'Chính sách và khung giờ' }, { key: 'preview', label: 'Mô phỏng' }]" :key="item.key" class="rounded-md px-3 py-2" :class="tab === item.key ? 'bg-primary text-primary-foreground' : 'border border-border'" @click="tab = item.key as typeof tab">{{ item.label }}</button>
        </nav>
        <div v-if="loading" class="h-40 animate-pulse rounded-xl bg-muted" />
        <section v-else-if="tab === 'rates'" class="space-y-5">
            <form class="grid gap-3 rounded-xl border border-border bg-card p-5 sm:grid-cols-4" @submit.prevent="saveRate">
                <input v-model="rateForm.employee_id" required inputmode="numeric" placeholder="ID nhân viên" class="rounded-md border border-border bg-input p-2" />
                <input v-model="rateForm.hourly_rate" required type="number" min="0" step="0.01" placeholder="Đơn giá/giờ" class="rounded-md border border-border bg-input p-2" />
                <input v-model="rateForm.effective_from" required type="date" class="rounded-md border border-border bg-input p-2" />
                <input v-model="rateForm.effective_to" type="date" class="rounded-md border border-border bg-input p-2" />
                <input v-model="rateForm.reason" placeholder="Lý do thay đổi" class="rounded-md border border-border bg-input p-2 sm:col-span-3" />
                <button class="rounded-md bg-primary px-3 py-2 text-primary-foreground">Lưu đơn giá</button>
            </form>
            <p v-if="!rates.length" class="rounded-xl border border-border p-6 text-muted-foreground">Chưa có đơn giá được cấu hình.</p>
            <div v-for="rate in rates" :key="rate.id" class="rounded-xl border border-border bg-card p-4">{{ rate.employee?.name || `Nhân viên #${rate.id}` }} · <strong>{{ money(rate.hourly_rate) }}/giờ</strong> · {{ rate.effective_from }}{{ rate.effective_to ? ` – ${rate.effective_to}` : ' – hiện tại' }} · {{ rate.status }}</div>
        </section>
        <section v-else-if="tab === 'policies'" class="space-y-5">
            <form class="grid gap-3 rounded-xl border border-border bg-card p-5 sm:grid-cols-4" @submit.prevent="savePolicy">
                <input v-model="policyForm.code" required placeholder="Mã chính sách" class="rounded-md border border-border bg-input p-2" />
                <input v-model="policyForm.name" required placeholder="Tên chính sách" class="rounded-md border border-border bg-input p-2 sm:col-span-2" />
                <input v-model="policyForm.effective_from" type="date" required class="rounded-md border border-border bg-input p-2" />
                <select v-model="policyForm.scope_type" class="rounded-md border border-border bg-input p-2"><option value="COMPANY">Toàn công ty</option><option value="DEPARTMENT">Phòng ban</option><option value="POSITION">Chức vụ</option><option value="EMPLOYEE">Nhân viên</option></select>
                <input v-model="policyForm.priority" type="number" min="0" placeholder="Ưu tiên" class="rounded-md border border-border bg-input p-2" />
                <button class="rounded-md bg-primary px-3 py-2 text-primary-foreground">Lưu bản nháp</button>
            </form>
            <p v-if="!policies.length" class="rounded-xl border border-border p-6 text-muted-foreground">Chưa có chính sách tiền công.</p>
            <article v-for="policy in policies" :key="policy.id" class="rounded-xl border border-border bg-card p-4"><h2 class="font-semibold">{{ policy.name }} ({{ policy.code }})</h2><p class="text-sm text-muted-foreground">Phạm vi {{ policy.scope_type }} · Ưu tiên {{ policy.priority }} · {{ policy.status }}</p><p v-for="version in policy.versions" :key="version.id" class="mt-2 text-sm">Phiên bản {{ version.version }} · {{ version.effective_from }} · {{ version.status }}</p></article>
        </section>
        <section v-else class="space-y-5 rounded-xl border border-border bg-card p-5">
            <p class="text-sm text-muted-foreground">Kết quả chỉ là mô phỏng cấu hình, không tạo payroll và không thay đổi chấm công.</p>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="simulate"><input v-model="previewForm.pay_policy_version_id" required placeholder="ID phiên bản chính sách" class="rounded-md border border-border bg-input p-2" /><input v-model="previewForm.base_hourly_rate" required type="number" min="0" step="0.01" placeholder="Đơn giá cơ bản/giờ" class="rounded-md border border-border bg-input p-2" /><input v-model="previewForm.starts_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /><input v-model="previewForm.ends_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /><button class="rounded-md bg-primary px-3 py-2 text-primary-foreground sm:col-span-2">Mô phỏng</button></form>
            <div v-if="preview" class="space-y-2"><p class="font-semibold">Tổng mô phỏng: {{ money(preview.total_amount) }}</p><p class="text-sm text-muted-foreground">{{ preview.notice }}</p><div v-for="segment in preview.segments" :key="`${segment.band}-${segment.hours}`" class="rounded-md border border-border p-3">{{ segment.band }} · {{ segment.hours }} giờ × {{ money(segment.rate) }} = {{ money(segment.amount) }}</div></div>
        </section>
    </div>
</template>
