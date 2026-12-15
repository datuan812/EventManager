<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import { request } from './api';
import { index as customers } from '@/routes/management/customers';
import { index as venues } from '@/routes/management/venues';
import { index as employees } from '@/routes/management/employees';
type Option = { id: number; name: string };
const props = defineProps<{
    kind: 'customer' | 'venue' | 'employee';
    multiple?: boolean;
    selectedOptions?: Option[];
    departmentId?: number | null;
    positionId?: number | null;
    employeeType?: string;
    existingIds?: number[];
}>();
const value = defineModel<number[]>({ required: true });
const emit = defineEmits<{ loaded: [ids: number[]] }>();
const labels = ref<Record<number, string>>(
    Object.fromEntries(
        (props.selectedOptions ?? []).map((option) => [option.id, option.name]),
    ),
);
watch(
    () => props.selectedOptions,
    (items) => {
        for (const item of items ?? []) labels.value[item.id] = item.name;
    },
    { deep: true },
);
const search = ref('');
const page = ref(1);
const lastPage = ref(1);
const options = ref<Option[]>([]);
const error = ref('');
let controller: AbortController;
let timer: ReturnType<typeof setTimeout>;
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    error.value = '';
    const query = {
        search: search.value || undefined,
        page: page.value,
        ...(props.kind === 'customer' ? {} : { status: 'ACTIVE' }),
        ...(props.kind === 'employee'
            ? {
                  department_id: props.departmentId ?? undefined,
                  position_id: props.positionId ?? undefined,
                  employee_type: props.employeeType || undefined,
              }
            : {}),
    };
    const url =
        props.kind === 'customer'
            ? customers.url({ query })
            : props.kind === 'venue'
              ? venues.url({ query })
              : employees.url({ query });
    try {
        const result = await request<{ data: Option[]; last_page: number }>(
            url,
            'GET',
            undefined,
            current.signal,
        );
        options.value = result.data;
        emit(
            'loaded',
            result.data.map((option) => option.id),
        );
        for (const option of result.data) labels.value[option.id] = option.name;
        lastPage.value = result.last_page;
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải danh sách.';
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch(
    () => [props.departmentId, props.positionId, props.employeeType],
    () => {
        page.value = 1;
        void load();
    },
);
function toggle(id: number) {
    value.value = props.multiple
        ? value.value.includes(id)
            ? value.value.filter((v) => v !== id)
            : [...value.value, id]
        : value.value.includes(id)
          ? []
          : [id];
}
function changePage(next: number) {
    page.value = next;
    void load();
}
onMounted(load);
onBeforeUnmount(() => {
    controller?.abort();
    clearTimeout(timer);
});
</script>
<template>
    <div class="space-y-2">
        <div v-if="value.length" class="flex flex-wrap gap-2">
            <button
                v-for="id in value"
                :key="id"
                type="button"
                class="rounded-md bg-muted px-2 py-1 text-xs"
                @click="toggle(id)"
            >
                {{ labels[id] || '#' + id }} ×
            </button>
        </div>
        <Input v-model="search" placeholder="Tìm kiếm..." />
        <p v-if="error" class="text-sm text-destructive">
            {{ error }}
            <button class="underline" type="button" @click="load">
                Thử lại
            </button>
        </p>
        <div
            class="max-h-36 space-y-2 overflow-y-auto rounded-md border border-border p-3"
        >
            <p v-if="!options.length" class="text-sm text-muted-foreground">
                Không có kết quả.
            </p>
            <label
                v-for="item in options"
                :key="item.id"
                class="flex items-center gap-2 text-sm"
                ><input
                    :checked="value.includes(item.id)"
                    type="checkbox"
                    @change="toggle(item.id)"
                />{{ item.name
                }}<span
                    v-if="existingIds?.includes(item.id)"
                    class="text-muted-foreground"
                >
                    · Đã phân công</span
                ></label
            >
        </div>
        <p class="text-xs text-muted-foreground">
            Đã chọn {{ value.length }} ·
            <button
                type="button"
                :disabled="page <= 1"
                @click="changePage(page - 1)"
            >
                Trước
            </button>
            {{ page }} / {{ lastPage }}
            <button
                type="button"
                :disabled="page >= lastPage"
                @click="changePage(page + 1)"
            >
                Sau
            </button>
        </p>
    </div>
</template>
