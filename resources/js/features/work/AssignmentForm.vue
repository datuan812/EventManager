<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ChoiceList from '@/features/events/ChoiceList.vue';
import ConflictDialog from '@/features/events/ConflictDialog.vue';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { isoTime, request } from '@/features/events/api';
import EventPicker from './EventPicker.vue';
import { store, existing } from '@/routes/management/events/assignments';
import { show as showEvent } from '@/routes/management/events';
import { index as schedules } from '@/routes/management/events/schedules';
const props = defineProps<{ eventId?: number }>();
const emit = defineEmits<{ saved: [] }>();
const event = ref<number | null>(props.eventId ?? null);
const employees = ref<number[]>([]);
const department = ref<number | null>(null);
const position = ref<number | null>(null);
const employeeType = ref('');
const auth = usePage().props.auth;
const schedule = ref<number | null>(null);
const choices = ref<{ id: number; name: string; status: string }[]>([]);
const location = ref<number | null>(null);
const locations = ref<{ id: number; venue: { name: string } }[]>([]);
const form = ref({ role_name: '', starts_at: '', ends_at: '', notes: '' });
const saving = ref(false);
const conflictOpen = ref(false);
const error = ref('');
const errors = ref<Record<string, string[]>>({});
const visibleEmployees = ref<number[]>([]);
const existingIds = ref<number[]>([]);
let existingRequest: AbortController | undefined;
async function loadExisting() {
    existingRequest?.abort();
    existingIds.value = [];
    if (
        !event.value ||
        !visibleEmployees.value.length ||
        !auth.permissions?.['event-assignments.view']?.some((scope) =>
            ['ALL', 'SELF', 'MANAGED', 'ASSIGNED'].includes(scope),
        )
    )
        return;
    const current = new AbortController();
    existingRequest = current;
    try {
        const result = await request<{ employee_ids: number[] }>(
            existing.url(event.value),
            'POST',
            {
                employee_ids: visibleEmployees.value,
                event_schedule_id: schedule.value,
            },
            current.signal,
        );
        existingIds.value = result.employee_ids;
    } catch {
        if (!current.signal.aborted)
            error.value = 'Không thể kiểm tra nhân viên đã phân công.';
    }
}
watch([event, schedule, visibleEmployees], () => void loadExisting());
onBeforeUnmount(() => existingRequest?.abort());
watch(
    event,
    async (id) => {
        schedule.value = null;
        choices.value = [];
        location.value = null;
        locations.value = [];
        if (!id) return;
        try {
            choices.value = await request<typeof choices.value>(
                schedules.url(id),
            );
            if (auth.permissions?.['venues.view']?.includes('ALL')) {
                const details = await request<{
                    locations?: typeof locations.value;
                }>(showEvent.url(id));
                locations.value = details.locations ?? [];
            }
        } catch (reason) {
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải lịch trình.';
        }
    },
    { immediate: true },
);
async function save(accept = false) {
    if (!event.value || saving.value) return;
    saving.value = true;
    error.value = '';
    errors.value = {};
    try {
        await request(store.url(event.value), 'POST', {
            employee_ids: employees.value,
            event_schedule_id: schedule.value,
            ...(auth.permissions?.['venues.view']?.includes('ALL')
                ? { event_location_id: location.value }
                : {}),
            ...form.value,
            starts_at: isoTime(form.value.starts_at),
            ends_at: isoTime(form.value.ends_at),
            accept_conflicts: accept,
        });
        toast.success('Đã phân công nhân sự.');
        emit('saved');
    } catch (reason) {
        const fields = (reason as { errors?: Record<string, string[]> }).errors;
        errors.value = fields ?? {};
        if (fields?.conflicts && !accept) {
            conflictOpen.value = true;
            return;
        }
        error.value =
            reason instanceof Error ? reason.message : 'Không thể phân công.';
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <form class="space-y-3" @submit.prevent="save(false)">
        <label class="grid gap-2 text-sm"
            >Sự kiện<EventPicker v-model="event" /></label
        ><label class="grid gap-2 text-sm"
            >Lịch trình<select
                v-model="schedule"
                class="rounded-md border border-border bg-input p-2"
            >
                <option :value="null">Cấp sự kiện</option>
                <option
                    v-for="item in choices.filter(
                        (v) => v.status !== 'CANCELLED',
                    )"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select></label
        >
        <label
            v-if="auth.permissions?.['venues.view']?.includes('ALL')"
            class="grid gap-2 text-sm"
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
        >
        <div class="space-y-2 text-sm">
            <details>
                <summary class="cursor-pointer text-primary">
                    Lọc nhân viên
                </summary>
                <div class="mt-3 grid gap-3">
                    <div
                        v-if="
                            auth.permissions?.['departments.view']?.includes(
                                'ALL',
                            )
                        "
                    >
                        Phòng ban<EntityPicker
                            v-model="department"
                            kind="departments"
                        />
                    </div>
                    <div
                        v-if="
                            auth.permissions?.['positions.view']?.includes(
                                'ALL',
                            )
                        "
                    >
                        Chức vụ<EntityPicker
                            v-model="position"
                            kind="positions"
                        />
                    </div>
                    <label
                        >Loại nhân viên<select
                            v-model="employeeType"
                            class="block w-full rounded-md border border-border bg-input p-2"
                        >
                            <option value="">Tất cả</option>
                            <option value="FULL_TIME">Chính thức</option>
                            <option value="SEASONAL">Thời vụ</option>
                            <option value="CONTRACTOR">Cộng tác viên</option>
                        </select></label
                    >
                    <p>Chỉ chọn nhân viên đang hoạt động.</p>
                </div>
            </details>
            Nhân viên<ChoiceList
                v-model="employees"
                kind="employee"
                multiple
                :department-id="department"
                :position-id="position"
                :employee-type="employeeType"
                :existing-ids="existingIds"
                @loaded="visibleEmployees = $event"
            />
            <p v-if="errors.employee_ids" class="text-destructive">
                {{ errors.employee_ids[0] }}
            </p>
        </div>
        <label class="grid gap-1 text-sm"
            >Vai trò<Input v-model="form.role_name" /></label
        ><label class="grid gap-1 text-sm"
            >Bắt đầu dự kiến (giờ Việt Nam)<Input
                v-model="form.starts_at"
                type="datetime-local"
                required
            /><span v-if="errors.starts_at" class="text-destructive">{{
                errors.starts_at[0]
            }}</span></label
        ><label class="grid gap-1 text-sm"
            >Kết thúc dự kiến (giờ Việt Nam)<Input
                v-model="form.ends_at"
                type="datetime-local"
                required
            /><span v-if="errors.ends_at" class="text-destructive">{{
                errors.ends_at[0]
            }}</span></label
        ><label class="grid gap-1 text-sm"
            >Ghi chú<Input v-model="form.notes"
        /></label>
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <Button :disabled="saving || !event || !employees.length">{{
            saving ? 'Đang lưu…' : 'Phân công'
        }}</Button>
        <ConflictDialog v-model:open="conflictOpen" @confirm="save(true)" />
    </form>
</template>
