<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="grid min-h-svh bg-card lg:grid-cols-2">
        <div class="flex flex-col px-6 py-8 sm:px-12 lg:px-16">
            <Link
                :href="home()"
                class="flex w-fit items-center gap-3 text-foreground"
            >
                <span
                    class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-6" />
                </span>
                <span class="text-lg font-bold tracking-tight"
                    >EventManager</span
                >
            </Link>
            <div
                class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-14"
            >
                <div class="space-y-3">
                    <p
                        class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                    >
                        Không gian làm việc
                    </p>
                    <h1 class="text-3xl font-bold tracking-tight">
                        {{ title }}
                    </h1>
                    <p class="text-sm leading-6 text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <div class="mt-9">
                    <slot />
                </div>
            </div>
            <p class="text-xs text-muted-foreground">
                EventManager · Đồng hành cùng mỗi sự kiện
            </p>
        </div>
        <div
            class="relative hidden overflow-hidden bg-[var(--banner)] p-16 lg:flex lg:flex-col lg:justify-between"
        >
            <div
                class="absolute -top-24 -right-24 size-96 rounded-full bg-primary/10 blur-3xl"
            />
            <div class="relative mt-auto max-w-lg">
                <span
                    class="inline-flex rounded-full border border-primary/15 bg-card px-4 py-2 text-xs font-semibold text-primary"
                    >CÙNG NHAU TẠO NÊN SỰ KIỆN</span
                >
                <h2
                    class="mt-7 text-4xl leading-tight font-bold tracking-tight text-foreground xl:text-5xl"
                >
                    Mọi kế hoạch.<br /><span class="text-primary"
                        >Một nơi kết nối.</span
                    >
                </h2>
                <p
                    class="mt-5 max-w-md text-base leading-7 text-muted-foreground"
                >
                    Tập trung thông tin, kết nối đội ngũ và sẵn sàng cho từng
                    khoảnh khắc quan trọng.
                </p>
            </div>
            <div
                class="relative mt-12 rounded-3xl border border-border bg-card p-7 shadow-[var(--shadow-surface)]"
            >
                <div class="flex items-center gap-3">
                    <span
                        class="grid size-11 place-items-center rounded-2xl bg-primary/10 text-primary"
                        ><AppLogoIcon class="size-6"
                    /></span>
                    <div>
                        <p class="text-sm font-semibold">
                            Tất cả trong tầm tay
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Một không gian chung cho đội ngũ sự kiện
                        </p>
                    </div>
                </div>
                <div class="mt-6 grid grid-cols-3 gap-3" aria-hidden="true">
                    <div class="h-2 rounded-full bg-primary/25" />
                    <div class="h-2 rounded-full bg-primary/15" />
                    <div class="h-2 rounded-full bg-primary/10" />
                </div>
            </div>
        </div>
    </div>
</template>
