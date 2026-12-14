<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <div class="flex min-h-svh w-full min-w-0 flex-col">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="flex min-h-0 min-w-0 flex-1">
                <AppSidebar />
                <AppContent
                    variant="sidebar"
                    class="m-2 min-w-0 overflow-x-clip rounded-xl border border-border bg-[var(--main-content)] sm:m-3"
                >
                    <slot />
                </AppContent>
            </div>
        </div>
        <Toaster />
    </AppShell>
</template>
