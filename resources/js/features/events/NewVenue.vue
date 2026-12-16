<script setup lang="ts">
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { store } from '@/routes/management/venues';
import { request } from './api';
const emit = defineEmits<{ created: [venue: { id: number; name: string }] }>();
const open = ref(false);
const saving = ref(false);
const error = ref('');
const form = ref({
    code: '',
    name: '',
    address: '',
    contact_name: '',
    phone: '',
    notes: '',
});
async function save() {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        const venue = await request<{ id: number; name: string }>(
            store.url(),
            'POST',
            form.value,
        );
        emit('created', venue);
        toast.success('Đã tạo địa điểm.');
        open.value = false;
        form.value = {
            code: '',
            name: '',
            address: '',
            contact_name: '',
            phone: '',
            notes: '',
        };
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tạo địa điểm.';
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <div>
        <Button type="button" variant="outline" @click="open = true"
            >Tạo địa điểm mới</Button
        ><Dialog v-model:open="open"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>Tạo địa điểm</DialogTitle></DialogHeader
                >
                <form class="space-y-3" @submit.prevent="save">
                    <label class="grid gap-1 text-sm"
                        >Mã địa điểm<Input v-model="form.code" disabled placeholder="Tự động tạo khi lưu" /></label
                    ><label class="grid gap-1 text-sm"
                        >Tên địa điểm<Input
                            v-model="form.name"
                            required /></label
                    ><label class="grid gap-1 text-sm"
                        >Địa chỉ<Input v-model="form.address" /></label
                    ><label class="grid gap-1 text-sm"
                        >Người liên hệ<Input
                            v-model="form.contact_name" /></label
                    ><label class="grid gap-1 text-sm"
                        >Điện thoại<Input v-model="form.phone" /></label
                    ><label class="grid gap-1 text-sm"
                        >Ghi chú<Input v-model="form.notes"
                    /></label>
                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ error }}
                    </p>
                    <Button :disabled="saving">{{
                        saving ? 'Đang lưu…' : 'Tạo địa điểm'
                    }}</Button>
                </form></DialogContent
            ></Dialog
        >
    </div>
</template>
