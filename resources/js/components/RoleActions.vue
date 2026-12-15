<script setup lang="ts">
import { computed, ref, watch } from 'vue';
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
    description?: string;
    module?: string;
    supported_scopes?: string[];
    scope_descriptions?: Record<string, string>;
    risk_level?: string;
};
type Role = {
    id: number;
    code: string;
    name: string;
    permissions: Permission[];
    updated_at?: string;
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
const initialGrants = ref<Grant[]>([]);
const error = ref('');
const saving = ref(false);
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
        initialGrants.value = grants.value.map((grant) => ({ ...grant }));
        error.value = '';
    },
);
const query = ref('');
const selectedModule = ref('');
const modules = computed(() => [...new Set(props.permissions.map((permission) => permission.module || 'Khác'))].sort());
const visiblePermissions = computed(() => props.permissions.filter((permission) => {
    const haystack = `${permission.name} ${permission.code} ${permission.description || ''} ${permission.module || ''}`.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const needle = query.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    return (!needle || haystack.includes(needle)) && (!selectedModule.value || permission.module === selectedModule.value);
}));
const changed = computed(() => JSON.stringify([...grants.value].sort((a, b) => `${a.id}:${a.scope}`.localeCompare(`${b.id}:${b.scope}`))) !== JSON.stringify([...initialGrants.value].sort((a, b) => `${a.id}:${a.scope}`.localeCompare(`${b.id}:${b.scope}`))));
const selectedCount = computed(() => new Set(grants.value.map((grant) => grant.id)).size);
const invalidGrants = computed(() => grants.value.filter((grant) => { const permission = props.permissions.find((item) => item.id === grant.id); return permission && !permission.supported_scopes?.includes(grant.scope); }));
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
function reset() { grants.value = initialGrants.value.map((grant) => ({ ...grant })); }
function removeGrant(grant: Grant) { grants.value = grants.value.filter((item) => item.id !== grant.id || item.scope !== grant.scope); }
function close() { if (changed.value && !window.confirm('Bạn có thay đổi chưa lưu. Đóng màn hình?')) return; emit('update:open', false); }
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
                  : { permissions: grants.value, role_updated_at: props.role?.updated_at };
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
        initialGrants.value = grants.value.map((grant) => ({ ...grant }));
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
    <Dialog :open="open" @update:open="!saving && ($event ? emit('update:open', true) : close())">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-5xl">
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
                    <div class="grid gap-3 sm:grid-cols-[1fr_220px]"><input v-model="query" aria-label="Tìm kiếm quyền" placeholder="Tìm tên, mã hoặc mô tả (có hỗ trợ không dấu)…" class="h-10 rounded-xl border border-border bg-input px-3 text-sm" /><select v-model="selectedModule" aria-label="Lọc module" class="h-10 rounded-xl border border-border bg-input px-3 text-sm"><option value="">Tất cả module</option><option v-for="module in modules" :key="module" :value="module">{{ module }}</option></select></div>
                    <div class="flex flex-wrap gap-3 rounded-xl border border-border bg-muted/30 p-3 text-sm"><span>Đã cấp: <strong>{{ selectedCount }}</strong>/{{ permissions.length }} permission</span><span v-if="changed" class="text-amber-600">Có thay đổi chưa lưu</span><span class="text-muted-foreground">Permission xác định chức năng; Scope xác định phạm vi dữ liệu.</span></div>
                    <div v-if="invalidGrants.length" class="rounded-xl border border-amber-500/40 bg-amber-500/10 p-3 text-sm"><p class="font-semibold text-amber-700">Scope cũ không còn hợp lệ</p><p class="mt-1 text-xs text-muted-foreground">Không được cấp mới. Bạn có thể chủ động loại bỏ trước khi lưu.</p><div v-for="grant in invalidGrants" :key="`${grant.id}-${grant.scope}`" class="mt-2 flex items-center justify-between gap-2"><span>{{ permissions.find((permission) => permission.id === grant.id)?.name }} · {{ grant.scope }}</span><button type="button" class="text-primary underline" @click="removeGrant(grant)">Loại bỏ</button></div></div>
                    <fieldset
                        v-for="permission in visiblePermissions"
                        :key="permission.id"
                        class="rounded-xl border border-border p-3"
                    >
                        <legend class="flex flex-wrap gap-2 px-1 text-sm font-semibold">
                            {{ permission.name }} <code class="font-normal text-muted-foreground">{{ permission.code }}</code><span v-if="permission.risk_level === 'HIGH'" class="text-amber-600">⚠ Nhạy cảm</span>
                        </legend>
                        <p class="mb-2 text-xs text-muted-foreground">{{ permission.description }}</p>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="scope in permission.supported_scopes || []"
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
                                :title="permission.scope_descriptions?.[scope]"
                                />{{ scopeNames[scope] }}</label
                            >
                        </div>
                    </fieldset>
                </div>
                <p v-if="error" role="alert" class="text-sm text-destructive">
                    {{ error }}
                </p>
                <DialogFooter><Button v-if="mode === 'permissions'" type="button" variant="outline" :disabled="saving || !changed" @click="reset">Khôi phục</Button><Button type="button" variant="ghost" :disabled="saving" @click="close">Hủy</Button><Button type="submit" :disabled="saving || (mode === 'permissions' && !changed)">{{ saving ? 'Đang lưu…' : 'Lưu thay đổi' }}</Button></DialogFooter
                >
            </form>
        </DialogContent>
    </Dialog>
</template>
