<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/management/customers';
import { customers } from '@/routes/workspace';
import { show as customerPage } from '@/routes/workspace/customers';
import { dashboard } from '@/routes';
import type { Customer } from './types';

const props = defineProps<{ customer: Customer | null }>();
const canViewCustomers =
    usePage().props.auth.permissions?.['customers.view']?.includes('ALL') ??
    false;
const form = ref({
    code: props.customer?.code ?? '',
    name: props.customer?.name ?? '',
    type: props.customer?.type ?? 'INDIVIDUAL',
    company_name: props.customer?.company_name ?? '',
    contact_name: props.customer?.contact_name ?? '',
    phone: props.customer?.phone ?? '',
    email: props.customer?.email ?? '',
    address: props.customer?.address ?? '',
    tax_number: props.customer?.tax_number ?? '',
    website: props.customer?.website ?? '',
    notes: props.customer?.notes ?? '',
});
const baseline = ref(JSON.stringify(form.value));
const dirty = computed(() => JSON.stringify(form.value) !== baseline.value);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});
const error = ref('');
const beforeUnload = (event: BeforeUnloadEvent) => {
    if (dirty.value && !saving.value) event.preventDefault();
};
window.addEventListener('beforeunload', beforeUnload);
const stopBefore = router.on('before', (event) => {
    if (
        dirty.value &&
        !saving.value &&
        !window.confirm('Bạn có thay đổi chưa lưu. Rời khỏi trang?')
    )
        event.preventDefault();
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload);
    stopBefore();
});
async function save() {
    if (saving.value) return;
    saving.value = true;
    errors.value = {};
    error.value = '';
    try {
        const cookie = document.cookie
            .split('; ')
            .find((part) => part.startsWith('XSRF-TOKEN='));
        if (!cookie)
            throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        const response = await fetch(
            props.customer ? update.url(props.customer.id) : store.url(),
            {
                method: props.customer ? 'PUT' : 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(cookie.slice(11)),
                },
                body: JSON.stringify(form.value),
            },
        );
        if (!response.ok) {
            const body = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[]>;
            };
            errors.value = body.errors ?? {};
            throw new Error(body.message ?? 'Không thể lưu khách hàng.');
        }
        const customer = (await response.json()) as Customer;
        baseline.value = JSON.stringify(form.value);
        toast.success('Đã lưu khách hàng.');
        router.visit(
            canViewCustomers ? customerPage.url(customer.id) : dashboard.url(),
        );
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu khách hàng.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="save">
        <section
            v-for="group in [
                {
                    title: 'Thông tin cơ bản',
                    fields: [
                        { key: 'code', label: 'Mã khách hàng' },
                        { key: 'name', label: 'Tên khách hàng' },
                    ],
                },
                {
                    title: 'Thông tin doanh nghiệp',
                    fields: [
                        { key: 'company_name', label: 'Tên doanh nghiệp' },
                        { key: 'tax_number', label: 'Mã số thuế' },
                        { key: 'website', label: 'Website' },
                    ],
                },
                {
                    title: 'Thông tin liên hệ',
                    fields: [
                        { key: 'contact_name', label: 'Người đại diện' },
                        { key: 'phone', label: 'Điện thoại' },
                        { key: 'email', label: 'Email' },
                    ],
                },
                {
                    title: 'Địa chỉ',
                    fields: [{ key: 'address', label: 'Địa chỉ' }],
                },
                {
                    title: 'Ghi chú và trạng thái',
                    fields: [{ key: 'notes', label: 'Ghi chú' }],
                },
            ]"
            :key="group.title"
            class="rounded-2xl border border-border bg-card p-5"
        >
            <h2 class="mb-4 font-semibold">{{ group.title }}</h2>
            <div
                v-if="group.title === 'Thông tin cơ bản'"
                class="mb-4 grid gap-2"
            >
                <Label for="customer-type">Loại khách hàng</Label>
                <select
                    id="customer-type"
                    v-model="form.type"
                    class="h-9 rounded-md border border-border bg-input px-3 text-sm"
                >
                    <option value="INDIVIDUAL">Cá nhân</option>
                    <option value="COMPANY">Doanh nghiệp</option>
                </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="field in group.fields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="'customer-' + field.key">{{
                        field.label
                    }}</Label>
                    <Input
                        :id="'customer-' + field.key"
                        v-model="form[field.key as keyof typeof form]"
                        :required="field.key === 'name'"
                        :disabled="field.key === 'code'"
                        :placeholder="field.key === 'code' ? 'Tự động tạo khi lưu' : undefined"
                    />
                    <p
                        v-if="errors[field.key]"
                        class="text-sm text-destructive"
                    >
                        {{ errors[field.key][0] }}
                    </p>
                </div>
            </div>
            <p
                v-if="group.title === 'Ghi chú và trạng thái'"
                class="mt-3 text-sm text-muted-foreground"
            >
                Trạng thái:
                {{
                    customer
                        ? customer.status === 'ACTIVE'
                            ? 'Hoạt động'
                            : 'Ngừng hoạt động'
                        : 'Hoạt động'
                }}. Thay đổi trạng thái tại hồ sơ khách hàng.
            </p>
        </section>
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <div class="flex gap-3">
            <Button :disabled="saving">{{
                saving ? 'Đang lưu…' : 'Lưu khách hàng'
            }}</Button
            ><Button as-child variant="outline"
                ><Link :href="customers.url()">Hủy</Link></Button
            >
        </div>
    </form>
</template>
