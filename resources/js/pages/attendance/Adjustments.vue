<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import EventPicker from '@/features/work/EventPicker.vue';
import AdjustmentDetails from '@/features/attendance/AdjustmentDetails.vue';
import { formatTime, request } from '@/features/events/api';
import { adjust, adjustments, detail } from '@/routes/management/attendance';
import { index as workTypes } from '@/routes/management/work-types';
import { index as eventSchedules } from '@/routes/management/events/schedules';
type Entry = {
    id: number;
    type: string;
    starts_at: string;
    ends_at: string;
    status: string;
    reason: string;
    has_overlap: boolean;
};
const entries = ref<Entry[]>([]);
const selected = ref<number | null>(null);
const search = ref('');
const filterType = ref('');
const filterStatus = ref('');
const from = ref('');
const to = ref('');
const types = ref<{ id: number; name: string; status: string }[]>([]);
const page = ref(1);
const last = ref(1);
const loading = ref(true);
const busy = ref(false);
const error = ref('');
const event = ref<number | null>(null);
const schedule = ref<number | null>(null);
const schedules = ref<{ id: number; name: string }[]>([]);
watch(event, async (id) => {
    schedule.value = null;
    schedules.value = [];
    if (!id) return;
    try {
        schedules.value = await request<typeof schedules.value>(
            eventSchedules.url(id),
        );
    } catch {
        error.value = 'Không thể tải lịch trình.';
    }
});
const original = ref<{
    id: number;
    starts_at: string;
    ends_at: string | null;
} | null>(null);
const form = ref({
    type: 'MISSING_BOTH',
    work_type_id: null as number | null,
    starts_at: '',
    ends_at: '',
    reason: '',
    notes: '',
    location_name: '',
});
const auth = usePage().props.auth.permissions;
const can = (key: string) =>
    auth?.[key]?.some((scope) => ['ALL', 'SELF'].includes(scope));
