<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bug, Inbox, LayoutGrid, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();

const workspaceNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Leads',
        href: '/leads',
        icon: Inbox,
    },
];

const adminRoles = ['super_admin', 'admin'];
const isAdmin = computed(() =>
    (page.props.auth?.user?.roles ?? []).some((r) => adminRoles.includes(r)),
);

const teamNavItems = computed<NavItem[]>(() =>
    isAdmin.value
        ? [
              {
                  title: 'Staff',
                  href: '/staff',
                  icon: Users,
              },
              {
                  title: 'Bug reports',
                  href: '/bug-reports',
                  icon: Bug,
              },
          ]
        : [],
);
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
            <NavMain :items="workspaceNavItems" label="Workspace" />
            <NavMain v-if="teamNavItems.length" :items="teamNavItems" label="Team" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
