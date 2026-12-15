<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    Building2,
    Handshake,
    MapPin,
    CalendarDays,
    CalendarRange,
    UserRound,
    LayoutGrid,
    ShieldCheck,
    UsersRound,
    ClipboardList,
    CalendarCheck,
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
    venues,
    events,
    eventCalendar,
    assignments,
    tasks,
    myTasks,
    mySchedule,
    attendance,
    attendanceHistory,
    attendanceAdjustments,
    attendanceAdjustmentsManagement,
    attendanceManagement,
    workTypes,
    payConfiguration,
    payrollCalculations,
    payrollPeriods,
    equipmentCatalog,
    warehouses,
    warehouseLocations,
    equipmentAssets,
    myTimesheet,
    myEarnings,
    timesheets,
    timesheetIssues,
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
    if (page.props.auth.permissions?.['payroll-calculations.view']?.includes('ALL') || page.props.auth.permissions?.['payroll-calculations.calculate']?.includes('ALL')) {
        items.push({ title: 'Tính tiền công', href: payrollCalculations(), icon: BriefcaseBusiness });
    }
    if (page.props.auth.permissions?.['payroll-periods.view']?.includes('ALL')) {
        items.push({ title: 'Kỳ công', href: payrollPeriods(), icon: ClipboardList });
    }
    if (page.props.auth.permissions?.['equipment-categories.view']?.includes('ALL') || page.props.auth.permissions?.['equipment-types.view']?.includes('ALL')) {
        items.push({ title: 'Quản lý thiết bị', href: equipmentCatalog(), icon: BriefcaseBusiness });
    }
    if (page.props.auth.permissions?.['equipment-assets.view']?.includes('ALL')) {
        items.push({ title: 'Tài sản thiết bị', href: equipmentAssets(), icon: BriefcaseBusiness });
    }
    if (page.props.auth.permissions?.['equipment-qr.scan']?.includes('ALL')) {
        items.push({ title: 'Quét QR thiết bị', href: '/workspace/equipment-assets/scan', icon: ClipboardList });
    }
    if (page.props.auth.permissions?.['warehouses.view']?.some((scope) => ['ALL', 'ASSIGNED', 'MANAGED'].includes(scope))) {
        items.push({ title: 'Danh sách kho', href: warehouses(), icon: Building2 });
    }
    if (page.props.auth.permissions?.['warehouse-locations.view']?.some((scope) => ['ALL', 'ASSIGNED', 'MANAGED'].includes(scope))) {
        items.push({ title: 'Vị trí lưu trữ', href: warehouseLocations(), icon: MapPin });
    }
    if (page.props.auth.permissions?.['timesheets.view-own']?.some((scope) => ['SELF', 'ALL'].includes(scope))) {
        items.push({ title: 'Bảng công của tôi', href: myTimesheet(), icon: ClipboardList });
    }
    if (page.props.auth.permissions?.['earnings.view-own']?.some((scope) => ['SELF', 'ALL'].includes(scope))) {
        items.push({ title: 'Thu nhập của tôi', href: myEarnings(), icon: BriefcaseBusiness });
    }
    if (page.props.auth.permissions?.['timesheets.view']?.includes('ALL')) {
        items.push({ title: 'Quản lý bảng công', href: timesheets(), icon: ClipboardList });
        items.push({ title: 'Dữ liệu cần xử lý', href: timesheetIssues(), icon: ClipboardList });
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
    if (page.props.auth.permissions?.['venues.view']?.includes('ALL')) {
        items.push({ title: 'Địa điểm', href: venues(), icon: MapPin });
    }
    if (
        page.props.auth.permissions?.['events.view']?.some((scope) =>
            ['ALL', 'MANAGED', 'ASSIGNED'].includes(scope),
        )
    ) {
        items.push({ title: 'Sự kiện', href: events(), icon: CalendarRange });
        items.push({
            title: 'Lịch sự kiện',
            href: eventCalendar(),
            icon: CalendarDays,
        });
    }
    if (page.props.auth.permissions?.['roles.view']?.includes('ALL')) {
        items.push({
            title: 'Vai trò & quyền',
            href: access(),
            icon: ShieldCheck,
        });
    }
    if (
        page.props.auth.permissions?.['event-assignments.view']?.some((scope) =>
            ['ALL', 'MANAGED', 'ASSIGNED', 'SELF'].includes(scope),
        ) &&
        page.props.auth.permissions?.['employees.view']?.some((scope) =>
            ['ALL', 'SELF', 'MANAGED'].includes(scope),
        )
    ) {
        items.push({
            title: 'Phân công nhân sự',
            href: assignments(),
            icon: UsersRound,
        });
    }
    if (
        page.props.auth.permissions?.['event-tasks.view']?.some((scope) =>
            ['ALL', 'MANAGED', 'ASSIGNED', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Quản lý công việc',
            href: tasks(),
            icon: ClipboardList,
        });
    }
    if (
        page.props.auth.permissions?.['my-tasks.view']?.some((scope) =>
            ['ALL', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Công việc của tôi',
            href: myTasks(),
            icon: ClipboardList,
        });
    }
    if (
        page.props.auth.permissions?.['my-schedule.view']?.some((scope) =>
            ['ALL', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Lịch làm việc của tôi',
            href: mySchedule(),
            icon: CalendarCheck,
        });
    }
    if (
        page.props.auth.permissions?.['attendance.view-own']?.some((scope) =>
            ['ALL', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Chấm công',
            href: attendance(),
            icon: CalendarCheck,
        });
        items.push({
            title: 'Lịch sử chấm công',
            href: attendanceHistory(),
            icon: CalendarCheck,
        });
    }
    if (
        page.props.auth.permissions?.['attendance-adjustments.view-own']?.some(
            (scope) => ['ALL', 'SELF'].includes(scope),
        ) ||
        page.props.auth.permissions?.['attendance-adjustments.create']?.some(
            (scope) => ['ALL', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Yêu cầu điều chỉnh',
            href: attendanceAdjustments(),
            icon: ClipboardList,
        });
    }
    if (
        page.props.auth.permissions?.['attendance.view']?.some((scope) =>
            ['ALL', 'MANAGED', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Quản lý chấm công',
            href: attendanceManagement(),
            icon: CalendarCheck,
        });
    }
    if (page.props.auth.permissions?.['work-types.view']?.includes('ALL')) {
        items.push({
            title: 'Loại công việc',
            href: workTypes(),
            icon: ClipboardList,
        });
    }
    if (
        page.props.auth.permissions?.['attendance-adjustments.view']?.some(
            (scope) => ['ALL', 'MANAGED', 'SELF'].includes(scope),
        )
    ) {
        items.push({
            title: 'Quản lý yêu cầu điều chỉnh',
            href: attendanceAdjustmentsManagement(),
            icon: ClipboardList,
        });
    }
    if (
        page.props.auth.permissions?.['pay-policies.view']?.includes('ALL') ||
        page.props.auth.permissions?.['pay-rates.view']?.includes('ALL')
    ) {
        items.push({
            title: 'Cấu hình tiền công',
            href: payConfiguration(),
            icon: BriefcaseBusiness,
        });
    }
    return items;
});

