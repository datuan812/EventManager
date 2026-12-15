<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { request } from '@/features/events/api';

type Asset = { id: number; asset_code: string | null; manufacturer_serial: string | null; ownership_type: string; condition_status: string; lifecycle_status: string; item?: { name: string } | null };
type EquipmentType = { id: number; code: string; name: string };
type Result = { data: Asset[]; last_page: number; total: number };
const auth = usePage().props.auth;
const can = (permission: string) => auth.permissions?.[permission]?.includes('ALL') ?? false;
const rows = ref<Asset[]>([]);
const types = ref<EquipmentType[]>([]);
const loading = ref(true);
const error = ref('');
const formError = ref('');
const search = ref('');
const page = ref(1);
const last = ref(1);
const total = ref(0);
const show = ref(false);
const showBulk = ref(false);
const saving = ref(false);
const emptyForm = () => ({ equipment_item_id: '', manufacturer_serial: '', ownership_type: 'OWNED', condition_status: 'GOOD', purchase_price: '', asset_value: '', notes: '' });
const form = ref(emptyForm());
const bulk = ref({ equipment_item_id: '', quantity: 1, ownership_type: 'OWNED' });
let timer: ReturnType<typeof setTimeout> | undefined;

async function load(): Promise<void> {
    loading.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams({ page: String(page.value) });
        if (search.value) params.set('search', search.value);
        const result = await request<Result>(`/management/equipment-assets?${params}`);
        rows.value = result.data;
        last.value = result.last_page;
        total.value = result.total;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể tải tài sản.';
    } finally {
        loading.value = false;
    }
}
async function loadTypes(): Promise<void> {
    try {
        const result = await request<{ data: EquipmentType[] }>('/management/equipment/types?tracking_type=SERIAL');
        types.value = result.data;
    } catch (e) {
        formError.value = e instanceof Error ? e.message : 'Không thể tải loại thiết bị.';
    }
}
function openForm(isBulk: boolean): void {
    formError.value = '';
    form.value = emptyForm();
    bulk.value = { equipment_item_id: '', quantity: 1, ownership_type: 'OWNED' };
    if (isBulk) showBulk.value = true;
    else show.value = true;
    void loadTypes();
}
async function save(isBulk: boolean): Promise<void> {
    if (saving.value) return;
    saving.value = true;
    formError.value = '';
    try {
        const values = can('equipment-assets.update-value') ? { purchase_price: form.value.purchase_price || null, asset_value: form.value.asset_value || null } : {};
        const body = isBulk
            ? { ...bulk.value, equipment_item_id: Number(bulk.value.equipment_item_id) }
            : { equipment_item_id: Number(form.value.equipment_item_id), manufacturer_serial: form.value.manufacturer_serial, ownership_type: form.value.ownership_type, condition_status: form.value.condition_status, notes: form.value.notes, ...values };
        await request(isBulk ? '/management/equipment-assets/bulk' : '/management/equipment-assets', 'POST', body);
        show.value = false;
        showBulk.value = false;
        toast.success(isBulk ? 'Đã đăng ký hàng loạt tài sản.' : 'Đã đăng ký tài sản.');
        await load();
    } catch (e) {
        formError.value = e instanceof Error ? e.message : 'Không thể đăng ký tài sản.';
    } finally {
        saving.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => { page.value = 1; void load(); }, 300);
});
onMounted(load);
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Tài sản thiết bị" />
        <p class="text-xs font-semibold tracking-[0.16em] text-primary uppercase">Quản lý thiết bị</p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div><h1 class="text-3xl font-bold tracking-tight">Tài sản thiết bị</h1><p class="mt-2 text-sm text-muted-foreground">Quản lý hồ sơ thiết bị theo serial. Đăng ký tài sản chưa thực hiện nhập kho.</p></div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="can('equipment-assets.bulk-create')" variant="outline" @click="openForm(true)">Đăng ký hàng loạt</Button>
                <Button v-if="can('equipment-assets.create')" @click="openForm(false)">Đăng ký tài sản</Button>
            </div>
        </div>
        <div v-if="error" role="alert" class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive">{{ error }} <button class="underline" @click="load">Thử lại</button></div>
        <section class="mt-8 rounded-2xl border border-border bg-card">
            <div class="border-b border-border p-5"><Input v-model="search" aria-label="Tìm tài sản" placeholder="Tìm theo mã tài sản hoặc serial..." /></div>
            <div v-if="loading" class="space-y-3 p-6" aria-label="Đang tải"><div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-xl bg-muted" /></div>
            <div v-else-if="!rows.length" class="p-12 text-center text-sm text-muted-foreground">Không tìm thấy tài sản phù hợp.</div>
            <div v-else class="overflow-x-auto"><table class="w-full min-w-[800px] text-left text-sm">
                <thead class="bg-muted text-muted-foreground"><tr><th class="p-4">Mã tài sản</th><th class="p-4">Thiết bị</th><th class="p-4">Serial nhà sản xuất</th><th class="p-4">Sở hữu</th><th class="p-4">Tình trạng</th><th class="p-4">Trạng thái</th><th class="p-4">Thao tác</th></tr></thead>
                <tbody class="divide-y divide-border"><tr v-for="asset in rows" :key="asset.id"><td class="p-4">{{ asset.asset_code || '—' }}</td><td class="p-4 font-semibold">{{ asset.item?.name || '—' }}</td><td class="p-4">{{ asset.manufacturer_serial || '—' }}</td><td class="p-4">{{ asset.ownership_type === 'OWNED' ? 'Sở hữu' : asset.ownership_type === 'RENTED' ? 'Thuê ngoài' : asset.ownership_type }}</td><td class="p-4">{{ asset.condition_status }}</td><td class="p-4">{{ asset.lifecycle_status }}</td><td class="p-4"><Link v-if="can('equipment-assets.view-detail')" :href="`/workspace/equipment-assets/${asset.id}`" class="text-primary hover:underline">Chi tiết</Link></td></tr></tbody>
            </table></div>
            <div v-if="!loading" class="flex justify-between border-t border-border p-4 text-sm text-muted-foreground"><span>{{ total }} kết quả</span><span class="flex gap-3"><button :disabled="page <= 1" @click="page--; load()">Trước</button>{{ page }} / {{ last }}<button :disabled="page >= last" @click="page++; load()">Sau</button></span></div>
        </section>

        <Dialog :open="show" @update:open="!saving && (show = $event)">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader><DialogTitle>Đăng ký tài sản</DialogTitle><DialogDescription>Tạo hồ sơ tài sản SERIAL; thao tác này chưa nhập kho.</DialogDescription></DialogHeader>
                <form class="space-y-4" @submit.prevent="save(false)">
                    <div class="grid gap-2"><Label for="asset-type">Loại thiết bị</Label><select id="asset-type" v-model="form.equipment_item_id" required class="field"><option value="">Chọn loại thiết bị SERIAL</option><option v-for="type in types" :key="type.id" :value="type.id">{{ type.code }} - {{ type.name }}</option></select></div>
                    <div class="grid gap-4 sm:grid-cols-2"><div class="grid gap-2"><Label for="asset-serial">Serial nhà sản xuất</Label><Input id="asset-serial" v-model="form.manufacturer_serial" /></div><div class="grid gap-2"><Label for="asset-ownership">Nguồn sở hữu</Label><select id="asset-ownership" v-model="form.ownership_type" class="field"><option value="OWNED">Sở hữu</option><option value="RENTED">Thuê ngoài</option></select></div><div class="grid gap-2"><Label for="asset-condition">Tình trạng ban đầu</Label><select id="asset-condition" v-model="form.condition_status" class="field"><option value="GOOD">Tốt</option><option value="DAMAGED">Hư hỏng</option><option value="MAINTENANCE">Bảo trì</option><option value="LOST">Thất lạc</option><option value="DISPOSED">Thanh lý</option></select></div><template v-if="can('equipment-assets.update-value')"><div class="grid gap-2"><Label for="asset-price">Giá mua</Label><Input id="asset-price" v-model="form.purchase_price" type="number" min="0" step="0.01" /></div><div class="grid gap-2"><Label for="asset-value">Giá trị tài sản</Label><Input id="asset-value" v-model="form.asset_value" type="number" min="0" step="0.01" /></div></template></div>
                    <div class="grid gap-2"><Label for="asset-notes">Ghi chú</Label><textarea id="asset-notes" v-model="form.notes" class="field min-h-24" /></div>
                    <p v-if="formError" role="alert" class="text-sm text-destructive">{{ formError }}</p>
                    <DialogFooter><Button type="button" variant="outline" :disabled="saving" @click="show = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</Button></DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
        <Dialog :open="showBulk" @update:open="!saving && (showBulk = $event)">
            <DialogContent class="max-h-[90dvh] overflow-y-auto">
                <DialogHeader><DialogTitle>Đăng ký hàng loạt</DialogTitle><DialogDescription>Tạo nhiều hồ sơ tài sản cùng loại, chưa nhập kho.</DialogDescription></DialogHeader>
                <form class="space-y-4" @submit.prevent="save(true)">
                    <div class="grid gap-2"><Label for="bulk-type">Loại thiết bị</Label><select id="bulk-type" v-model="bulk.equipment_item_id" required class="field"><option value="">Chọn loại thiết bị SERIAL</option><option v-for="type in types" :key="type.id" :value="type.id">{{ type.code }} - {{ type.name }}</option></select></div>
                    <div class="grid gap-4 sm:grid-cols-2"><div class="grid gap-2"><Label for="bulk-quantity">Số lượng</Label><Input id="bulk-quantity" v-model.number="bulk.quantity" type="number" min="1" max="100" required /></div><div class="grid gap-2"><Label for="bulk-ownership">Nguồn sở hữu</Label><select id="bulk-ownership" v-model="bulk.ownership_type" class="field"><option value="OWNED">Sở hữu</option><option value="RENTED">Thuê ngoài</option></select></div></div>
                    <p v-if="formError" role="alert" class="text-sm text-destructive">{{ formError }}</p>
                    <DialogFooter><Button type="button" variant="outline" :disabled="saving" @click="showBulk = false">Hủy</Button><Button :disabled="saving">{{ saving ? 'Đang lưu…' : 'Đăng ký' }}</Button></DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

<style scoped>
.field { min-height: 2.5rem; border: 1px solid var(--border-strong); border-radius: .5rem; background: var(--input); padding: .5rem .75rem; font-size: .875rem; }
</style>
