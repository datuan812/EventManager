<script setup lang="ts">
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import ChoiceList from './ChoiceList.vue';
import ConflictDialog from './ConflictDialog.vue';
import { request, type EventRecord } from './api';
import { locations, managers, conflicts } from '@/routes/management/events';
const props = defineProps<{
    event: EventRecord;
    kind: 'venues' | 'managers';
}>();
const emit = defineEmits<{ saved: [] }>();
const ids = ref(
    props.kind === 'venues'
        ? (props.event.locations?.map((v) => v.venue_id) ?? [])
        : (props.event.managers?.map((v) => v.id) ?? []),
);
const options =
    props.kind === 'venues'
        ? props.event.locations?.map((v) => ({
              id: v.venue_id,
              name: v.venue?.name || '—',
          }))
        : props.event.managers;
const saving = ref(false);
const conflictOpen = ref(false);
const error = ref('');
async function save(accept = false) {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        if (ids.value.length) {
            const warning = await request<{
                venues: boolean;
                managers: boolean;
            }>(conflicts.url(props.event.id), 'POST', {
                starts_at: props.event.starts_at,
                ends_at: props.event.ends_at,
                ...(props.kind === 'venues'
                    ? { venue_ids: ids.value }
                    : { manager_ids: ids.value }),
            });
            if (
                (warning.venues || warning.managers) && !accept
            ) {
                conflictOpen.value = true;
                return;
            }
        }
        await request(
            props.kind === 'venues'
                ? locations.url(props.event.id)
                : managers.url(props.event.id),
            'PUT',
            { ids: ids.value },
        );
        toast.success('Đã lưu thay đổi.');
        emit('saved');
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu thay đổi.';
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <div class="space-y-3">
        <ChoiceList
            v-model="ids"
            :kind="kind === 'venues' ? 'venue' : 'employee'"
            multiple
            :selected-options="options"
        />
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <Button :disabled="saving" @click="save(false)">{{
            saving ? 'Đang lưu…' : 'Lưu thay đổi'
        }}</Button>
        <ConflictDialog v-model:open="conflictOpen" @confirm="save(true)" />
    </div>
</template>
