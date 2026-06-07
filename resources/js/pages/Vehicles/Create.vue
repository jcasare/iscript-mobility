<script setup lang="ts">
import VehicleForm from '@/components/vehicles/VehicleForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

interface Options {
    statuses: Option[];
    conditions: Option[];
    body_types: Option[];
    fuel_types: Option[];
    transmissions: Option[];
}

defineProps<{ options: Options }>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Inventory', href: '/vehicles' },
    { title: 'New', href: '/vehicles/create' },
];

const form = useForm({
    make: '',
    model: '',
    year_made: new Date().getFullYear(),
    trim: '',
    vin: '',
    registration_number: '',
    color: '',
    mileage_km: 0,
    condition: 'new',
    body_type: '',
    fuel_type: '',
    transmission: '',
    seats: 5,
    price_minor: 0,
    work_and_pay_price_minor: 0,
    currency_code: 'GHS',
    status: 'draft',
    description: '',
    features: [] as string[],
});

function submit() {
    form.post(route('vehicles.store'));
}
</script>

<template>
    <Head title="Add vehicle" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header>
                <Link :href="route('vehicles.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                    <ChevronLeft class="size-3.5" />
                    Inventory
                </Link>
                <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Add a vehicle</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Once saved, you can duplicate this entry to register multiple units of the same model.
                </p>
            </header>

            <form class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8" @submit.prevent="submit">
                <VehicleForm :form="form" :options="options" />
                <div class="mt-8 flex items-center justify-end gap-2 border-t border-border/40 pt-6">
                    <Link
                        :href="route('vehicles.index')"
                        class="rounded-full px-4 py-2 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >Cancel</Link
                    >
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : 'Save vehicle' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
