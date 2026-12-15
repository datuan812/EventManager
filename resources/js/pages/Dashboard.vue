<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    CircleHelp,
    Settings2,
    ShieldCheck,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';

const page = usePage();
const payroll = page.props.payroll as any;
defineOptions({
    layout: { breadcrumbs: [{ title: 'Tổng quan', href: dashboard() }] },
});
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10 lg:py-10">
        <Head title="Tổng quan" />

        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p
                    class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                >
                    Không gian làm việc
                </p>
                <h1
                    class="mt-3 text-3xl font-bold tracking-tight text-foreground"
                >
                    Xin chào, {{ page.props.auth.user.name }}
                </h1>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">
                    Mọi thứ bạn cần để bắt đầu một ngày làm việc hiệu quả.
                </p>
            </div>
            <Link
                :href="profile()"
                class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground shadow-[var(--shadow-surface)] hover:border-primary/30 hover:text-primary"
            >
                <Settings2 class="size-4" /> Cài đặt tài khoản
            </Link>
        </div>

        <section
            class="relative mt-8 overflow-hidden rounded-3xl border border-border bg-[var(--banner)] p-7 sm:p-10"
        >
            <div
                class="pointer-events-none absolute -top-24 -right-12 size-64 rounded-full bg-primary/10 blur-3xl"
            />
            <div class="relative max-w-2xl">
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-card px-3 py-1.5 text-xs font-semibold text-primary"
                    ><span class="size-1.5 rounded-full bg-primary" />
                    EVENTMANAGER</span
                >
                <h2 class="mt-5 text-2xl font-bold tracking-tight sm:text-3xl">
                    Cùng tạo nên những<br /><span
                        class="text-[var(--banner-heading)]"
                        >trải nghiệm đáng nhớ.</span
                    >
                </h2>
                <p
                    class="mt-4 max-w-lg text-sm leading-7 text-muted-foreground"
                >
                    Không gian chung giúp đội ngũ kết nối thông tin và chuẩn bị
                    cho mỗi sự kiện một cách chủ động.
                </p>
            </div>
            <CalendarDays
                class="absolute right-12 bottom-0 hidden size-40 translate-y-5 rotate-[-10deg] text-primary/10 md:block"
                stroke-width="1"
            />
        </section>

        <section class="mt-10">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold tracking-tight">
                        Bắt đầu từ đây
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Những thiết lập hữu ích cho tài khoản của bạn.
                    </p>
                </div>
            </div>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <Link
                    :href="profile()"
                    class="group rounded-2xl border border-border bg-card p-6 shadow-[var(--shadow-surface)] transition hover:border-primary/25 hover:shadow-lg"
                >
                    <span
                        class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary"
                        ><Settings2 class="size-5"
                    /></span>
                    <div class="mt-5 flex items-center justify-between gap-4">
                        <h3 class="font-semibold">Thông tin cá nhân</h3>
                        <ArrowRight
                            class="size-4 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-primary"
                        />
                    </div>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        Xem và cập nhật thông tin tài khoản của bạn.
                    </p>
                </Link>
                <Link
                    :href="security()"
                    class="group rounded-2xl border border-border bg-card p-6 shadow-[var(--shadow-surface)] transition hover:border-primary/25 hover:shadow-lg"
                >
                    <span
                        class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary"
                        ><ShieldCheck class="size-5"
                    /></span>
                    <div class="mt-5 flex items-center justify-between gap-4">
                        <h3 class="font-semibold">Bảo mật tài khoản</h3>
                        <ArrowRight
                            class="size-4 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-primary"
                        />
                    </div>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        Quản lý mật khẩu và phương thức bảo mật.
                    </p>
                </Link>
            </div>
        </section>
        <section v-if="payroll" class="mt-8 rounded-2xl border border-border bg-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-bold">Chấm công & tiền công</h2><p class="mt-1 text-sm text-muted-foreground">Dữ liệu thực tế theo quyền của tài khoản.</p></div><div class="flex gap-3 text-sm"><Link v-if="payroll.summary" href="/workspace/my-timesheet" class="text-primary hover:underline">Bảng công</Link><Link v-if="payroll.summary" href="/workspace/my-earnings" class="text-primary hover:underline">Thu nhập</Link><Link v-if="payroll.pending_attendance !== undefined" href="/workspace/timesheets" class="text-primary hover:underline">Quản lý bảng công</Link></div></div>
            <div v-if="payroll.summary" class="mt-4 grid gap-3 sm:grid-cols-3"><div class="rounded-lg border border-border p-3"><p class="text-xs text-muted-foreground">Giờ đã ghi nhận</p><strong>{{ Math.floor(payroll.summary.recorded_seconds / 3600) }} giờ</strong></div><div class="rounded-lg border border-border p-3"><p class="text-xs text-muted-foreground">Giờ đã duyệt</p><strong>{{ Math.floor(payroll.summary.approved_seconds / 3600) }} giờ</strong></div><div v-if="payroll.earnings?.earnings" class="rounded-lg border border-border p-3"><p class="text-xs text-muted-foreground">Thu nhập đã xác định</p><strong>{{ payroll.earnings.earnings.total_amount ?? 'Chưa xác định' }}</strong><p class="text-xs text-amber-600">{{ payroll.earnings.status }}</p></div></div>
            <div v-else class="mt-4 grid gap-3 sm:grid-cols-4"><div v-for="(value,label) in { 'Chờ duyệt': payroll.pending_attendance, 'Nhân viên có công': payroll.employees, 'Chưa tính': payroll.uncalculated, 'Cần xử lý lại': payroll.stale }" :key="label" class="rounded-lg border border-border p-3"><p class="text-xs text-muted-foreground">{{ label }}</p><strong>{{ value }}</strong></div></div>
        </section>
        <div
            class="mt-8 flex items-start gap-3 rounded-2xl border border-dashed border-border px-5 py-4 text-sm text-muted-foreground"
        >
            <CircleHelp class="mt-0.5 size-4 shrink-0 text-primary" />
            <p>
                Các chức năng được hiển thị theo quyền truy cập của tài khoản.
            </p>
        </div>
    </div>
</template>
