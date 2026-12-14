<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';

const props = defineProps<{ status: number }>();
const content = computed(() => {
    if (props.status === 403)
        return {
            title: 'Bạn không có quyền truy cập',
            description:
                'Tài khoản của bạn chưa được cấp quyền xem nội dung này.',
        };
    if (props.status === 404)
        return {
            title: 'Không tìm thấy trang',
            description:
                'Trang bạn tìm kiếm không tồn tại hoặc đã được di chuyển.',
        };
    return {
        title: 'Có lỗi xảy ra',
        description: 'Hệ thống chưa thể xử lý yêu cầu. Vui lòng thử lại sau.',
    };
});
</script>

<template>
    <div class="max-w-lg text-center">
        <Head :title="String(status)" />
        <p class="text-7xl font-bold tracking-tight text-primary">
            {{ status }}
        </p>
        <h1 class="mt-5 text-2xl font-bold tracking-tight">
            {{ content.title }}
        </h1>
        <p class="mt-3 text-sm leading-6 text-muted-foreground">
            {{ content.description }}
        </p>
        <Link
            :href="home()"
            class="mt-8 inline-flex rounded-full bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground hover:opacity-90"
            >Về trang chủ</Link
        >
    </div>
</template>
