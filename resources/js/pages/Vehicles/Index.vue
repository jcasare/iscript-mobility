<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { cn } from '@/lib/utils';
import { VEHICLE_STATUS_CLASSES } from '@/lib/vehicleColors';
import type { BreadcrumbItemType } from '@/types';
import type { Option, Paginator } from '@/types/lead';
import type { Vehicle } from '@/types/vehicle';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, ChevronRight, ChevronUp, Plus, Search } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

interface Props {
    vehicles: Paginator<Vehicle>;
    filters: { status: string; q: string; sort: string; direction: 'asc' | 'desc' };
    statuses: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Inventory', href: '/vehicles' },
];

const local = reactive({
    status: props.filters.status ?? '',
    q: props.filters.q ?? '',
    sort: props.filters.sort ?? 'created_at',
    direction: props.filters.direction ?? 'desc',
});

let qTimer: ReturnType<typeof setTimeout> | null = null;
const isSearching = ref(false);

watch(
    () => local.q,
    () => {
        if (qTimer) clearTimeout(qTimer);
        isSearching.value = true;
        qTimer = setTimeout(() => {
            isSearching.value = false;
            push();
        }, 300);
    },
);

function push() {
    router.get(route('vehicles.index'), Object.fromEntries(Object.entries(local).filter(([, v]) => v !== '')), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function setSort(col: string) {
    if (local.sort === col) {
        local.direction = local.direction === 'asc' ? 'desc' : 'asc';
    } else {
        local.sort = col;
        local.direction = 'asc';
    }
    push();
}

function statusLabel(value: string): string {
    return props.statuses.find((s) => s.value === value)?.label ?? value;
}

function primaryPhoto(v: Vehicle): string | null {
    const photo = v.photos?.find((p) => p.is_primary) ?? v.photos?.[0];
    return photo ? route('vehicle-photos.view', photo.ulid) : null;
}

function pageLabel(label: string): string {
    return label.replace(/<[^>]+>/g, '').trim();
}
</script>

<template>
    <Head title="Inventory" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">Inventory</p>
                    <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Vehicles</h1>
                    <p class="mt-2 text-sm tabular-nums text-muted-foreground">{{ vehicles.total }} total</p>
                </div>
                <Link
                    :href="route('vehicles.create')"
                    class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2.5 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                >
                    <Plus class="size-3.5" />
                    Add vehicle
                </Link>
            </header>

            <section class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[220px] flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="local.q"
                        type="search"
                        placeholder="Search make, model, VIN, plate…"
                        class="block w-full rounded-full bg-muted/50 py-2.5 pl-9 pr-4 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/80"
                    />
                </div>
                <select v-model="local.status" class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground focus:bg-muted/80" @change="push">
                    <option value="">All statuses</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <span v-if="isSearching" class="text-xs text-muted-foreground">Searching…</span>
            </section>

            <div v-if="vehicles.data.length" class="rounded-3xl bg-card ring-1 ring-border/60">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] font-medium uppercase tracking-[0.12em] text-muted-foreground">
                                <th class="px-5 py-3.5">Vehicle</th>
                                <th>
                                    <button class="inline-flex items-center gap-1 py-3.5" @click="setSort('year_made')">
                                        Year
                                        <ChevronUp v-if="local.sort === 'year_made' && local.direction === 'asc'" class="size-3" />
                                        <ChevronDown v-else-if="local.sort === 'year_made'" class="size-3" />
                                    </button>
                                </th>
                                <th class="px-3">VIN / Plate</th>
                                <th>
                                    <button class="inline-flex items-center gap-1 py-3.5" @click="setSort('price_minor')">
                                        Outright
                                        <ChevronUp v-if="local.sort === 'price_minor' && local.direction === 'asc'" class="size-3" />
                                        <ChevronDown v-else-if="local.sort === 'price_minor'" class="size-3" />
                                    </button>
                                </th>
                                <th class="px-3">W&amp;P</th>
                                <th class="px-3">
                                    <button class="inline-flex items-center gap-1 py-3.5" @click="setSort('status')">
                                        Status
                                        <ChevronUp v-if="local.sort === 'status' && local.direction === 'asc'" class="size-3" />
                                        <ChevronDown v-else-if="local.sort === 'status'" class="size-3" />
                                    </button>
                                </th>
                                <th class="px-5 text-right">
                                    <button class="inline-flex items-center gap-1 py-3.5" @click="setSort('created_at')">
                                        Added
                                        <ChevronUp v-if="local.sort === 'created_at' && local.direction === 'asc'" class="size-3" />
                                        <ChevronDown v-else-if="local.sort === 'created_at'" class="size-3" />
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="v in vehicles.data"
                                :key="v.id"
                                class="cursor-pointer text-foreground transition-colors hover:bg-muted/40"
                                @click="router.visit(route('vehicles.show', v.ulid))"
                            >
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="block size-12 shrink-0 overflow-hidden rounded-lg bg-muted">
                                            <img
                                                v-if="primaryPhoto(v)"
                                                :src="primaryPhoto(v) ?? ''"
                                                :alt="v.display_name"
                                                class="size-full object-cover"
                                                loading="lazy"
                                            />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-foreground">{{ v.make }} {{ v.model }}</p>
                                            <p class="truncate text-xs text-muted-foreground">{{ v.trim || v.color || '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="tabular-nums">{{ v.year_made }}</td>
                                <td class="px-3 font-mono text-xs">
                                    <span v-if="v.vin || v.registration_number">{{ v.vin ?? v.registration_number }}</span>
                                    <span v-else class="text-muted-foreground/70">—</span>
                                </td>
                                <td class="tabular-nums text-foreground">
                                    {{ v.price_minor !== null ? formatMoney(v.price_minor, v.currency_code) : '—' }}
                                </td>
                                <td class="px-3 tabular-nums text-foreground">
                                    {{ v.work_and_pay_price_minor !== null ? formatMoney(v.work_and_pay_price_minor, v.currency_code) : '—' }}
                                </td>
                                <td class="px-3">
                                    <span :class="cn('rounded-full px-2.5 py-1 text-[11px] font-medium', VEHICLE_STATUS_CLASSES[v.status])">
                                        {{ statusLabel(v.status) }}
                                    </span>
                                </td>
                                <td class="px-5 text-right text-xs tabular-nums text-muted-foreground" :title="fullDate(v.created_at)">
                                    {{ relativeTime(v.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-else class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center">
                <p class="text-base font-medium text-foreground">No vehicles yet.</p>
                <p class="max-w-md text-sm text-muted-foreground">
                    Add your first car to make it shoppable. You can duplicate it later for multi-unit imports.
                </p>
                <Link
                    :href="route('vehicles.create')"
                    class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                >
                    <Plus class="size-3.5" />
                    Add vehicle
                </Link>
            </div>

            <nav v-if="vehicles.data.length && vehicles.last_page > 1" class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs tabular-nums text-muted-foreground">Page {{ vehicles.current_page }} of {{ vehicles.last_page }}</span>
                <div class="flex items-center gap-1">
                    <component
                        v-for="(link, i) in vehicles.links"
                        :key="i"
                        :is="link.url ? Link : 'span'"
                        v-bind="link.url ? { href: link.url } : {}"
                        :class="[
                            'inline-flex h-8 min-w-8 items-center justify-center rounded-full px-3 text-xs tabular-nums transition-colors',
                            link.active
                                ? 'bg-foreground text-background'
                                : link.url
                                  ? 'text-muted-foreground hover:bg-muted/60 hover:text-foreground'
                                  : 'cursor-not-allowed text-muted-foreground/40',
                        ]"
                        :preserve-state="true"
                        :preserve-scroll="true"
                    >
                        <ChevronLeft v-if="pageLabel(link.label).toLowerCase().includes('previous')" class="size-3.5" />
                        <ChevronRight v-else-if="pageLabel(link.label).toLowerCase().includes('next')" class="size-3.5" />
                        <span v-else>{{ pageLabel(link.label) }}</span>
                    </component>
                </div>
            </nav>
        </div>
    </AppLayout>
</template>
