<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { request, formatTime } from '@/features/events/api';
import { index as assignments } from '@/routes/management/assignments';
import { index as tasks } from '@/routes/management/tasks';
const props = defineProps<{
    employeeId: number;
    kind: 'assignments' | 'tasks';
}>();
type Row = {
    id: number;
    name?: string;
    role_name?: string;
    priority?: string;
    status: string;
    due_at?: string | null;
    starts_at?: string | null;
    has_event_assignment?: boolean;
    schedules?: {
        id: number;
        status: string;
        starts_at: string;
        ends_at: string;
        role_name: string | null;
        schedule: { name: string };
    }[];
    event?: { name: string };
};
const rows = ref<Row[]>([]);
const error = ref('');
const loading = ref(true);
const page = ref(1);
const last = ref(1);
const total = ref(0);
const labels: Record<string, string> = {
    ACTIVE: 'Đang phân công',
    CANCELLED: 'Đã hủy',
    TODO: 'Chưa thực hiện',
    IN_PROGRESS: 'Đang thực hiện',
    BLOCKED: 'Gặp trở ngại',
    COMPLETED: 'Hoàn thành',
    LOW: 'Thấp',
    NORMAL: 'Bình thường',
    HIGH: 'Cao',
    URGENT: 'Khẩn cấp',
};
async function load() {
    loading.value = true;
    try {
        const result = await request<{
            data: Row[];
            total: number;
            last_page: number;
        }>(
            (props.kind === 'assignments' ? assignments : tasks).url({
                query: { employee_id: props.employeeId, page: page.value },
            }),
        );
        rows.value = result.data;
        total.value = result.total;
        last.value = result.last_page;
        error.value = '';
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải dữ liệu.';
    } finally {
        loading.value = false;
    }
}
function turn(n: number) {
    page.value = n;
    void load();
}
onMounted(load);
</script>
<template>
    <div class="space-y-3 p-6">
        <p v-if="error" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-xl bg-muted" />
        <p v-else-if="!rows.length" class="text-sm text-muted-foreground">
            Chưa có dữ liệu trong phạm vi được phép.
        </p>
        <div v-else class="divide-y divide-border">
            <div
                v-for="row in rows"
                :key="row.id"
                class="space-y-1 py-3 text-sm"
            >
                <p>
                    <strong>{{ row.name || row.event?.name }}</strong> ·
                    {{ row.role_name || labels[row.priority || ''] || '—' }} ·
                    {{ labels[row.status] || row.status }}
                    <template
                        v-if="
                            row.due_at ||
                            (row.starts_at &&
                                (kind !== 'assignments' ||
                                    row.has_event_assignment))
                        "
                        >·
                        {{
                            formatTime((row.due_at || row.starts_at)!)
                        }}</template
                    >
                </p>
                <p
                    v-for="schedule in row.schedules"
                    :key="schedule.id"
                    class="pl-3 text-muted-foreground"
                >
                    {{ schedule.schedule?.name }} ·
                    {{ schedule.role_name || '—' }} ·
                    {{ formatTime(schedule.starts_at) }} –
                    {{ formatTime(schedule.ends_at) }} ·
                    {{ labels[schedule.status] || schedule.status }}
                </p>
            </div>
        </div>
        <div class="flex justify-between text-sm">
            <span>{{ total }} kết quả</span
            ><span class="flex gap-3"
                ><button :disabled="page <= 1" @click="turn(page - 1)">
                    Trước</button
                >{{ page }} / {{ last
                }}<button :disabled="page >= last" @click="turn(page + 1)">
                    Sau
                </button></span
            >
        </div>
    </div>
</template>
