<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import ChoiceList from '@/features/events/ChoiceList.vue';
import { eventCalendar } from '@/routes/management';
import { show } from '@/routes/workspace/events';
import {
    formatTime,
    request,
    statuses,
    type EventRecord,
    type Schedule,
} from '@/features/events/api';
type CalendarItem = {
    id: number;
    eventId: number;
    name: string;
    starts: string;
    ends: string;
    kind: 'event' | 'schedule';
    status: string;
};
const today = () =>
    new Date(
        new Date().toLocaleDateString('en-CA', {
            timeZone: 'Asia/Ho_Chi_Minh',
        }) + 'T00:00:00Z',
    );
const anchor = ref(today());
const mode = ref<'month' | 'week' | 'day'>('month');
const status = ref('');
const items = ref<CalendarItem[]>([]);
const loading = ref(true);
const error = ref('');
let controller: AbortController;
const venue = ref<number[]>([]);
const manager = ref<number[]>([]);
const auth = usePage().props.auth;
const can = (code: string) =>
    auth.permissions?.[code]?.includes('ALL') ?? false;
const start = computed(() => {
    const d = new Date(anchor.value);
    if (mode.value === 'month') {
        d.setUTCDate(1);
        d.setUTCDate(d.getUTCDate() - ((d.getUTCDay() + 6) % 7));
    } else if (mode.value === 'week')
        d.setUTCDate(d.getUTCDate() - ((d.getUTCDay() + 6) % 7));
    return d;
});
const days = computed(() => {
    const count = mode.value === 'month' ? 42 : mode.value === 'week' ? 7 : 1;
    return Array.from({ length: count }, (_, i) => {
        const d = new Date(start.value);
        d.setUTCDate(d.getUTCDate() + i);
        return d;
    });
});
const dayString = (date: Date) => date.toISOString().slice(0, 10);
const instant = (date: Date) =>
    new Date(dayString(date) + 'T00:00:00+07:00').toISOString();
const title = computed(() =>
    new Intl.DateTimeFormat('vi-VN', {
        timeZone: 'UTC',
        month: 'long',
        year: 'numeric',
        ...(mode.value === 'day' ? { day: 'numeric' } : {}),
    }).format(anchor.value),
);
function next(step: number) {
    const d = new Date(anchor.value);
    if (mode.value === 'month') {
        d.setUTCDate(1);
        d.setUTCMonth(d.getUTCMonth() + step);
    } else
        d.setUTCDate(d.getUTCDate() + step * (mode.value === 'week' ? 7 : 1));
    anchor.value = d;
}
function dayItems(day: Date) {
    const end = new Date(day);
    end.setUTCDate(end.getUTCDate() + 1);
    const from = Date.parse(instant(day)),
        to = Date.parse(instant(end));
    return items.value.filter(
        (item) => Date.parse(item.starts) < to && Date.parse(item.ends) > from,
    );
}
async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    error.value = '';
    const end = new Date(days.value[days.value.length - 1]);
    end.setUTCDate(end.getUTCDate() + 1);
    try {
        const data = await request<{
            events: EventRecord[];
            schedules: Schedule[];
        }>(
            eventCalendar.url({
                query: {
                    from: instant(start.value),
                    to: instant(end),
                    status: status.value || undefined,
                    venue_id: venue.value[0],
                    manager_id: manager.value[0],
                },
            }),
            'GET',
            undefined,
            current.signal,
        );
        items.value = [
            ...data.events.map((v) => ({
                id: v.id,
                eventId: v.id,
                name: v.name,
                starts: v.starts_at,
                ends: v.ends_at,
                kind: 'event' as const,
                status: v.status,
            })),
            ...data.schedules.map((v) => ({
                id: v.id,
                eventId: v.event_id,
                name: v.name,
                starts: v.starts_at,
                ends: v.ends_at,
                kind: 'schedule' as const,
                status: v.status,
            })),
        ];
    } catch (reason) {
        if (!current.signal.aborted)
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Không thể tải lịch.';
    } finally {
        if (!current.signal.aborted) loading.value = false;
    }
}
watch([anchor, mode, status, venue, manager], () => void load());
onMounted(load);
onBeforeUnmount(() => controller?.abort());
</script>
<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8">
        <Head title="Lịch sự kiện" />
        <p class="text-xs font-semibold text-primary uppercase">
            Quản lý sự kiện
        </p>
        <h1 class="mt-3 text-3xl font-bold">Lịch sự kiện</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Sự kiện và lịch trình theo giờ Việt Nam.
        </p>
        <div class="mt-7 flex flex-wrap items-center gap-2">
            <Button variant="outline" @click="next(-1)">Trước</Button
            ><Button variant="outline" @click="anchor = today()">Hôm nay</Button
            ><Button variant="outline" @click="next(1)">Sau</Button
            ><strong class="px-3 capitalize">{{ title }}</strong
            ><select
                v-model="mode"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="month">Tháng</option>
                <option value="week">Tuần</option>
                <option value="day">Ngày</option></select
            ><select
                v-model="status"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="">Tất cả trạng thái</option>
                <option
                    v-for="(label, key) in statuses"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option>
            </select>
        </div>
        <details
            v-if="can('venues.view') || can('employees.view')"
            class="mt-4"
        >
            <summary class="cursor-pointer text-sm text-primary">
                Lọc địa điểm và người phụ trách
            </summary>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div v-if="can('venues.view')" class="text-sm">
                    Địa điểm<ChoiceList v-model="venue" kind="venue" />
                </div>
                <div v-if="can('employees.view')" class="text-sm">
                    Người phụ trách<ChoiceList
                        v-model="manager"
                        kind="employee"
                    />
                </div>
            </div>
        </details>
        <p v-if="error" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div
            v-if="loading"
            class="mt-6 h-48 animate-pulse rounded-xl bg-muted"
        />
        <div
            v-else
            class="mt-6 grid gap-2"
            :class="
                mode === 'day' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-7'
            "
        >
            <section
                v-for="day in days"
                :key="dayString(day)"
                class="min-h-28 rounded-xl border border-border bg-card p-3"
            >
                <h2 class="text-sm font-semibold">
                    {{
                        new Intl.DateTimeFormat('vi-VN', {
                            timeZone: 'UTC',
                            weekday: 'short',
                            day: '2-digit',
                            month: '2-digit',
                        }).format(day)
                    }}
                </h2>
                <div class="mt-2 space-y-2">
                    <Link
                        v-for="entry in dayItems(day)"
                        :key="entry.kind + entry.id"
                        :href="show.url(entry.eventId)"
                        class="block rounded-md bg-muted p-2 text-xs hover:text-primary"
                        ><strong
                            >{{
                                entry.kind === 'event'
                                    ? 'Sự kiện'
                                    : 'Lịch trình'
                            }}: {{ entry.name }}</strong
                        ><span class="mt-1 block"
                            >{{ formatTime(entry.starts) }} –
                            {{ formatTime(entry.ends) }}</span
                        ></Link
                    >
                </div>
            </section>
        </div>
    </div>
</template>
