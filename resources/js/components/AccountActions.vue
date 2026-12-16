<script setup lang="ts">
import { ref, watch } from 'vue';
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
import { index as roleIndex } from '@/routes/management/roles';
import {
    store,
    update,
    status,
    roles,
    password,
} from '@/routes/management/users';

type Account = {
    id: number;
    name: string;
    username: string | null;
    email: string;
    status: string;
    roles: { id: number; name: string }[];
};
type Role = { id: number; name: string };
type Mode = 'create' | 'detail' | 'edit' | 'status' | 'roles' | 'password';
const props = defineProps<{
    open: boolean;
    mode: Mode;
    account: Account | null;
}>();
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>();
const form = ref({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    role_ids: [] as number[],
});
const availableRoles = ref<Role[]>([]);
const error = ref('');
const saving = ref(false);
const loadingRoles = ref(false);
let roleLoadVersion = 0;
const titles: Record<Mode, string> = {
    create: 'Tạo tài khoản',
    detail: 'Chi tiết tài khoản',
    edit: 'Chỉnh sửa tài khoản',
    status: 'Thay đổi trạng thái',
    roles: 'Gán vai trò',
    password: 'Đặt lại mật khẩu',
};
watch(
    () => [props.open, props.mode, props.account] as const,
    async () => {
        const currentVersion = ++roleLoadVersion;
        if (!props.open) return;
        form.value = {
            name: props.account?.name ?? '',
            username: props.account?.username ?? '',
            email: props.account?.email ?? '',
            password: '',
            password_confirmation: '',
            role_ids: props.account?.roles.map((role) => role.id) ?? [],
        };
        error.value = '';
        availableRoles.value = [];
        if (props.mode !== 'roles') return;
        loadingRoles.value = true;
        try {
            let page = 1;
            let last = 1;
            do {
                const response = await fetch(
                    roleIndex.url({ query: { page } }),
                    { headers: { Accept: 'application/json' } },
                );
                if (!response.ok)
                    throw new Error('Không thể tải danh sách vai trò.');
                const body = (await response.json()) as {
                    data: Role[];
                    last_page: number;
                };
                if (currentVersion !== roleLoadVersion) return;
                availableRoles.value.push(...body.data);
                last = body.last_page;
                page++;
            } while (page <= last);
        } catch (reason) {
            if (currentVersion === roleLoadVersion) {
                error.value =
                    reason instanceof Error
                        ? reason.message
                        : 'Không thể tải danh sách vai trò.';
            }
        } finally {
            if (currentVersion === roleLoadVersion) loadingRoles.value = false;
        }
    },
);
async function submit() {
    saving.value = true;
    error.value = '';
    try {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith('XSRF-TOKEN='));
        if (!cookie)
            throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        let url = store.url();
        let method = 'POST';
        let data: Record<string, unknown> = {
            name: form.value.name,
            username: form.value.username,
            email: form.value.email,
            password: form.value.password,
        };
        if (props.account) {
            method = 'PUT';
            if (props.mode === 'edit') {
                url = update.url(props.account.id);
                data = {
                    name: form.value.name,
                    username: form.value.username,
                    email: form.value.email,
                };
            }
            if (props.mode === 'status') {
                url = status.url(props.account.id);
                method = 'PATCH';
                data = {
                    status:
                        props.account.status === 'ACTIVE'
                            ? 'INACTIVE'
                            : 'ACTIVE',
                };
            }
            if (props.mode === 'roles') {
                url = roles.url(props.account.id);
                data = { role_ids: form.value.role_ids };
            }
            if (props.mode === 'password') {
                url = password.url(props.account.id);
                data = {
                    password: form.value.password,
                    password_confirmation: form.value.password_confirmation,
                };
            }
        }
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(
                    cookie.slice('XSRF-TOKEN='.length),
                ),
            },
            body: JSON.stringify(data),
        });
        if (!response.ok) {
            const body = (await response.json()) as { message?: string };
            throw new Error(body.message ?? 'Không thể lưu thay đổi.');
        }
        emit('update:open', false);
        emit('saved');
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu thay đổi.';
    } finally {
        saving.value = false;
        form.value.password = '';
        form.value.password_confirmation = '';
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="!saving && emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto">
            <DialogHeader
                ><DialogTitle>{{ titles[mode] }}</DialogTitle
                ><DialogDescription>{{
                    account
                        ? account.name
                        : 'Tài khoản mới sẽ đổi mật khẩu khi đăng nhập.'
                }}</DialogDescription></DialogHeader
            >
            <div v-if="mode === 'detail' && account" class="space-y-3 text-sm">
                <p>
                    <strong>Tên đăng nhập:</strong>
                    {{ account.username || 'Chưa có' }}
                </p>
                <p><strong>Email:</strong> {{ account.email }}</p>
                <p>
                    <strong>Trạng thái:</strong>
                    {{
                        account.status === 'ACTIVE'
                            ? 'Hoạt động'
                            : 'Ngừng hoạt động'
                    }}
                </p>
                <p>
                    <strong>Vai trò:</strong>
                    {{
                        account.roles.map((role) => role.name).join(', ') ||
                        'Chưa gán'
                    }}
                </p>
            </div>
            <form v-else class="space-y-4" @submit.prevent="submit">
                <template v-if="mode === 'create' || mode === 'edit'">
                    <div class="grid gap-2">
                        <Label for="account-name">Họ và tên</Label
                        ><Input
                            id="account-name"
                            v-model="form.name"
                            required
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="account-username">Tên đăng nhập</Label
                        ><Input
                            id="account-username"
                            v-model="form.username"
                            required
                            maxlength="255"
                            autocomplete="off"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="account-email">Email</Label
                        ><Input
                            id="account-email"
                            v-model="form.email"
                            type="email"
                            required
                            maxlength="255"
                        />
                    </div>
                </template>
                <template v-if="mode === 'create' || mode === 'password'">
                    <div class="grid gap-2">
                        <Label for="account-password">Mật khẩu tạm thời</Label
                        ><Input
                            id="account-password"
                            v-model="form.password"
                            type="password"
                            required
                            :minlength="mode === 'create' ? 6 : 8"
                            autocomplete="new-password"
                        />
                    </div>
                    <div v-if="mode === 'password'" class="grid gap-2">
                        <Label for="account-confirm">Xác nhận mật khẩu</Label
                        ><Input
                            id="account-confirm"
                            v-model="form.password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        />
                    </div>
                </template>
                <p
                    v-if="mode === 'status'"
                    class="text-sm text-muted-foreground"
                >
                    Xác nhận
                    {{
                        account?.status === 'ACTIVE'
                            ? 'vô hiệu hóa'
                            : 'kích hoạt'
                    }}
                    tài khoản này?
                </p>
                <fieldset v-if="mode === 'roles'" class="space-y-3">
                    <legend class="text-sm font-semibold">Chọn vai trò</legend>
                    <label
                        v-for="role in availableRoles"
                        :key="role.id"
                        class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.role_ids"
                            type="checkbox"
                            :value="role.id"
                            class="accent-primary"
                        />{{ role.name }}</label
                    >
                    <p
                        v-if="loadingRoles"
                        class="text-sm text-muted-foreground"
                    >
                        Đang tải vai trò…
                    </p>
                    <p
                        v-else-if="!availableRoles.length && !error"
                        class="text-sm text-muted-foreground"
                    >
                        Không có vai trò để chọn.
                    </p>
                </fieldset>
                <p v-if="error" role="alert" class="text-sm text-destructive">
                    {{ error }}
                </p>
                <DialogFooter
                    ><Button
                        type="submit"
                        :disabled="
                            saving ||
                            (mode === 'roles' && (loadingRoles || !!error))
                        "
                        >{{ saving ? 'Đang lưu…' : 'Xác nhận' }}</Button
                    ></DialogFooter
                >
            </form>
        </DialogContent>
    </Dialog>
</template>
