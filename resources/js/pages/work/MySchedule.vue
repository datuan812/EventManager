<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { formatTime, request } from '@/features/events/api';
import { index } from '@/routes/management/my-schedule';
import { show as eventPage } from '@/routes/workspace/events';
import { myTasks, attendance } from '@/routes/workspace';
type Assignment = {
    id: number;
    event_id: number;
    has_event_assignment: boolean;
    role_name: string | null;
    starts_at: string | null;
    ends_at: string | null;
    event: { name: string; managers?: { name: string }[] };
    event_location?: {
        venue?: { name: string; address: string | null };
    } | null;
    schedules: {
        id: number;
        role_name: string | null;
        starts_at: string;
        ends_at: string;
        schedule: {
            name: string;
            event_location?: {
                venue?: { name: string; address: string | null };
            } | null;
        };
    }[];
};
const today = () =>
    new Date(
        new Date().toLocaleDateString('en-CA', {
            timeZone: 'Asia/Ho_Chi_Minh',
        }) + 'T00:00:00Z',
    );
const anchor = ref(today());
const mode = ref<'month' | 'week' | 'day'>('week');
const data = ref<Assignment[]>([]);
const tasks = ref<
    { id: number; name: string; due_at: string; status: string }[]
>([]);
const loading = ref(true);
const error = ref('');
const truncated = ref(false);
const statusLabels: Record<string, string> = {
    TODO: 'Chưa thực hiện',
    IN_PROGRESS: 'Đang thực hiện',
    BLOCKED: 'Gặp trở ngại',
    COMPLETED: 'Hoàn thành',
    CANCELLED: 'Đã hủy',
};
const canOpenEvent =
    usePage().props.auth.permissions?.['events.view']?.some((scope) =>
        ['ALL', 'ASSIGNED'].includes(scope),
    ) ?? false;
const canAttend =
    usePage().props.auth.permissions?.['attendance.view-own']?.some((scope) =>
        ['ALL', 'SELF'].includes(scope),
    ) ?? false;
const from = computed(() => {
    const d = new Date(anchor.value);
    if (mode.value === 'month') d.setUTCDate(1);
    else if (mode.value === 'week')
        d.setUTCDate(d.getUTCDate() - ((d.getUTCDay() + 6) % 7));
    return d;
});
const end = computed(() => {
    const d = new Date(from.value);
    if (mode.value === 'month') d.setUTCMonth(d.getUTCMonth() + 1);
    else d.setUTCDate(d.getUTCDate() + (mode.value === 'week' ? 7 : 1));
    return d;
});
const instant = (date: Date) =>
    new Date(date.toISOString().slice(0, 10) + 'T00:00:00+07:00').toISOString();
