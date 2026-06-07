<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { formatMoney } from '@/lib/money';
import type { Option } from '@/types/lead';
import type { Vehicle } from '@/types/vehicle';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, BatteryCharging, Fuel, Settings2 } from 'lucide-vue-next';
import { reactive } from 'vue';

interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}

interface Props {
    vehicles: Paginator<Vehicle>;
    filters: { body: string; fuel: string };
    options: { body_types: Option[]; fuel_types: Option[] };
}

const props = defineProps<Props>();

const local = reactive({
    body: props.filters.body ?? '',
    fuel: props.filters.fuel ?? '',
});

function push() {
    router.get(route('inventory.index'), Object.fromEntries(Object.entries(local).filter(([, v]) => v !== '')), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function primaryPhoto(v: Vehicle): string | null {
    const photo = v.photos?.find((p) => p.is_primary) ?? v.photos?.[0];
    return photo ? route('vehicle-photos.view', photo.ulid) : null;
}

function fuelLabel(value: string | null): string {
    if (!value) return '';
    return props.options.fuel_types.find((f) => f.value === value)?.label ?? value;
}
</script>

<template>
    <Head title="Vehicles in stock" />

    <MarketingLayout>
        <section class="border-b border-border/40 bg-background">
            <div class="mx-auto max-w-7xl px-6 pb-10 pt-16 sm:pt-20">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-brand">In stock</p>
                <h1 class="mt-3 text-4xl font-medium tracking-tightest text-foreground sm:text-5xl">Cars we have on the lot.</h1>
                <p class="mt-3 max-w-xl text-base text-muted-foreground">
                    Every vehicle ships with paperwork, registration, and your choice of outright purchase or a Work &amp; Pay plan.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <select v-model="local.body" class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground" @change="push">
                        <option value="">All body types</option>
                        <option v-for="b in options.body_types" :key="b.value" :value="b.value">{{ b.label }}</option>
                    </select>
                    <select v-model="local.fuel" class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground" @change="push">
                        <option value="">All fuel types</option>
                        <option v-for="f in options.fuel_types" :key="f.value" :value="f.value">{{ f.label }}</option>
                    </select>
                    <span class="ml-auto text-xs tabular-nums text-muted-foreground">{{ vehicles.total }} available</span>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-6 py-12">
            <div v-if="vehicles.data.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="v in vehicles.data"
                    :key="v.id"
                    :href="route('inventory.show', v.slug)"
                    class="group block overflow-hidden rounded-3xl bg-card ring-1 ring-border/60 transition-all hover:-translate-y-0.5 hover:ring-border"
                >
                    <div class="aspect-[4/3] overflow-hidden bg-muted">
                        <img
                            v-if="primaryPhoto(v)"
                            :src="primaryPhoto(v) ?? ''"
                            :alt="v.display_name"
                            class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                            loading="lazy"
                        />
                    </div>
                    <div class="p-5">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">{{ v.year_made }} · {{ v.make }}</p>
                        <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">{{ v.model }}</h2>
                        <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-muted-foreground">
                            <span v-if="v.fuel_type" class="inline-flex items-center gap-1">
                                <BatteryCharging v-if="v.fuel_type === 'electric'" class="size-3" />
                                <Fuel v-else class="size-3" />
                                {{ fuelLabel(v.fuel_type) }}
                            </span>
                            <span v-if="v.transmission" class="inline-flex items-center gap-1">
                                <Settings2 class="size-3" />
                                {{ v.transmission.replace('_', ' ') }}
                            </span>
                            <span v-if="v.seats" class="tabular-nums">{{ v.seats }} seats</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between">
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-muted-foreground">From</p>
                                <p class="text-lg font-medium tabular-nums text-foreground">
                                    {{ v.price_minor !== null ? formatMoney(v.price_minor, v.currency_code) : 'On request' }}
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-brand">
                                View
                                <ArrowRight class="size-3.5 transition-transform group-hover:translate-x-0.5" />
                            </span>
                        </div>
                    </div>
                </Link>
            </div>

            <div v-else class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center">
                <p class="text-base font-medium text-foreground">Nothing matching that filter right now.</p>
                <p class="text-sm text-muted-foreground">Try clearing filters or check back soon as we restock.</p>
            </div>
        </section>
    </MarketingLayout>
</template>
