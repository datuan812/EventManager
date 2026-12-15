<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import { request } from '@/features/events/api';
import { index } from '@/routes/management/events';
const value = defineModel<number | null>({ required: true });
const search = ref('');
const items = ref<{ id: number; name: string }[]>([]);
const page = ref(1);
const last = ref(1);
const error = ref('');
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController;
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    try {
        const result = await request<{
            data: typeof items.value;
            last_page: number;
        }>(
            index.url({
                query: { search: search.value || undefined, page: page.value },
            }),
            'GET',
            undefined,
            current.signal,
        );
        items.value = result.data;
        last.value = result.last_page;
        error.value = '';
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải sự kiện.';
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
function turn(next: number) {
    page.value = next;
    void load();
}
onMounted(load);
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
<template>
    <div class="space-y-2">
        <Input v-model="search" placeholder="Tìm sự kiện" /><select
            v-model="value"
            class="w-full rounded-md border border-border bg-input p-2 text-sm"
        >
            <option :value="null">Chọn sự kiện</option>
            <option
                v-if="value && !items.some((item) => item.id === value)"
                :value="value"
            >
                Sự kiện #{{ value }}
            </option>
            <option v-for="item in items" :key="item.id" :value="item.id">
                {{ item.name }}
            </option>
        </select>
        <p class="text-xs">
            <button type="button" :disabled="page <= 1" @click="turn(page - 1)">
                Trước
            </button>
            {{ page }} / {{ last }}
            <button
                type="button"
                :disabled="page >= last"
                @click="turn(page + 1)"
            >
                Sau
            </button>
        </p>
        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
    </div>
</template>
