<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <AppLogoIcon
            class="size-5 fill-current text-sidebar-primary-foreground"
        />
    </div>
    <div class="ml-1 hidden flex-1 text-left text-sm sm:grid">
        <span
            class="truncate text-[15px] font-bold tracking-tight text-foreground"
            >EventManager</span
        >
        <span
            class="text-[10px] font-medium tracking-wide text-muted-foreground"
            >KHÔNG GIAN LÀM VIỆC</span
        >
    </div>
    </div>
</template>
