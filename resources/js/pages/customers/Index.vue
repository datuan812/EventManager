<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { writeCustomer } from '@/features/customers/api';
import type { Customer } from '@/features/customers/types';
import {
    create as createPage,
    edit as editPage,
    show as showPage,
} from '@/routes/workspace/customers';
import {
    index,
    status as changeCustomerStatus,
} from '@/routes/management/customers';

type Result = {
    data: Customer[];
    current_page: number;
    last_page: number;
    total: number;
};
const auth = usePage().props.auth;
const results = ref<Result | null>(null);
const search = ref('');
const filter = ref('');
const type = ref('');
const page = ref(1);
const loading = ref(true);
const saving = ref(false);
const error = ref('');
let controller: AbortController | undefined;
let timer: ReturnType<typeof setTimeout> | undefined;
function can(action: string) {
    return auth.permissions?.['customers.' + action]?.includes('ALL') ?? false;
}
async function load() {
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            index.url({
                query: {
                    search: search.value || undefined,
                    status: filter.value || undefined,
                    type: type.value || undefined,
                    page: page.value,
                },
            }),
            { headers: { Accept: 'application/json' }, signal: request.signal },
        );
        if (!response.ok)
            throw new Error('Không thể tải danh sách khách hàng.');
        results.value = (await response.json()) as Result;
    } catch (reason) {
        if (!request.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải danh sách.';
    } finally {
        if (!request.signal.aborted) loading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch([filter, type], () => {
    page.value = 1;
    void load();
});
function edit(customer: Customer | null) {
    router.visit(customer ? editPage.url(customer.id) : createPage.url());
}
function show(customer: Customer) {
    router.visit(showPage.url(customer.id));
}
function changePage(next: number) {
    page.value = next;
    void load();
}
async function setStatus(customer: Customer) {
    const next = customer.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
    if (
        !window.confirm(
            (next === 'ACTIVE' ? 'Kích hoạt' : 'Vô hiệu hóa') +
                ' khách hàng ' +
                customer.name +
                '?',
        )
    )
        return;
    saving.value = true;
    try {
        await writeCustomer(changeCustomerStatus.url(customer.id), 'PATCH', {
            status: next,
        });
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể đổi trạng thái.';
    } finally {
        saving.value = false;
    }
}
onMounted(load);
onBeforeUnmount(() => {
    controller?.abort();
    clearTimeout(timer);
});
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Khách hàng" />
        <p
            class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
        >
            Quản lý sự kiện
        </p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Khách hàng</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Thông tin khách hàng và người liên hệ.
                </p>
            </div>
            <Button v-if="can('create')" @click="edit(null)"
                >Thêm khách hàng</Button
            >
        </div>
        <p
            v-if="error"
            role="alert"
            class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div class="mt-8 rounded-2xl border border-border bg-card">
            <div
                class="flex flex-col gap-3 border-b border-border p-5 sm:flex-row"
            >
                <Input
                    v-model="search"
                    aria-label="Tìm khách hàng"
                    placeholder="Tìm theo mã, tên, email hoặc điện thoại..."
                /><select
                    v-model="filter"
                    aria-label="Lọc trạng thái"
                    class="rounded-lg border border-[var(--border-strong)] bg-[var(--input)] px-3 py-2 text-sm"
                >
                    <option value="">Tất cả trạng thái</option>
                    <option value="ACTIVE">Hoạt động</option>
                    <option value="INACTIVE">Ngừng hoạt động</option></select
                ><select
                    v-model="type"
                    aria-label="Lọc loại khách hàng"
                    class="rounded-lg border border-[var(--border-strong)] bg-[var(--input)] px-3 py-2 text-sm"
                >
                    <option value="">Tất cả loại</option>
                    <option value="INDIVIDUAL">Cá nhân</option>
                    <option value="COMPANY">Doanh nghiệp</option>
                </select>
            </div>
            <div v-if="loading" class="space-y-3 p-6" aria-label="Đang tải">
                <div
                    v-for="n in 4"
                    :key="n"
                    class="h-12 animate-pulse rounded-xl bg-muted"
                />
            </div>
            <p
                v-else-if="!results?.data.length"
                class="p-12 text-center text-sm text-muted-foreground"
            >
                Không tìm thấy khách hàng.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-muted text-muted-foreground">
                        <tr>
                            <th class="p-4">Mã</th>
                            <th class="p-4">Khách hàng</th>
                            <th class="p-4">Loại</th>
                            <th class="p-4">Trạng thái</th>
                            <th class="p-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="customer in results.data" :key="customer.id">
                            <td class="p-4">{{ customer.code || '—' }}</td>
                            <td class="p-4">
                                <span class="font-semibold">{{
                                    customer.name
                                }}</span>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        customer.email ||
                                        customer.phone ||
                                        'Chưa có thông tin liên hệ'
                                    }}
                                </p>
                            </td>
                            <td class="p-4">
                                {{
                                    customer.type === 'COMPANY'
                                        ? 'Doanh nghiệp'
                                        : customer.type === 'INDIVIDUAL'
                                          ? 'Cá nhân'
                                          : '—'
                                }}
                            </td>
                            <td class="p-4">
                                {{
                                    customer.status === 'ACTIVE'
                                        ? 'Hoạt động'
                                        : 'Ngừng hoạt động'
                                }}
                            </td>
                            <td class="space-x-3 p-4">
                                <button
                                    class="text-primary hover:underline"
                                    @click="show(customer)"
                                >
                                    Chi tiết</button
                                ><button
                                    v-if="can('update')"
                                    class="text-primary hover:underline"
                                    @click="edit(customer)"
                                >
                                    Sửa</button
                                ><button
                                    v-if="can('status')"
                                    class="text-primary hover:underline"
                                    :disabled="saving"
                                    @click="setStatus(customer)"
                                >
                                    {{
                                        customer.status === 'ACTIVE'
                                            ? 'Vô hiệu hóa'
                                            : 'Kích hoạt'
                                    }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="results && !loading"
                class="flex justify-between border-t border-border p-4 text-sm text-muted-foreground"
            >
                <span>{{ results.total }} khách hàng</span
                ><span class="flex gap-3"
                    ><button
                        :disabled="page <= 1"
                        @click="changePage(page - 1)"
                    >
                        Trước</button
                    >{{ page }} / {{ results.last_page
                    }}<button
                        :disabled="page >= results.last_page"
                        @click="changePage(page + 1)"
                    >
                        Sau
                    </button></span
                >
            </div>
        </div>
    </div>
</template>
