<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    index,
    store,
    update,
    cancel,
} from '@/routes/management/events/schedules';
import { scheduleConflicts } from '@/routes/management/events';
import {
    formatTime,
    isoTime,
    localInput,
    request,
    type EventRecord,
    type Schedule,
} from './api';
const props = defineProps<{ event: EventRecord; canManage: boolean }>();
const items = ref<Schedule[]>([]);
const loading = ref(true);
const saving = ref(false);
const open = ref(false);
const error = ref('');
const selected = ref<Schedule | null>(null);
const form = ref({
    name: '',
    type: '',
    event_location_id: null as number | null,
    starts_at: '',
    ends_at: '',
    description: '',
    notes: '',
});
async function load() {
    loading.value = true;
    error.value = '';
    try {
        items.value = await request<Schedule[]>(index.url(props.event.id));
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải lịch trình.';
    } finally {
        loading.value = false;
    }
}
function edit(item: Schedule | null) {
    selected.value = item;
    form.value = {
        name: item?.name ?? '',
        type: item?.type ?? '',
        event_location_id: item?.event_location_id ?? null,
        starts_at: item?.starts_at ? localInput(item.starts_at) : '',
        ends_at: item?.ends_at ? localInput(item.ends_at) : '',
        description: item?.description ?? '',
        notes: item?.notes ?? '',
    };
    open.value = true;
}
async function save() {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        const payload = {
            ...form.value,
            starts_at: isoTime(form.value.starts_at),
            ends_at: isoTime(form.value.ends_at),
        };
        if (!props.event.locations) {
            delete (payload as { event_location_id?: number | null })
                .event_location_id;
        }
        if (payload.event_location_id) {
            const warning = await request<{ venues: boolean }>(
                scheduleConflicts.url(props.event.id),
                'POST',
                { ...payload, schedule_id: selected.value?.id },
            );
            if (
                warning.venues &&
                !window.confirm(
                    'Địa điểm có thể bị trùng lịch. Bạn muốn tiếp tục?',
                )
            )
                return;
        }
        await request(
            selected.value
                ? update.url([props.event.id, selected.value.id])
                : store.url(props.event.id),
            selected.value ? 'PUT' : 'POST',
            payload,
        );
        open.value = false;
        toast.success('Đã lưu lịch trình.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu lịch trình.';
    } finally {
        saving.value = false;
    }
}
async function cancelItem(item: Schedule) {
    if (saving.value || !window.confirm('Hủy lịch trình này?')) return;
    saving.value = true;
    try {
        await request(cancel.url([props.event.id, item.id]), 'PATCH', {});
        toast.success('Đã hủy lịch trình.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể hủy.';
    } finally {
        saving.value = false;
    }
}
onMounted(load);
</script>
<template>
    <div class="space-y-4">
        <div class="flex justify-between gap-3">
            <h2 class="font-semibold">Timeline lịch trình</h2>
            <Button v-if="canManage" @click="edit(null)"
                >Thêm lịch trình</Button
            >
        </div>
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
            <button v-if="!open" class="underline" @click="load">
                Thử lại
            </button>
        </p>
        <div v-if="loading" class="h-24 animate-pulse rounded-xl bg-muted" />
        <p v-else-if="!items.length" class="text-sm text-muted-foreground">
            Chưa có lịch trình.
        </p>
        <ol v-else class="space-y-4 border-l border-border pl-5">
            <li v-for="item in items" :key="item.id" class="space-y-1">
                <p class="font-semibold">
                    {{ item.name }}
                    <span
                        v-if="item.status === 'CANCELLED'"
                        class="text-muted-foreground"
                        >(Đã hủy)</span
                    >
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ formatTime(item.starts_at) }} –
                    {{ formatTime(item.ends_at) }} · {{ item.type || 'Khác' }}
                    <template v-if="item.event_location_id && event.locations">
                        ·
                        {{
                            event.locations.find(
                                (location) =>
                                    location.id === item.event_location_id,
                            )?.venue?.name || '—'
                        }}</template
                    >
                </p>
                <p v-if="item.description" class="text-sm">
                    {{ item.description }}
                </p>
                <p v-if="item.notes" class="text-sm text-muted-foreground">
                    Ghi chú: {{ item.notes }}
                </p>
                <div v-if="canManage" class="space-x-3 text-sm">
                    <button class="text-primary" @click="edit(item)">
                        Chỉnh sửa</button
                    ><button
                        v-if="item.status !== 'CANCELLED'"
                        class="text-primary"
                        @click="cancelItem(item)"
                    >
                        Hủy lịch trình
                    </button>
                </div>
            </li>
        </ol>
        <Dialog v-model:open="open"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>{{
                        selected ? 'Sửa lịch trình' : 'Thêm lịch trình'
                    }}</DialogTitle></DialogHeader
                >
                <form class="space-y-3" @submit.prevent="save">
                    <label class="grid gap-1 text-sm"
                        >Tên<Input v-model="form.name" required /></label
                    ><label class="grid gap-1 text-sm"
                        >Loại<Input v-model="form.type" /></label
                    ><label v-if="event.locations" class="grid gap-1 text-sm"
                        >Địa điểm<select
                            v-model="form.event_location_id"
                            class="rounded-md border border-border bg-input p-2"
                        >
                            <option :value="null">Chưa chọn</option>
                            <option
                                v-for="location in event.locations"
                                :key="location.id"
                                :value="location.id"
                            >
                                {{ location.venue?.name }}
                            </option>
                        </select></label
                    ><label class="grid gap-1 text-sm"
                        >Bắt đầu (giờ Việt Nam)<Input
                            v-model="form.starts_at"
                            type="datetime-local"
                            required /></label
                    ><label class="grid gap-1 text-sm"
                        >Kết thúc (giờ Việt Nam)<Input
                            v-model="form.ends_at"
                            type="datetime-local"
                            required /></label
                    ><label class="grid gap-1 text-sm"
                        >Mô tả<Input v-model="form.description" /></label
                    ><label class="grid gap-1 text-sm"
                        >Ghi chú<Input v-model="form.notes"
                    /></label>
                    <p v-if="error" class="text-destructive">{{ error }}</p>
                    <Button :disabled="saving">{{
                        saving ? 'Đang lưu…' : 'Lưu'
                    }}</Button>
                </form></DialogContent
            ></Dialog
        >
    </div>
</template>
