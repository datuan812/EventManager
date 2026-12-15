<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { onMounted, ref } from 'vue';
import { request } from '@/features/events/api';
import EntityPicker from '@/features/employees/EntityPicker.vue';

type Rate = { id: number; employee?: { name: string; code?: string | null }; hourly_rate: string; currency: string; effective_from: string; effective_to?: string | null; status: string };
type Policy = { id: number; code: string; name: string; scope_type: string; priority: number; status: string; versions?: { id: number; version: number; status: string; effective_from: string }[] };
const tab = ref<'rates' | 'policies' | 'preview'>('rates');
const rates = ref<Rate[]>([]);
const policies = ref<Policy[]>([]);
const loading = ref(true);
const rateOpen = ref(false);
const policyOpen = ref(false);
const saving = ref(false);
const permissions = usePage().props.auth.permissions;
const can = (permission: string) => permissions?.[permission]?.includes('ALL') ?? false;
const error = ref('');
const rateForm = ref<{ employee_id: number | null; hourly_rate: string; currency: string; effective_from: string; effective_to: string; status: string; reason: string; notes: string }>({ employee_id: null, hourly_rate: '', currency: 'VND', effective_from: '', effective_to: '', status: 'ACTIVE', reason: '', notes: '' });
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
    if (saving.value) return;
    if (!rateForm.value.employee_id) { error.value = 'Vui lòng chọn nhân viên.'; return; }
    saving.value = true; error.value = '';
    try { await request('/management/pay/rates', 'POST', { ...rateForm.value, employee_id: Number(rateForm.value.employee_id), hourly_rate: Number(rateForm.value.hourly_rate), priority: undefined }); rateOpen.value = false; await load(); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể lưu đơn giá.'; }
    finally { saving.value = false; }
}
async function savePolicy() {
    if (saving.value) return;
    saving.value = true; error.value = '';
    try { await request('/management/pay/policies', 'POST', { ...policyForm.value, priority: Number(policyForm.value.priority) }); policyOpen.value = false; await load(); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể lưu chính sách.'; }
    finally { saving.value = false; }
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
        <p v-if="error && !rateOpen && !policyOpen" role="alert" class="rounded-md border border-destructive p-3 text-destructive">{{ error }}</p>
        <nav class="flex flex-wrap gap-2 border-b border-border pb-2">
            <button v-for="item in [{ key: 'rates', label: 'Đơn giá nhân viên' }, { key: 'policies', label: 'Chính sách và khung giờ' }, { key: 'preview', label: 'Mô phỏng' }]" :key="item.key" class="rounded-md px-3 py-2" :class="tab === item.key ? 'bg-primary text-primary-foreground' : 'border border-border'" @click="tab = item.key as typeof tab">{{ item.label }}</button>
        </nav>
        <div v-if="loading" class="h-40 animate-pulse rounded-xl bg-muted" />
        <section v-else-if="tab === 'rates'" class="space-y-5">
            <div class="flex justify-end"><Button v-if="can('pay-rates.create')" @click="error = ''; rateOpen = true">Thêm đơn giá</Button></div>
            <Dialog :open="rateOpen" @update:open="!saving && (rateOpen = $event)"><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl"><DialogHeader><DialogTitle>Thêm đơn giá nhân viên</DialogTitle><DialogDescription>Nhập đơn giá và thời gian áp dụng.</DialogDescription></DialogHeader>
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="saveRate">
                <div class="space-y-2 sm:col-span-2"><label class="text-sm font-medium">Nhân viên</label><EntityPicker v-if="permissions?.['employees.view']?.some((scope) => ['ALL', 'MANAGED', 'SELF'].includes(scope))" v-model="rateForm.employee_id" kind="employees" /><p v-else class="text-sm text-muted-foreground">Bạn cần quyền xem nhân viên để chọn nhân viên.</p></div>
                <label class="grid gap-2 text-sm font-medium sm:col-span-2">Đơn giá mỗi giờ (VND)
                    <input v-model="rateForm.hourly_rate" required type="number" min="0" step="0.01" placeholder="Nhập đơn giá" class="rounded-md border border-border bg-input p-2" />
                </label>
                <label class="grid content-start gap-2 text-sm font-medium">Ngày bắt đầu áp dụng <span class="sr-only">(bắt buộc)</span>
                    <input v-model="rateForm.effective_from" required type="date" class="rounded-md border border-border bg-input p-2" />
                </label>
                <label class="grid content-start gap-2 text-sm font-medium">Ngày kết thúc áp dụng
                    <input v-model="rateForm.effective_to" type="date" class="rounded-md border border-border bg-input p-2" />
                    <span class="text-xs font-normal text-muted-foreground">Để trống nếu chưa xác định ngày kết thúc.</span>
                </label>
                <label class="grid gap-2 text-sm font-medium sm:col-span-2">Lý do thay đổi
                    <input v-model="rateForm.reason" placeholder="Nhập lý do (không bắt buộc)" class="rounded-md border border-border bg-input p-2" />
                </label>
                <p v-if="error" role="alert" class="text-sm text-destructive sm:col-span-2">{{ error }}</p>
                <DialogFooter class="sm:col-span-2"><Button type="button" variant="outline" :disabled="saving" @click="rateOpen = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</Button></DialogFooter>
            </form></DialogContent></Dialog>
            <p v-if="!rates.length" class="rounded-xl border border-border p-6 text-muted-foreground">Chưa có đơn giá được cấu hình.</p>
            <div v-for="rate in rates" :key="rate.id" class="rounded-xl border border-border bg-card p-4">{{ rate.employee?.name || `Nhân viên #${rate.id}` }} · <strong>{{ money(rate.hourly_rate) }}/giờ</strong> · {{ rate.effective_from }}{{ rate.effective_to ? ` – ${rate.effective_to}` : ' – hiện tại' }} · {{ rate.status }}</div>
        </section>
        <section v-else-if="tab === 'policies'" class="space-y-5">
            <div class="flex justify-end"><Button v-if="can('pay-policies.create')" @click="error = ''; policyOpen = true">Thêm chính sách</Button></div>
            <Dialog :open="policyOpen" @update:open="!saving && (policyOpen = $event)"><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl"><DialogHeader><DialogTitle>Thêm chính sách tiền công</DialogTitle><DialogDescription>Nhập thông tin chính sách và ngày áp dụng.</DialogDescription></DialogHeader>
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="savePolicy">
                <input v-model="policyForm.code" required placeholder="Mã chính sách" class="rounded-md border border-border bg-input p-2" />
                <input v-model="policyForm.name" required placeholder="Tên chính sách" class="rounded-md border border-border bg-input p-2 sm:col-span-2" />
                <label class="grid gap-2 text-sm font-medium">Ngày bắt đầu áp dụng chính sách<input v-model="policyForm.effective_from" type="date" required class="rounded-md border border-border bg-input p-2" /></label>
                <select v-model="policyForm.scope_type" class="rounded-md border border-border bg-input p-2"><option value="COMPANY">Toàn công ty</option><option value="DEPARTMENT">Phòng ban</option><option value="POSITION">Chức vụ</option><option value="EMPLOYEE">Nhân viên</option></select>
                <input v-model="policyForm.priority" type="number" min="0" placeholder="Ưu tiên" class="rounded-md border border-border bg-input p-2" />
                <p v-if="error" role="alert" class="text-sm text-destructive sm:col-span-2">{{ error }}</p>
                <DialogFooter class="sm:col-span-2"><Button type="button" variant="outline" :disabled="saving" @click="policyOpen = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu bản nháp' }}</Button></DialogFooter>
            </form></DialogContent></Dialog>
            <p v-if="!policies.length" class="rounded-xl border border-border p-6 text-muted-foreground">Chưa có chính sách tiền công.</p>
            <article v-for="policy in policies" :key="policy.id" class="rounded-xl border border-border bg-card p-4"><h2 class="font-semibold">{{ policy.name }} ({{ policy.code }})</h2><p class="text-sm text-muted-foreground">Phạm vi {{ policy.scope_type }} · Ưu tiên {{ policy.priority }} · {{ policy.status }}</p><p v-for="version in policy.versions" :key="version.id" class="mt-2 text-sm">Phiên bản {{ version.version }} · {{ version.effective_from }} · {{ version.status }}</p></article>
        </section>
        <section v-else class="space-y-5 rounded-xl border border-border bg-card p-5">
            <p class="text-sm text-muted-foreground">Kết quả chỉ là mô phỏng cấu hình, không tạo payroll và không thay đổi chấm công.</p>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="simulate"><input v-model="previewForm.pay_policy_version_id" required placeholder="ID phiên bản chính sách" class="rounded-md border border-border bg-input p-2" /><input v-model="previewForm.base_hourly_rate" required type="number" min="0" step="0.01" placeholder="Đơn giá cơ bản/giờ" class="rounded-md border border-border bg-input p-2" /><label class="grid gap-2 text-sm font-medium">Thời điểm bắt đầu mô phỏng<input v-model="previewForm.starts_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /></label><label class="grid gap-2 text-sm font-medium">Thời điểm kết thúc mô phỏng<input v-model="previewForm.ends_at" required type="datetime-local" class="rounded-md border border-border bg-input p-2" /></label><button class="rounded-md bg-primary px-3 py-2 text-primary-foreground sm:col-span-2">Mô phỏng</button></form>
            <div v-if="preview" class="space-y-2"><p class="font-semibold">Tổng mô phỏng: {{ money(preview.total_amount) }}</p><p class="text-sm text-muted-foreground">{{ preview.notice }}</p><div v-for="segment in preview.segments" :key="`${segment.band}-${segment.hours}`" class="rounded-md border border-border p-3">{{ segment.band }} · {{ segment.hours }} giờ × {{ money(segment.rate) }} = {{ money(segment.amount) }}</div></div>
        </section>
    </div>
</template>
