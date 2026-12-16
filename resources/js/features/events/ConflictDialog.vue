<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Xác nhận trùng lịch</DialogTitle>
                <DialogDescription>
                    Có thể trùng lịch. Bạn muốn tiếp tục?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button type="button" variant="outline" @click="open = false">Hủy</Button>
                <Button type="button" @click="open = false; emit('confirm')">Tiếp tục</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
