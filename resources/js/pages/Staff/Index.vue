<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Eye, ShieldCheck, Users } from 'lucide-vue-next';

interface StaffUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
    is_self: boolean;
    can_impersonate: boolean;
}

interface Props {
    users: StaffUser[];
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
];

const roleLabel: Record<string, string> = {
    super_admin: 'Super admin',
    admin: 'Admin',
    manager: 'Manager',
    agent: 'Agent',
    finance: 'Finance',
    fleet_ops: 'Fleet ops',
};

function impersonate(id: number) {
    router.post(route('staff.impersonate', id));
}
</script>

<template>
    <Head title="Staff" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:gap-8 sm:p-6 lg:p-8">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Team
                    </p>
                    <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                        Staff
                    </h1>
                    <p class="mt-2 text-sm tabular-nums text-muted-foreground">
                        {{ users.length }} user{{ users.length === 1 ? '' : 's' }}
                    </p>
                </div>
            </header>

            <div class="-mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">
                            <th class="py-3 pl-4 pr-4 sm:pl-6 lg:pl-8">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Roles</th>
                            <th class="px-4 py-3 pr-4 text-right sm:pr-6 lg:pr-8">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="u in users"
                            :key="u.id"
                            class="border-t border-border/40 transition-colors hover:bg-muted/30"
                        >
                            <td class="py-4 pl-4 pr-4 sm:pl-6 lg:pl-8">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-muted/60 text-xs font-semibold tracking-tight text-foreground">
                                        {{
                                            u.name
                                                .split(/\s+/)
                                                .filter(Boolean)
                                                .slice(0, 2)
                                                .map((p) => p[0])
                                                .join('')
                                                .toUpperCase()
                                        }}
                                    </span>
                                    <span class="font-medium text-foreground">{{ u.name }}</span>
                                    <span v-if="u.is_self" class="rounded-full bg-muted/60 px-2 py-0.5 text-[10px] uppercase tracking-wider text-muted-foreground">
                                        You
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-muted-foreground">
                                {{ u.email }}
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="r in u.roles"
                                        :key="r"
                                        class="inline-flex items-center gap-1 rounded-full bg-muted/60 px-2 py-0.5 text-[11px] font-medium text-foreground"
                                    >
                                        <ShieldCheck v-if="r === 'super_admin'" class="size-3 text-brand" />
                                        {{ roleLabel[r] ?? r }}
                                    </span>
                                    <span v-if="!u.roles.length" class="text-xs text-muted-foreground">
                                        (no role)
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-4 pr-4 text-right sm:pr-6 lg:pr-8">
                                <button
                                    v-if="u.can_impersonate"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-3.5 py-1.5 text-xs font-medium text-background transition-opacity hover:opacity-90"
                                    @click="impersonate(u.id)"
                                >
                                    <Eye class="size-3.5" />
                                    Sign in as
                                </button>
                                <span v-else-if="!u.is_self" class="text-[11px] text-muted-foreground">
                                    —
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="!users.length"
                class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center"
            >
                <div class="inline-flex size-12 items-center justify-center rounded-full bg-background/80 text-muted-foreground">
                    <Users class="size-5" />
                </div>
                <p class="text-base font-medium text-foreground">No staff yet</p>
                <p class="max-w-md text-sm text-muted-foreground">
                    Invited users will show up here once they accept.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
