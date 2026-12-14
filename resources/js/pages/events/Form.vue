<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import EventForm from '@/features/events/EventForm.vue';
import { request, type EventRecord } from '@/features/events/api';
import { show } from '@/routes/management/events';
import { events } from '@/routes/workspace';
const props = defineProps<{ eventId: number | null }>();
const item = ref<EventRecord | null>(null);
const loading = ref(!!props.eventId);
const error = ref('');
async function load() {
    if (!props.eventId) return;
    loading.value = true;
    error.value = '';
    try {
        item.value = await request<EventRecord>(show.url(props.eventId));
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Không thể tải sự kiện.';
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-4xl px-5 py-8 sm:px-8">
        <Head :title="eventId ? 'Sửa sự kiện' : 'Tạo sự kiện'" />
        <nav class="text-sm text-muted-foreground">
            <Link :href="events.url()">Sự kiện</Link> /
            {{ eventId ? 'Chỉnh sửa' : 'Tạo mới' }}
        </nav>
        <h1 class="my-6 text-3xl font-bold">
            {{ eventId ? 'Chỉnh sửa sự kiện' : 'Tạo sự kiện' }}
        </h1>
        <div v-if="loading" class="h-40 animate-pulse rounded-xl bg-muted" />
        <p v-else-if="error" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <EventForm v-else :event="item" />
    </div>
</template>
