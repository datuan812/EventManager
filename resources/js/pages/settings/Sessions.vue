<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MonitorSmartphone } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import { destroy, index } from '@/routes/sessions';

type Session = {
    reference: string;
    ip_address: string | null;
    user_agent: string | null;
    last_activity: number;
    current: boolean;
};
const sessions = ref<Session[]>([]);
const loading = ref(true);
const error = ref('');
const working = ref<string | null>(null);
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(index.url(), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        sessions.value = (await response.json()) as Session[];
    } catch {
        error.value = 'Không thể tải phiên đăng nhập. Vui lòng thử lại.';
    } finally {
        loading.value = false;
    }
}
async function revoke(session: Session) {
    if (!window.confirm('Đăng xuất phiên này khỏi tài khoản của bạn?')) return;
    working.value = session.reference;
    error.value = '';
    try {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith('XSRF-TOKEN='));
        if (!cookie) throw new Error();
        const token = decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
        const response = await fetch(destroy.url(session.reference), {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token },
        });
        if (!response.ok) throw new Error();
        await load();
    } catch {
        error.value = 'Không thể thu hồi phiên. Vui lòng thử lại.';
    } finally {
        working.value = null;
    }
}
onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <Head title="Phiên đăng nhập" />
        <div>
            <h1 class="text-xl font-semibold">Phiên đăng nhập</h1>
            <p class="mt-2 text-sm text-muted-foreground">
                Kiểm tra các thiết bị đang đăng nhập vào tài khoản của bạn.
            </p>
        </div>
        <div
            v-if="error"
            role="alert"
            class="rounded-xl bg-destructive/10 p-4 text-sm text-destructive"
        >
            {{ error }}
            <button class="ml-2 font-semibold underline" @click="load">
                Thử lại
            </button>
        </div>
        <div v-if="loading" class="space-y-3">
            <div
                v-for="item in 3"
                :key="item"
                class="h-20 animate-pulse rounded-xl bg-muted"
            />
        </div>
        <div
            v-else-if="!sessions.length"
            class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground"
        >
            Không có phiên đăng nhập nào.
        </div>
        <div
            v-else
            class="divide-y divide-border rounded-2xl border border-border bg-card"
        >
            <div
                v-for="session in sessions"
                :key="session.reference"
                class="flex flex-wrap items-start gap-4 p-5"
            >
                <span
                    class="grid size-10 place-items-center rounded-xl bg-primary/10 text-primary"
                    ><MonitorSmartphone class="size-5"
                /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">
                        {{
                            session.current
                                ? 'Thiết bị hiện tại'
                                : 'Thiết bị khác'
                        }}
                    </p>
                    <p
                        class="mt-1 text-xs leading-5 break-words text-muted-foreground"
                    >
                        {{ session.user_agent || 'Thiết bị không xác định' }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ session.ip_address || 'Không rõ IP' }} ·
                        {{
                            new Date(
                                session.last_activity * 1000,
                            ).toLocaleString('vi-VN')
                        }}
                    </p>
                </div>
                <button
                    v-if="!session.current"
                    class="text-sm font-semibold text-primary hover:underline disabled:opacity-50"
                    :disabled="working !== null"
                    @click="revoke(session)"
                >
                    {{
                        working === session.reference
                            ? 'Đang thu hồi…'
                            : 'Đăng xuất'
                    }}
                </button>
            </div>
        </div>
    </div>
</template>
