<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const props = defineProps<{ open: boolean; saving: boolean; error?: string }>();
const emit = defineEmits<{ 'update:open': [value: boolean]; confirm: [notes: string] }>();
const notes = ref('');
watch(() => props.open, (open) => { if (open) notes.value = ''; });
</script>

<template>
    <Dialog :open="open" @update:open="!saving && emit('update:open', $event)">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Ghi nhận trở ngại</DialogTitle>
                <DialogDescription>Thêm ghi chú để mô tả trở ngại của công việc. Bạn có thể để trống.</DialogDescription>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="emit('confirm', notes)">
                <div class="grid gap-2">
                    <Label for="blocked-reason">Ghi chú trở ngại</Label>
                    <textarea id="blocked-reason" v-model="notes" rows="4" class="w-full rounded-lg border border-[var(--border-strong)] bg-input p-3 text-sm" placeholder="Mô tả trở ngại nếu cần" />
                </div>
                <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                <DialogFooter>
                    <Button type="button" variant="outline" :disabled="saving" @click="emit('update:open', false)">Hủy</Button>
                    <Button type="submit" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Xác nhận' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
