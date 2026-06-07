<script setup lang="ts">
import StaffForm from '@/components/staff/StaffForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

defineProps<{ roleOptions: Option[] }>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
    { title: 'New', href: '#' },
];

const form = useForm({
    name: '',
    email: '',
    role: '',
    send_invite: true,
});

function submit() {
    form.post(route('staff.store'));
}
</script>

<template>
    <Head title="Add staff" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header>
                <Link :href="route('staff.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                    <ChevronLeft class="size-3.5" />
                    Staff
                </Link>
                <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Add a team member</h1>
                <p class="mt-2 text-sm text-muted-foreground">Pick their roles. They'll receive an invitation to set their own password.</p>
            </header>

            <form class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8" @submit.prevent="submit">
                <StaffForm :form="form" :role-options="roleOptions" mode="create" />

                <div class="mt-8 flex items-center justify-end gap-2 border-t border-border/40 pt-6">
                    <Link
                        :href="route('staff.index')"
                        class="rounded-full px-4 py-2 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Adding…' : 'Add staff' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
