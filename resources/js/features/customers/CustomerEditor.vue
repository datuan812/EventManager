<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/management/customers';
import { writeCustomer } from './api';
import type { Customer } from './types';

const props = defineProps<{ open: boolean; customer: Customer | null }>();
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>();
const form = ref({
    code: '',
    name: '',
    type: 'INDIVIDUAL',
    company_name: '',
    contact_name: '',
    phone: '',
    email: '',
    address: '',
    tax_number: '',
    website: '',
    notes: '',
});
const error = ref('');
const saving = ref(false);
watch(
    () => [props.open, props.customer] as const,
    () => {
        if (!props.open) return;
        const c = props.customer;
        form.value = {
            code: c?.code ?? '',
            name: c?.name ?? '',
            type: c?.type ?? 'INDIVIDUAL',
            company_name: c?.company_name ?? '',
            contact_name: c?.contact_name ?? '',
            phone: c?.phone ?? '',
            email: c?.email ?? '',
            address: c?.address ?? '',
            tax_number: c?.tax_number ?? '',
            website: c?.website ?? '',
            notes: c?.notes ?? '',
        };
        error.value = '';
    },
);
async function save() {
    saving.value = true;
    error.value = '';
    try {
        await writeCustomer(
            props.customer ? update.url(props.customer.id) : store.url(),
            props.customer ? 'PUT' : 'POST',
            form.value,
        );
        emit('update:open', false);
        emit('saved');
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
    <Dialog :open="open" @update:open="!saving && emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader
                ><DialogTitle>{{
                    customer ? 'Chỉnh sửa khách hàng' : 'Thêm khách hàng'
                }}</DialogTitle
                ><DialogDescription
                    >Nhập thông tin khách hàng và liên hệ.</DialogDescription
                ></DialogHeader
            >
            <form class="space-y-4" @submit.prevent="save">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="customer-code">Mã khách hàng</Label
                        ><Input
                            id="customer-code"
                            v-model="form.code"
                            disabled
                            placeholder="Tự động tạo khi lưu"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-name">Tên khách hàng</Label
                        ><Input
                            id="customer-name"
                            v-model="form.name"
                            required
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-type">Loại khách hàng</Label
                        ><select
                            id="customer-type"
                            v-model="form.type"
                            class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                        >
                            <option value="INDIVIDUAL">Cá nhân</option>
                            <option value="COMPANY">Doanh nghiệp</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-company">Tên doanh nghiệp</Label
                        ><Input
                            id="customer-company"
                            v-model="form.company_name"
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-contact">Người đại diện</Label
                        ><Input
                            id="customer-contact"
                            v-model="form.contact_name"
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-phone">Điện thoại</Label
                        ><Input
                            id="customer-phone"
                            v-model="form.phone"
                            maxlength="32"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-email">Email</Label
                        ><Input
                            id="customer-email"
                            v-model="form.email"
                            type="email"
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-tax">Mã số thuế</Label
                        ><Input
                            id="customer-tax"
                            v-model="form.tax_number"
                            maxlength="32"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-site">Website</Label
                        ><Input
                            id="customer-site"
                            v-model="form.website"
                            type="url"
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer-address">Địa chỉ</Label
                        ><Input id="customer-address" v-model="form.address" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="customer-notes">Ghi chú</Label
                    ><textarea
                        id="customer-notes"
                        v-model="form.notes"
                        class="min-h-20 rounded-md border border-[var(--border-strong)] bg-[var(--input)] p-3 text-sm"
                    />
                </div>
                <p v-if="error" role="alert" class="text-sm text-destructive">
                    {{ error }}
                </p>
                <DialogFooter
                    ><Button :disabled="saving">{{
                        saving ? 'Đang lưu…' : 'Lưu'
                    }}</Button></DialogFooter
                >
            </form>
        </DialogContent>
    </Dialog>
</template>
