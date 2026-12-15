<script setup lang="ts">
import { ref, watch } from 'vue';
import { formatTime, request } from '@/features/events/api';

type Activity = {
    id: number;
    action: string;
    created_at: string;
    actor: string | null;
    context: string | null;
    reason: string | null;
    fields: { label: string; before: string | null; after: string | null }[];
};
type Page = { data: Activity[]; current_page: number; last_page: number };
const props = defineProps<{ url: string }>();
const rows = ref<Activity[]>([]);
const page = ref(1);
const last = ref(1);
const loading = ref(false);
const error = ref('');
const labels: Record<string, string> = {
    'assignment.created': 'đã phân công nhân sự',
    'assignment.updated': 'đã cập nhật phân công',
    'assignment.cancelled': 'đã hủy phân công',
    'assignment.schedule_cancelled': 'đã hủy phân công lịch trình',
    'task.created': 'đã tạo công việc',
    'task.updated': 'đã cập nhật công việc',
    'task.status_changed': 'đã thay đổi trạng thái công việc',
};
async function load(next = 1) {
    loading.value = true;
    error.value = '';
    try {
        const response = await request<Page | { audit: Page }>(
            `${props.url}?page=${next}`,
        );
        const result = 'audit' in response ? response.audit : response;
        rows.value = result.data;
        page.value = result.current_page;
        last.value = result.last_page;
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải lịch sử.';
    } finally {
        loading.value = false;
    }
}
watch(
    () => props.url,
    () => void load(),
    { immediate: true },
);
</script>

<template>
    <section class="space-y-3">
        <h3 class="font-semibold">Lịch sử hoạt động</h3>
        <p v-if="loading" class="text-muted-foreground">Đang tải lịch sử…</p>
        <div v-else-if="error" class="text-destructive">
            {{ error }}
            <button class="underline" @click="load(page)">Thử lại</button>
        </div>
        <p v-else-if="!rows.length" class="text-muted-foreground">
            Chưa có lịch sử.
        </p>
        <template v-else>
            <article
                v-for="row in rows"
                :key="row.id"
                class="space-y-1 border-b border-border pb-3"
            >
                <p>
                    {{ row.actor || 'Người thực hiện' }}
                    {{ labels[row.action] || 'đã cập nhật' }} ·
                    {{ formatTime(row.created_at) }}
                </p>
                <p v-if="row.context">Lịch trình: {{ row.context }}</p>
                <ul v-if="row.fields.length" class="list-disc space-y-1 pl-5">
                    <li v-for="field in row.fields" :key="field.label">
                        {{ field.label }}: {{ field.before || '—' }} →
                        {{ field.after || '—' }}
                    </li>
                </ul>
                <p v-if="row.reason">Ghi chú: {{ row.reason }}</p>
            </article>
            <div v-if="last > 1" class="flex items-center justify-between">
                <button
                    :disabled="page <= 1"
                    class="text-primary disabled:opacity-50"
                    @click="load(page - 1)"
                >
                    Trước
                </button>
                <span>{{ page }} / {{ last }}</span>
                <button
                    :disabled="page >= last"
                    class="text-primary disabled:opacity-50"
                    @click="load(page + 1)"
                >
                    Sau
                </button>
            </div>
        </template>
    </section>
</template>