const sidebarGroups = computed(() => {
    const groups = new Map<string, NavItem[]>();
    const add = (label: string, item: NavItem) => {
        if (!groups.has(label)) groups.set(label, []);
        groups.get(label)?.push(item);
    };

    for (const item of mainNavItems.value) {
        const href = typeof item.href === 'string' ? item.href : String((item.href as any)?.url ?? '');
        let label = 'Hệ thống';
        if (/\/workspace\/(employees|departments|positions)/.test(href)) label = 'Quản lý nhân sự';
        else if (/\/workspace\/(customers|venues|events|event-calendar|assignments|tasks)/.test(href)) label = 'Quản lý sự kiện';
        else if (/\/workspace\/(my-tasks|my-schedule|attendance|attendance-history|attendance-adjustments|attendance-management|work-types)/.test(href)) label = 'Công việc cá nhân';
        else if (/\/workspace\/warehouse/.test(href)) label = 'Quản lý kho';
        else if (/\/workspace\/(payroll|pay-configuration|timesheet|earnings|equipment)/.test(href)) label = 'Tài chính & thiết bị';
        add(label, item);
    }

    return [...groups.entries()].map(([label, items]) => ({ label, items }));
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="sidebar"
        class="top-[60px] h-[calc(100svh-60px)]"
    >
        <SidebarContent class="pt-5 overflow-y-auto">
            <div v-if="false">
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
                v-if="
                    mainNavItems.some((item) =>
                        [
                            'Khách hàng',
                            'Địa điểm',
                            'Sự kiện',
                            'Lịch sự kiện',
                            'Phân công nhân sự',
                            'Quản lý công việc',
                        ].includes(item.title),
                    )
                "
                label="Quản lý sự kiện"
                :items="
                    mainNavItems.filter((item) =>
                        [
                            'Khách hàng',
                            'Địa điểm',
                            'Sự kiện',
                            'Lịch sự kiện',
                            'Phân công nhân sự',
                            'Quản lý công việc',
                        ].includes(item.title),
                    )
                "
            />
            <NavMain
                v-if="
                    mainNavItems.some((item) =>
                        [
                            'Công việc của tôi',
                            'Lịch làm việc của tôi',
                            'Chấm công',
                            'Lịch sử chấm công',
                            'Yêu cầu điều chỉnh',
                            'Quản lý chấm công',
                            'Loại công việc',
                            'Quản lý yêu cầu điều chỉnh',
                        ].includes(item.title),
                    )
                "
                label="Công việc cá nhân"
                :items="
                    mainNavItems.filter((item) =>
                        [
                            'Công việc của tôi',
                            'Lịch làm việc của tôi',
                            'Chấm công',
                            'Lịch sử chấm công',
                            'Yêu cầu điều chỉnh',
                            'Quản lý chấm công',
                            'Loại công việc',
                            'Quản lý yêu cầu điều chỉnh',
                        ].includes(item.title),
                    )
                "
            />
            </div>
            <NavMain v-for="group in sidebarGroups" :key="group.label" :items="group.items" :label="group.label" />
        </SidebarContent>
        <SidebarFooter
            class="flex min-h-12 items-center justify-center border-t border-sidebar-border p-2"
            ><SidebarTrigger class="inline-flex size-9" aria-label="Thu gọn menu"
        /></SidebarFooter>
    </Sidebar>
    <slot />
</template>
