<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { request } from '@/features/events/api';

type Warehouse = { id: number; code: string; name: string };
type Location = { id: number; parent_id: number | null; code: string; name: string; location_type: string; purpose: string; status: string; sort_order: number; description: string | null };
const permissions = usePage().props.auth.permissions;
const can = (permission: string) => permissions?.[permission]?.some((scope) => ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope)) ?? false;
const warehouses = ref<Warehouse[]>([]);
const selected = ref<number | null>(null);
const locations = ref<Location[]>([]);
const loading = ref(false);
const error = ref('');
const formError = ref('');
const editing = ref<Location | null>(null);
const open = ref(false);
const saving = ref(false);
const search = ref('');
const blankForm = () => ({ code: '', name: '', location_type: 'ZONE', purpose: 'STORAGE', parent_id: '', sort_order: 0, description: '' });
const form = ref(blankForm());

const visibleLocations = computed(() => {
    const byParent = new Map<number | null, Location[]>();
    for (const item of locations.value) {
        const group = byParent.get(item.parent_id) ?? [];
        group.push(item);
        byParent.set(item.parent_id, group);
    }
    const result: { item: Location; depth: number }[] = [];
    const visited = new Set<number>();
    function visit(parent: number | null, depth: number): void {
        for (const item of byParent.get(parent) ?? []) {
            if (visited.has(item.id)) continue;
            visited.add(item.id);
            if (!search.value || `${item.code} ${item.name}`.toLocaleLowerCase('vi').includes(search.value.toLocaleLowerCase('vi'))) result.push({ item, depth });
            visit(item.id, depth + 1);
        }
    }
    visit(null, 0);
    return result;
});
const parentOptions = computed(() => locations.value.filter((candidate) => {
    if (candidate.status !== 'ACTIVE' || candidate.id === editing.value?.id) return false;
    if (form.value.location_type === 'ZONE') return false;
    if (form.value.location_type === 'RACK' && candidate.location_type !== 'ZONE') return false;
    if (form.value.location_type === 'BIN' && !['ZONE', 'RACK'].includes(candidate.location_type)) return false;
    let parent = candidate.parent_id;
    const seen = new Set<number>();
    while (parent) {
        if (parent === editing.value?.id || seen.has(parent)) return false;
        seen.add(parent);
        parent = locations.value.find((item) => item.id === parent)?.parent_id ?? null;
    }
    return true;
}));
function showEditor(item?: Location): void {
    editing.value = item ?? null;
    form.value = item ? { code: item.code, name: item.name, location_type: item.location_type, purpose: item.purpose, parent_id: item.parent_id ? String(item.parent_id) : '', sort_order: item.sort_order, description: item.description ?? '' } : blankForm();
    formError.value = '';
    open.value = true;
}
async function load(): Promise<void> {
    if (!selected.value) { locations.value = []; return; }
    loading.value = true; error.value = '';
    try { locations.value = await request<Location[]>(`/management/warehouses/${selected.value}/locations`); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải vị trí lưu trữ.'; }
    finally { loading.value = false; }
}
async function loadWarehouses(): Promise<void> {
    loading.value = true;
    try {
        const result = await request<{ data: Warehouse[] }>('/management/warehouses');
        warehouses.value = result.data;
        selected.value = warehouses.value[0]?.id ?? null;
        await load();
    } catch (e) { error.value = e instanceof Error ? e.message : 'Không thể tải danh sách kho.'; }
    finally { loading.value = false; }
}
async function save(): Promise<void> {
    if (!selected.value || saving.value) return;
    saving.value = true; formError.value = '';
    try {
        const url = editing.value ? `/management/warehouse-locations/${editing.value.id}` : `/management/warehouses/${selected.value}/locations`;
        await request(url, editing.value ? 'PUT' : 'POST', { ...form.value, parent_id: form.value.parent_id ? Number(form.value.parent_id) : null });
        open.value = false;
        toast.success('Đã lưu vị trí lưu trữ.');
        await load();
    } catch (e) { formError.value = e instanceof Error ? e.message : 'Không thể lưu vị trí.'; }
    finally { saving.value = false; }
}
async function toggle(item: Location): Promise<void> {
    if (!window.confirm(item.status === 'ACTIVE' ? `Ngừng hoạt động vị trí ${item.name}?` : `Kích hoạt vị trí ${item.name}?`)) return;
    try { await request(`/management/warehouse-locations/${item.id}/status`, 'PATCH', { status: item.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE' }); await load(); }
    catch (e) { error.value = e instanceof Error ? e.message : 'Không thể đổi trạng thái vị trí.'; }
}
onMounted(loadWarehouses);
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Vị trí lưu trữ" />
        <p class="text-xs font-semibold tracking-[0.16em] text-primary uppercase">Quản lý kho</p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div><h1 class="text-3xl font-bold tracking-tight">Vị trí lưu trữ</h1><p class="mt-2 text-sm text-muted-foreground">Quản lý khu vực, kệ và ô lưu trữ theo từng kho.</p></div>
            <Button v-if="selected && can('warehouse-locations.create')" @click="showEditor()">Thêm vị trí</Button>
        </div>
        <div v-if="error" role="alert" class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive">{{ error }} <button class="underline" @click="loadWarehouses">Thử lại</button></div>
        <section class="mt-8 rounded-2xl border border-border bg-card">
            <div class="flex flex-col gap-3 border-b border-border p-5 sm:flex-row">
                <Input v-model="search" aria-label="Tìm vị trí lưu trữ" placeholder="Tìm theo mã hoặc tên..." />
                <select v-model="selected" aria-label="Chọn kho" class="field min-w-48" @change="load"><option :value="null">Chọn kho</option><option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">{{ warehouse.code }} - {{ warehouse.name }}</option></select>
            </div>
            <div v-if="loading" class="space-y-3 p-6" aria-label="Đang tải"><div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-xl bg-muted" /></div>
            <div v-else-if="!visibleLocations.length" class="p-12 text-center text-sm text-muted-foreground">{{ selected ? 'Không tìm thấy vị trí phù hợp.' : 'Chưa có kho để hiển thị vị trí.' }}</div>
            <div v-else class="overflow-x-auto"><table class="w-full min-w-[750px] text-left text-sm">
                <thead class="bg-muted text-muted-foreground"><tr><th class="p-4">Mã</th><th class="p-4">Tên vị trí</th><th class="p-4">Loại</th><th class="p-4">Mục đích</th><th class="p-4">Trạng thái</th><th class="p-4">Thao tác</th></tr></thead>
                <tbody class="divide-y divide-border"><tr v-for="{ item, depth } in visibleLocations" :key="item.id"><td class="p-4">{{ item.code }}</td><td class="p-4 font-semibold"><span :style="{ paddingLeft: `${depth * 20}px` }">{{ depth ? '↳ ' : '' }}{{ item.name }}</span></td><td class="p-4">{{ item.location_type }}</td><td class="p-4">{{ item.purpose }}</td><td class="p-4">{{ item.status === 'ACTIVE' ? 'Hoạt động' : 'Ngừng hoạt động' }}</td><td class="space-x-3 whitespace-nowrap p-4"><button v-if="can('warehouse-locations.update')" class="text-primary hover:underline" @click="showEditor(item)">Sửa</button><button v-if="can('warehouse-locations.status')" class="text-primary hover:underline" @click="toggle(item)">{{ item.status === 'ACTIVE' ? 'Vô hiệu hóa' : 'Kích hoạt' }}</button></td></tr></tbody>
            </table></div>
        </section>
        <Dialog :open="open" @update:open="!saving && (open = $event)">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader><DialogTitle>{{ editing ? 'Chỉnh sửa vị trí lưu trữ' : 'Thêm vị trí lưu trữ' }}</DialogTitle><DialogDescription>Nhập thông tin vị trí thuộc kho đã chọn.</DialogDescription></DialogHeader>
                <form class="space-y-4" @submit.prevent="save">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2"><Label for="location-code">Mã vị trí</Label><Input id="location-code" v-model="form.code" :disabled="!!editing" placeholder="Để trống để tự sinh" /></div>
                        <div class="grid gap-2"><Label for="location-name">Tên vị trí</Label><Input id="location-name" v-model="form.name" required /></div>
                        <div class="grid gap-2"><Label for="location-type">Loại vị trí</Label><select id="location-type" v-model="form.location_type" class="field" @change="form.parent_id = ''"><option value="ZONE">Khu vực</option><option value="RACK">Kệ</option><option value="BIN">Ô lưu trữ</option></select></div>
                        <div class="grid gap-2"><Label for="location-purpose">Mục đích sử dụng</Label><select id="location-purpose" v-model="form.purpose" class="field"><option value="STORAGE">Lưu trữ</option><option value="STAGING">Chuẩn bị bàn giao</option><option value="RECEIVING">Tiếp nhận</option><option value="INSPECTION">Chờ kiểm tra</option><option value="QUARANTINE">Cách ly</option><option value="MAINTENANCE">Bảo trì</option><option value="DISPOSAL">Chờ thanh lý</option></select></div>
                        <div class="grid gap-2"><Label for="location-parent">Vị trí cha</Label><select id="location-parent" v-model="form.parent_id" class="field"><option value="">Vị trí gốc</option><option v-for="item in parentOptions" :key="item.id" :value="item.id">{{ item.code }} - {{ item.name }}</option></select></div>
                        <div class="grid gap-2"><Label for="location-order">Thứ tự</Label><Input id="location-order" v-model.number="form.sort_order" type="number" min="0" /></div>
                    </div>
                    <div class="grid gap-2"><Label for="location-description">Mô tả</Label><textarea id="location-description" v-model="form.description" class="field min-h-24" /></div>
                    <p v-if="formError" role="alert" class="text-sm text-destructive">{{ formError }}</p>
                    <DialogFooter><Button type="button" variant="outline" :disabled="saving" @click="open = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</Button></DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

<style scoped>
.field { min-height: 2.5rem; border: 1px solid var(--border-strong); border-radius: .5rem; background: var(--input); padding: .5rem .75rem; font-size: .875rem; }
</style>