async function load() {
    loading.value = true;
    error.value = '';
    try {
        if (can('attendance-adjustments.create')) {
            types.value = (
                await request<{ data: typeof types.value }>(
                    workTypes.url({ query: { per_page: 100 } }),
                )
            ).data.filter((type) => type.status === 'ACTIVE');
        }
        if (can('attendance-adjustments.view-own')) {
            const result = await request<{ data: Entry[]; last_page: number }>(
                adjustments.url({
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
            entries.value = result.data;
            last.value = result.last_page;
        }
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể tải yêu cầu.';
    } finally {
        loading.value = false;
    }
}
async function submit() {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await request(adjust.url(), 'POST', {
            ...form.value,
            event_id: event.value,
            event_schedule_id: schedule.value,
            attendance_record_id: original.value?.id || null,
            starts_at: new Date(
                form.value.starts_at + ':00+07:00',
            ).toISOString(),
            ends_at: new Date(form.value.ends_at + ':00+07:00').toISOString(),
        });
        toast.success('Đã gửi yêu cầu.');
        form.value.reason = '';
        form.value.notes = '';
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể gửi yêu cầu.';
    } finally {
        busy.value = false;
    }
}
onMounted(async () => {
    await load();
    const id = Number(
        new URLSearchParams(window.location.search).get('record_id'),
    );
    if (Number.isSafeInteger(id) && id > 0 && can('attendance.view-own')) {
        try {
            original.value = (
                await request<{ record: typeof original.value }>(detail.url(id))
            ).record;
        } catch {
            error.value = 'Không thể tải bản ghi gốc.';
        }
    }
});
</script>
<template>
    <div class="mx-auto w-full max-w-5xl space-y-5 px-5 py-8 sm:px-8">
        <Head title="Yêu cầu điều chỉnh" />
        <h1 class="text-3xl font-bold">Yêu cầu điều chỉnh</h1>
        <p class="text-muted-foreground">
            Yêu cầu chờ xử lý không thay đổi chấm công gốc hoặc giờ đã duyệt.
        </p>
        <p v-if="error" class="text-destructive" role="alert">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-lg bg-muted" />
        <template v-else
            ><form
                v-if="can('attendance-adjustments.create')"
                class="space-y-3 rounded-xl border border-border bg-card p-5"
                @submit.prevent="submit"
            >
                <h2 class="font-semibold">Khai báo bổ sung</h2>
                <p v-if="original" class="text-sm">
                    Bản ghi gốc: {{ formatTime(original.starts_at) }} –
                    {{
                        original.ends_at
                            ? formatTime(original.ends_at)
                            : 'Đang làm việc'
                    }}
                </p>
                <label class="block"
                    >Loại yêu cầu<select
                        v-model="form.type"
                        class="block w-full rounded-md border border-border bg-input p-2"
                    >
                        <option value="MISSING_IN">Quên bắt đầu</option>
                        <option value="MISSING_OUT">Quên kết thúc</option>
                        <option value="MISSING_BOTH">Quên cả hai</option>
                        <option value="OFFLINE">
                            Mất mạng hoặc không xác minh được
                        </option>
                        <option value="CORRECTION">Sai thông tin</option>
                        <option value="OTHER">Khác</option>
                    </select></label
                ><label class="block"
                    >Loại công việc<select
                        v-model="form.work_type_id"
                        required
                        class="block w-full rounded-md border border-border bg-input p-2"
                    >
                        <option :value="null">Chọn loại công việc</option>
                        <option
                            v-for="item in types"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.name }}
                        </option>
                    </select></label
                >
                <div v-if="auth?.['events.view']?.length">
                    Sự kiện<EventPicker v-model="event" />
                </div>
                <label v-if="event && schedules.length" class="block"
                    >Lịch trình<select
                        v-model="schedule"
                        class="block w-full rounded-md border border-border bg-input p-2"
                    >
                        <option :value="null">Không chọn</option>
                        <option
                            v-for="item in schedules"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.name }}
                        </option>
                    </select></label
                >
                <label class="block"
                    >Bắt đầu<input
                        v-model="form.starts_at"
                        type="datetime-local"
                        required
                        class="block w-full rounded-md border border-border bg-input p-2" /></label
                ><label class="block"
                    >Kết thúc<input
                        v-model="form.ends_at"
                        type="datetime-local"
                        required
                        class="block w-full rounded-md border border-border bg-input p-2" /></label
                ><label class="block"
                    >Địa điểm<input
                        v-model="form.location_name"
                        class="block w-full rounded-md border border-border bg-input p-2" /></label
                ><label class="block"
                    >Lý do<textarea
                        v-model="form.reason"
                        required
                        class="block w-full rounded-md border border-border bg-input p-2"
                    /></label
                ><label class="block"
                    >Ghi chú<textarea
                        v-model="form.notes"
                        class="block w-full rounded-md border border-border bg-input p-2"
                    /></label
                ><Button :disabled="busy">{{
                    busy ? 'Đang gửi…' : 'Gửi yêu cầu'
                }}</Button>
            </form>
            <section
                v-if="can('attendance-adjustments.view-own')"
                class="space-y-3"
            >
                <h2 class="font-semibold">Yêu cầu của tôi</h2>
                <form
                    class="grid gap-3 sm:grid-cols-3"
                    @submit.prevent="
                        page = 1;
                        load();
                    "
                >
                    <input
                        v-model="search"
                        placeholder="Tìm lý do"
                        class="rounded-md border border-border bg-input p-2"
                    /><select
                        v-model="filterType"
                        class="rounded-md border border-border bg-input p-2"
                    >
                        <option value="">Tất cả loại</option>
                        <option value="MISSING_IN">Quên bắt đầu</option>
                        <option value="MISSING_OUT">Quên kết thúc</option>
                        <option value="MISSING_BOTH">Quên cả hai</option>
                        <option value="OFFLINE">Mất mạng</option>
                        <option value="CORRECTION">Điều chỉnh</option>
                        <option value="OTHER">Khác</option></select
                    ><select
                        v-model="filterStatus"
                        class="rounded-md border border-border bg-input p-2"
                    >
                        <option value="">Tất cả trạng thái</option>
                        <option value="PENDING">Chờ xử lý</option></select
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
                    ><button class="text-left text-primary underline">
                        Lọc
                    </button>
                </form>
                <p v-if="!entries.length">Chưa có yêu cầu.</p>
                <article
                    v-for="item in entries"
                    :key="item.id"
                    class="rounded-xl border border-border bg-card p-5"
                >
                    <p>
                        {{ formatTime(item.starts_at) }} –
                        {{ formatTime(item.ends_at) }}
                    </p>
                    <p>
                        <button
                            class="text-primary"
                            @click="selected = item.id"
                        >
                            {{ item.reason }}
                        </button>
                        ·
                        {{
                            item.status === 'PENDING'
                                ? 'Chờ xử lý'
                                : item.status
                        }}
                        <span v-if="item.has_overlap"
                            >· Có thời gian trùng</span
                        >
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
            </section></template
        >
    </div>
</template>
