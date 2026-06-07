<script setup lang="ts">
import UserAvatar from '@/components/UserAvatar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, ShieldCheck, Users } from 'lucide-vue-next';

interface StaffUser {
    id: number;
    ulid: string;
    name: string;
    email: string;
    roles: string[];
    is_active: boolean;
    avatar_url: string | null;
    initials: string;
    is_self: boolean;
    can_impersonate: boolean;
}

interface Props {
    users: StaffUser[];
    roleOptions: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
];

function roleLabel(value: string): string {
    return props.roleOptions.find((o) => o.value === value)?.label ?? value;
}

function impersonate(ulid: string) {
    router.post(route('staff.impersonate', ulid));
}
</script>

<template>
    <Head title="Staff" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:gap-8 sm:p-6 lg:p-8">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">Team</p>
                    <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Staff</h1>
                    <p class="mt-2 text-sm tabular-nums text-muted-foreground">{{ users.length }} member{{ users.length === 1 ? '' : 's' }}</p>
                </div>
                <Link
                    :href="route('staff.create')"
                    class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2.5 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                >
                    <Plus class="size-3.5" />
                    Add staff
                </Link>
            </header>

            <div class="rounded-3xl bg-card ring-1 ring-border/60">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] font-medium uppercase tracking-[0.12em] text-muted-foreground">
                                <th class="px-5 py-3.5">Name</th>
                                <th class="px-3">Email</th>
                                <th class="px-3">Roles</th>
                                <th class="px-3">Status</th>
                                <th class="px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr v-for="u in users" :key="u.id" class="transition-colors hover:bg-muted/40">
                                <td class="px-5 py-3.5">
                                    <Link :href="route('staff.show', u.ulid)" class="flex items-center gap-3">
                                        <UserAvatar :name="u.name" :initials="u.initials" :avatar-url="u.avatar_url" size="md" />
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium text-foreground">{{ u.name }}</span>
                                            <span v-if="u.is_self" class="text-[10px] uppercase tracking-wider text-muted-foreground">You</span>
                                        </span>
                                    </Link>
                                </td>
                                <td class="px-3 text-muted-foreground">{{ u.email }}</td>
                                <td class="px-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="r in u.roles"
                                            :key="r"
                                            class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium text-foreground"
                                        >
                                            <ShieldCheck v-if="r === 'super_admin'" class="size-3 text-brand" />
                                            {{ roleLabel(r) }}
                                        </span>
                                        <span v-if="!u.roles.length" class="text-xs text-muted-foreground">— none —</span>
                                    </div>
                                </td>
                                <td class="px-3">
                                    <span
                                        :class="
                                            cn(
                                                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium',
                                                u.is_active
                                                    ? 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300'
                                                    : 'bg-muted text-muted-foreground ring-1 ring-border/60',
                                            )
                                        "
                                    >
                                        {{ u.is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            v-if="u.can_impersonate"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2.5 py-1.5 text-[11px] font-medium text-foreground transition-colors hover:bg-foreground/10"
                                            @click="impersonate(u.ulid)"
                                        >
                                            <Eye class="size-3" />
                                            Sign in
                                        </button>
                                        <Link
                                            :href="route('staff.edit', u.ulid)"
                                            class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2.5 py-1.5 text-[11px] font-medium text-foreground transition-colors hover:bg-foreground/10"
                                        >
                                            <Pencil class="size-3" />
                                            Edit
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="!users.length" class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center">
                <div class="inline-flex size-12 items-center justify-center rounded-full bg-background/80 text-muted-foreground">
                    <Users class="size-5" />
                </div>
                <p class="text-base font-medium text-foreground">No staff yet</p>
                <Link
                    :href="route('staff.create')"
                    class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                >
                    <Plus class="size-3.5" />
                    Add the first one
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
