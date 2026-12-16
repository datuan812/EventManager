<script setup lang="ts">
import { ref } from 'vue';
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
import { user as linkUser } from '@/routes/management/employees';
import { store as createUser } from '@/routes/management/employees/user';
import AccountPicker from './AccountPicker.vue';
import RolePicker from './RolePicker.vue';
import { writeEmployee } from './api';

type Account = {
    id: number;
    username: string | null;
    email: string;
    status: string;
    roles?: { id: number; name: string }[];
};
const props = defineProps<{
    employeeId: number;
    account: Account | null | undefined;
    canLink: boolean;
    canCreate: boolean;
    canAssignRoles: boolean;
}>();
const emit = defineEmits<{ changed: [] }>();
const open = ref(false);
const mode = ref<'existing' | 'new'>('existing');
const userId = ref<number | null>(null);
const form = ref({
    name: '',
    username: '',
    email: '',
    password: '',
    role_ids: [] as number[],
});
const saving = ref(false);
const error = ref('');
const unlinkOpen = ref(false);
function begin(next: 'existing' | 'new') {
    mode.value = next;
    userId.value = null;
    form.value = {
        name: '',
        username: '',
        email: '',
        password: '',
        role_ids: [],
    };
    error.value = '';
    open.value = true;
}
async function save() {
    saving.value = true;
    error.value = '';
    try {
        if (mode.value === 'existing') {
            if (!userId.value)
                throw new Error('Hãy chọn tài khoản chưa liên kết.');
            await writeEmployee(linkUser.url(props.employeeId), 'PUT', {
                user_id: userId.value,
            });
        } else {
            await writeEmployee(
                createUser.url(props.employeeId),
                'POST',
                form.value,
            );
        }
        open.value = false;
        emit('changed');
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể lưu tài khoản.';
    } finally {
        saving.value = false;
        form.value.password = '';
    }
}
async function unlink() {
    saving.value = true;
    error.value = '';
    try {
        await writeEmployee(linkUser.url(props.employeeId), 'PUT', {
            user_id: null,
        });
        unlinkOpen.value = false;
        emit('changed');
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể gỡ liên kết.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <div v-if="account" class="space-y-5 text-sm">
            <div><h2 class="text-lg font-semibold">Tài khoản liên kết</h2><p class="mt-1 text-sm text-muted-foreground">Thông tin đăng nhập của nhân viên.</p></div>
            <dl class="grid gap-4 rounded-xl border border-border bg-muted/30 p-4 sm:grid-cols-2">
            <div><dt class="text-muted-foreground">Tên đăng nhập</dt><dd class="mt-1 font-medium">{{ account.username || '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Email</dt><dd class="mt-1 break-all font-medium">{{ account.email }}</dd></div>
            <div>
                <dt class="text-muted-foreground">Trạng thái</dt><dd class="mt-1 font-medium">
                {{
                    account.status === 'ACTIVE'
                        ? 'Hoạt động'
                        : 'Ngừng hoạt động'
                }}
            </dd></div>
            <div>
                <dt class="text-muted-foreground">Vai trò</dt><dd class="mt-1 font-medium">
                {{
                    account.roles?.map((role) => role.name).join(', ') ||
                    'Chưa gán'
                }}
            </dd></div>
            </dl>
            <Button
                v-if="canLink"
                variant="outline"
                class="border-[var(--border-strong)] bg-card text-foreground hover:bg-accent"
                :disabled="saving"
                @click="unlinkOpen = true"
                >Gỡ liên kết</Button
            >
        </div>
        <div v-else class="space-y-3">
            <p class="text-sm text-muted-foreground">
                Chưa có tài khoản được liên kết hoặc bạn không có quyền xem tài
                khoản.
            </p>
            <div v-if="canLink" class="flex flex-wrap gap-3">
                <Button variant="outline" @click="begin('existing')"
                    >Liên kết tài khoản</Button
                ><Button v-if="canCreate" @click="begin('new')"
                    >Tạo tài khoản</Button
                >
            </div>
        </div>
        <p v-if="error && !open" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <Dialog :open="unlinkOpen" @update:open="!saving && (unlinkOpen = $event)">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Gỡ liên kết tài khoản</DialogTitle>
                    <DialogDescription>Tài khoản sẽ được gỡ khỏi hồ sơ nhân viên nhưng vẫn được giữ trong hệ thống.</DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button type="button" variant="outline" :disabled="saving" @click="unlinkOpen = false">Hủy</Button>
                    <Button type="button" variant="destructive" :disabled="saving" @click="unlink">{{ saving ? 'Đang xử lý…' : 'Gỡ liên kết' }}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <Dialog :open="open" @update:open="!saving && (open = $event)"
            ><DialogContent class="max-h-[90vh] overflow-y-auto"
                ><DialogHeader
                    ><DialogTitle>{{
                        mode === 'new' ? 'Tạo tài khoản' : 'Liên kết tài khoản'
                    }}</DialogTitle
                    ><DialogDescription>{{
                        mode === 'new'
                            ? 'Mật khẩu tạm thời cần được đổi khi đăng nhập.'
                            : 'Chọn tài khoản chưa liên kết với hồ sơ khác.'
                    }}</DialogDescription></DialogHeader
                >
                <form class="space-y-4" @submit.prevent="save">
                    <AccountPicker
                        v-if="mode === 'existing'"
                        v-model="userId"
                    />
                    <template v-else
                        ><div class="grid gap-2">
                            <Label for="login-name">Tên tài khoản</Label
                            ><Input
                                id="login-name"
                                v-model="form.name"
                                required
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="login-username">Tên đăng nhập</Label
                            ><Input
                                id="login-username"
                                v-model="form.username"
                                required
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="login-email">Email</Label
                            ><Input
                                id="login-email"
                                v-model="form.email"
                                type="email"
                                required
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="login-password">Mật khẩu tạm thời</Label
                            ><Input
                                id="login-password"
                                v-model="form.password"
                                type="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            />
                        </div>
                        <RolePicker
                            v-if="canAssignRoles"
                            v-model="form.role_ids"
                    /></template>
                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ error }}
                    </p>
                    <DialogFooter
                        ><Button :disabled="saving">{{
                            saving ? 'Đang lưu…' : 'Xác nhận'
                        }}</Button></DialogFooter
                    >
                </form></DialogContent
            ></Dialog
        >
    </div>
</template>
