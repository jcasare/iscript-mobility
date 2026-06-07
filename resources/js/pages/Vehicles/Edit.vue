<script setup lang="ts">
import VehicleForm from '@/components/vehicles/VehicleForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import type { Vehicle } from '@/types/vehicle';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

interface Options {
    statuses: Option[];
    conditions: Option[];
    body_types: Option[];
    fuel_types: Option[];
    transmissions: Option[];
}

const props = defineProps<{ vehicle: Vehicle; options: Options }>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Inventory', href: '/vehicles' },
    { title: props.vehicle.display_name, href: `/vehicles/${props.vehicle.id}` },
    { title: 'Edit', href: '#' },
];

const form = useForm({
    make: props.vehicle.make,
    model: props.vehicle.model,
    year_made: props.vehicle.year_made,
    trim: props.vehicle.trim ?? '',
    vin: props.vehicle.vin ?? '',
    registration_number: props.vehicle.registration_number ?? '',
    color: props.vehicle.color ?? '',
    mileage_km: props.vehicle.mileage_km,
    condition: props.vehicle.condition,
    body_type: props.vehicle.body_type ?? '',
    fuel_type: props.vehicle.fuel_type ?? '',
    transmission: props.vehicle.transmission ?? '',
    seats: props.vehicle.seats ?? 5,
    price_minor: props.vehicle.price_minor ?? 0,
    work_and_pay_price_minor: props.vehicle.work_and_pay_price_minor ?? 0,
    currency_code: props.vehicle.currency_code,
    status: props.vehicle.status,
    description: props.vehicle.description ?? '',
    features: props.vehicle.features ?? ([] as string[]),
});

function submit() {
    form.post(route('vehicles.update', props.vehicle.ulid));
}
</script>

<template>
    <Head :title="`Edit ${vehicle.display_name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header>
                <Link
                    :href="route('vehicles.show', vehicle.ulid)"
                    class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft class="size-3.5" />
                    Back to vehicle
                </Link>
                <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Edit {{ vehicle.display_name }}</h1>
            </header>

            <form class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8" @submit.prevent="submit">
                <VehicleForm :form="form" :options="options" :vehicle="vehicle" />
                <div class="mt-8 flex items-center justify-end gap-2 border-t border-border/40 pt-6">
                    <Link
                        :href="route('vehicles.show', vehicle.ulid)"
                        class="rounded-full px-4 py-2 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >Cancel</Link
                    >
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
