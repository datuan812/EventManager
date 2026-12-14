<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NavUser from '@/components/NavUser.vue';
import AppLogo from '@/components/AppLogo.vue';
import { Link } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
const { resolvedAppearance, updateAppearance } = useAppearance();
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-[60px] shrink-0 items-center justify-between gap-2 border-b border-border bg-[var(--header)] px-4 sm:px-6"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="md:hidden" />
            <Link :href="dashboard()" class="flex items-center gap-2"
                ><AppLogo
            /></Link>
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <span class="hidden h-5 border-l border-border sm:block" />
                <span class="hidden sm:block">
                    <Breadcrumbs :breadcrumbs="breadcrumbs" />
                </span>
            </template>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                class="grid size-9 place-items-center rounded-lg text-muted-foreground hover:bg-accent hover:text-primary"
                :aria-label="
                    resolvedAppearance === 'dark'
                        ? 'Chuyển sang giao diện sáng'
                        : 'Chuyển sang giao diện tối'
                "
                @click="
                    updateAppearance(
                        resolvedAppearance === 'dark' ? 'light' : 'dark',
                    )
                "
            >
                <Sun v-if="resolvedAppearance === 'dark'" class="size-4" /><Moon
                    v-else
                    class="size-4"
                />
            </button>
            <div class="w-32 sm:w-56"><NavUser /></div>
        </div>
    </header>
</template>
