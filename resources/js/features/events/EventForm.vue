<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ChoiceList from './ChoiceList.vue';
import NewVenue from './NewVenue.vue';
import { isoTime, localInput, request, type EventRecord } from './api';
import { store, update, conflicts } from '@/routes/management/events';
import { eventConflicts } from '@/routes/management';
import { index as contacts } from '@/routes/management/customers/contacts';
import { events } from '@/routes/workspace';
import { show } from '@/routes/workspace/events';
import { dashboard } from '@/routes';

const props = defineProps<{ event: EventRecord | null }>();
const auth = usePage().props.auth;
const has = (code: string) =>
    auth.permissions?.[code]?.includes('ALL') ?? false;
const hasEventScope = (code: string) =>
    auth.permissions?.[code]?.some((scope) =>
        ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope),
    ) ?? false;
const canChooseVenues =
    has('venues.view') &&
    (props.event
        ? !!props.event.abilities?.['manage-locations']
        : hasEventScope('events.manage-locations'));
const canChooseManagers =
    has('employees.view') &&
    (props.event
        ? !!props.event.abilities?.['manage-managers']
        : hasEventScope('events.manage-managers'));
const customer = ref<number[]>(
    props.event?.customer_id ? [props.event.customer_id] : [],
);
const venueIds = ref(props.event?.locations?.map((v) => v.venue_id) ?? []);
const newVenues = ref<{ id: number; name: string }[]>([]);
const managerIds = ref(props.event?.managers?.map((v) => v.id) ?? []);
const form = ref({
    code: props.event?.code ?? '',
    name: props.event?.name ?? '',
    type: props.event?.type ?? '',
    starts_at: props.event?.starts_at ? localInput(props.event.starts_at) : '',
    ends_at: props.event?.ends_at ? localInput(props.event.ends_at) : '',
    description: props.event?.description ?? '',
    notes: props.event?.notes ?? '',
    customer_contact_id:
        props.event?.customer_contact_id ?? (null as number | null),
});
const contactOptions = ref<{ id: number; name: string }[]>([]);
const contactPage = ref(1);
const contactLastPage = ref(1);
let contactRequest: AbortController | undefined;
async function loadContacts() {
    contactRequest?.abort();
    contactOptions.value = [];
    if (!customer.value[0]) return;
    const current = new AbortController();
    contactRequest = current;
    try {
        const result = await request<{
            data: { id: number; name: string }[];
            last_page: number;
        }>(
            contacts.url(customer.value[0], {
                query: { page: contactPage.value },
            }),
            'GET',
            undefined,
            current.signal,
        );
        contactOptions.value = result.data;
        contactLastPage.value = result.last_page;
    } catch {
        if (!current.signal.aborted)
            error.value = 'Không thể tải người liên hệ.';
    }
}
const state = () =>
    JSON.stringify({
        form: form.value,
        customer: customer.value,
        venueIds: venueIds.value,
        managerIds: managerIds.value,
    });
