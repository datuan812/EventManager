<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { formatTime, request } from '@/features/events/api';
import { adjustmentsManagement, adjustmentApproval } from '@/routes/management/attendance';
import AdjustmentDetails from '@/features/attendance/AdjustmentDetails.vue';
type Row = {
    id: number;
    employee_name: string;
    starts_at: string;
    ends_at: string;
    reason: string;
    status: string;
    has_overlap: boolean;
    type: string;
    created_at: string;
    department_name?: string | null;
    original?: { starts_at: string; ends_at: string | null } | null;
};
const rows = ref<Row[]>([]);
const page = ref(1);
const last = ref(1);
const loading = ref(true);
const error = ref('');
const selected = ref<number | null>(null);
const search = ref('');
const filterType = ref('');
const filterStatus = ref('');
const from = ref('');
const to = ref('');
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{ data: Row[]; last_page: number }>(
            adjustmentsManagement.url({
                query: {
                    page: page.value,
                    search: search.value || undefined,
                    type: filterType.value || undefined,
                    status: filterStatus.value || undefined,
                    from: from.value
                        ? `${from.value}T00:00:00+07:00`
                        : undefined,
                    to: to.value ? `${to.value}T00:00:00+07:00` : undefined,
                },
            }),
        );
        rows.value = result.data;
        last.value = result.last_page;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể tải yêu cầu.';
    } finally {
        loading.value = false;
    }
}
async function processAdjustment(item: Row, step: 'manager' | 'hr', action: 'confirm' | 'approve' | 'correction' | 'return' | 'reject') {
    const reason = ['correction', 'return', 'reject'].includes(action) ? window.prompt('Nhập lý do xử lý:') : null;
    if (['correction', 'return', 'reject'].includes(action) && !reason?.trim()) return;
    try {
        await request(adjustmentApproval.url(item.id), 'POST', { step, action, reason });
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể xử lý yêu cầu.';
    }
}
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-5xl space-y-5 px-5 py-8 sm:px-8">
        <Head title="Quản lý yêu cầu điều chỉnh" />
        <h1 class="text-3xl font-bold">Quản lý yêu cầu điều chỉnh</h1>
        <p class="text-muted-foreground">
            Các yêu cầu chưa thay đổi dữ liệu chấm công gốc.
        </p>
        <form
            class="grid gap-3 sm:grid-cols-3"
            @submit.prevent="
                page = 1;
                load();
            "
        >
            <label
                >Tìm nhân viên hoặc lý do<input
                    v-model="search"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                >Loại<select
                    v-model="filterType"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="">Tất cả</option>
                    <option value="MISSING_IN">Quên bắt đầu</option>
                    <option value="MISSING_OUT">Quên kết thúc</option>
                    <option value="MISSING_BOTH">Quên cả hai</option>
                    <option value="OFFLINE">Mất mạng</option>
                    <option value="CORRECTION">Điều chỉnh</option>
                    <option value="OTHER">Khác</option>
                </select></label
            ><label
                >Trạng thái<select
                    v-model="filterStatus"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="">Tất cả</option>
                    <option value="PENDING">Chờ xử lý</option>
                </select></label
            ><label
                >Từ ngày<input
                    v-model="from"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><label
                >Đến trước ngày<input
                    v-model="to"
                    type="date"
                    class="block w-full rounded-md border border-border bg-input p-2" /></label
            ><button class="text-left text-primary underline">Lọc</button>
        </form>
        <p v-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-lg bg-muted" />
        <p v-else-if="!rows.length">Không có yêu cầu trong phạm vi của bạn.</p>
        <article
            v-for="item in rows"
            :key="item.id"
            class="space-y-1 rounded-xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">
                <button class="text-primary" @click="selected = item.id">
                    {{ item.employee_name }}
                </button>
            </h2>
            <p>
                {{ formatTime(item.starts_at) }} –
                {{ formatTime(item.ends_at) }}
            </p>
            <p class="text-sm text-muted-foreground">
                Ngày gửi: {{ formatTime(item.created_at) }}
            </p>
                <div v-if="item.status === 'PENDING'" class="flex flex-wrap gap-2 pt-2">
                    <button class="rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground" @click="processAdjustment(item, 'manager', 'confirm')">Xác nhận</button>
                    <button class="rounded-md border border-border px-3 py-1 text-sm" @click="processAdjustment(item, 'manager', 'correction')">Yêu cầu bổ sung</button>
                    <button class="rounded-md border border-destructive px-3 py-1 text-sm text-destructive" @click="processAdjustment(item, 'manager', 'reject')">Từ chối</button>
                </div>
                <div v-else-if="item.status === 'PENDING_HR'" class="flex flex-wrap gap-2 pt-2">
                    <button class="rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground" @click="processAdjustment(item, 'hr', 'approve')">Phê duyệt</button>
                    <button class="rounded-md border border-border px-3 py-1 text-sm" @click="processAdjustment(item, 'hr', 'return')">Trả về quản lý</button>
                    <button class="rounded-md border border-destructive px-3 py-1 text-sm text-destructive" @click="processAdjustment(item, 'hr', 'reject')">Từ chối</button>
                </div>
            <p class="text-sm">
                {{ item.department_name || '—' }} · {{ item.type }}
                <template v-if="item.original"
                    >· Gốc: {{ formatTime(item.original.starts_at) }} –
                    {{
                        item.original.ends_at
                            ? formatTime(item.original.ends_at)
                            : 'Đang làm việc'
                    }}</template
                >
            </p>
            <p>
                {{ item.reason }} ·
                {{ item.status === 'PENDING' ? 'Chờ xử lý' : item.status }}
                <span v-if="item.has_overlap">· Có thời gian trùng</span>
            </p>
        </article>
        <AdjustmentDetails
            v-if="selected"
            :id="selected"
            @close="selected = null"
        />
        <div class="flex justify-between">
            <button
                :disabled="page <= 1"
                @click="
                    page--;
                    load();
                "
            >
                Trước</button
            ><span>{{ page }} / {{ last }}</span
            ><button
                :disabled="page >= last"
                @click="
                    page++;
                    load();
                "
            >
                Sau
            </button>
        </div>
    </div>
</template>
