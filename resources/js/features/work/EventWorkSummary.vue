<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { request } from '@/features/events/api';
import { workSummary } from '@/routes/management/events';
const props = defineProps<{ eventId: number }>();
const data = ref<Record<string, number> | null>(null);
const error = ref('');
async function load() {
    try {
        data.value = await request<Record<string, number>>(
            workSummary.url(props.eventId),
        );
        error.value = '';
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải thống kê.';
    }
}
const labels: Record<string, string> = {
    employees: 'Nhân viên',
    total: 'Công việc',
    todo: 'Chưa thực hiện',
    in_progress: 'Đang thực hiện',
    blocked: 'Gặp trở ngại',
    completed: 'Hoàn thành',
    overdue: 'Quá hạn',
    completion_percent: 'Tỷ lệ hoàn thành',
};
onMounted(load);
</script>
<template>
    <div
        v-if="data && Object.keys(data).length"
        class="col-span-full mt-3 grid gap-3 sm:grid-cols-4"
    >
        <div
            v-for="(label, key) in labels"
            v-show="key in data"
            :key="key"
            class="rounded-lg bg-muted p-3"
        >
            <p class="text-xs text-muted-foreground">{{ label }}</p>
            <p class="mt-1 text-lg font-semibold">
                {{ data[key] }}{{ key === 'completion_percent' ? '%' : '' }}
            </p>
        </div>
    </div>
    <p v-else-if="error" class="col-span-full text-destructive">
        {{ error }} <button class="underline" @click="load">Thử lại</button>
    </p>
</template>
