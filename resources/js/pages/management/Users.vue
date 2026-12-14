<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Search, UsersRound } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AccountActions from '@/components/AccountActions.vue';
import { index as usersIndex } from '@/routes/management/users';

type Account = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    status: string;
    roles: { id: number; name: string }[];
};
type Result = {
    data: Account[];
    current_page: number;
    last_page: number;
    total: number;
};
const result = ref<Result | null>(null);
const search = ref('');
const status = ref('');
const page = ref(1);
const loading = ref(true);
const error = ref(false);
const auth = usePage().props.auth;
const dialogOpen = ref(false);
const selected = ref<Account | null>(null);
const mode = ref<
    'create' | 'detail' | 'edit' | 'status' | 'roles' | 'password'
>('detail');
function start(action: typeof mode.value, account: Account | null = null) {
    mode.value = action;
    selected.value = account;
    dialogOpen.value = true;
}
function can(code: string) {
    return auth.permissions?.[code]?.includes('ALL') ?? false;
}
let controller: AbortController | undefined;
let timer: ReturnType<typeof setTimeout> | undefined;

async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = false;
    try {
        const response = await fetch(
            usersIndex.url({
                query: {
                    search: search.value || undefined,
                    status: status.value || undefined,
                    page: page.value,
                },
            }),
            { headers: { Accept: 'application/json' }, signal: current.signal },
        );
        if (!response.ok) throw new Error('Không thể tải tài khoản');
        result.value = (await response.json()) as Result;
    } catch {
        if (!current.signal.aborted) error.value = true;
    } finally {
        if (!current.signal.aborted) loading.value = false;
    }
}
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});
watch(status, () => {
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
        <Head title="Tài khoản" />
        <p
            class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
        >
            Quản trị hệ thống
        </p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Tài khoản</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Theo dõi tài khoản và vai trò trong không gian làm việc.
        </p>
        <button
            v-if="can('users.create')"
            class="mt-5 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:opacity-90"
            @click="start('create')"
        >
            Tạo tài khoản
        </button>
        <AccountActions
            v-model:open="dialogOpen"
            :mode="mode"
            :account="selected"
            @saved="load"
        />

        <div
            class="mt-8 rounded-2xl border border-border bg-card shadow-[var(--shadow-surface)]"
        >
            <div
                class="flex flex-col gap-3 border-b border-border p-5 sm:flex-row sm:items-center"
            >
                <div class="relative flex-1">
                    <Search
                        class="pointer-events-none absolute top-3 left-3 size-4 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        aria-label="Tìm tài khoản"
                        placeholder="Tìm theo tên, email hoặc tên đăng nhập..."
                        class="h-10 w-full rounded-xl border border-[var(--border-strong)] bg-[var(--input)] pr-4 pl-10 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                    />
                </div>
                <select
                    v-model="status"
                    aria-label="Lọc trạng thái"
                    class="h-10 rounded-xl border border-[var(--border-strong)] bg-[var(--input)] px-3 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                >
                    <option value="">Tất cả trạng thái</option>
                    <option value="ACTIVE">Đang hoạt động</option>
                    <option value="INACTIVE">Ngừng hoạt động</option>
                </select>
            </div>
            <div
                v-if="error"
                class="p-12 text-center text-sm text-muted-foreground"
            >
                <p>Không thể tải danh sách tài khoản.</p>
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
            <div
                v-else-if="!result?.data.length"
                class="flex flex-col items-center p-14 text-center"
            >
                <span
                    class="grid size-12 place-items-center rounded-2xl bg-primary/10 text-primary"
                    ><UsersRound class="size-5"
                /></span>
                <h2 class="mt-4 font-semibold">Không tìm thấy tài khoản</h2>
                <p class="mt-2 text-sm text-muted-foreground">
                    Thử điều chỉnh từ khóa hoặc bộ lọc của bạn.
                </p>
            </div>
            <template v-else>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead
                            class="bg-muted/50 text-xs text-muted-foreground"
                        >
                            <tr>
                                <th class="px-6 py-4 font-medium">Tài khoản</th>
                                <th class="px-6 py-4 font-medium">Vai trò</th>
                                <th class="px-6 py-4 font-medium">
                                    Trạng thái
                                </th>
                                <th class="px-6 py-4 font-medium">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="account in result.data"
                                :key="account.id"
                                class="transition-colors hover:bg-muted/40"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-semibold">
                                        {{ account.name }}
                                    </div>
                                    <div
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ account.email }} ·
                                        {{
                                            account.username ||
                                            'Chưa có tên đăng nhập'
                                        }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{
                                        account.roles
                                            .map((role) => role.name)
                                            .join(', ') || 'Chưa gán vai trò'
                                    }}
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="
                                            account.status === 'ACTIVE'
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                : 'bg-muted text-muted-foreground'
                                        "
                                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                        >{{
                                            account.status === 'ACTIVE'
                                                ? 'Hoạt động'
                                                : account.status
                                        }}</span
                                    >
                                </td>
                                <td class="px-6 py-4">
                                    <select
                                        aria-label="Thao tác tài khoản"
                                        class="rounded-lg border border-[var(--border-strong)] bg-[var(--input)] px-2 py-1.5 text-sm"
                                        value=""
                                        @change="
                                            start(
                                                (
                                                    $event.target as HTMLSelectElement
                                                ).value as typeof mode,
                                                account,
                                            );
                                            (
                                                $event.target as HTMLSelectElement
                                            ).value = '';
                                        "
                                    >
                                        <option value="" disabled>Chọn</option>
                                        <option value="detail">
                                            Xem chi tiết
                                        </option>
                                        <option
                                            v-if="can('users.update')"
                                            value="edit"
                                        >
                                            Chỉnh sửa
                                        </option>
                                        <option
                                            v-if="can('users.status') && auth.user.id !== account.id"
                                            value="status"
                                        >
                                            Đổi trạng thái
                                        </option>
                                        <option
                                            v-if="
                                                can('users.assign-roles') &&
                                                can('roles.view') &&
                                                auth.user.id !== account.id
                                            "
                                            value="roles"
                                        >
                                            Gán vai trò
                                        </option>
                                        <option
                                            v-if="can('users.reset-password') && auth.user.id !== account.id"
                                            value="password"
                                        >
                                            Đặt lại mật khẩu
                                        </option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border px-6 py-4 text-sm text-muted-foreground"
                >
                    <span>{{ result.total }} tài khoản</span>
                    <div class="flex items-center gap-3">
                        <button
                            class="disabled:opacity-40"
                            :disabled="page <= 1"
                            @click="changePage(page - 1)"
                        >
                            Trước</button
                        ><span>{{ page }} / {{ result.last_page }}</span
                        ><button
                            class="disabled:opacity-40"
                            :disabled="page >= result.last_page"
                            @click="changePage(page + 1)"
                        >
                            Sau
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
