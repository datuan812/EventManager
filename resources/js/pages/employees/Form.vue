<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AccountPicker from '@/features/employees/AccountPicker.vue';
import EntityPicker from '@/features/employees/EntityPicker.vue';
import RolePicker from '@/features/employees/RolePicker.vue';
import {
    show,
    store,
    storeWithExistingUser,
    storeWithUser,
    update,
} from '@/routes/management/employees';
import { employees as employeesPage } from '@/routes/workspace';

type Employee = {
    id: number;
    code: string | null;
    name: string;
    employee_type: string | null;
    gender: string | null;
    date_of_birth: string | null;
    started_at: string | null;
    ended_at: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    notes: string | null;
    department_id: number | null;
    position_id: number | null;
    manager_id?: number | null;
    department?: { name: string } | null;
    position?: { name: string } | null;
};
const props = defineProps<{ employeeId: number | null }>();
const auth = usePage().props.auth;
const form = ref({
    code: '',
    name: '',
    employee_type: '',
    gender: '',
    date_of_birth: '',
    started_at: '',
    ended_at: '',
    email: '',
    phone: '',
    address: '',
    notes: '',
    department_id: null as number | null,
    position_id: null as number | null,
    manager_id: null as number | null,
});
const labels = ref({ department: '', position: '' });
const accountMode = ref<'none' | 'existing' | 'new'>('none');
const accountId = ref<number | null>(null);
const accountAutofill = ref({ name: '', email: '' });
const account = ref({
    name: '',
    username: '',
    email: '',
    password: '',
    role_ids: [] as number[],
});
const loading = ref(Boolean(props.employeeId));
const saving = ref(false);
const error = ref('');
const errors = ref<Record<string, string[]>>({});
const baseline = ref('');
const can = (permission: string) =>
    auth.permissions?.[permission]?.includes('ALL') ?? false;
const canLink = computed(
    () =>
        can('employees.view') &&
        can('employees.link-user') &&
        can('users.view'),
);
const canCreateAccount = computed(() => canLink.value && can('users.create'));
function fillFromAccount(selected: { name: string; email: string }) {
    if (!form.value.name || form.value.name === accountAutofill.value.name) {
        form.value.name = selected.name;
        accountAutofill.value.name = selected.name;
    }
    if (!form.value.email || form.value.email === accountAutofill.value.email) {
        form.value.email = selected.email;
        accountAutofill.value.email = selected.email;
    }
}
const state = () =>
    JSON.stringify({
        form: form.value,
        accountMode: accountMode.value,
        accountId: accountId.value,
        account: account.value,
    });
const dirty = computed(
    () => baseline.value !== '' && state() !== baseline.value,
);
const beforeUnload = (event: BeforeUnloadEvent) => {
    if (dirty.value && !saving.value) event.preventDefault();
};
const stopBefore = router.on('before', (event) => {
    if (
        dirty.value &&
        !saving.value &&
        !window.confirm('Bạn có thay đổi chưa lưu. Rời khỏi trang?')
    )
        event.preventDefault();
});
async function load() {
    if (!props.employeeId) {
        baseline.value = state();
        return;
    }
    loading.value = true;
    try {
        const response = await fetch(show.url(props.employeeId), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải hồ sơ nhân viên.');
        const item = (await response.json()) as Employee;
        form.value = {
            code: item.code ?? '',
            name: item.name,
            employee_type: item.employee_type ?? '',
            gender: item.gender ?? '',
            date_of_birth: item.date_of_birth?.slice(0, 10) ?? '',
            started_at: item.started_at?.slice(0, 10) ?? '',
            ended_at: item.ended_at?.slice(0, 10) ?? '',
            email: item.email ?? '',
            phone: item.phone ?? '',
            address: item.address ?? '',
            notes: item.notes ?? '',
            department_id: item.department_id,
            position_id: item.position_id,
            manager_id: item.manager_id ?? null,
        };
        labels.value = {
            department: item.department?.name ?? '',
            position: item.position?.name ?? '',
        };
        baseline.value = state();
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải hồ sơ.';
    } finally {
        loading.value = false;
    }
}
async function save() {
    saving.value = true;
    error.value = '';
    errors.value = {};
    try {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith('XSRF-TOKEN='));
        if (!cookie)
            throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        const { department_id, position_id, manager_id, ...basic } = form.value;
        const body: Record<string, unknown> = {
            ...basic,
            ...(can('departments.view') ? { department_id } : {}),
            ...(can('positions.view') ? { position_id } : {}),
            ...(can('employees.view') ? { manager_id } : {}),
        };
        let url = props.employeeId ? update.url(props.employeeId) : store.url();
        if (!props.employeeId && accountMode.value === 'existing') {
            if (!accountId.value)
                throw new Error('Hãy chọn tài khoản chưa liên kết.');
            url = storeWithExistingUser.url();
            body.user_id = accountId.value;
        }
        if (!props.employeeId && accountMode.value === 'new') {
            url = storeWithUser.url();
            body.account = {
                ...account.value,
                ...(!can('users.assign-roles') ? { role_ids: [] } : {}),
            };
        }
        const response = await fetch(url, {
            method: props.employeeId ? 'PUT' : 'POST',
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
            const result = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[]>;
            };
            errors.value = result.errors ?? {};
            throw new Error(result.message ?? 'Không thể lưu hồ sơ.');
        }
        baseline.value = state();
        account.value.password = '';
        baseline.value = state();
        router.visit(employeesPage().url);
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể lưu hồ sơ.';
    } finally {
        saving.value = false;
    }
}
onMounted(() => {
    window.addEventListener('beforeunload', beforeUnload);
    void load();
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload);
    stopBefore();
});
</script>

