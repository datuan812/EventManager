<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Input } from '@/components/ui/input';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import { index } from '@/routes/management/employees';
import { create, show } from '@/routes/workspace/employees';

type Employee = {
    id: number;
    code: string | null;
    name: string;
    email: string | null;
    phone: string | null;
    status: string | null;
    department?: { name: string } | null;
    position?: { name: string } | null;
};
type Result = {
    data: Employee[];
    current_page: number;
    last_page: number;
    total: number;
};
const auth = usePage().props.auth;
const results = ref<Result | null>(null);
const search = ref('');
const status = ref('');
const employeeType = ref('');
const departmentId = ref<number | null>(null);
const positionId = ref<number | null>(null);
const sort = ref('name');
const page = ref(1);
const loading = ref(true);
const error = ref('');
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;
function can(code: string) {
    return auth.permissions?.[code]?.includes('ALL') ?? false;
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
                    status: status.value || undefined,
                    employee_type: employeeType.value || undefined,
                    department_id: departmentId.value ?? undefined,
                    position_id: positionId.value ?? undefined,
                    sort: sort.value,
                    page: page.value,
                },
            }),
            { headers: { Accept: 'application/json' }, signal: request.signal },
        );
        if (!response.ok) throw new Error('Không thể tải danh sách nhân viên.');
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
watch([status, employeeType, departmentId, positionId, sort], () => {
    page.value = 1;
    void load();
});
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
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Nhân viên" />
        <p
            class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
        >
            Quản lý nhân sự
        </p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Nhân viên</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Hồ sơ nhân viên trong phạm vi bạn được phép xem.
                </p>
            </div>
            <Link
                v-if="can('employees.create')"
                :href="create()"
                class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-[var(--primary-hover)]"
                >Thêm nhân viên</Link
            >
        </div>
        <p
            v-if="error"
            role="alert"
            class="mt-4 rounded-xl border border-destructive/30 p-4 text-sm text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <section class="mt-8 rounded-2xl border border-border bg-card">
            <div
                class="grid gap-3 border-b border-border p-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <Input
                    v-model="search"
                    aria-label="Tìm nhân viên"
                    placeholder="Tìm theo mã, tên, email hoặc điện thoại..."
                /><select
                    v-model="status"
                    aria-label="Lọc trạng thái"
                    class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                >
                    <option value="">Tất cả trạng thái</option>
                    <option value="ACTIVE">Đang làm việc</option>
                    <option value="ON_LEAVE">Tạm nghỉ</option>
                    <option value="LEFT">Đã nghỉ việc</option></select
                ><select
                    v-model="employeeType"
                    aria-label="Lọc loại nhân viên"
                    class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                >
                    <option value="">Tất cả loại</option>
                    <option value="FULL_TIME">Chính thức</option>
                    <option value="SEASONAL">Thời vụ</option>
                    <option value="CONTRACTOR">Cộng tác viên</option></select
                ><EntityPicker
                    v-if="can('departments.view')"
                    v-model="departmentId"
                    kind="departments"
                /><EntityPicker
                    v-if="can('positions.view')"
                    v-model="positionId"
                    kind="positions"
                /><select
                    v-model="sort"
                    aria-label="Sắp xếp"
                    class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                >
                    <option value="name">Tên</option>
                    <option value="code">Mã</option>
                    <option value="started_at">Ngày bắt đầu</option>
                    <option value="created_at">Ngày tạo</option>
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
                Không tìm thấy nhân viên.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-muted text-muted-foreground">
                        <tr>
                            <th class="p-4">Mã</th>
                            <th class="p-4">Nhân viên</th>
                            <th class="p-4">Phòng ban</th>
                            <th class="p-4">Chức vụ</th>
                            <th class="p-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="employee in results.data" :key="employee.id">
                            <td class="p-4">{{ employee.code || '—' }}</td>
                            <td class="p-4">
                                <span class="font-semibold">{{
                                    employee.name
                                }}</span>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        employee.email ||
                                        employee.phone ||
                                        'Chưa có thông tin liên hệ'
                                    }}
                                </p>
                            </td>
                            <td class="p-4">
                                {{ employee.department?.name || '—' }}
                            </td>
                            <td class="p-4">
                                {{ employee.position?.name || '—' }}
                            </td>
                            <td class="p-4">
                                <Link
                                    :href="show(employee.id)"
                                    class="text-primary hover:underline"
                                    >Xem hồ sơ</Link
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="results && !loading"
                class="flex justify-between border-t border-border p-4 text-sm text-muted-foreground"
            >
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
    </div>
</template>
