<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import CustomerForm from '@/features/customers/CustomerForm.vue';
import type { Customer } from '@/features/customers/types';
import { show } from '@/routes/management/customers';
import { customers } from '@/routes/workspace';
const props = defineProps<{ customerId: number | null }>();
const customer = ref<Customer | null>(null);
const loading = ref(!!props.customerId);
const error = ref('');
async function load() {
    if (!props.customerId) return;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(show.url(props.customerId), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Không thể tải khách hàng.');
        customer.value = (await response.json()) as Customer;
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Không thể tải khách hàng.';
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>
<template>
    <div class="mx-auto w-full max-w-4xl px-5 py-8 sm:px-8">
        <Head
            :title="customerId ? 'Chỉnh sửa khách hàng' : 'Thêm khách hàng'"
        />
        <nav class="text-sm text-muted-foreground">
            <Link :href="customers.url()" class="hover:underline"
                >Khách hàng</Link
            >
            / {{ customerId ? 'Chỉnh sửa' : 'Thêm mới' }}
        </nav>
        <h1 class="my-6 text-3xl font-bold">
            {{ customerId ? 'Chỉnh sửa khách hàng' : 'Thêm khách hàng' }}
        </h1>
        <div v-if="loading" class="h-40 animate-pulse rounded-xl bg-muted" />
        <p v-else-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <CustomerForm v-else :customer="customer" />
    </div>
</template>