const days = computed(() => {
    const count =
        mode.value === 'day'
            ? 1
            : mode.value === 'week'
              ? 7
              : Math.round(
                    (end.value.getTime() - from.value.getTime()) / 86400000,
                );
    return Array.from({ length: count }, (_, i) => {
        const d = new Date(from.value);
        d.setUTCDate(d.getUTCDate() + i);
        return d;
    });
});
function dayEntries(day: Date) {
    const next = new Date(day);
    next.setUTCDate(next.getUTCDate() + 1);
    const start = Date.parse(instant(day));
    const finish = Date.parse(instant(next));
    return data.value
        .flatMap((assignment) => {
            const children = assignment.schedules.filter(
                (child) =>
                    Date.parse(child.starts_at) < finish &&
                    Date.parse(child.ends_at) > start,
            );
            return children.length
                ? children.map((child) => ({
                      key: 's' + child.id,
                      eventId: assignment.event_id,
                      name:
                          assignment.event.name + ' · ' + child.schedule?.name,
                      starts: child.starts_at,
                      ends: child.ends_at,
                  }))
                : assignment.has_event_assignment &&
                    assignment.starts_at &&
                    assignment.ends_at
                  ? [
                        {
                            key: 'a' + assignment.id,
                            eventId: assignment.event_id,
                            name: assignment.event.name,
                            starts: assignment.starts_at,
                            ends: assignment.ends_at,
                        },
                    ]
                  : [];
        })
        .filter(
            (entry) =>
                Date.parse(entry.starts) < finish &&
                Date.parse(entry.ends) > start,
        );
}
const title = computed(() =>
    new Intl.DateTimeFormat('vi-VN', {
        timeZone: 'UTC',
        dateStyle: 'short',
    }).format(anchor.value),
);
function move(n: number) {
    const d = new Date(anchor.value);
    if (mode.value === 'month') {
        d.setUTCDate(1);
        d.setUTCMonth(d.getUTCMonth() + n);
    } else d.setUTCDate(d.getUTCDate() + n * (mode.value === 'week' ? 7 : 1));
    anchor.value = d;
}
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const result = await request<{
            assignments: Assignment[];
            tasks: typeof tasks.value;
            truncated: boolean;
        }>(
            index.url({
                query: { from: instant(from.value), to: instant(end.value) },
            }),
        );
        data.value = result.assignments;
        tasks.value = result.tasks;
        truncated.value = result.truncated;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải lịch làm việc.';
    } finally {
        loading.value = false;
    }
}
watch([anchor, mode], () => void load());
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8">
        <Head title="Lịch làm việc của tôi" />
        <p class="text-xs font-semibold text-primary uppercase">
            Công việc cá nhân
        </p>
        <h1 class="mt-3 text-3xl font-bold">Lịch làm việc của tôi</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            Lịch dự kiến, không phải thời gian chấm công.
        </p>
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <Button variant="outline" @click="move(-1)">Trước</Button
            ><Button variant="outline" @click="anchor = today()">Hôm nay</Button
            ><Button variant="outline" @click="move(1)">Sau</Button
            ><strong>{{ title }}</strong
            ><select
                v-model="mode"
                class="rounded-md border border-border bg-input p-2 text-sm"
            >
                <option value="month">Tháng</option>
                <option value="week">Tuần</option>
                <option value="day">Ngày</option>
            </select>
        </div>
        <p v-if="error" class="mt-4 text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <p v-if="truncated" class="mt-4 text-sm text-muted-foreground">
            Có hơn 200 phân công trong khoảng này. Hãy thu hẹp khoảng thời gian.
        </p>
        <div v-if="!loading" class="mt-6 grid grid-cols-1 gap-2 sm:grid-cols-7">
            <section
                v-for="day in days"
                :key="day.toISOString()"
                class="min-h-24 rounded-lg border border-border bg-card p-3"
            >
                <h2 class="text-xs font-semibold">
                    {{
                        new Intl.DateTimeFormat('vi-VN', {
                            timeZone: 'UTC',
                            weekday: 'short',
                            day: '2-digit',
                            month: '2-digit',
                        }).format(day)
                    }}
                </h2>
                <div
                    v-for="entry in dayEntries(day)"
                    :key="entry.key"
                    class="mt-2 rounded bg-muted p-2 text-xs"
                >
                    <Link
                        v-if="canOpenEvent"
                        :href="eventPage.url(entry.eventId)"
                        class="text-primary"
                        >{{ entry.name }}</Link
                    ><span v-else>{{ entry.name }}</span>
                    <p>
                        {{ formatTime(entry.starts) }} –
                        {{ formatTime(entry.ends) }}
                    </p>
                </div>
            </section>
        </div>
        <div
            v-if="loading"
            class="mt-6 h-24 animate-pulse rounded-xl bg-muted"
        />
        <p
            v-else-if="!data.length"
            class="mt-6 rounded-xl border border-border bg-card p-12 text-center text-muted-foreground"
        >
            Không có lịch dự kiến trong khoảng này.
        </p>
        <div v-else class="mt-6 space-y-3">
            <article
                v-for="item in data"
                :key="item.id"
                class="space-y-2 rounded-xl border border-border bg-card p-5"
            >
                <h2 class="font-semibold">{{ item.event?.name }}</h2>
                <Link
                    v-if="canAttend"
                    :href="
                        attendance.url({ query: { event_id: item.event_id } })
                    "
                    class="text-sm text-primary"
                    >Chấm công cho sự kiện</Link
                >
                <p v-if="item.event?.managers?.length" class="text-sm">
                    Phụ trách:
                    {{
                        item.event.managers
                            .map((manager) => manager.name)
                            .join(', ')
                    }}
                </p>
                <p
                    v-if="
                        item.has_event_assignment && item.event_location?.venue
                    "
                    class="text-sm"
                >
                    Địa điểm: {{ item.event_location.venue.name }}
                </p>
                <p
                    v-if="
                        item.has_event_assignment &&
                        item.starts_at &&
                        item.ends_at
                    "
                    class="text-sm"
                >
                    Sự kiện: {{ formatTime(item.starts_at) }} –
                    {{ formatTime(item.ends_at) }} · {{ item.role_name || '—' }}
                </p>
                <p
                    v-for="child in item.schedules"
                    :key="child.id"
                    class="text-sm"
                >
                    {{ child.schedule?.name }} ·
                    {{ formatTime(child.starts_at) }} –
                    {{ formatTime(child.ends_at) }} ·
                    {{ child.role_name || '—' }}
                    <template v-if="child.schedule?.event_location?.venue">
                        ·
                        {{ child.schedule.event_location.venue.name }}</template
                    >
                </p>
            </article>
        </div>
        <section
            v-if="!loading && tasks.length"
            class="mt-6 space-y-3 rounded-xl border border-border bg-card p-5"
        >
            <h2 class="font-semibold">Hạn công việc</h2>
            <p v-for="task in tasks" :key="task.id" class="text-sm">
                <Link :href="myTasks.url()" class="text-primary">{{
                    task.name
                }}</Link>
                · {{ formatTime(task.due_at) }} ·
                {{ statusLabels[task.status] || task.status }}
            </p>
        </section>
    </div>
</template>
