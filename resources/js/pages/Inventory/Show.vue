<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { formatMoney } from '@/lib/money';
import type { Vehicle } from '@/types/vehicle';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, BatteryCharging, Check, ChevronLeft, Fuel, Settings2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{ vehicle: Vehicle }>();
const activeImage = ref(0);

function photoUrl(id: number): string {
    return route('vehicle-photos.view', id);
}
</script>

<template>
    <Head :title="vehicle.display_name" />

    <MarketingLayout>
        <section class="mx-auto max-w-7xl px-6 py-10 sm:py-14">
            <Link :href="route('inventory.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                <ChevronLeft class="size-3.5" />
                Back to inventory
            </Link>

            <div class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-5">
                <article class="lg:col-span-3">
                    <div class="aspect-[16/10] overflow-hidden rounded-3xl bg-muted">
                        <img
                            v-if="vehicle.photos && vehicle.photos.length"
                            :src="photoUrl(vehicle.photos[activeImage].id)"
                            :alt="vehicle.photos[activeImage].alt_text ?? vehicle.display_name"
                            class="size-full object-cover"
                        />
                    </div>
                    <div v-if="vehicle.photos && vehicle.photos.length > 1" class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-for="(p, i) in vehicle.photos"
                            :key="p.id"
                            type="button"
                            class="size-20 overflow-hidden rounded-xl ring-2 transition-all"
                            :class="i === activeImage ? 'ring-brand' : 'ring-transparent hover:ring-border'"
                            @click="activeImage = i"
                        >
                            <img :src="photoUrl(p.id)" :alt="p.alt_text ?? ''" class="size-full object-cover" loading="lazy" />
                        </button>
                    </div>
                </article>

                <aside class="space-y-6 lg:col-span-2">
                    <header>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand">{{ vehicle.year_made }} · {{ vehicle.make }}</p>
                        <h1 class="mt-1 text-4xl font-medium tracking-tightest text-foreground sm:text-5xl">{{ vehicle.model }}</h1>
                        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                            <span v-if="vehicle.fuel_type" class="inline-flex items-center gap-1">
                                <BatteryCharging v-if="vehicle.fuel_type === 'electric'" class="size-3" />
                                <Fuel v-else class="size-3" />
                                {{ vehicle.fuel_type.replace('_', ' ') }}
                            </span>
                            <span v-if="vehicle.transmission" class="inline-flex items-center gap-1">
                                <Settings2 class="size-3" />
                                {{ vehicle.transmission.replace('_', ' ') }}
                            </span>
                            <span v-if="vehicle.seats" class="tabular-nums">{{ vehicle.seats }} seats</span>
                            <span v-if="vehicle.color">{{ vehicle.color }}</span>
                        </div>
                    </header>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                            <p class="text-[10px] uppercase tracking-wider text-muted-foreground">Outright</p>
                            <p class="mt-1 text-xl font-medium tabular-nums text-foreground">
                                {{ vehicle.price_minor !== null ? formatMoney(vehicle.price_minor, vehicle.currency_code) : '—' }}
                            </p>
                            <p class="mt-1 text-[11px] text-muted-foreground">1-year warranty</p>
                        </div>
                        <div class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                            <p class="text-[10px] uppercase tracking-wider text-muted-foreground">Work &amp; Pay</p>
                            <p class="mt-1 text-xl font-medium tabular-nums text-foreground">
                                {{
                                    vehicle.work_and_pay_price_minor !== null
                                        ? formatMoney(vehicle.work_and_pay_price_minor, vehicle.currency_code)
                                        : '—'
                                }}
                            </p>
                            <p class="mt-1 text-[11px] text-muted-foreground">1yr comprehensive insurance</p>
                        </div>
                    </div>

                    <Link
                        :href="`${route('get-started')}?vehicle=${vehicle.slug}`"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand px-5 py-3.5 text-sm font-medium text-brand-foreground transition-opacity hover:opacity-90"
                    >
                        Apply for this one
                        <ArrowRight class="size-4" />
                    </Link>

                    <div v-if="vehicle.features && vehicle.features.length" class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">What's inside</p>
                        <ul class="mt-3 grid grid-cols-1 gap-2">
                            <li v-for="(f, i) in vehicle.features" :key="i" class="flex items-center gap-2 text-sm text-foreground">
                                <Check class="size-3.5 text-brand" />
                                {{ f }}
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>

            <article v-if="vehicle.description" class="mt-12 max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">About this car</p>
                <p class="mt-3 whitespace-pre-line text-base leading-relaxed text-foreground">{{ vehicle.description }}</p>
            </article>
        </section>
    </MarketingLayout>
</template>
