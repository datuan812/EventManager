<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M20 2 36 11v18l-16 9L4 29V11L20 2Zm0 5L9 13.2v13.6L20 33l11-6.2V13.2L20 7Zm-7 8h14v3H13v-3Zm0 7h9v3h-9v-3Z"
        />
    </svg>
</template>
