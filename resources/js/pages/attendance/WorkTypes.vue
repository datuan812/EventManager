<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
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
    <div class="mx-auto w-full max-w-5xl space-y-5 px-5 py-8 sm:px-8">
        <Head title="Loại công việc" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">Loại công việc</h1>
            <Button v-if="can('work-types.create')" @click="edit()"
                >Tạo loại công việc</Button
            >
        </div>
        <input
            v-model="search"
            placeholder="Tìm tên hoặc mã"
            class="w-full rounded-md border border-border bg-input p-2"
        />
        <p v-if="error" role="alert" class="text-destructive">{{ error }}</p>
        <div v-if="loading" class="h-20 animate-pulse rounded-lg bg-muted" />
        <p v-else-if="!items.length" class="text-muted-foreground">
            Không có loại công việc.
        </p>
        <article
            v-for="item in items"
            :key="item.id"
            class="space-y-2 rounded-xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">{{ item.name }} · {{ item.code }}</h2>
            <p class="text-sm">
                {{ item.description || '—' }} · Thứ tự {{ item.sort_order }} ·
                {{
                    item.requires_event
                        ? 'Cần sự kiện'
                        : 'Không bắt buộc sự kiện'
                }}
                ·
                {{
                    item.status === 'ACTIVE'
                        ? 'Đang hoạt động'
                        : 'Ngừng hoạt động'
                }}
            </p>
            <div class="flex gap-4">
                <button
                    v-if="can('work-types.update')"
                    class="text-primary"
                    @click="edit(item)"
                >
                    Chỉnh sửa</button
                ><button
                    v-if="can('work-types.status')"
                    class="text-primary"
                    @click="change(item)"
                >
                    Đổi trạng thái
                </button>
            </div>
        </article>
        <div class="flex justify-between">
            <button
                :disabled="page <= 1"
                @click="
                    page--;
                    load();
                "
            >
                Trước</button
            ><span>{{ page }} / {{ last }}</span
            ><button
                :disabled="page >= last"
                @click="
                    page++;
                    load();
                "
            >
                Sau
            </button>
        </div>
        <form
            v-if="open"
            class="space-y-3 rounded-xl border border-border bg-card p-5"
            @submit.prevent="save"
        >
            <h2 class="font-semibold">
                {{ editing ? 'Chỉnh sửa' : 'Tạo loại công việc' }}
            </h2>
            <label class="block"
                >Mã<input
                    v-model="form.code"
                    required
                    maxlength="40"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label class="block"
                >Tên<input
                    v-model="form.name"
                    required
                    maxlength="255"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label class="block"
                >Mô tả<textarea
                    v-model="form.description"
                    class="block w-full rounded-md border border-border bg-input p-2"
                /></label
            ><label class="block"
                >Thứ tự<input
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    required
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                ><input v-model="form.requires_event" type="checkbox" /> Cần
                liên kết sự kiện</label
            >
            <div class="flex gap-3">
                <Button :disabled="busy">Lưu</Button
                ><button type="button" @click="open = false">Hủy</button>
            </div>
        </form>
    </div>
</template>
