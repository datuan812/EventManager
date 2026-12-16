<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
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
import { index, store, update } from '@/routes/management/customers/contacts';
import { writeCustomer } from './api';
import type { Contact } from './types';

const props = defineProps<{ customerId: number; canManage: boolean }>();
const contacts = ref<Contact[]>([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(true);
const error = ref('');
const open = ref(false);
const selected = ref<Contact | null>(null);
const saving = ref(false);
const confirmPrimaryOpen = ref(false);
const form = ref({
    name: '',
    position: '',
    phone: '',
    email: '',
    notes: '',
    is_primary: false,
    status: 'ACTIVE',
});
const controller = new AbortController();
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            index.url(props.customerId, { query: { page: page.value } }),
            {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            },
        );
        if (!response.ok) throw new Error('Không thể tải người liên hệ.');
        const result = (await response.json()) as {
            data: Contact[];
            last_page: number;
        };
        contacts.value = result.data;
        lastPage.value = result.last_page;
    } catch (reason) {
        if (!controller.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải người liên hệ.';
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}
function edit(contact: Contact | null) {
    selected.value = contact;
    form.value = {
        name: contact?.name ?? '',
        position: contact?.position ?? '',
        phone: contact?.phone ?? '',
        email: contact?.email ?? '',
        notes: contact?.notes ?? '',
        is_primary: contact?.is_primary ?? false,
        status: contact?.status ?? 'ACTIVE',
    };
    error.value = '';
    open.value = true;
}
async function save() {
    if (saving.value) return;
    if (
        form.value.is_primary &&
        form.value.status === 'ACTIVE' &&
        !selected.value?.is_primary
    ) {
        confirmPrimaryOpen.value = true;
        return;
    }
    await saveContact();
}
async function saveContact() {
    if (saving.value) return;
    confirmPrimaryOpen.value = false;
    saving.value = true;
    error.value = '';
    try {
        await writeCustomer(
            selected.value
                ? update.url({
                      customer: props.customerId,
                      contact: selected.value.id,
                  })
                : store.url(props.customerId),
            selected.value ? 'PUT' : 'POST',
            form.value,
        );
        open.value = false;
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu người liên hệ.';
    } finally {
        saving.value = false;
    }
}
function changePage(next: number) {
    page.value = next;
    void load();
}
onMounted(load);
onBeforeUnmount(() => controller.abort());
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-semibold">Người liên hệ</h3>
            <Button v-if="canManage" variant="outline" @click="edit(null)"
                >Thêm liên hệ</Button
            >
        </div>
        <p v-if="error && !open" role="alert" class="text-sm text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <p v-if="loading" class="animate-pulse text-sm text-muted-foreground">
            Đang tải…
        </p>
        <p v-else-if="!contacts.length" class="text-sm text-muted-foreground">
            Chưa có người liên hệ.
        </p>
        <div
            v-else
            class="divide-y divide-border rounded-xl border border-border"
        >
            <div
                v-for="contact in contacts"
                :key="contact.id"
                class="flex flex-wrap items-start justify-between gap-3 p-4"
            >
                <div>
                    <p class="text-sm font-semibold">
                        {{ contact.name }}
                        <span
                            v-if="
                                contact.is_primary &&
                                contact.status === 'ACTIVE'
                            "
                            class="text-xs text-primary"
                            >· Liên hệ chính</span
                        >
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ contact.position || 'Chưa có chức vụ' }} ·
                        {{ contact.phone || 'Chưa có số điện thoại' }} ·
                        {{ contact.email || 'Chưa có email' }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{
                            contact.status === 'ACTIVE'
                                ? 'Hoạt động'
                                : 'Ngừng hoạt động'
                        }}
                    </p>
                </div>
                <button
                    v-if="canManage"
                    class="text-sm font-semibold text-primary hover:underline"
                    @click="edit(contact)"
                >
                    Chỉnh sửa
                </button>
            </div>
        </div>
        <div v-if="lastPage > 1" class="flex justify-end gap-3 text-sm">
            <button :disabled="page <= 1" @click="changePage(page - 1)">
                Trước</button
            ><span>{{ page }} / {{ lastPage }}</span
            ><button :disabled="page >= lastPage" @click="changePage(page + 1)">
                Sau
            </button>
        </div>
        <Dialog :open="open" @update:open="!saving && (open = $event)"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>{{
                        selected ? 'Chỉnh sửa liên hệ' : 'Thêm liên hệ'
                    }}</DialogTitle
                    ><DialogDescription
                        >Thông tin người liên hệ của khách
                        hàng.</DialogDescription
                    ></DialogHeader
                >
                <form class="space-y-3" @submit.prevent="save">
                    <div class="grid gap-2">
                        <Label for="contact-name">Họ tên</Label
                        ><Input
                            id="contact-name"
                            v-model="form.name"
                            required
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-position">Chức vụ</Label
                        ><Input id="contact-position" v-model="form.position" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-phone">Điện thoại</Label
                        ><Input id="contact-phone" v-model="form.phone" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-email">Email</Label
                        ><Input
                            id="contact-email"
                            v-model="form.email"
                            type="email"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-status">Trạng thái</Label
                        ><select
                            id="contact-status"
                            v-model="form.status"
                            class="rounded-md border border-[var(--border-strong)] bg-[var(--input)] p-2 text-sm"
                        >
                            <option value="ACTIVE">Hoạt động</option>
                            <option value="INACTIVE">Ngừng hoạt động</option>
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.is_primary"
                            type="checkbox"
                            :disabled="form.status !== 'ACTIVE'"
                            class="accent-primary"
                        />Liên hệ chính</label
                    >
                    <div class="grid gap-2">
                        <Label for="contact-notes">Ghi chú</Label
                        ><Input id="contact-notes" v-model="form.notes" />
                    </div>
                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ error }}
                    </p>
                    <DialogFooter
                        ><Button :disabled="saving">{{
                            saving ? 'Đang lưu…' : 'Lưu'
                        }}</Button></DialogFooter
                    >
                </form></DialogContent
            ></Dialog
        >
        <Dialog :open="confirmPrimaryOpen" @update:open="confirmPrimaryOpen = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Thay đổi người liên hệ chính</DialogTitle>
                    <DialogDescription>
                        Người liên hệ chính hiện tại sẽ được thay thế bằng người liên hệ này. Bạn muốn tiếp tục?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="confirmPrimaryOpen = false">Hủy</Button>
                    <Button type="button" :disabled="saving" @click="saveContact">Xác nhận</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
