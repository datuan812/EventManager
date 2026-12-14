<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Cài đặt giao diện',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Cài đặt giao diện" />

    <h1 class="sr-only">Cài đặt giao diện</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Cài đặt giao diện"
            description="Tùy chỉnh giao diện hiển thị cho tài khoản của bạn"
        />
        <AppearanceTabs />
    </div>
</template>