<template>
    <div class="mx-auto w-full max-w-5xl px-5 py-8 sm:px-8 lg:px-10">
        <Head :title="employeeId ? 'Chỉnh sửa nhân viên' : 'Thêm nhân viên'" />
        <Link
            :href="employeesPage()"
            class="text-sm font-semibold text-primary hover:underline"
            >← Danh sách nhân viên</Link
        >
        <h1 class="mt-4 text-3xl font-bold tracking-tight">
            {{ employeeId ? 'Chỉnh sửa nhân viên' : 'Thêm nhân viên' }}
        </h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Nhập thông tin cá nhân và công việc.
        </p>
        <p v-if="loading" class="mt-8 animate-pulse text-muted-foreground">
            Đang tải hồ sơ…
        </p>
        <div
            v-else-if="error && !baseline"
            class="mt-8 text-sm text-destructive"
        >
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </div>
        <form v-else class="mt-8 space-y-6" @submit.prevent="save">
            <section
                class="space-y-4 rounded-2xl border border-border bg-card p-6"
            >
                <h2 class="text-lg font-semibold">Thông tin cá nhân</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="emp-code">Mã nhân viên</Label
                        ><Input
                            id="emp-code"
                            v-model="form.code"
                            disabled
                            placeholder="Tự động tạo khi lưu"
                        />
                        <p v-if="!employeeId" class="text-xs text-muted-foreground">Mã nhân viên sẽ được hệ thống tự tạo khi lưu.</p>
                        <p v-if="errors.code" class="text-sm text-destructive">
                            {{ errors.code[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-name">Họ và tên</Label
                        ><Input
                            id="emp-name"
                            v-model="form.name"
                            required
                            maxlength="255"
                        />
                        <p v-if="errors.name" class="text-sm text-destructive">
                            {{ errors.name[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-gender">Giới tính</Label
                        ><select
                            id="emp-gender"
                            v-model="form.gender"
                            class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                        >
                            <option value="">Chưa xác định</option>
                            <option value="MALE">Nam</option>
                            <option value="FEMALE">Nữ</option>
                            <option value="OTHER">Khác</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-birth">Ngày sinh</Label
                        ><Input
                            id="emp-birth"
                            v-model="form.date_of_birth"
                            type="date"
                        />
                        <p
                            v-if="errors.date_of_birth"
                            class="text-sm text-destructive"
                        >
                            {{ errors.date_of_birth[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-email">Email</Label
                        ><Input
                            id="emp-email"
                            v-model="form.email"
                            type="email"
                        />
                        <p v-if="errors.email" class="text-sm text-destructive">
                            {{ errors.email[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-phone">Điện thoại</Label
                        ><Input id="emp-phone" v-model="form.phone" />
                        <p v-if="errors.phone" class="text-sm text-destructive">
                            {{ errors.phone[0] }}
                        </p>
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="emp-address">Địa chỉ</Label
                    ><Input id="emp-address" v-model="form.address" />
                </div>
                <div class="grid gap-2">
                    <Label for="emp-notes">Ghi chú</Label
                    ><textarea
                        id="emp-notes"
                        v-model="form.notes"
                        class="min-h-20 rounded-md border border-[var(--border-strong)] bg-[var(--input)] p-3 text-sm"
                    />
                </div>
            </section>
            <section
                class="space-y-4 rounded-2xl border border-border bg-card p-6"
            >
                <h2 class="text-lg font-semibold">Thông tin công việc</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="emp-type">Loại nhân viên</Label
                        ><select
                            id="emp-type"
                            v-model="form.employee_type"
                            required
                            class="h-9 rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                        >
                            <option value="" disabled>
                                Chọn loại nhân viên
                            </option>
                            <option value="FULL_TIME">Chính thức</option>
                            <option value="SEASONAL">Thời vụ</option>
                            <option value="CONTRACTOR">Cộng tác viên</option>
                        </select>
                        <p
                            v-if="errors.employee_type"
                            class="text-sm text-destructive"
                        >
                            {{ errors.employee_type[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-start">Ngày bắt đầu</Label
                        ><Input
                            id="emp-start"
                            v-model="form.started_at"
                            type="date"
                            required
                        />
                        <p
                            v-if="errors.started_at"
                            class="text-sm text-destructive"
                        >
                            {{ errors.started_at[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="emp-end">Ngày nghỉ việc</Label
                        ><Input
                            id="emp-end"
                            v-model="form.ended_at"
                            type="date"
                        />
                        <p
                            v-if="errors.ended_at"
                            class="text-sm text-destructive"
                        >
                            {{ errors.ended_at[0] }}
                        </p>
                    </div>
                    <div v-if="can('departments.view')" class="grid gap-2">
                        <Label>Phòng ban</Label
                        ><EntityPicker
                            v-model="form.department_id"
                            kind="departments"
                            :label="labels.department"
                        />
                        <p
                            v-if="errors.department_id"
                            class="text-sm text-destructive"
                        >
                            {{ errors.department_id[0] }}
                        </p>
                    </div>
                    <div v-if="can('positions.view')" class="grid gap-2">
                        <Label>Chức vụ</Label
                        ><EntityPicker
                            v-model="form.position_id"
                            kind="positions"
                            :label="labels.position"
                        />
                        <p
                            v-if="errors.position_id"
                            class="text-sm text-destructive"
                        >
                            {{ errors.position_id[0] }}
                        </p>
                    </div>
                    <div v-if="can('employees.view')" class="grid gap-2">
                        <Label>Quản lý trực tiếp</Label
                        ><EntityPicker
                            v-model="form.manager_id"
                            kind="employees"
                            :exclude-id="employeeId ?? undefined"
                        />
                        <p
                            v-if="errors.manager_id"
                            class="text-sm text-destructive"
                        >
                            {{ errors.manager_id[0] }}
                        </p>
                    </div>
                </div>
            </section>
            <section
                v-if="!employeeId && canLink"
                class="space-y-4 rounded-2xl border border-border bg-card p-6"
            >
                <h2 class="text-lg font-semibold">Tài khoản đăng nhập</h2>
                <select
                    v-model="accountMode"
                    aria-label="Cách cấp tài khoản"
                    class="h-9 w-full rounded-md border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm"
                >
                    <option value="none">Chưa cấp tài khoản</option>
                    <option value="existing">Liên kết tài khoản có sẵn</option>
                    <option v-if="canCreateAccount" value="new">
                        Tạo tài khoản mới
                    </option>
                </select>
                <AccountPicker
                    v-if="accountMode === 'existing'"
                    v-model="accountId"
                    @selected="fillFromAccount"
                />
                <p v-if="accountMode === 'existing'" class="text-sm text-muted-foreground">
                    Họ tên và email từ tài khoản được điền vào các trường còn trống. Bạn có thể chỉnh sửa trước khi lưu.
                </p>
                <div
                    v-if="accountMode === 'new'"
                    class="grid gap-4 sm:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <Label for="account-name">Tên tài khoản</Label
                        ><Input
                            id="account-name"
                            v-model="account.name"
                            required
                        />
                        <p
                            v-if="errors['account.name']"
                            class="text-sm text-destructive"
                        >
                            {{ errors['account.name'][0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="account-username">Tên đăng nhập</Label
                        ><Input
                            id="account-username"
                            v-model="account.username"
                            required
                        />
                        <p
                            v-if="errors['account.username']"
                            class="text-sm text-destructive"
                        >
                            {{ errors['account.username'][0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="account-email">Email đăng nhập</Label
                        ><Input
                            id="account-email"
                            v-model="account.email"
                            type="email"
                            required
                        />
                        <p
                            v-if="errors['account.email']"
                            class="text-sm text-destructive"
                        >
                            {{ errors['account.email'][0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="account-password">Mật khẩu tạm thời</Label
                        ><Input
                            id="account-password"
                            v-model="account.password"
                            type="password"
                            required
                            minlength="6"
                            autocomplete="new-password"
                        />
                        <p
                            v-if="errors['account.password']"
                            class="text-sm text-destructive"
                        >
                            {{ errors['account.password'][0] }}
                        </p>
                    </div>
                    <RolePicker
                        v-if="can('users.assign-roles') && can('roles.view')"
                        v-model="account.role_ids"
                    />
                </div>
            </section>
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <Button :disabled="saving">{{
                saving ? 'Đang lưu…' : 'Lưu hồ sơ'
            }}</Button>
        </form>
    </div>
</template>
