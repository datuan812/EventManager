<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { writeCustomer } from '@/features/customers/api';
import { index, store, update, status } from '@/routes/management/venues';

type Venue = {
    id: number;
    code: string | null;
    name: string;
    address: string | null;
    contact_name: string | null;
    phone: string | null;
    capacity: number | null;
    notes: string | null;
    status: string;
};
type Result = { data: Venue[]; total: number; last_page: number };
const auth = usePage().props.auth;
const can = (action: string) =>
    auth.permissions?.['venues.' + action]?.includes('ALL') ?? false;
const results = ref<Result | null>(null);
const search = ref('');
const filter = ref('');
const page = ref(1);
const error = ref('');
const loading = ref(true);
const saving = ref(false);
const open = ref(false);
const selected = ref<Venue | null>(null);
const detail = ref<Venue | null>(null);
const form = ref({
    code: '',
    name: '',
    address: '',
    contact_name: '',
    phone: '',
    capacity: '' as number | string,
    notes: '',
});
let controller: AbortController | undefined;
let timer: ReturnType<typeof setTimeout> | undefined;
async function load() {
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams({
            page: String(page.value),
            search: search.value,
            status: filter.value,
        });
        const response = await fetch(index.url() + '?' + params, {
            headers: { Accept: 'application/json' },
            signal: request.signal,
        });
        if (!response.ok) throw new Error('Không thể tải danh sách địa điểm.');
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
watch(filter, () => {
    page.value = 1;
    void load();
});
function edit(venue: Venue | null) {
    selected.value = venue;
    form.value = {
        code: venue?.code ?? '',
        name: venue?.name ?? '',
        address: venue?.address ?? '',
        contact_name: venue?.contact_name ?? '',
        phone: venue?.phone ?? '',
        capacity: venue?.capacity ?? '',
        notes: venue?.notes ?? '',
    };
    open.value = true;
}
async function save() {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        await writeCustomer(
            selected.value ? update.url(selected.value.id) : store.url(),
            selected.value ? 'PUT' : 'POST',
            form.value,
        );
        open.value = false;
        toast.success('Đã lưu địa điểm.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể lưu.';
    } finally {
        saving.value = false;
    }
}
async function changeStatus(venue: Venue) {
    if (
        saving.value ||
        !window.confirm('Bạn muốn thay đổi trạng thái địa điểm?')
    )
        return;
    saving.value = true;
    try {
        await writeCustomer(status.url(venue.id), 'PATCH', {
            status: venue.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE',
        });
        toast.success('Đã cập nhật trạng thái.');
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
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8">
        <Head title="Địa điểm" />
        <p class="text-xs font-semibold text-primary uppercase">
            Quản lý sự kiện
        </p>
        <div class="mt-3 flex flex-wrap justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">Địa điểm</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Danh mục địa điểm tổ chức sự kiện.
                </p>
            </div>
            <Button v-if="can('create')" @click="edit(null)"
                >Thêm địa điểm</Button
            >
        </div>
        <p v-if="error && !open" role="alert" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div class="mt-8 rounded-2xl border border-border bg-card">
            <div class="flex flex-wrap gap-3 border-b border-border p-5">
                <Input
                    v-model="search"
                    placeholder="Tìm theo mã hoặc tên"
                    aria-label="Tìm địa điểm"
                /><select
                    v-model="filter"
                    class="rounded-md border border-border bg-input px-3"
                >
                    <option value="">Tất cả trạng thái</option>
                    <option value="ACTIVE">Hoạt động</option>
                    <option value="INACTIVE">Ngừng hoạt động</option>
                </select>
            </div>
            <div
                v-if="loading"
                class="m-5 h-24 animate-pulse rounded-xl bg-muted"
            />
            <p
                v-else-if="!results?.data.length"
                class="p-12 text-center text-muted-foreground"
            >
                Không tìm thấy địa điểm.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-muted">
                        <tr>
                            <th class="p-4">Mã</th>
                            <th class="p-4">Tên</th>
                            <th class="p-4">Địa chỉ</th>
                            <th class="p-4">Trạng thái</th>
                            <th class="p-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="venue in results.data" :key="venue.id">
                            <td class="p-4">{{ venue.code || '—' }}</td>
                            <td class="p-4">{{ venue.name }}</td>
                            <td class="p-4">{{ venue.address || '—' }}</td>
                            <td class="p-4">
                                {{
                                    venue.status === 'ACTIVE'
                                        ? 'Hoạt động'
                                        : 'Ngừng hoạt động'
                                }}
                            </td>
                            <td class="space-x-3 p-4">
                                <button
                                    class="text-primary"
                                    @click="detail = venue"
                                >
                                    Chi tiết</button
                                ><button
                                    v-if="can('update')"
                                    class="text-primary"
                                    @click="edit(venue)"
                                >
                                    Sửa</button
                                ><button
                                    v-if="can('status')"
                                    class="text-primary"
                                    :disabled="saving"
                                    @click="changeStatus(venue)"
                                >
                                    Đổi trạng thái
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="results"
                class="flex justify-between border-t border-border p-4 text-sm"
            >
                <span>{{ results.total }} địa điểm</span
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
        <Dialog v-model:open="open"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>{{
                        selected ? 'Sửa địa điểm' : 'Thêm địa điểm'
                    }}</DialogTitle></DialogHeader
                >
                <form class="space-y-3" @submit.prevent="save">
                    <label class="grid gap-1 text-sm"
                        >Mã địa điểm<Input v-model="form.code" disabled placeholder="Tự động tạo khi lưu" /></label
                    ><label class="grid gap-1 text-sm"
                        >Tên địa điểm<Input
                            v-model="form.name"
                            required /></label
                    ><label class="grid gap-1 text-sm"
                        >Địa chỉ<Input v-model="form.address" /></label
                    ><label class="grid gap-1 text-sm"
                        >Người liên hệ<Input
                            v-model="form.contact_name" /></label
                    ><label class="grid gap-1 text-sm"
                        >Điện thoại<Input v-model="form.phone" /></label
                    ><label class="grid gap-1 text-sm"
                        >Sức chứa<Input
                            v-model.number="form.capacity"
                            type="number"
                            min="0" /></label
                    ><label class="grid gap-1 text-sm"
                        >Ghi chú<Input v-model="form.notes"
                    /></label>
                    <p v-if="error" class="text-sm text-destructive">
                        {{ error }}
                    </p>
                    <Button :disabled="saving">{{
                        saving ? 'Đang lưu…' : 'Lưu'
                    }}</Button>
                </form></DialogContent
            ></Dialog
        >
        <Dialog :open="!!detail" @update:open="!$event && (detail = null)"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>{{ detail?.name }}</DialogTitle></DialogHeader
                >
                <div v-if="detail" class="space-y-2 text-sm">
                    <p>Mã: {{ detail.code || '—' }}</p>
                    <p>Địa chỉ: {{ detail.address || '—' }}</p>
                    <p>Người liên hệ: {{ detail.contact_name || '—' }}</p>
                    <p>Điện thoại: {{ detail.phone || '—' }}</p>
                    <p>Sức chứa: {{ detail.capacity ?? '—' }}</p>
                    <p>Ghi chú: {{ detail.notes || '—' }}</p>
                </div></DialogContent
            ></Dialog
        >
    </div>
</template>
