<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Contract } from '@/types/contract';
import type { Option, Paginator } from '@/types/lead';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Search } from 'lucide-vue-next';
import { reactive, watch } from 'vue';

interface Props {
    contracts: Paginator<Contract>;
    filters: { status: string; type: string; q: string };
    statuses: Option[];
    types: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Contracts', href: '/contracts' },
];

const local = reactive({
    status: props.filters.status ?? '',
    type: props.filters.type ?? '',
    q: props.filters.q ?? '',
});

let qTimer: ReturnType<typeof setTimeout> | null = null;
watch(
    () => local.q,
    () => {
        if (qTimer) clearTimeout(qTimer);
        qTimer = setTimeout(push, 300);
    },
);

function push() {
    router.get(route('contracts.index'), Object.fromEntries(Object.entries(local).filter(([, v]) => v !== '')), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const statusColor: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground ring-1 ring-border/60',
    active: 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
    completed: 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
    defaulted: 'bg-destructive/15 text-destructive ring-1 ring-destructive/30',
    cancelled: 'bg-muted text-muted-foreground ring-1 ring-border/60',
};

function pageLabel(label: string): string {
    return label.replace(/<[^>]+>/g, '').trim();
}

const contractTypeLabel: Record<string, string> = {
    work_and_pay: 'Work & Pay',
    outright: 'Outright sale',
    rental: 'Rental',
};
</script>

<template>
    <Head title="Contracts" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">Finance</p>
                <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Contracts</h1>
                <p class="mt-2 text-sm tabular-nums text-muted-foreground">{{ contracts.total }} total</p>
            </header>

            <section class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[220px] flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="local.q"
                        type="search"
                        placeholder="Reference, customer, vehicle…"
                        class="block w-full rounded-full bg-muted/50 py-2.5 pl-9 pr-4 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/80"
                    />
                </div>
                <select v-model="local.type" class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground" @change="push">
                    <option value="">All types</option>
                    <option v-for="t in types" :key="t.value" :value="t.value">{{ t.label }}</option>
                </select>
                <select v-model="local.status" class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground" @change="push">
                    <option value="">All statuses</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
            </section>

            <div v-if="contracts.data.length" class="rounded-3xl bg-card ring-1 ring-border/60">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] font-medium uppercase tracking-[0.12em] text-muted-foreground">
                                <th class="px-5 py-3.5">Reference</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th class="text-right">Total</th>
                                <th>Status</th>
                                <th class="px-5 text-right">Started</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="c in contracts.data"
                                :key="c.id"
                                class="cursor-pointer transition-colors hover:bg-muted/40"
                                @click="router.visit(route('contracts.show', c.ulid))"
                            >
                                <td class="px-5 py-3">
                                    <p class="font-mono text-xs text-foreground">{{ c.reference }}</p>
                                    <p class="text-[11px] capitalize text-muted-foreground">{{ contractTypeLabel[c.type] ?? c.type.replace(/_/g, ' ') }}</p>
                                </td>
                                <td>
                                    <p class="text-sm text-foreground">{{ c.customer.name }}</p>
                                </td>
                                <td>
                                    <p class="text-sm text-foreground">{{ c.vehicle.year_made }} {{ c.vehicle.make }} {{ c.vehicle.model }}</p>
                                </td>
                                <td class="text-right font-medium tabular-nums text-foreground">
                                    {{ formatMoney(c.total_amount_minor, c.currency_code) }}
                                </td>
                                <td>
                                    <span :class="cn('rounded-full px-2.5 py-1 text-[11px] font-medium', statusColor[c.status])">
                                        {{ c.status }}
                                    </span>
                                </td>
                                <td class="px-5 text-right text-xs tabular-nums text-muted-foreground" :title="fullDate(c.start_date)">
                                    {{ relativeTime(c.start_date) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-else class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center">
                <p class="text-base font-medium text-foreground">No contracts yet.</p>
                <p class="max-w-md text-sm text-muted-foreground">Contracts land here when a lead is converted.</p>
            </div>

            <nav v-if="contracts.data.length && contracts.last_page > 1" class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs tabular-nums text-muted-foreground">Page {{ contracts.current_page }} of {{ contracts.last_page }}</span>
                <div class="flex items-center gap-1">
                    <component
                        v-for="(link, i) in contracts.links"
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
