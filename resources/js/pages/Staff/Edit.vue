<script setup lang="ts">
import StaffForm from '@/components/staff/StaffForm.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Mail, Trash2 } from 'lucide-vue-next';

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
}

const props = defineProps<{ user: StaffUser; roleOptions: Option[] }>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
    { title: props.user.name, href: `/staff/${props.user.ulid}` },
    { title: 'Edit', href: '#' },
];

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.roles[0] ?? '',
    is_active: props.user.is_active,
});

function submit() {
    form.post(route('staff.update', props.user.ulid));
}

function resendInvite() {
    router.post(route('staff.resend-invite', props.user.ulid), {}, { preserveScroll: true });
}

function destroyUser() {
    if (!confirm(`Remove ${props.user.name}? They'll lose access immediately.`)) return;
    router.delete(route('staff.destroy', props.user.ulid));
}
</script>

<template>
    <Head :title="`Edit ${user.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header class="flex items-end justify-between gap-4">
                <div>
                    <Link :href="route('staff.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                        <ChevronLeft class="size-3.5" />
                        Staff
                    </Link>
                    <div class="mt-2 flex items-center gap-3">
                        <UserAvatar :name="user.name" :initials="user.initials" :avatar-url="user.avatar_url" size="lg" />
                        <div>
                            <h1 class="text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">{{ user.name }}</h1>
                            <p class="text-sm text-muted-foreground">{{ user.email }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <form class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8" @submit.prevent="submit">
                <StaffForm :form="form" :role-options="roleOptions" mode="edit" />

                <div class="mt-8 flex flex-wrap items-center justify-end gap-2 border-t border-border/40 pt-6">
                    <button
                        v-if="!user.is_self"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-destructive/10 px-3.5 py-2 text-xs font-medium text-destructive transition-colors hover:bg-destructive/15"
                        @click="destroyUser"
                    >
                        <Trash2 class="size-3.5" />
                        Remove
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
                        :href="route('staff.show', user.ulid)"
                        class="rounded-full px-4 py-2 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
