<script setup lang="ts">
import UserAvatar from '@/components/UserAvatar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, Eye, Mail, Pencil, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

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

const props = defineProps<{ user: StaffUser; roleOptions: Option[] }>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
    { title: props.user.name, href: '#' },
];

const page = usePage();
const flash = computed(() => (page.props.flash as { success?: string | null } | undefined)?.success ?? null);

function roleLabel(value: string): string {
    return props.roleOptions.find((o) => o.value === value)?.label ?? value;
}

function impersonate() {
    router.post(route('staff.impersonate', props.user.ulid));
}

function resendInvite() {
    router.post(route('staff.resend-invite', props.user.ulid), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="user.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <Link :href="route('staff.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                <ChevronLeft class="size-3.5" />
                Staff
            </Link>

            <p v-if="flash" class="rounded-2xl bg-success/15 px-4 py-3 text-sm text-success">{{ flash }}</p>

            <header class="flex flex-wrap items-start justify-between gap-5 rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8">
                <div class="flex items-center gap-4">
                    <UserAvatar :name="user.name" :initials="user.initials" :avatar-url="user.avatar_url" size="xl" />
                    <div>
                        <h1 class="text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">{{ user.name }}</h1>
                        <p class="mt-1 text-sm text-muted-foreground">{{ user.email }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span
                                :class="
                                    cn(
                                        'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium',
                                        user.is_active
                                            ? 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300'
                                            : 'bg-muted text-muted-foreground ring-1 ring-border/60',
                                    )
                                "
                            >
                                {{ user.is_active ? 'Active' : 'Disabled' }}
                            </span>
                            <span
                                v-if="user.is_self"
                                class="rounded-full bg-muted px-2.5 py-1 text-[11px] uppercase tracking-wider text-muted-foreground"
                            >
                                You
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="user.can_impersonate"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-3.5 py-2 text-xs font-medium text-background transition-opacity hover:opacity-90"
                        @click="impersonate"
                    >
                        <Eye class="size-3.5" />
                        Sign in as
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                        @click="resendInvite"
                    >
                        <Mail class="size-3.5" />
                        Re-send invite
                    </button>
                    <Link
                        :href="route('staff.edit', user.ulid)"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                    >
                        <Pencil class="size-3.5" />
                        Edit
                    </Link>
                </div>
            </header>

            <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Roles</p>
                <ul class="mt-3 flex flex-wrap gap-2">
                    <li
                        v-for="r in user.roles"
                        :key="r"
                        class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-xs font-medium text-foreground"
                    >
                        <ShieldCheck v-if="r === 'super_admin'" class="size-3.5 text-brand" />
                        {{ roleLabel(r) }}
                    </li>
                    <li v-if="!user.roles.length" class="text-xs text-muted-foreground">— no roles assigned —</li>
                </ul>
            </article>
        </div>
    </AppLayout>
</template>
