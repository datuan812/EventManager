<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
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
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { writeCustomer } from '@/features/customers/api';
import * as departments from '@/routes/management/departments';
import * as positions from '@/routes/management/positions';
import { index as employeesIndex } from '@/routes/management/employees';
import {
    departments as departmentsPage,
    positions as positionsPage,
} from '@/routes/workspace';
import { show as employeePage } from '@/routes/workspace/employees';

type Item = {
    id: number;
    name: string;
    code: string;
    notes: string | null;
    status: string;
    head_employee_id?: number | null;
    head?: { name: string } | null;
    employees_count?: number;
};
type Employee = { id: number; code: string; name: string; status: string };
type Result = { data: Employee[]; total: number; last_page: number };
const props = defineProps<{
    kind: 'departments' | 'positions';
    itemId: number;
}>();
const auth = usePage().props.auth;
const can = (action: string) =>
    auth.permissions?.[props.kind + '.' + action]?.includes('ALL') ?? false;
const canViewEmployees =
    auth.permissions?.['employees.view']?.includes('ALL') ?? false;
const api = props.kind === 'departments' ? departments : positions;
const listUrl =
    props.kind === 'departments' ? departmentsPage.url() : positionsPage.url();
const title = props.kind === 'departments' ? 'Phòng ban' : 'Chức vụ';
const item = ref<Item | null>(null);
const results = ref<Result | null>(null);
const loading = ref(true);
const employeeLoading = ref(false);
const saving = ref(false);
const editing = ref(false);
const error = ref('');
const search = ref('');
const page = ref(1);
const form = ref({
    name: '',
    code: '',
    notes: '',
    head_employee_id: null as number | null,
});
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(api.show.url(props.itemId), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải chi tiết.');
        item.value = (await response.json()) as Item;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải chi tiết.';
    } finally {
        loading.value = false;
    }
}
async function loadEmployees() {
    if (!canViewEmployees) return;
    controller?.abort();
    const request = new AbortController();
    controller = request;
    employeeLoading.value = true;
    try {
        const query = {
            search: search.value || undefined,
            page: page.value,
            ...(props.kind === 'departments'
                ? { department_id: props.itemId }
                : { position_id: props.itemId }),
        };
        const response = await fetch(employeesIndex.url({ query }), {
            headers: { Accept: 'application/json' },
            signal: request.signal,
        });
        if (!response.ok) throw new Error('Không thể tải danh sách nhân viên.');
        results.value = (await response.json()) as Result;
    } catch (reason) {
        if (!request.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải danh sách.';
    } finally {
        if (!request.signal.aborted) employeeLoading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void loadEmployees();
    }, 300);
});
function changePage(value: number) {
    page.value = value;
    void loadEmployees();
}
function edit() {
    if (!item.value) return;
    form.value = {
        code: item.value.code,
        name: item.value.name,
        notes: item.value.notes ?? '',
        head_employee_id: item.value.head_employee_id ?? null,
    };
    editing.value = true;
}
async function save() {
    if (!item.value || saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        const data = {
            code: form.value.code,
            name: form.value.name,
            notes: form.value.notes,
            ...(props.kind === 'departments' && canViewEmployees
                ? { head_employee_id: form.value.head_employee_id }
                : {}),
        };
        await writeCustomer(api.update.url(item.value.id), 'PUT', data);
        editing.value = false;
        toast.success('Đã lưu thay đổi.');
        await load();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể lưu.';
    } finally {
        saving.value = false;
    }
}
async function changeStatus() {
    if (
        !item.value ||
        saving.value ||
        !window.confirm(
            'Bạn muốn thay đổi trạng thái?' +
                (item.value.status === 'ACTIVE' && item.value.employees_count
                    ? ' Danh mục này vẫn có nhân viên liên kết.'
                    : ''),
        )
    )
        return;
    saving.value = true;
    error.value = '';
    try {
        await writeCustomer(api.status.url(item.value.id), 'PATCH', {
            status: item.value.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE',
        });
        toast.success('Đã thay đổi trạng thái.');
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
onMounted(() => {
    void load();
    void loadEmployees();
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>
<template>
    <div class="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8">
        <Head :title="'Chi tiết ' + title.toLowerCase()" />
        <nav class="text-sm text-muted-foreground">
            <Link :href="listUrl" class="hover:underline">{{ title }}</Link> /
            Chi tiết
        </nav>
        <div
            v-if="loading"
            class="mt-6 h-40 animate-pulse rounded-xl bg-muted"
        />
        <p
            v-else-if="error && !item"
            role="alert"
            class="mt-6 text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <template v-else-if="item">
            <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold">{{ item.name }}</h1>
                    <p class="mt-2 text-muted-foreground">
                        {{ item.code }} ·
                        {{
                            item.status === 'ACTIVE'
                                ? 'Hoạt động'
                                : 'Ngừng hoạt động'
                        }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button v-if="can('update')" variant="outline" @click="edit"
                        >Chỉnh sửa</Button
                    ><Button
                        v-if="
                            can('status') &&
                            (item.status !== 'ACTIVE' || canViewEmployees)
                        "
                        variant="outline"
                        :disabled="saving"
                        @click="changeStatus"
                        >{{
                            item.status === 'ACTIVE'
                                ? 'Vô hiệu hóa'
                                : 'Kích hoạt'
                        }}</Button
                    ><Button as-child variant="outline"
                        ><Link :href="listUrl">Quay lại</Link></Button
                    >
                </div>
            </div>
            <p v-if="error" role="alert" class="mt-4 text-destructive">
                {{ error }}
            </p>
            <div
                class="mt-8 space-y-3 rounded-2xl border border-border bg-card p-6 text-sm"
            >
                <p><strong>Mô tả:</strong> {{ item.notes || '—' }}</p>
                <p v-if="kind === 'departments' && canViewEmployees">
                    <strong>Trưởng phòng:</strong>
                    {{ item.head?.name || 'Chưa chỉ định' }}
                </p>
                <p v-if="canViewEmployees">
                    <strong>Số nhân viên:</strong> {{ item.employees_count }}
                </p>
            </div>
            <section
                v-if="canViewEmployees"
                class="mt-6 rounded-2xl border border-border bg-card p-6"
            >
                <h2 class="font-semibold">Nhân viên</h2>
                <Input
                    v-model="search"
                    class="mt-4"
                    placeholder="Tìm theo mã, tên, email hoặc điện thoại..."
                    aria-label="Tìm nhân viên"
                />
                <div
                    v-if="employeeLoading"
                    class="mt-4 h-20 animate-pulse rounded-xl bg-muted"
                />
                <p
                    v-else-if="!results?.data.length"
                    class="mt-4 text-sm text-muted-foreground"
                >
                    Không tìm thấy nhân viên.
                </p>
                <ul v-else class="mt-4 divide-y divide-border">
                    <li
                        v-for="employee in results.data"
                        :key="employee.id"
                        class="py-3"
                    >
                        <Link
                            :href="employeePage.url(employee.id)"
                            class="text-primary hover:underline"
                            >{{ employee.name }}</Link
                        >
                        · {{ employee.code || '—' }}
                    </li>
                </ul>
                <div v-if="results" class="mt-4 flex justify-between text-sm">
                    <span>{{ results.total }} nhân viên</span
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
            </section>
            <Dialog v-model:open="editing"
                ><DialogContent
                    ><DialogHeader
                        ><DialogTitle
                            >Chỉnh sửa {{ title.toLowerCase() }}</DialogTitle
                        ></DialogHeader
                    >
                    <form class="space-y-4" @submit.prevent="save">
                        <label class="grid gap-2 text-sm"
                            >Mã<Input v-model="form.code" disabled /></label
                        ><label class="grid gap-2 text-sm"
                            >Tên<Input v-model="form.name" required /></label
                        ><label class="grid gap-2 text-sm"
                            >Mô tả<Input v-model="form.notes" /></label
                        ><label
                            v-if="kind === 'departments' && canViewEmployees"
                            class="grid gap-2 text-sm"
                            >Trưởng phòng<EntityPicker
                                v-model="form.head_employee_id"
                                kind="employees"
                                :department-id="item.id"
                                :label="item.head?.name"
                        /></label>
                        <p
                            v-if="error"
                            role="alert"
                            class="text-sm text-destructive"
                        >
                            {{ error }}
                        </p>
                        <Button :disabled="saving">{{
                            saving ? 'Đang lưu…' : 'Lưu'
                        }}</Button>
                    </form></DialogContent
                ></Dialog
            >
        </template>
    </div>
</template>
