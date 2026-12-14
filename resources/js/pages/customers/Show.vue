<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import ContactsPanel from '@/features/customers/ContactsPanel.vue';
import { writeCustomer } from '@/features/customers/api';
import type { Customer } from '@/features/customers/types';
import { show, status } from '@/routes/management/customers';
import { customers } from '@/routes/workspace';
import { edit as editPage } from '@/routes/workspace/customers';
const props = defineProps<{ customerId: number }>();
const auth = usePage().props.auth;
const can = (action: string) =>
    auth.permissions?.['customers.' + action]?.includes('ALL') ?? false;
const customer = ref<Customer | null>(null);
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const tab = ref<'overview' | 'contacts'>('overview');
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(show.url(props.customerId), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải khách hàng.');
        customer.value = (await response.json()) as Customer;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải khách hàng.';
    } finally {
        loading.value = false;
    }
}
async function changeStatus() {
    if (
        !customer.value ||
        saving.value ||
        !window.confirm('Bạn muốn thay đổi trạng thái khách hàng?')
    )
        return;
    saving.value = true;
    try {
        await writeCustomer(status.url(props.customerId), 'PATCH', {
            status: customer.value.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE',
        });
        toast.success('Đã thay đổi trạng thái.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể đổi trạng thái.';
    } finally {
        saving.value = false;
    }
}
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8">
        <Head title="Hồ sơ khách hàng" />
        <nav class="text-sm text-muted-foreground">
            <Link :href="customers.url()" class="hover:underline"
                >Khách hàng</Link
            >
            / Hồ sơ
        </nav>
        <div
            v-if="loading"
            class="mt-6 h-40 animate-pulse rounded-xl bg-muted"
        />
        <p
            v-else-if="error && !customer"
            role="alert"
            class="mt-6 text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <template v-else-if="customer">
            <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold">{{ customer.name }}</h1>
                    <p class="mt-2 text-muted-foreground">
                        {{ customer.code }} ·
                        {{
                            customer.type === 'COMPANY'
                                ? 'Doanh nghiệp'
                                : 'Cá nhân'
                        }}
                        ·
                        {{
                            customer.status === 'ACTIVE'
                                ? 'Hoạt động'
                                : 'Ngừng hoạt động'
                        }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button v-if="can('update')" as-child variant="outline"
                        ><Link :href="editPage.url(customer.id)"
                            >Chỉnh sửa</Link
                        ></Button
                    ><Button
                        v-if="can('status')"
                        variant="outline"
                        :disabled="saving"
                        @click="changeStatus"
                        >{{
                            customer.status === 'ACTIVE'
                                ? 'Vô hiệu hóa'
                                : 'Kích hoạt'
                        }}</Button
                    >
                </div>
            </div>
            <p v-if="error" role="alert" class="mt-4 text-destructive">
                {{ error }}
            </p>
            <div class="mt-8 flex gap-5 border-b border-border">
                <button
                    class="pb-3"
                    :class="
                        tab === 'overview'
                            ? 'border-b-2 border-primary font-semibold text-primary'
                            : ''
                    "
                    @click="tab = 'overview'"
                >
                    Tổng quan</button
                ><button
                    class="pb-3"
                    :class="
                        tab === 'contacts'
                            ? 'border-b-2 border-primary font-semibold text-primary'
                            : ''
                    "
                    @click="tab = 'contacts'"
                >
                    Người liên hệ
                </button>
            </div>
            <div
                v-if="tab === 'overview'"
                class="mt-6 grid gap-4 rounded-2xl border border-border bg-card p-6 text-sm sm:grid-cols-2"
            >
                <p>
                    <strong>Tên doanh nghiệp:</strong>
                    {{ customer.company_name || '—' }}
                </p>
                <p>
                    <strong>Mã số thuế:</strong>
                    {{ customer.tax_number || '—' }}
                </p>
                <p>
                    <strong>Đại diện:</strong>
                    {{ customer.contact_name || '—' }}
                </p>
                <p><strong>Email:</strong> {{ customer.email || '—' }}</p>
                <p><strong>Điện thoại:</strong> {{ customer.phone || '—' }}</p>
                <p><strong>Website:</strong> {{ customer.website || '—' }}</p>
                <p><strong>Địa chỉ:</strong> {{ customer.address || '—' }}</p>
                <p><strong>Ghi chú:</strong> {{ customer.notes || '—' }}</p>
            </div>
            <div
                v-else
                class="mt-6 rounded-2xl border border-border bg-card p-6"
            >
                <ContactsPanel
                    :customer-id="customer.id"
                    :can-manage="can('manage-contacts')"
                />
            </div>
        </template>
    </div>
</template>
