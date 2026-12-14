<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { index } from '@/routes/management/roles';

type Role = { id: number; name: string; code: string };
const props = defineProps<{ modelValue: number[] }>();
const emit = defineEmits<{ 'update:modelValue': [value: number[]] }>();
const roles = ref<Role[]>([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(true);
const error = ref('');
const controller = new AbortController();
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            index.url({ query: { page: page.value } }),
            {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            },
        );
        if (!response.ok) throw new Error('Không thể tải vai trò.');
        const result = (await response.json()) as {
            data: Role[];
            last_page: number;
        };
        roles.value = result.data;
        lastPage.value = result.last_page;
    } catch (reason) {
        if (!controller.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải vai trò.';
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}
function toggle(id: number, checked: boolean) {
    emit(
        'update:modelValue',
        checked
            ? [...props.modelValue, id]
            : props.modelValue.filter((value) => value !== id),
    );
}
function changePage(next: number) {
    page.value = next;
    void load();
}
onMounted(load);
onBeforeUnmount(() => controller.abort());
</script>

<template>
    <fieldset class="space-y-2 rounded-xl border border-border p-4">
        <legend class="px-1 text-sm font-semibold">Vai trò</legend>
        <p v-if="loading" class="animate-pulse text-sm text-muted-foreground">
            Đang tải…
        </p>
        <p v-else-if="error" class="text-sm text-destructive">
            {{ error }}
            <button type="button" class="underline" @click="load">
                Thử lại
            </button>
        </p>
        <label
            v-for="role in roles"
            :key="role.id"
            class="flex items-center gap-2 text-sm"
            ><input
                type="checkbox"
                class="accent-primary"
                :checked="modelValue.includes(role.id)"
                @change="
                    toggle(role.id, ($event.target as HTMLInputElement).checked)
                "
            />{{ role.name }}</label
        >
        <div
            v-if="lastPage > 1"
            class="flex justify-between text-xs text-muted-foreground"
        >
            <button
                type="button"
                :disabled="page <= 1"
                @click="changePage(page - 1)"
            >
                Trước</button
            ><span>{{ page }} / {{ lastPage }}</span
            ><button
                type="button"
                :disabled="page >= lastPage"
                @click="changePage(page + 1)"
            >
                Sau
            </button>
        </div>
    </fieldset>
</template>
