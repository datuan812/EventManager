<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { request } from '@/features/events/api';
import { index, store, update, status } from '@/routes/management/work-types';
type Item = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    sort_order: number;
    requires_event: boolean;
    status: string;
};
const items = ref<Item[]>([]);
const page = ref(1);
const last = ref(1);
const search = ref('');
const editing = ref<number | null>(null);
const form = ref({
    code: '',
    name: '',
    description: '',
    sort_order: 0,
    requires_event: false,
});
const open = ref(false);
const busy = ref(false);
const loading = ref(true);
const error = ref('');
const permissions = usePage().props.auth.permissions;
const can = (permission: string) => permissions?.[permission]?.includes('ALL');
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{ data: Item[]; last_page: number }>(
            index.url({
                query: { page: page.value, search: search.value || undefined },
            }),
        );
        items.value = result.data;
        last.value = result.last_page;
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải danh mục.';
    } finally {
        loading.value = false;
    }
}
function edit(item?: Item) {
    error.value = '';
    editing.value = item?.id ?? null;
    form.value = {
        code: item?.code ?? '',
        name: item?.name ?? '',
        description: item?.description ?? '',
        sort_order: item?.sort_order ?? 0,
        requires_event: !!item?.requires_event,
    };
    open.value = true;
}
async function save() {
    if (busy.value) return;
    busy.value = true;
    try {
        await request(
            editing.value ? update.url(editing.value) : store.url(),
            editing.value ? 'PUT' : 'POST',
            form.value,
        );
        open.value = false;
        toast.success('Đã lưu loại công việc.');
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể lưu.';
    } finally {
        busy.value = false;
    }
}
async function change(item: Item) {
    if (busy.value || !window.confirm('Thay đổi trạng thái loại công việc?'))
        return;
    busy.value = true;
    try {
        await request(status.url(item.id), 'PATCH', {
            status: item.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE',
        });
        await load();
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể thay đổi trạng thái.';
    } finally {
        busy.value = false;
    }
}
let timer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Loại công việc" />
        <p class="text-xs font-semibold tracking-[0.16em] text-primary uppercase">Chấm công</p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div><h1 class="text-3xl font-bold tracking-tight">Loại công việc</h1><p class="mt-2 text-sm text-muted-foreground">Quản lý danh mục loại công việc trong công ty.</p></div>
            <Button v-if="can('work-types.create')" @click="edit()">Thêm mới</Button>
        </div>
        <div v-if="error && !open" role="alert" class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive">{{ error }} <button class="underline" @click="load">Thử lại</button></div>
        <section class="mt-8 rounded-2xl border border-border bg-card">
            <div class="border-b border-border p-5"><Input v-model="search" aria-label="Tìm kiếm loại công việc" placeholder="Tìm theo mã hoặc tên..." /></div>
            <div v-if="loading" class="space-y-3 p-6" aria-label="Đang tải"><div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-xl bg-muted" /></div>
            <div v-else-if="!items.length" class="p-12 text-center text-sm text-muted-foreground">Không tìm thấy dữ liệu phù hợp.</div>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="bg-muted text-muted-foreground"><tr><th class="p-4">Mã</th><th class="p-4">Tên</th><th class="p-4">Mô tả</th><th class="p-4">Thứ tự</th><th class="p-4">Sự kiện</th><th class="p-4">Trạng thái</th><th class="p-4">Thao tác</th></tr></thead>
                    <tbody class="divide-y divide-border"><tr v-for="item in items" :key="item.id">
                        <td class="p-4">{{ item.code }}</td><td class="p-4 font-semibold">{{ item.name }}</td><td class="p-4">{{ item.description || '—' }}</td><td class="p-4">{{ item.sort_order }}</td><td class="p-4">{{ item.requires_event ? 'Bắt buộc' : 'Không bắt buộc' }}</td><td class="p-4">{{ item.status === 'ACTIVE' ? 'Hoạt động' : 'Ngừng hoạt động' }}</td>
                        <td class="space-x-3 whitespace-nowrap p-4"><button v-if="can('work-types.update')" class="text-primary hover:underline" @click="edit(item)">Sửa</button><button v-if="can('work-types.status')" class="text-primary hover:underline" :disabled="busy" @click="change(item)">{{ item.status === 'ACTIVE' ? 'Vô hiệu hóa' : 'Kích hoạt' }}</button></td>
                    </tr></tbody>
                </table>
            </div>
            <div v-if="!loading" class="flex justify-end gap-3 border-t border-border p-4 text-sm text-muted-foreground"><button :disabled="page <= 1" @click="page--; load()">Trước</button><span>{{ page }} / {{ last }}</span><button :disabled="page >= last" @click="page++; load()">Sau</button></div>
        </section>
        <Dialog :open="open" @update:open="!busy && (open = $event)">
            <DialogContent class="max-h-[90dvh] overflow-y-auto">
                <DialogHeader><DialogTitle>{{ editing ? 'Chỉnh sửa loại công việc' : 'Thêm loại công việc' }}</DialogTitle><DialogDescription>Nhập thông tin để quản lý danh mục loại công việc.</DialogDescription></DialogHeader>
                <form class="space-y-4" @submit.prevent="save">
                    <div class="grid gap-2"><Label for="work-type-code">Mã</Label><Input id="work-type-code" v-model="form.code" required maxlength="40" /></div>
                    <div class="grid gap-2"><Label for="work-type-name">Tên</Label><Input id="work-type-name" v-model="form.name" required maxlength="255" /></div>
                    <div class="grid gap-2"><Label for="work-type-description">Mô tả</Label><textarea id="work-type-description" v-model="form.description" class="min-h-24 rounded-lg border border-[var(--border-strong)] bg-[var(--input)] p-3 text-sm" /></div>
                    <div class="grid gap-2"><Label for="work-type-order">Thứ tự</Label><Input id="work-type-order" v-model.number="form.sort_order" type="number" min="0" required /></div>
                    <label class="flex items-center gap-2 text-sm"><input v-model="form.requires_event" type="checkbox" /> Cần liên kết sự kiện</label>
                    <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                    <DialogFooter><Button type="button" variant="outline" :disabled="busy" @click="open = false">Hủy</Button><Button :disabled="busy">{{ busy ? 'Đang lưu…' : 'Lưu' }}</Button></DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