const baseline = ref(state());
const dirty = computed(() => state() !== baseline.value);
const saving = ref(false);
const error = ref('');
const errors = ref<Record<string, string[]>>({});
const beforeUnload = (event: BeforeUnloadEvent) => {
    if (dirty.value && !saving.value) event.preventDefault();
};
window.addEventListener('beforeunload', beforeUnload);
const stop = router.on('before', (event) => {
    if (
        dirty.value &&
        !saving.value &&
        !window.confirm('Bạn có thay đổi chưa lưu. Rời khỏi trang?')
    )
        event.preventDefault();
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload);
    stop();
    contactRequest?.abort();
});
watch(
    customer,
    (value, old) => {
        if (old && value[0] !== old[0]) form.value.customer_contact_id = null;
        contactPage.value = 1;
        void loadContacts();
    },
    { immediate: true },
);
watch(contactPage, () => void loadContacts());
async function save() {
    if (saving.value) return;
    saving.value = true;
    error.value = '';
    errors.value = {};
    try {
        const payload = {
            ...form.value,
            starts_at: isoTime(form.value.starts_at),
            ends_at: isoTime(form.value.ends_at),
            ...(has('customers.view')
                ? { customer_id: customer.value[0] ?? null }
                : {}),
            ...(canChooseVenues ? { venue_ids: venueIds.value } : {}),
            ...(canChooseManagers ? { manager_ids: managerIds.value } : {}),
        };
        if (!has('customers.view'))
            delete (payload as { customer_contact_id?: number | null })
                .customer_contact_id;
        const warning = await request<{ venues: boolean; managers: boolean }>(
            props.event ? conflicts.url(props.event.id) : eventConflicts.url(),
            'POST',
            {
                starts_at: payload.starts_at,
                ends_at: payload.ends_at,
                ...(canChooseVenues ? { venue_ids: venueIds.value } : {}),
                ...(canChooseManagers ? { manager_ids: managerIds.value } : {}),
            },
        );
        if (
            (warning.venues || warning.managers) &&
            !window.confirm(
                'Có thể trùng lịch địa điểm hoặc người phụ trách. Bạn muốn tiếp tục?',
            )
        )
            return;
        const result = await request<{ id: number }>(
            props.event ? update.url(props.event.id) : store.url(),
            props.event ? 'PUT' : 'POST',
            payload,
        );
        baseline.value = state();
        toast.success('Đã lưu sự kiện.');
        router.visit(
            has('events.view') ? show.url(result.id) : dashboard.url(),
        );
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể lưu sự kiện.';
        errors.value =
            (reason as { errors?: Record<string, string[]> }).errors ?? {};
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <form class="space-y-6" @submit.prevent="save">
        <section class="space-y-4 rounded-2xl border border-border bg-card p-5">
            <h2 class="font-semibold">Thông tin cơ bản</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm"
                    >Mã sự kiện<Input v-model="form.code" disabled placeholder="Tự động tạo khi lưu" /><span
                        v-if="errors.code"
                        class="text-destructive"
                        >{{ errors.code[0] }}</span
                    ></label
                ><label class="grid gap-1 text-sm"
                    >Tên sự kiện<Input v-model="form.name" required /><span
                        v-if="errors.name"
                        class="text-destructive"
                        >{{ errors.name[0] }}</span
                    ></label
                ><label class="grid gap-1 text-sm"
                    >Loại sự kiện<Input v-model="form.type"
                /></label>
            </div>
        </section>
        <section
            v-if="has('customers.view')"
            class="space-y-3 rounded-2xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">Khách hàng và người liên hệ</h2>
            <ChoiceList
                v-model="customer"
                kind="customer"
                :selected-options="event?.customer ? [event.customer] : []"
            /><label class="grid gap-1 text-sm"
                >Người liên hệ<select
                    v-model="form.customer_contact_id"
                    class="rounded-md border border-border bg-input p-2"
                >
                    <option :value="null">Chưa chọn</option>
                    <option
                        v-if="
                            form.customer_contact_id &&
                            !contactOptions.some(
                                (contact) =>
                                    contact.id === form.customer_contact_id,
                            )
                        "
                        :value="form.customer_contact_id"
                    >
                        {{
                            event?.customer_contact?.name ||
                            'Người liên hệ đã chọn'
                        }}
                    </option>
                    <option
                        v-for="contact in contactOptions"
                        :key="contact.id"
                        :value="contact.id"
                    >
                        {{ contact.name }}
                    </option>
                </select></label
            >
            <p
                v-if="customer.length"
                class="flex gap-3 text-xs text-muted-foreground"
            >
                <button
                    type="button"
                    :disabled="contactPage <= 1"
                    @click="contactPage--"
                >
                    Trước</button
                >{{ contactPage }} / {{ contactLastPage
                }}<button
                    type="button"
                    :disabled="contactPage >= contactLastPage"
                    @click="contactPage++"
                >
                    Sau
                </button>
            </p>
        </section>
        <section class="space-y-4 rounded-2xl border border-border bg-card p-5">
            <h2 class="font-semibold">Thời gian (giờ Việt Nam)</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm"
                    >Bắt đầu<Input
                        v-model="form.starts_at"
                        type="datetime-local"
                        required /></label
                ><label class="grid gap-1 text-sm"
                    >Kết thúc<Input
                        v-model="form.ends_at"
                        type="datetime-local"
                        required
                    /><span v-if="errors.ends_at" class="text-destructive">{{
                        errors.ends_at[0]
                    }}</span></label
                >
            </div>
        </section>
        <section
            v-if="canChooseVenues"
            class="space-y-3 rounded-2xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">Địa điểm</h2>
            <ChoiceList
                v-model="venueIds"
                kind="venue"
                multiple
                :selected-options="[
                    ...(event?.locations?.map((location) => ({
                        id: location.venue_id,
                        name: location.venue?.name || '—',
                    })) || []),
                    ...newVenues,
                ]"
            />
            <NewVenue
                v-if="has('venues.create')"
                @created="
                    (venue) => {
                        newVenues.push(venue);
                        venueIds.push(venue.id);
                    }
                "
            />
        </section>
        <section
            v-if="canChooseManagers"
            class="space-y-3 rounded-2xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">Người phụ trách</h2>
            <ChoiceList
                v-model="managerIds"
                kind="employee"
                multiple
                :selected-options="event?.managers"
            />
        </section>
        <section class="space-y-4 rounded-2xl border border-border bg-card p-5">
            <h2 class="font-semibold">Mô tả và ghi chú</h2>
            <label class="grid gap-1 text-sm"
                >Mô tả<Input v-model="form.description" /></label
            ><label class="grid gap-1 text-sm"
                >Ghi chú<Input v-model="form.notes"
            /></label>
        </section>
        <p v-if="error" role="alert" class="text-destructive">{{ error }}</p>
        <div class="flex gap-3">
            <Button :disabled="saving">{{
                saving ? 'Đang lưu…' : 'Lưu sự kiện'
            }}</Button
            ><Button variant="outline" as-child
                ><Link :href="events.url()">Hủy</Link></Button
            >
        </div>
    </form>
</template>
