<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { request } from '@/features/events/api';

type Tab = 'categories' | 'units' | 'types' | 'kits';
type Specification = { name: string; value: string; unit: string };
type KitComponent = { equipment_item_id: number; quantity: number };

const tab = ref<Tab>('types');
const data = ref<any[]>([]);
const categories = ref<any[]>([]);
const units = ref<any[]>([]);
const typesForKit = ref<any[]>([]);
const loading = ref(false);
const error = ref('');
const saving = ref(false);
const open = ref(false);
const search = ref('');
const auth = usePage().props.auth as any;
const can = (permission: string): boolean => auth.permissions?.[permission]?.includes('ALL') ?? false;
const typeForm = ref({ name: '', code: '', equipment_category_id: '', unit_id: '', tracking_type: 'QUANTITY', usage_type: 'REUSABLE', minimum_stock: 0, turnover_minutes: 0, brand: '', model: '', specifications: [] as Specification[] });
const categoryForm = ref({ name: '', code: '', parent_id: '' });
const unitForm = ref({ name: '', code: '', symbol: '', allows_decimal: false, quantity_precision: 0 });
const kitForm = ref({ name: '', code: '', components: [] as KitComponent[] });
const specDraft = ref<Specification>({ name: '', value: '', unit: '' });
const componentDraft = ref({ equipment_item_id: '', quantity: 1 });

function addSpec(): void {
    if (!specDraft.value.name.trim() || !specDraft.value.value.trim()) return;
    typeForm.value.specifications.push({ ...specDraft.value });
    specDraft.value = { name: '', value: '', unit: '' };
}
function removeSpec(index: number): void { typeForm.value.specifications.splice(index, 1); }
function addComponent(): void {
    const id = Number(componentDraft.value.equipment_item_id);
    if (!id || componentDraft.value.quantity <= 0 || kitForm.value.components.some((component) => component.equipment_item_id === id)) return;
    kitForm.value.components.push({ equipment_item_id: id, quantity: Number(componentDraft.value.quantity) });
    componentDraft.value = { equipment_item_id: '', quantity: 1 };
}
function removeComponent(index: number): void { kitForm.value.components.splice(index, 1); }

async function load(): Promise<void> {
    loading.value = true; error.value = '';
    try {
        if (!categories.value.length && can('equipment-categories.view')) categories.value = (await request<any>('/management/equipment/categories')).flatMap((item: any) => [item, ...(item.children || [])]);
        if (!units.value.length && can('equipment-units.view')) units.value = (await request<any>('/management/equipment/units')).data || [];
        if (!typesForKit.value.length && can('equipment-types.view')) typesForKit.value = (await request<any>('/management/equipment/types?per_page=100')).data || [];
        const url = tab.value === 'types' ? `/management/equipment/types?search=${encodeURIComponent(search.value)}` : tab.value === 'kits' ? '/management/equipment/kits' : `/management/equipment/${tab.value}`;
        const response = await request<any>(url); data.value = response.data || response;
    } catch (exception) { error.value = exception instanceof Error ? exception.message : 'Không thể tải danh mục thiết bị.'; }
    finally { loading.value = false; }
}
async function create(): Promise<void> {
    if (saving.value) return;
    saving.value = true; error.value = '';
    try {
        if (tab.value === 'categories') await request('/management/equipment/categories', 'POST', categoryForm.value);
        else if (tab.value === 'units') await request('/management/equipment/units', 'POST', unitForm.value);
        else if (tab.value === 'types') await request('/management/equipment/types', 'POST', { ...typeForm.value, equipment_category_id: typeForm.value.equipment_category_id ? Number(typeForm.value.equipment_category_id) : null, unit_id: Number(typeForm.value.unit_id) });
        else await request('/management/equipment/kits', 'POST', kitForm.value);
        open.value = false;
        await load();
    } catch (exception) { error.value = exception instanceof Error ? exception.message : 'Không thể lưu dữ liệu.'; }
    finally { saving.value = false; }
}
onMounted(load);
</script>

