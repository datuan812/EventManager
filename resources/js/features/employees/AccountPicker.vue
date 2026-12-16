<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/management/employee-accounts';

type Account = {
    id: number;
    name: string;
    username: string | null;
    email: string;
};
defineProps<{ modelValue: number | null }>();
const emit = defineEmits<{
    'update:modelValue': [value: number | null];
    selected: [account: Account];
}>();
const search = ref('');
const selected = ref('');
const accounts = ref<Account[]>([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const error = ref('');
let controller: AbortController | undefined;
let timer: ReturnType<typeof setTimeout> | undefined;
async function load() {
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            index.url({
                query: { search: search.value || undefined, page: page.value },
            }),
            { headers: { Accept: 'application/json' }, signal: request.signal },
        );
        if (!response.ok) throw new Error('Không thể tải tài khoản.');
        const result = (await response.json()) as {
            data: Account[];
            last_page: number;
        };
        accounts.value = result.data;
        lastPage.value = result.last_page;
    } catch (reason) {
        if (!request.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải tài khoản.';
    } finally {
        if (!request.signal.aborted) loading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    if (!search.value) {
        controller?.abort();
        accounts.value = [];
        return;
    }
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
function choose(account: Account) {
    selected.value = account.name + ' · ' + account.email;
    emit('update:modelValue', account.id);
    emit('selected', account);
    search.value = '';
    accounts.value = [];
}
function clear() {
    selected.value = '';
    emit('update:modelValue', null);
}
function changePage(next: number) {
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
            class="flex justify-between gap-2 rounded-lg bg-muted px-3 py-2 text-sm"
        >
            <span>{{ selected || 'Tài khoản #' + modelValue }}</span
            ><button type="button" class="text-primary" @click="clear">
                Bỏ chọn
            </button>
        </div>
        <Input
            v-model="search"
            aria-label="Tìm tài khoản chưa liên kết"
            placeholder="Tìm tài khoản chưa liên kết..."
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
            v-else-if="accounts.length"
            class="max-h-44 overflow-y-auto rounded-lg border border-border bg-card"
        >
            <button
                v-for="account in accounts"
                :key="account.id"
                type="button"
                class="block w-full px-3 py-2 text-left text-sm hover:bg-accent"
                @click="choose(account)"
            >
                {{ account.name }} · {{ account.email }}
            </button>
            <div
                v-if="lastPage > 1"
                class="flex justify-between border-t border-border p-2 text-xs"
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
        </div>
    </div>
</template>
