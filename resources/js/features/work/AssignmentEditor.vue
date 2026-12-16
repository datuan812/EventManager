<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ConflictDialog from '@/features/events/ConflictDialog.vue';
import { localInput, isoTime, request } from '@/features/events/api';
import { update } from '@/routes/management/events/assignments';
import { update as updateSchedule } from '@/routes/management/events/assignments/schedules';
import { show as showEvent } from '@/routes/management/events';
type Target = {
    id: number;
    starts_at: string | null;
    ends_at: string | null;
    role_name: string | null;
    notes?: string | null;
    event_location_id?: number | null;
};
const props = defineProps<{
    eventId: number;
    assignmentId: number;
    target: Target;
    schedule?: boolean;
}>();
const emit = defineEmits<{ saved: [] }>();
const form = ref({
    starts_at: props.target.starts_at ? localInput(props.target.starts_at) : '',
    ends_at: props.target.ends_at ? localInput(props.target.ends_at) : '',
    role_name: props.target.role_name ?? '',
    notes: props.target.notes ?? '',
});
const error = ref('');
const saving = ref(false);
const conflictOpen = ref(false);
const canViewVenues =
    usePage().props.auth.permissions?.['venues.view']?.includes('ALL') ?? false;
const location = ref<number | null>(props.target.event_location_id ?? null);
const locations = ref<{ id: number; venue: { name: string } }[]>([]);
onMounted(async () => {
    if (!props.schedule && canViewVenues) {
        try {
            const data = await request<{ locations?: typeof locations.value }>(
                showEvent.url(props.eventId),
            );
            locations.value = data.locations ?? [];
        } catch {
            error.value = 'Không thể tải địa điểm.';
        }
    }
});
async function save(accept = false) {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        await request(
            props.schedule
                ? updateSchedule.url([
                      props.eventId,
                      props.assignmentId,
                      props.target.id,
                  ])
                : update.url([props.eventId, props.assignmentId]),
            'PUT',
            {
                ...form.value,
                starts_at: isoTime(form.value.starts_at),
                ends_at: isoTime(form.value.ends_at),
                accept_conflicts: accept,
                ...(!props.schedule && canViewVenues
                    ? { event_location_id: location.value }
                    : {}),
            },
        );
        toast.success('Đã cập nhật phân công.');
        emit('saved');
    } catch (reason) {
        const fields = (reason as { errors?: Record<string, string[]> }).errors;
        if (fields?.conflicts && !accept) {
            conflictOpen.value = true;
            return;
        }
        error.value =
            reason instanceof Error ? reason.message : 'Không thể cập nhật.';
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <form class="space-y-3" @submit.prevent="save(false)">
        <label class="grid gap-1 text-sm"
            >Vai trò<Input v-model="form.role_name" /></label
        ><label v-if="!schedule && canViewVenues" class="grid gap-1 text-sm"
            >Địa điểm<select
                v-model="location"
                class="rounded-md border border-border bg-input p-2"
            >
                <option :value="null">Không chọn</option>
                <option
                    v-for="item in locations"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.venue?.name }}
                </option>
            </select></label
        ><label class="grid gap-1 text-sm"
            >Bắt đầu dự kiến<Input
                v-model="form.starts_at"
                type="datetime-local"
                required /></label
        ><label class="grid gap-1 text-sm"
            >Kết thúc dự kiến<Input
                v-model="form.ends_at"
                type="datetime-local"
                required /></label
        ><label class="grid gap-1 text-sm"
            >Ghi chú<Input v-model="form.notes"
        /></label>
        <p v-if="error" class="text-destructive">{{ error }}</p>
        <Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</Button>
        <ConflictDialog v-model:open="conflictOpen" @confirm="save(true)" />
    </form>
</template>
