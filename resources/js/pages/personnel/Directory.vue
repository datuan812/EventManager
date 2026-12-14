<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import * as departments from '@/routes/management/departments';
import * as positions from '@/routes/management/positions';

type Item = {
    id: number;
    code: string | null;
    name: string;
    notes: string | null;
    status: string;
    employees_count?: number;
    head_employee_id?: number | null;
    head?: { id: number; name: string } | null;
    employees?: {
        id: number;
        name: string;
        code: string | null;
        status: string | null;
    }[];
};
type Result = {
    data: Item[];
    current_page: number;
    last_page: number;
    total: number;
};
const props = defineProps<{ kind: 'departments' | 'positions' }>();
const auth = usePage().props.auth;
const results = ref<Result | null>(null);
const search = ref('');
const filter = ref('');
const currentPage = ref(1);
const loading = ref(true);
const error = ref('');
const saving = ref(false);
const editorOpen = ref(false);
const detailOpen = ref(false);
const selected = ref<Item | null>(null);
const form = ref({ code: '', name: '', notes: '' });
const headId = ref<number | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;
function api() {
    return props.kind === 'departments' ? departments : positions;
}
function title() {
    return props.kind === 'departments' ? 'Phòng ban' : 'Chức vụ';
}
function can(action: string) {
    return (
        auth.permissions?.[props.kind + '.' + action]?.includes('ALL') ?? false
    );
}
function canViewEmployees() {
    return auth.permissions?.['employees.view']?.includes('ALL') ?? false;
}
async function load() {
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(
            api().index.url({
                query: {
                    search: search.value || undefined,
                    status: filter.value || undefined,
                    page: currentPage.value,
                },
            }),
            { headers: { Accept: 'application/json' }, signal: request.signal },
        );
        if (!response.ok) throw new Error('Không thể tải danh sách.');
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
        currentPage.value = 1;
        void load();
    }, 300);
});
watch([filter, () => props.kind], () => {
    currentPage.value = 1;
    void load();
});
function openEditor(item: Item | null) {
    selected.value = item;
    headId.value = item?.head_employee_id ?? null;
    form.value = {
        code: item?.code ?? '',
        name: item?.name ?? '',
        notes: item?.notes ?? '',
    };
    error.value = '';
    editorOpen.value = true;
}
async function show(item: Item) {
    error.value = '';
    try {
        const response = await fetch(api().show.url(item.id), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải chi tiết.');
        selected.value = (await response.json()) as Item;
        detailOpen.value = true;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải chi tiết.';
    }
}
async function send(url: string, method: string, body: object) {
    const cookie = document.cookie
        .split('; ')
        .find((value) => value.startsWith('XSRF-TOKEN='));
    if (!cookie)
        throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(
                cookie.slice('XSRF-TOKEN='.length),
            ),
        },
        body: JSON.stringify(body),
    });
    if (!response.ok) {
        const body = (await response.json()) as { message?: string };
        throw new Error(body.message ?? 'Không thể lưu thay đổi.');
    }
}
async function save() {
    saving.value = true;
    error.value = '';
    try {
        await send(
            selected.value
                ? api().update.url(selected.value.id)
                : api().store.url(),
            selected.value ? 'PUT' : 'POST',
            {
                ...form.value,
                ...(props.kind === 'departments' &&
                selected.value &&
                canViewEmployees()
                    ? { head_employee_id: headId.value }
                    : {}),
            },
        );
        editorOpen.value = false;
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu thay đổi.';
    } finally {
        saving.value = false;
    }
}
async function changeStatus(item: Item) {
    const next = item.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
    const warning = item.employees_count
        ? ' Danh mục này vẫn có nhân viên liên kết.'
        : '';
    if (
        !window.confirm(
            (next === 'ACTIVE' ? 'Kích hoạt' : 'Vô hiệu hóa') +
                ' ' +
                item.name +
                '?' +
                warning,
        )
    )
        return;
    saving.value = true;
    try {
        await send(api().status.url(item.id), 'PATCH', { status: next });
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
function changePage(page: number) {
    currentPage.value = page;
    void load();
}
onMounted(load);
onBeforeUnmount(() => {
    controller?.abort();
    clearTimeout(timer);
});
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head :title="title()" />
        <p
            class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
        >
            Quản lý nhân sự
        </p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">{{ title() }}</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Quản lý danh mục trong công ty.
                </p>
            </div>
            <Button v-if="can('create')" @click="openEditor(null)"
                >Thêm mới</Button
            >
        </div>
        <div
            v-if="error && !editorOpen"
            role="alert"
            class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </div>
        <section class="mt-8 rounded-2xl border border-border bg-card">
            <div
                class="flex flex-col gap-3 border-b border-border p-5 sm:flex-row"
            >
                <Input
                    v-model="search"
                    aria-label="Tìm kiếm"
                    placeholder="Tìm theo mã hoặc tên..."
                /><select
                    v-model="filter"
                    aria-label="Lọc trạng thái"
                    class="rounded-lg border border-[var(--border-strong)] bg-[var(--input)] px-3 py-2 text-sm"
                >
                    <option value="">Tất cả trạng thái</option>
                    <option value="ACTIVE">Hoạt động</option>
                    <option value="INACTIVE">Ngừng hoạt động</option>
                </select>
            </div>
            <div v-if="loading" class="space-y-3 p-6" aria-label="Đang tải">
                <div
                    v-for="n in 4"
                    :key="n"
                    class="h-12 animate-pulse rounded-xl bg-muted"
                />
            </div>
            <div
                v-else-if="!results?.data.length"
                class="p-12 text-center text-sm text-muted-foreground"
            >
                Không tìm thấy dữ liệu phù hợp.
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-muted text-muted-foreground">
                        <tr>
                            <th class="p-4">Mã</th>
                            <th class="p-4">Tên</th>
                            <th class="p-4">Nhân viên</th>
                            <th class="p-4">Trạng thái</th>
                            <th class="p-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="item in results.data" :key="item.id">
                            <td class="p-4">{{ item.code || '—' }}</td>
                            <td class="p-4 font-semibold">{{ item.name }}</td>
                            <td class="p-4">
                                {{ item.employees_count ?? '—' }}
                            </td>
                            <td class="p-4">
                                {{
                                    item.status === 'ACTIVE'
                                        ? 'Hoạt động'
                                        : 'Ngừng hoạt động'
                                }}
                            </td>
                            <td class="space-x-3 p-4">
                                <button
                                    class="text-primary hover:underline"
                                    @click="show(item)"
                                >
                                    Chi tiết</button
                                ><button
                                    v-if="can('update')"
                                    class="text-primary hover:underline"
                                    @click="openEditor(item)"
                                >
                                    Sửa</button
                                ><button
                                    v-if="
                                        can('status') &&
                                        (item.status !== 'ACTIVE' ||
                                            canViewEmployees())
                                    "
                                    class="text-primary hover:underline"
                                    :disabled="saving"
                                    @click="changeStatus(item)"
                                >
                                    {{
                                        item.status === 'ACTIVE'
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
                <span>{{ results.total }} kết quả</span
                ><span class="flex gap-3"
                    ><button
                        :disabled="currentPage <= 1"
                        @click="changePage(currentPage - 1)"
                    >
                        Trước</button
                    >{{ currentPage }} / {{ results.last_page
                    }}<button
                        :disabled="currentPage >= results.last_page"
                        @click="changePage(currentPage + 1)"
                    >
                        Sau
                    </button></span
                >
            </div>
        </section>
        <Dialog
            :open="editorOpen"
            @update:open="!saving && (editorOpen = $event)"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle
                        >{{ selected ? 'Chỉnh sửa' : 'Thêm mới' }}
                        {{ title().toLocaleLowerCase() }}</DialogTitle
                    ><DialogDescription
                        >Nhập mã và tên để quản lý danh mục.</DialogDescription
                    ></DialogHeader
                >
                <form class="space-y-4" @submit.prevent="save">
                    <div class="grid gap-2">
                        <Label for="directory-code">Mã</Label
                        ><Input
                            id="directory-code"
                            v-model="form.code"
                            required
                            maxlength="80"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="directory-name">Tên</Label
                        ><Input
                            id="directory-name"
                            v-model="form.name"
                            required
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="directory-notes">Mô tả</Label
                        ><textarea
                            id="directory-notes"
                            v-model="form.notes"
                            class="min-h-24 rounded-lg border border-[var(--border-strong)] bg-[var(--input)] p-3 text-sm"
                        />
                    </div>
                    <div
                        v-if="
                            kind === 'departments' &&
                            selected &&
                            canViewEmployees()
                        "
                        class="grid gap-2"
                    >
                        <Label>Trưởng phòng</Label>
                        <EntityPicker
                            v-model="headId"
                            kind="employees"
                            :department-id="selected.id"
                            :label="selected.head?.name"
                        />
                    </div>
                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ error }}
                    </p>
                    <DialogFooter
                        ><Button :disabled="saving">{{
                            saving ? 'Đang lưu…' : 'Lưu'
                        }}</Button></DialogFooter
                    >
                </form></DialogContent
            ></Dialog
        >
        <Dialog v-model:open="detailOpen"
            ><DialogContent
                ><DialogHeader
                    ><DialogTitle>{{ selected?.name }}</DialogTitle
                    ><DialogDescription
                        >Mã: {{ selected?.code || '—' }}</DialogDescription
                    ></DialogHeader
                >
                <p class="text-sm">{{ selected?.notes || 'Chưa có mô tả.' }}</p>
                <p v-if="selected?.head" class="text-sm">
                    Trưởng phòng: {{ selected.head.name }}
                </p>
                <div v-if="selected?.employees" class="space-y-2">
                    <h3 class="font-semibold">Nhân viên</h3>
                    <p
                        v-if="!selected.employees.length"
                        class="text-sm text-muted-foreground"
                    >
                        Chưa có nhân viên.
                    </p>
                    <p
                        v-for="employee in selected.employees"
                        :key="employee.id"
                        class="text-sm"
                    >
                        {{ employee.name }} · {{ employee.code || '—' }}
                    </p>
                </div></DialogContent
            ></Dialog
        >
    </div>
</template>
