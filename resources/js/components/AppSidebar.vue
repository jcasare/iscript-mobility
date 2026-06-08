<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { can } from '@/lib/permissions';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bug, Car, FileText, Inbox, LayoutGrid, ShieldCheck, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);

const workspaceNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    if (can(user.value, 'dashboard.view')) items.push({ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid });
    if (can(user.value, 'leads.view')) items.push({ title: 'Leads', href: '/leads', icon: Inbox });
    if (can(user.value, 'contracts.view')) items.push({ title: 'Contracts', href: '/contracts', icon: FileText });
    if (can(user.value, 'vehicles.view')) items.push({ title: 'Inventory', href: '/vehicles', icon: Car });
    return items;
});

const teamNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    if (can(user.value, 'staff.view')) items.push({ title: 'Staff', href: '/staff', icon: Users });
    if (can(user.value, 'roles.manage')) items.push({ title: 'Roles', href: '/staff/roles', icon: ShieldCheck });
    if (can(user.value, 'bug_reports.view')) items.push({ title: 'Bug reports', href: '/bug-reports', icon: Bug });
    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain v-if="workspaceNavItems.length" :items="workspaceNavItems" label="Workspace" />
            <NavMain v-if="teamNavItems.length" :items="teamNavItems" label="Team" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
