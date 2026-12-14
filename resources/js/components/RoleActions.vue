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
import {
    store,
    update,
    permissions as updatePermissions,
} from '@/routes/management/roles';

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
};
type Grant = { id: number; scope: string };
const props = defineProps<{
    open: boolean;
    mode: 'create' | 'edit' | 'permissions';
    role: Role | null;
    permissions: Permission[];
}>();
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>();
const name = ref('');
const code = ref('');
const grants = ref<Grant[]>([]);
const error = ref('');
const saving = ref(false);
const scopes = ['NONE', 'SELF', 'ASSIGNED', 'MANAGED', 'ALL'];
const scopeNames: Record<string, string> = {
    NONE: 'Không gắn đối tượng',
    SELF: 'Cá nhân',
    ASSIGNED: 'Được phân công',
    MANAGED: 'Quản lý',
    ALL: 'Tất cả',
};
watch(
    () => [props.open, props.role, props.mode] as const,
    () => {
        if (!props.open) return;
        name.value = props.role?.name ?? '';
        code.value = props.role?.code ?? '';
        grants.value =
            props.role?.permissions.map((permission) => ({
                id: permission.id,
                scope: permission.pivot?.scope ?? 'NONE',
            })) ?? [];
        error.value = '';
    },
);
function checked(id: number, scope: string) {
    return grants.value.some(
        (grant) => grant.id === id && grant.scope === scope,
    );
}
function toggle(id: number, scope: string, enabled: boolean) {
    grants.value = grants.value.filter(
        (grant) => grant.id !== id || grant.scope !== scope,
    );
    if (enabled) grants.value.push({ id, scope });
}
async function submit() {
    saving.value = true;
    error.value = '';
    try {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith('XSRF-TOKEN='));
        if (!cookie)
            throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        const url =
            props.mode === 'create'
                ? store.url()
                : props.mode === 'edit'
                  ? update.url(props.role!.id)
                  : updatePermissions.url(props.role!.id);
        const data =
            props.mode === 'create'
                ? { code: code.value, name: name.value }
                : props.mode === 'edit'
                  ? { name: name.value }
                  : { permissions: grants.value };
        const response = await fetch(url, {
            method: props.mode === 'create' ? 'POST' : 'PUT',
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
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="!saving && emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader
                ><DialogTitle>{{
                    mode === 'create'
                        ? 'Tạo vai trò'
                        : mode === 'edit'
                          ? 'Chỉnh sửa vai trò'
                          : 'Phân quyền'
                }}</DialogTitle
                ><DialogDescription>{{
                    role?.name || 'Tạo vai trò mới cho không gian làm việc.'
                }}</DialogDescription></DialogHeader
            >
            <form class="space-y-4" @submit.prevent="submit">
                <template v-if="mode !== 'permissions'">
                    <div v-if="mode === 'create'" class="grid gap-2">
                        <Label for="role-code">Mã vai trò</Label
                        ><Input
                            id="role-code"
                            v-model="code"
                            required
                            maxlength="255"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="role-name">Tên vai trò</Label
                        ><Input
                            id="role-name"
                            v-model="name"
                            required
                            maxlength="255"
                        />
                    </div>
                </template>
                <div v-else class="space-y-4">
                    <p class="text-sm text-muted-foreground">
                        Chọn quyền và phạm vi được cấp. Các phạm vi được tổng
                        hợp, không theo thứ bậc.
                    </p>
                    <fieldset
                        v-for="permission in permissions"
                        :key="permission.id"
                        class="rounded-xl border border-border p-3"
                    >
                        <legend class="px-1 text-sm font-semibold">
                            {{ permission.name }}
                        </legend>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="scope in scopes"
                                :key="scope"
                                class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                ><input
                                    type="checkbox"
                                    :checked="checked(permission.id, scope)"
                                    class="accent-primary"
                                    @change="
                                        toggle(
                                            permission.id,
                                            scope,
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />{{ scopeNames[scope] }}</label
                            >
                        </div>
                    </fieldset>
                </div>
                <p v-if="error" role="alert" class="text-sm text-destructive">
                    {{ error }}
                </p>
                <DialogFooter
                    ><Button type="submit" :disabled="saving">{{
                        saving ? 'Đang lưu…' : 'Lưu thay đổi'
                    }}</Button></DialogFooter
                >
            </form>
        </DialogContent>
    </Dialog>
</template>