<template>
    <div class="mx-auto w-full max-w-7xl space-y-6 px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Quản lý thiết bị" />
        <div><p class="text-xs font-semibold tracking-[0.16em] text-primary uppercase">Quản lý thiết bị</p><h1 class="mt-3 text-3xl font-bold tracking-tight">Quản lý thiết bị</h1><p class="mt-2 text-sm text-muted-foreground">Danh mục, đơn vị tính, loại và bộ thiết bị.</p></div>
        <div class="flex flex-wrap gap-2 border-b border-border"><button v-for="item in [{ id: 'types', label: 'Loại thiết bị' }, { id: 'categories', label: 'Danh mục' }, { id: 'units', label: 'Đơn vị tính' }, { id: 'kits', label: 'Bộ thiết bị' }]" :key="item.id" class="px-3 py-2 text-sm" :class="tab === item.id ? 'border-b-2 border-primary font-semibold text-primary' : ''" @click="tab = item.id as Tab; load()">{{ item.label }}</button></div>
        <p v-if="error && !open" role="alert" class="rounded-xl border border-destructive/30 p-4 text-sm text-destructive">{{ error }}</p>
        <div class="flex justify-end"><Button v-if="(tab === 'types' && can('equipment-types.create')) || (tab === 'categories' && can('equipment-categories.create')) || (tab === 'units' && can('equipment-units.create')) || (tab === 'kits' && can('equipment-kits.create'))" @click="error = ''; open = true">Thêm mới</Button></div>
        <Dialog :open="open" @update:open="!saving && (open = $event)">
          <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader><DialogTitle>{{ tab === 'types' ? 'Thêm loại thiết bị' : tab === 'categories' ? 'Thêm danh mục thiết bị' : tab === 'units' ? 'Thêm đơn vị tính' : 'Thêm bộ thiết bị' }}</DialogTitle><DialogDescription>Nhập thông tin để quản lý danh mục thiết bị.</DialogDescription></DialogHeader>
        <form class="space-y-4" @submit.prevent="create">
            <div class="grid gap-4 sm:grid-cols-2">
                <template v-if="tab === 'categories'"><input v-model="categoryForm.code" placeholder="Mã danh mục" class="field" /><input v-model="categoryForm.name" required placeholder="Tên danh mục" class="field" /></template>
                <template v-else-if="tab === 'units'"><input v-model="unitForm.code" placeholder="Mã đơn vị" class="field" /><input v-model="unitForm.name" required placeholder="Tên đơn vị" class="field" /><input v-model="unitForm.symbol" required placeholder="Ký hiệu" class="field" /></template>
                <template v-else-if="tab === 'types'"><input v-model="typeForm.code" placeholder="Mã thiết bị" class="field" /><input v-model="typeForm.name" required placeholder="Tên thiết bị" class="field" /><select v-model="typeForm.unit_id" required class="field"><option value="">Đơn vị tính</option><option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }} ({{ unit.symbol }})</option></select><select v-model="typeForm.tracking_type" class="field"><option value="SERIAL">Theo số serial</option><option value="QUANTITY">Theo số lượng</option></select><select v-model="typeForm.usage_type" class="field"><option value="REUSABLE">Tái sử dụng</option><option value="CONSUMABLE">Tiêu hao</option></select></template>
                <template v-else><input v-model="kitForm.code" placeholder="Mã kit" class="field" /><input v-model="kitForm.name" required placeholder="Tên kit" class="field" /></template>
            </div>
            <div v-if="tab === 'types'" class="space-y-2"><p class="text-sm font-medium">Thông số kỹ thuật</p><div v-for="(spec, index) in typeForm.specifications" :key="index" class="flex gap-2"><span class="flex-1 rounded border border-border p-2">{{ spec.name }}: {{ spec.value }} {{ spec.unit }}</span><button type="button" class="text-destructive" @click="removeSpec(index)">Xóa</button></div><div class="grid gap-2 sm:grid-cols-4"><input v-model="specDraft.name" placeholder="Tên thông số" class="field" /><input v-model="specDraft.value" placeholder="Giá trị" class="field" /><input v-model="specDraft.unit" placeholder="Đơn vị" class="field" /><button type="button" class="rounded-md border border-border px-3 py-2" @click="addSpec">Thêm thông số</button></div></div>
            <div v-if="tab === 'kits'" class="space-y-2"><p class="text-sm font-medium">Thành phần kit</p><div v-for="(component, index) in kitForm.components" :key="component.equipment_item_id" class="flex gap-2"><span class="flex-1 rounded border border-border p-2">{{ typesForKit.find((type) => type.id === component.equipment_item_id)?.name || component.equipment_item_id }} × {{ component.quantity }}</span><button type="button" class="text-destructive" @click="removeComponent(index)">Xóa</button></div><div class="grid gap-2 sm:grid-cols-3"><select v-model="componentDraft.equipment_item_id" class="field"><option value="">Chọn loại thiết bị</option><option v-for="type in typesForKit" :key="type.id" :value="type.id">{{ type.code }} - {{ type.name }}</option></select><input v-model.number="componentDraft.quantity" type="number" min="1" step="1" class="field" /><button type="button" class="rounded-md border border-border px-3 py-2" @click="addComponent">Thêm thành phần</button></div></div>
            <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
            <DialogFooter><Button type="button" variant="outline" :disabled="saving" @click="open = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</Button></DialogFooter>
        </form>
          </DialogContent>
        </Dialog>
        <Input v-if="tab === 'types'" v-model="search" aria-label="Tìm thiết bị" placeholder="Tìm mã, tên, thương hiệu, model…" @change="load" />
        <div v-if="loading" class="h-32 animate-pulse rounded-xl bg-muted" /><div v-else class="overflow-x-auto rounded-xl border border-border"><table class="w-full text-left text-sm"><thead><tr class="border-b border-border"><th class="p-3">Mã</th><th class="p-3">Tên</th><th class="p-3">Phân loại</th><th class="p-3">Trạng thái</th><th class="p-3">Số liên quan</th></tr></thead><tbody><tr v-for="item in data" :key="item.id" class="border-b border-border"><td class="p-3">{{ item.code }}</td><td class="p-3">{{ item.name }}</td><td class="p-3">{{ item.tracking_type || item.symbol || '—' }} <span v-if="item.usage_type">· {{ item.usage_type }}</span></td><td class="p-3">{{ item.status || 'ACTIVE' }}</td><td class="p-3">{{ item.items_count ?? item.equipment_types_count ?? item.components_count ?? '—' }}</td></tr></tbody></table><p v-if="!data.length" class="p-8 text-center text-muted-foreground">Chưa có dữ liệu.</p></div>
    </div>
</template>

<style scoped>
.field { min-height: 2.5rem; border: 1px solid var(--border-strong); border-radius: 0.5rem; background: var(--input); padding: 0.5rem 0.75rem; }
</style>
