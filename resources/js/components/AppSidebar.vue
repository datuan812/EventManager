<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    Building2,
    Handshake,
    UserRound,
    LayoutGrid,
    ShieldCheck,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import {
    users,
    access,
    departments,
    positions,
    customers,
    employees,
} from '@/routes/workspace';
import type { NavItem } from '@/types';

const dashboardUrl = computed(() => dashboard().url);

const page = usePage();
const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Tổng quan',
            href: dashboardUrl.value,
            icon: LayoutGrid,
        },
    ];
    if (
        page.props.auth.permissions?.['users.view']?.some((scope) =>
            ['SELF', 'ALL'].includes(scope),
        )
    ) {
        items.push({ title: 'Tài khoản', href: users(), icon: UsersRound });
    }
    if (page.props.auth.permissions?.['departments.view']?.includes('ALL')) {
        items.push({
            title: 'Phòng ban',
            href: departments(),
            icon: Building2,
        });
    }
    if (
        page.props.auth.permissions?.['employees.view']?.some((scope) =>
            ['ALL', 'SELF', 'MANAGED'].includes(scope),
        )
    ) {
        items.push({ title: 'Nhân viên', href: employees(), icon: UserRound });
    }
    if (page.props.auth.permissions?.['positions.view']?.includes('ALL')) {
        items.push({
            title: 'Chức vụ',
            href: positions(),
            icon: BriefcaseBusiness,
        });
    }
    if (page.props.auth.permissions?.['customers.view']?.includes('ALL')) {
        items.push({ title: 'Khách hàng', href: customers(), icon: Handshake });
    }
    if (page.props.auth.permissions?.['roles.view']?.includes('ALL')) {
        items.push({
            title: 'Vai trò & quyền',
            href: access(),
            icon: ShieldCheck,
        });
    }
    return items;
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="sidebar"
        class="top-[60px] h-[calc(100svh-60px)]"
    >
        <SidebarContent class="pt-5">
            <NavMain
                :items="
                    mainNavItems.filter((item) =>
                        ['Tổng quan', 'Tài khoản', 'Vai trò & quyền'].includes(
                            item.title,
                        ),
                    )
                "
            />
            <NavMain
                v-if="
                    mainNavItems.some((item) =>
                        ['Nhân viên', 'Phòng ban', 'Chức vụ'].includes(
                            item.title,
                        ),
                    )
                "
                label="Quản lý nhân sự"
                :items="
                    mainNavItems.filter((item) =>
                        ['Nhân viên', 'Phòng ban', 'Chức vụ'].includes(
                            item.title,
                        ),
                    )
                "
            />
            <NavMain
                v-if="mainNavItems.some((item) => item.title === 'Khách hàng')"
                label="Quản lý sự kiện"
                :items="
                    mainNavItems.filter((item) => item.title === 'Khách hàng')
                "
            />
        </SidebarContent>
        <SidebarFooter
            ><SidebarTrigger class="hidden md:inline-flex"
        /></SidebarFooter>
    </Sidebar>
    <slot />
</template>
