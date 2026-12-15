<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ChoiceList from '@/features/events/ChoiceList.vue';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { isoTime, localInput, request } from '@/features/events/api';
import EventPicker from './EventPicker.vue';
import { store, update } from '@/routes/management/events/tasks';
import { index as schedules } from '@/routes/management/events/schedules';
const props = defineProps<{
    canAssign: boolean;
    eventId?: number;
    task?: {
        id: number;
        event_id: number;
        employee_id?: number | null;
        employee?: { id: number; name: string } | null;
        name: string;
        code: string | null;
        event_schedule_id: number | null;
        priority: string;
        starts_at: string | null;
        due_at: string | null;
        description: string | null;
        notes: string | null;
        department_id?: number | null;
    };
}>();
const emit = defineEmits<{ saved: [] }>();
const canViewDepartments =
    usePage().props.auth.permissions?.['departments.view']?.includes('ALL') ??
    false;
const event = ref<number | null>(props.task?.event_id ?? props.eventId ?? null);
const employees = ref<number[]>(
    props.task?.employee_id ? [props.task.employee_id] : [],
);
const department = ref<number | null>(props.task?.department_id ?? null);
const choices = ref<{ id: number; name: string; status: string }[]>([]);
const form = ref({
    name: props.task?.name ?? '',
    code: props.task?.code ?? '',
    event_schedule_id: props.task?.event_schedule_id ?? (null as number | null),
    priority: props.task?.priority ?? 'NORMAL',
    starts_at: props.task?.starts_at ? localInput(props.task.starts_at) : '',
    due_at: props.task?.due_at ? localInput(props.task.due_at) : '',
    description: props.task?.description ?? '',
    notes: props.task?.notes ?? '',
});
const saving = ref(false);
const error = ref('');
const errors = ref<Record<string, string[]>>({});
watch(
    event,
    async (id, old) => {
        if (old !== undefined && id !== old)
            form.value.event_schedule_id = null;
        choices.value = [];
        if (!id) return;
        try {
            choices.value = await request<typeof choices.value>(
                schedules.url(id),
            );
        } catch (reason) {
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải lịch trình.';
        }
    },
    { immediate: true },
);
async function save() {
    if (!event.value || saving.value) return;
    saving.value = true;
    error.value = '';
    errors.value = {};
    try {
        await request(
            props.task
                ? update.url([event.value, props.task.id])
                : store.url(event.value),
            props.task ? 'PUT' : 'POST',
            {
                ...form.value,
                starts_at: form.value.starts_at
                    ? isoTime(form.value.starts_at)
                    : null,
                due_at: form.value.due_at ? isoTime(form.value.due_at) : null,
                ...(props.canAssign
                    ? { employee_id: employees.value[0] ?? null }
                    : {}),
                ...(canViewDepartments
                    ? { department_id: department.value }
                    : {}),
            },
        );
        toast.success('Đã lưu công việc.');
        emit('saved');
    } catch (reason) {
        errors.value =
            (reason as { errors?: Record<string, string[]> }).errors ?? {};
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tạo công việc.';
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <form class="space-y-3" @submit.prevent="save">
        <label v-if="!task" class="grid gap-2 text-sm"
            >Sự kiện<EventPicker v-model="event" /></label
        ><label class="grid gap-1 text-sm"
            >Tên công việc<Input v-model="form.name" required /><span
                v-if="errors.name"
                class="text-destructive"
                >{{ errors.name[0] }}</span
            ></label
        ><label class="grid gap-1 text-sm"
            >Mã công việc<Input v-model="form.code" /><span
                v-if="errors.code"
                class="text-destructive"
                >{{ errors.code[0] }}</span
            ></label
        ><label class="grid gap-1 text-sm"
            >Lịch trình<select
                v-model="form.event_schedule_id"
                class="rounded-md border border-border bg-input p-2"
            >
                <option :value="null">Không chọn</option>
                <option v-for="item in choices" :key="item.id" :value="item.id">
                    {{ item.name }}
                </option>
            </select></label
        >
        <div v-if="canAssign" class="text-sm">
            Người thực hiện<ChoiceList
                v-model="employees"
                kind="employee"
                :selected-options="task?.employee ? [task.employee] : []"
            />
        </div>
        <div v-if="canViewDepartments" class="text-sm">
            Phòng ban phụ trách<EntityPicker
                v-model="department"
                kind="departments"
            />
        </div>
        <label class="grid gap-1 text-sm"
            >Ưu tiên<select
                v-model="form.priority"
                class="rounded-md border border-border bg-input p-2"
            >
                <option value="LOW">Thấp</option>
                <option value="NORMAL">Bình thường</option>
                <option value="HIGH">Cao</option>
                <option value="URGENT">Khẩn cấp</option>
            </select></label
        ><label class="grid gap-1 text-sm"
            >Bắt đầu dự kiến<Input
                v-model="form.starts_at"
                type="datetime-local"
            /><span v-if="errors.starts_at" class="text-destructive">{{
                errors.starts_at[0]
            }}</span></label
        ><label class="grid gap-1 text-sm"
            >Hạn hoàn thành<Input
                v-model="form.due_at"
                type="datetime-local"
            /><span v-if="errors.due_at" class="text-destructive">{{
                errors.due_at[0]
            }}</span></label
        ><label class="grid gap-1 text-sm"
            >Mô tả<Input v-model="form.description" /></label
        ><label class="grid gap-1 text-sm"
            >Ghi chú<Input v-model="form.notes"
        /></label>
        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
        <Button :disabled="saving || !event">{{
            saving ? 'Đang lưu…' : 'Lưu công việc'
        }}</Button>
    </form>
</template>
