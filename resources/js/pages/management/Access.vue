<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import RoleActions from '@/components/RoleActions.vue';
import { index as rolesIndex } from '@/routes/management/roles';
import { index as permissionsIndex } from '@/routes/management/permissions';

type Permission = {
    id: number;
    code: string;
    name: string;
    pivot?: { scope: string };
};
type Role = {
    id: number;
    code: string;
    name: string;
    permissions: Permission[];
    users_count?: number;
    permissions_count?: number;
    updated_at?: string;
    invalid_permission_scopes?: { permission: string; scope: string }[];
    module_count?: number;
};
const roles = ref<Role[]>([]);
const scopeNames: Record<string, string> = {
    NONE: 'Không gắn đối tượng',
    SELF: 'Cá nhân',
    ASSIGNED: 'Được phân công',
    MANAGED: 'Quản lý',
    ALL: 'Tất cả',
};
const permissions = ref<Permission[]>([]);
const loading = ref(true);
const error = ref(false);
const tab = ref<'roles' | 'permissions'>('roles');
const auth = usePage().props.auth;
const search = ref('');
const page = ref(1);
const pageSize = 10;
const dialogOpen = ref(false);
const roleMode = ref<'create' | 'edit' | 'permissions'>('create');
const selected = ref<Role | null>(null);
const filteredRoles = computed(() =>
    roles.value.filter((role) =>
        (role.name + ' ' + role.code)
            .toLocaleLowerCase()
            .includes(search.value.toLocaleLowerCase()),
    ),
);
const filteredPermissions = computed(() =>
    permissions.value.filter((permission) =>
        (permission.name + ' ' + permission.code)
            .toLocaleLowerCase()
            .includes(search.value.toLocaleLowerCase()),
    ),
);
const selectedList = computed(() =>
    tab.value === 'roles' ? filteredRoles.value : filteredPermissions.value,
);
const lastPage = computed(() =>
    Math.max(1, Math.ceil(selectedList.value.length / pageSize)),
);
const visibleRoles = computed(() =>
    filteredRoles.value.slice(
        (page.value - 1) * pageSize,
        page.value * pageSize,
    ),
);
const visiblePermissions = computed(() =>
    filteredPermissions.value.slice(
        (page.value - 1) * pageSize,
        page.value * pageSize,
    ),
);
watch([search, tab], () => {
    page.value = 1;
});
function can(code: string) {
    return auth.permissions?.[code]?.includes('ALL') ?? false;
}
function start(mode: typeof roleMode.value, role: Role | null = null) {
    roleMode.value = mode;
    selected.value = role;
    dialogOpen.value = true;
}
const controller = new AbortController();
async function load() {
    loading.value = true;
    error.value = false;
    try {
        const [roleResponse, permissionResponse] = await Promise.all([
            fetch(rolesIndex.url(), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            }),
            fetch(permissionsIndex.url(), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            }),
        ]);
        if (!roleResponse.ok || !permissionResponse.ok)
            throw new Error('Không thể tải dữ liệu');
        const firstPage = (await roleResponse.json()) as {
            data: Role[];
            last_page: number;
        };
        const allRoles = [...firstPage.data];
        for (let next = 2; next <= firstPage.last_page; next++) {
            const response = await fetch(
                rolesIndex.url({ query: { page: next } }),
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (!response.ok) throw new Error('Không thể tải dữ liệu');
            allRoles.push(
                ...((await response.json()) as { data: Role[] }).data,
            );
        }
        roles.value = allRoles;
        const registry = (await permissionResponse.json()) as (Omit<Permission, 'code'> & { key: string })[];
        permissions.value = registry.map((permission) => ({
            ...permission,
            code: permission.key,
        }));
    } catch {
        if (!controller.signal.aborted) error.value = true;
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}
onMounted(load);
onBeforeUnmount(() => controller.abort());
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10">
        <Head title="Vai trò và quyền" />
        <p
            class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
        >
            Quản trị hệ thống
        </p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Vai trò & quyền</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Xem các vai trò và phạm vi quyền được cấp.
        </p>
        <button
            v-if="can('roles.create')"
            class="mt-5 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:opacity-90"
            @click="start('create')"
        >
            Tạo vai trò
        </button>
        <RoleActions
            v-model:open="dialogOpen"
            :mode="roleMode"
            :role="selected"
            :permissions="permissions"
            @saved="load"
        />
        <div
            class="mt-8 rounded-2xl border border-border bg-card shadow-[var(--shadow-surface)]"
        >
            <div
                class="flex gap-2 border-b border-border px-5 pt-3"
                role="tablist"
                aria-label="Vai trò và quyền"
            >
                <button
                    v-for="item in [
                        { id: 'roles', label: 'Vai trò' },
                        { id: 'permissions', label: 'Quyền' },
                    ] as const"
                    :key="item.id"
                    role="tab"
                    :aria-selected="tab === item.id"
                    :class="
                        tab === item.id
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    "
                    class="border-b-2 px-4 py-3 text-sm font-semibold"
                    @click="tab = item.id"
                >
                    {{ item.label }}
                </button>
            </div>
            <div class="border-b border-border p-5">
                <input
                    v-model="search"
                    aria-label="Tìm vai trò hoặc quyền"
                    placeholder="Tìm theo tên hoặc mã..."
                    class="h-10 w-full rounded-xl border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                />
            </div>
            <div
                v-if="error"
                class="p-12 text-center text-sm text-muted-foreground"
            >
                <p>Không thể tải dữ liệu.</p>
                <button
                    class="mt-3 font-semibold text-primary hover:underline"
                    @click="load"
                >
                    Thử lại
                </button>
            </div>
            <div
                v-else-if="loading"
                class="space-y-4 p-6"
                aria-label="Đang tải"
            >
                <div
                    v-for="item in 4"
                    :key="item"
                    class="h-12 animate-pulse rounded-xl bg-muted"
                />
            </div>
            <div v-else-if="tab === 'roles'" class="divide-y divide-border">
                <div
                    v-for="role in visibleRoles"
                    :key="role.id"
                    class="flex items-start gap-4 p-5"
                >
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"
                        ><ShieldCheck class="size-5"
                    /></span>
                    <div class="min-w-0">
                        <h2 class="font-semibold">{{ role.name }}</h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ role.code }} ·
                            {{ role.permissions_count ?? role.permissions.length }} quyền được cấp · {{ role.module_count ?? 0 }} nhóm · {{ role.users_count ?? 0 }} tài khoản
                        </p>
                        <p v-if="role.invalid_permission_scopes?.length" class="mt-2 text-xs text-amber-600">⚠ Có {{ role.invalid_permission_scopes.length }} scope cũ không còn hợp lệ; không được dùng để cấp quyền mới.</p>
                        <div class="mt-2 flex flex-wrap gap-3 text-sm">
                            <button
                                v-if="can('roles.update')"
                                class="font-semibold text-primary hover:underline"
                                @click="start('edit', role)"
                            >
                                Chỉnh sửa</button
                            ><button
                                v-if="
                                    can('roles.assign-permissions') &&
                                    role.code !== 'ADMIN' &&
                                    !auth.roles.some(
                                        (item) => item.id === role.id,
                                    )
                                "
                                class="font-semibold text-primary hover:underline"
                                @click="start('permissions', role)"
                            >
                                Phân quyền
                            </button>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="permission in role.permissions"
                                :key="
                                    permission.id +
                                    (permission.pivot?.scope || '')
                                "
                                class="rounded-full bg-muted px-3 py-1 text-xs text-muted-foreground"
                                >{{ permission.name }} ·
                                {{
                                    scopeNames[permission.pivot?.scope ?? ''] ??
                                    permission.pivot?.scope
                                }}</span
                            >
                        </div>
                    </div>
                </div>
                <p
                    v-if="!visibleRoles.length"
                    class="p-12 text-center text-sm text-muted-foreground"
                >
                    Chưa có vai trò nào.
                </p>
            </div>
            <div v-else class="divide-y divide-border">
                <div
                    v-for="permission in visiblePermissions"
                    :key="permission.id"
                    class="flex flex-wrap items-center justify-between gap-2 px-6 py-4"
                >
                    <span class="text-sm font-semibold">{{
                        permission.name
                    }}</span
                    ><span
                        class="rounded-full bg-muted px-3 py-1 text-xs text-muted-foreground"
                        >{{ permission.code }}</span
                    >
                </div>
                <p
                    v-if="!visiblePermissions.length"
                    class="p-12 text-center text-sm text-muted-foreground"
                >
                    Chưa có quyền nào.
                </p>
            </div>
            <div
                v-if="!loading && !error"
                class="flex items-center justify-between border-t border-border px-6 py-4 text-sm text-muted-foreground"
            >
                <span>{{ selectedList.length }} kết quả</span>
                <div class="flex items-center gap-3">
                    <button
                        :disabled="page <= 1"
                        class="disabled:opacity-40"
                        @click="page--"
                    >
                        Trước</button
                    ><span>{{ page }} / {{ lastPage }}</span
                    ><button
                        :disabled="page >= lastPage"
                        class="disabled:opacity-40"
                        @click="page++"
                    >
                        Sau
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
