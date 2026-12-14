<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ChoiceList from '@/features/events/ChoiceList.vue';
import {
    formatTime,
    request,
    statuses,
    type EventRecord,
} from '@/features/events/api';
import { index } from '@/routes/management/events';
import { create, show } from '@/routes/workspace/events';

type Result = { data: EventRecord[]; total: number; last_page: number };
const auth = usePage().props.auth;
const can = (permission: string) =>
    auth.permissions?.[permission]?.includes('ALL') ?? false;
const results = ref<Result | null>(null);
const search = ref('');
const status = ref('');
const type = ref('');
const page = ref(1);
const customer = ref<number[]>([]);
const venue = ref<number[]>([]);
const manager = ref<number[]>([]);
const from = ref('');
const to = ref('');
const sort = ref('starts_at');
const direction = ref('desc');
const loading = ref(true);
const error = ref('');
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController;
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = '';
    try {
        results.value = await request<Result>(
            index.url({
                query: {
                    search: search.value || undefined,
                    status: status.value || undefined,
                    type: type.value || undefined,
                    customer_id: customer.value[0],
                    venue_id: venue.value[0],
                    manager_id: manager.value[0],
                    from: from.value
                        ? new Date(from.value + 'T00:00:00+07:00').toISOString()
                        : undefined,
                    to: to.value
                        ? new Date(to.value + 'T23:59:59+07:00').toISOString()
                        : undefined,
                    sort: sort.value,
                    direction: direction.value,
                    page: page.value,
                },
            }),
            'GET',
            undefined,
            current.signal,
        );
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải sự kiện.';
    } finally {
        if (!current.signal.aborted) loading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch([status, type], () => {
    page.value = 1;
    void load();
});
watch([customer, venue, manager, from, to, sort, direction], () => {
    page.value = 1;
    void load();
});
function changePage(value: number) {
    page.value = value;
    void load();
}
onMounted(load);
onBeforeUnmount(() => {
    controller?.abort();
    clearTimeout(timer);
});
</script>
<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8">
        <Head title="Sự kiện" />
        <p class="text-xs font-semibold text-primary uppercase">
            Quản lý sự kiện
        </p>
        <div class="mt-3 flex flex-wrap justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">Sự kiện</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Quản lý sự kiện và lịch trình.
                </p>
            </div>
            <Button v-if="can('events.create')" as-child
                ><Link :href="create.url()">Tạo sự kiện</Link></Button
            >
        </div>
        <p v-if="error" role="alert" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div class="mt-8 rounded-2xl border border-border bg-card">
            <div class="space-y-3 border-b border-border p-5">
                <div class="flex flex-wrap gap-3">
                    <Input
                        v-model="search"
                        placeholder="Tìm theo mã hoặc tên"
                        aria-label="Tìm sự kiện"
                    /><Input
                        v-model="type"
                        placeholder="Loại sự kiện"
                        aria-label="Lọc loại sự kiện"
                    /><select
                        v-model="status"
                        class="rounded-md border border-border bg-input px-3 py-2 text-sm"
                    >
                        <option value="">Tất cả trạng thái</option>
                        <option
                            v-for="(label, key) in statuses"
                            :key="key"
                            :value="key"
                        >
                            {{ label }}
                        </option>
                    </select>
                </div>
                <details>
                    <summary class="cursor-pointer text-sm text-primary">
                        Bộ lọc và sắp xếp
                    </summary>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <label class="text-sm"
                            >Từ ngày<Input v-model="from" type="date" /></label
                        ><label class="text-sm"
                            >Đến ngày<Input v-model="to" type="date" /></label
                        ><label class="text-sm"
                            >Sắp xếp<select
                                v-model="sort"
                                class="block w-full rounded-md border border-border bg-input p-2"
                            >
                                <option value="starts_at">Thời gian</option>
                                <option value="name">Tên</option>
                                <option value="code">Mã</option>
                                <option value="created_at">Ngày tạo</option>
                            </select></label
                        ><select
                            v-model="direction"
                            class="rounded-md border border-border bg-input p-2 text-sm"
                        >
                            <option value="desc">Giảm dần</option>
                            <option value="asc">Tăng dần</option>
                        </select>
                        <div v-if="can('customers.view')" class="text-sm">
                            Khách hàng<ChoiceList
                                v-model="customer"
                                kind="customer"
                            />
                        </div>
                        <div v-if="can('venues.view')" class="text-sm">
                            Địa điểm<ChoiceList v-model="venue" kind="venue" />
                        </div>
                        <div v-if="can('employees.view')" class="text-sm">
                            Người phụ trách<ChoiceList
                                v-model="manager"
                                kind="employee"
                            />
                        </div>
                    </div>
                </details>
            </div>
            <div
                v-if="loading"
                class="m-5 h-24 animate-pulse rounded-xl bg-muted"
            />
            <p
                v-else-if="!results?.data.length"
                class="p-12 text-center text-muted-foreground"
            >
                Không tìm thấy sự kiện.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-muted">
                        <tr>
                            <th class="p-4">Mã</th>
                            <th class="p-4">Sự kiện</th>
                            <th class="p-4">Khách hàng</th>
                            <th class="p-4">Địa điểm</th>
                            <th class="p-4">Thời gian</th>
                            <th class="p-4">Phụ trách</th>
                            <th class="p-4">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="item in results.data" :key="item.id">
                            <td class="p-4">{{ item.code }}</td>
                            <td class="p-4">
                                <Link
                                    :href="show.url(item.id)"
                                    class="font-semibold text-primary hover:underline"
                                    >{{ item.name }}</Link
                                >
                            </td>
                            <td class="p-4">
                                {{ item.customer?.name || '—' }}
                            </td>
                            <td class="p-4">
                                {{
                                    item.locations
                                        ?.map((x) => x.venue?.name)
                                        .join(', ') || '—'
                                }}
                            </td>
                            <td class="p-4">
                                {{
                                    item.starts_at
                                        ? formatTime(item.starts_at)
                                        : '—'
                                }}
                            </td>
                            <td class="p-4">
                                {{
                                    item.managers
                                        ?.map((x) => x.name)
                                        .join(', ') || '—'
                                }}
                            </td>
                            <td class="p-4">
                                {{ statuses[item.status] || item.status }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="results"
                class="flex justify-between border-t border-border p-4 text-sm"
            >
                <span>{{ results.total }} sự kiện</span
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
