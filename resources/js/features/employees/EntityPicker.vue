<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import * as departments from '@/routes/management/departments';
import * as positions from '@/routes/management/positions';
import * as employees from '@/routes/management/employees';

type Item = { id: number; name: string; code: string | null };
const props = defineProps<{
    kind: 'departments' | 'positions' | 'employees';
    modelValue: number | null;
    label?: string;
    excludeId?: number;
    departmentId?: number;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: number | null] }>();
const search = ref('');
const items = ref<Item[]>([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const error = ref('');
const selectedName = ref(props.label ?? '');
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;
function api() {
    return props.kind === 'departments'
        ? departments
        : props.kind === 'positions'
          ? positions
          : employees;
}
async function load() {
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const query = {
            search: search.value || undefined,
            page: page.value,
            per_page: 15,
            ...(props.kind !== 'employees' ? { status: 'ACTIVE' } : {}),
            ...(props.kind === 'employees' && props.departmentId
                ? { department_id: props.departmentId, status: 'ACTIVE' }
                : {}),
        };
        const response = await fetch(api().index.url({ query }), {
            headers: { Accept: 'application/json' },
            signal: request.signal,
        });
        if (!response.ok) throw new Error('Không thể tải lựa chọn.');
        const result = (await response.json()) as {
            data: Item[];
            last_page: number;
        };
        items.value = result.data.filter((item) => item.id !== props.excludeId);
        lastPage.value = result.last_page;
    } catch (reason) {
        if (!request.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải lựa chọn.';
    } finally {
        if (!request.signal.aborted) loading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    if (!search.value) {
        controller?.abort();
        items.value = [];
        return;
    }
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
function select(item: Item) {
    emit('update:modelValue', item.id);
    selectedName.value = item.name;
    items.value = [];
    search.value = '';
}
function clear() {
    emit('update:modelValue', null);
    selectedName.value = '';
    items.value = [];
}
function nextPage(next: number) {
    page.value = next;
    void load();
}
onBeforeUnmount(() => {
    controller?.abort();
    clearTimeout(timer);
});
</script>

<template>
    <div class="space-y-2">
        <div
            v-if="modelValue"
            class="flex items-center justify-between gap-2 rounded-lg bg-muted px-3 py-2 text-sm"
        >
            <span>{{ selectedName || 'Mã #' + modelValue }}</span
            ><button
                type="button"
                class="font-semibold text-primary"
                @click="clear"
            >
                Bỏ chọn
            </button>
        </div>
        <Input
            v-model="search"
            :aria-label="
                'Tìm ' +
                (kind === 'departments'
                    ? 'phòng ban'
                    : kind === 'positions'
                      ? 'chức vụ'
                      : 'người quản lý')
            "
            placeholder="Nhập tên hoặc mã để tìm..."
            @focus="load"
        />
        <p v-if="error" class="text-sm text-destructive">
            {{ error }}
            <button type="button" class="underline" @click="load">
                Thử lại
            </button>
        </p>
        <p v-else-if="loading" class="text-xs text-muted-foreground">
            Đang tải…
        </p>
        <div
            v-else-if="items.length"
            class="max-h-44 overflow-y-auto rounded-lg border border-border bg-card"
        >
            <button
                v-for="item in items"
                :key="item.id"
                type="button"
                class="block w-full px-3 py-2 text-left text-sm hover:bg-accent"
                @click="select(item)"
            >
                {{ item.name }} · {{ item.code || '—' }}
            </button>
            <div
                v-if="lastPage > 1"
                class="flex justify-between border-t border-border p-2 text-xs text-muted-foreground"
            >
                <button
                    type="button"
                    :disabled="page <= 1"
                    @click="nextPage(page - 1)"
                >
                    Trước</button
                ><span>{{ page }} / {{ lastPage }}</span
                ><button
                    type="button"
                    :disabled="page >= lastPage"
                    @click="nextPage(page + 1)"
                >
                    Sau
                </button>
            </div>
        </div>
    </div>
</template>
