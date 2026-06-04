<script setup lang="ts">
import AreaChart from '@/components/charts/AreaChart.vue';
import CountUp from '@/components/charts/CountUp.vue';
import Donut from '@/components/charts/Donut.vue';
import Sparkline from '@/components/charts/Sparkline.vue';
import RangePicker from '@/components/dashboard/RangePicker.vue';
import StatusPill from '@/components/StatusPill.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    Inbox,
    MapPin,
    Plus,
    Sparkles,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
import { Motion } from 'motion-v';
import { computed, reactive } from 'vue';

interface StatusSlice { value: string; label: string; count: number; }
interface TypeSlice { value: string; label: string; count: number; }
interface RegionSlice { region: string; count: number; }
interface HourPoint { hour: number; count: number; }
interface DailyPoint { date: string; label: string; count: number; }
interface RangeOption { value: string; label: string; }
interface RecentLead {
    id: number;
    name: string;
    phone: string;
    lead_type: string;
    lead_type_label: string;
    status: string;
    status_label: string;
    created_at: string;
    assigned_to: { id: number; name: string } | null;
}

interface Props {
    range: { value: string; label: string; from: string; to: string };
    rangeOptions: RangeOption[];
    metrics: {
        total: number;
        total_delta_pct: number;
        open_pipeline: number;
        open_pipeline_delta_pct: number;
        converted: number;
        converted_delta_pct: number;
        conversion_rate: number;
        conversion_rate_delta: number;
        previous_total: number;
    };
    statusBreakdown: StatusSlice[];
    typeStats: TypeSlice[];
    regionStats: RegionSlice[];
    hourly: HourPoint[];
    dailySeries: DailyPoint[];
    previousSeries: DailyPoint[];
    recent: RecentLead[];
}

const props = defineProps<Props>();

const live = reactive({
    range: props.range,
    metrics: props.metrics,
    statusBreakdown: props.statusBreakdown,
    typeStats: props.typeStats,
    regionStats: props.regionStats,
    hourly: props.hourly,
    dailySeries: props.dailySeries,
    previousSeries: props.previousSeries,
});

type Partial = Partial<typeof live>;

function applyUpdate(payload: Record<string, unknown>) {
    const next = payload as Partial;
    if (next.range) live.range = next.range as typeof live.range;
    if (next.metrics) live.metrics = next.metrics as typeof live.metrics;
    if (next.statusBreakdown) live.statusBreakdown = next.statusBreakdown as typeof live.statusBreakdown;
    if (next.typeStats) live.typeStats = next.typeStats as typeof live.typeStats;
    if (next.regionStats) live.regionStats = next.regionStats as typeof live.regionStats;
    if (next.hourly) live.hourly = next.hourly as typeof live.hourly;
    if (next.dailySeries) live.dailySeries = next.dailySeries as typeof live.dailySeries;
    if (next.previousSeries) live.previousSeries = next.previousSeries as typeof live.previousSeries;
}

const breadcrumbs: BreadcrumbItemType[] = [{ title: 'Dashboard', href: '/dashboard' }];

const page = usePage<SharedData>();
const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 17) return 'Good afternoon';
    return 'Good evening';
});
const firstName = computed(() => (page.props.auth?.user?.name ?? '').split(' ')[0] || 'there');
const todayLabel = computed(() =>
    new Date().toLocaleDateString('en-GH', { weekday: 'long', month: 'long', day: 'numeric' }),
);

const range = computed(() => live.range);
const metrics = computed(() => live.metrics);
const statusBreakdown = computed(() => live.statusBreakdown);
const typeStats = computed(() => live.typeStats);
const regionStats = computed(() => live.regionStats);
const hourly = computed(() => live.hourly);
const dailySeries = computed(() => live.dailySeries);
const previousSeries = computed(() => live.previousSeries);

const seriesValues = computed(() => dailySeries.value.map((d) => d.count));
const seriesPeak = computed(() => Math.max(0, ...seriesValues.value));
const seriesSum = computed(() => seriesValues.value.reduce((s, v) => s + v, 0));
const prevSum = computed(() => previousSeries.value.reduce((s, p) => s + p.count, 0));

const statusColorVar: Record<string, string> = {
    new: 'hsl(var(--status-new))',
    contacted: 'hsl(var(--status-contacted))',
    interview: 'hsl(var(--status-interview))',
    qualified: 'hsl(var(--status-qualified))',
    rejected: 'hsl(var(--status-rejected))',
    converted: 'hsl(var(--status-converted))',
};

const donutSlices = computed(() =>
    statusBreakdown.value.map((s) => ({
        value: s.value,
        label: s.label,
        count: s.count,
        color: statusColorVar[s.value],
    })),
);

const regionMax = computed(() => Math.max(1, ...regionStats.value.map((r) => r.count)));

const hourPeak = computed(() => Math.max(1, ...hourly.value.map((h) => h.count)));
const hourTotal = computed(() => hourly.value.reduce((s, h) => s + h.count, 0));
const busiestHour = computed(() => {
    const peak = hourly.value.find((h) => h.count === hourPeak.value);
    if (!peak || hourTotal.value === 0) return null;
    return peak.hour;
});
function hourLabel(h: number): string {
    if (h === 0) return '12a';
    if (h === 12) return '12p';
    return h < 12 ? `${h}a` : `${h - 12}p`;
}

function deltaTone(d: number): string {
    if (d === 0) return 'text-muted-foreground';
    return d > 0 ? 'text-success' : 'text-destructive';
}

const fade = (delay = 0) => ({
    initial: { opacity: 0, y: 14 },
    animate: { opacity: 1, y: 0 },
    transition: { duration: 0.55, delay, ease: [0.22, 1, 0.36, 1] },
});

const rangeKey = computed(() => `${range.value.value}:${range.value.from}:${range.value.to}`);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:gap-7 sm:p-6 lg:p-8">
            <Motion as="header" v-bind="fade(0)" class="relative overflow-hidden rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8">
                <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-1/2 opacity-[0.10] sm:block" aria-hidden="true">
                    <svg viewBox="0 0 600 220" class="h-full w-full" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="ds-grad" x1="0" x2="1" y1="0" y2="0">
                                <stop offset="0" stop-color="hsl(var(--brand))" stop-opacity="0" />
                                <stop offset="1" stop-color="hsl(var(--brand))" stop-opacity="1" />
                            </linearGradient>
                        </defs>
                        <path d="M0 160 C 120 80 240 200 360 110 S 540 50 600 90" fill="none" stroke="url(#ds-grad)" stroke-width="1.5" />
                        <path d="M0 175 C 120 100 240 215 360 130 S 540 70 600 105" fill="none" stroke="url(#ds-grad)" stroke-width="1" />
                        <path d="M0 190 C 120 120 240 230 360 150 S 540 90 600 120" fill="none" stroke="url(#ds-grad)" stroke-width="0.5" />
                    </svg>
                </div>
                <div class="relative flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand">
                            {{ todayLabel }}
                        </p>
                        <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                            {{ greeting }}, {{ firstName }}.
                        </h1>
                        <p class="mt-2 max-w-md text-sm text-muted-foreground">
                            {{ range.label }} · {{ range.from }} → {{ range.to }}.
                        </p>
                    </div>
                    <Link
                        :href="route('leads.create')"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2.5 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                    >
                        <Plus class="size-3.5" />
                        New lead
                    </Link>
                </div>
                <div class="relative mt-6">
                    <RangePicker :current="range" :options="rangeOptions" @update="applyUpdate" />
                </div>
            </Motion>

            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                <Motion as="article" v-bind="fade(0.05)" class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted-foreground">
                            Total leads
                        </span>
                        <Users class="size-3.5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        <CountUp :value="metrics.total" />
                    </p>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs">
                        <span :class="['inline-flex items-center gap-0.5 tabular-nums', deltaTone(metrics.total_delta_pct)]">
                            <ArrowUpRight v-if="metrics.total_delta_pct > 0" class="size-3" />
                            <ArrowDownRight v-else-if="metrics.total_delta_pct < 0" class="size-3" />
                            {{ metrics.total_delta_pct > 0 ? '+' : '' }}{{ metrics.total_delta_pct }}%
                        </span>
                        <span class="text-muted-foreground">vs prev</span>
                    </div>
                    <Sparkline :key="`spk-1-${rangeKey}`" class="mt-3" :values="seriesValues" :height="32" />
                </Motion>

                <Motion as="article" v-bind="fade(0.1)" class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted-foreground">
                            Open pipeline
                        </span>
                        <Inbox class="size-3.5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        <CountUp :value="metrics.open_pipeline" />
                    </p>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs">
                        <span :class="['inline-flex items-center gap-0.5 tabular-nums', deltaTone(metrics.open_pipeline_delta_pct)]">
                            <ArrowUpRight v-if="metrics.open_pipeline_delta_pct > 0" class="size-3" />
                            <ArrowDownRight v-else-if="metrics.open_pipeline_delta_pct < 0" class="size-3" />
                            {{ metrics.open_pipeline_delta_pct > 0 ? '+' : '' }}{{ metrics.open_pipeline_delta_pct }}%
                        </span>
                        <span class="text-muted-foreground">vs prev</span>
                    </div>
                    <Sparkline :key="`spk-2-${rangeKey}`" class="mt-3" :values="statusBreakdown.map((s) => s.count)" :color="'hsl(var(--brand-2))'" :height="32" />
                </Motion>

                <Motion as="article" v-bind="fade(0.15)" class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted-foreground">
                            Conversion rate
                        </span>
                        <Sparkles class="size-3.5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        <CountUp :value="metrics.conversion_rate" :decimals="1" />
                        <span class="text-xl text-muted-foreground">%</span>
                    </p>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs">
                        <span :class="['inline-flex items-center gap-0.5 tabular-nums', deltaTone(metrics.conversion_rate_delta)]">
                            <ArrowUpRight v-if="metrics.conversion_rate_delta > 0" class="size-3" />
                            <ArrowDownRight v-else-if="metrics.conversion_rate_delta < 0" class="size-3" />
                            {{ metrics.conversion_rate_delta > 0 ? '+' : '' }}{{ metrics.conversion_rate_delta }}pp
                        </span>
                        <span class="text-muted-foreground">vs prev</span>
                    </div>
                    <Sparkline
                        :key="`spk-3-${rangeKey}`"
                        class="mt-3"
                        :values="[Math.max(metrics.conversion_rate - 5, 0), metrics.conversion_rate]"
                        :color="'hsl(var(--status-converted))'"
                        :height="32"
                    />
                </Motion>

                <Motion as="article" v-bind="fade(0.2)" class="rounded-2xl bg-card p-5 ring-1 ring-border/60">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted-foreground">
                            Converted
                        </span>
                        <TrendingUp class="size-3.5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        <CountUp :value="metrics.converted" />
                    </p>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs">
                        <span :class="['inline-flex items-center gap-0.5 tabular-nums', deltaTone(metrics.converted_delta_pct)]">
                            <ArrowUpRight v-if="metrics.converted_delta_pct > 0" class="size-3" />
                            <ArrowDownRight v-else-if="metrics.converted_delta_pct < 0" class="size-3" />
                            {{ metrics.converted_delta_pct > 0 ? '+' : '' }}{{ metrics.converted_delta_pct }}%
                        </span>
                        <span class="text-muted-foreground">vs prev</span>
                    </div>
                    <Sparkline
                        :key="`spk-4-${rangeKey}`"
                        class="mt-3"
                        :values="statusBreakdown.map((s) => (s.value === 'converted' ? s.count : 0))"
                        :color="'hsl(var(--status-converted))'"
                        :height="32"
                    />
                </Motion>
            </section>

            <Motion as="section" v-bind="fade(0.25)" class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                <header class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                            {{ range.label }}
                        </p>
                        <h2 class="mt-1 text-lg font-medium tracking-tight text-foreground">
                            Leads created over time
                        </h2>
                    </div>
                    <div class="flex flex-wrap items-baseline gap-6 text-xs">
                        <div>
                            <span class="block text-[10px] uppercase tracking-wider text-muted-foreground">In window</span>
                            <span class="text-base font-medium tabular-nums text-foreground">{{ seriesSum }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase tracking-wider text-muted-foreground">Previous</span>
                            <span class="text-base font-medium tabular-nums text-muted-foreground">{{ prevSum }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase tracking-wider text-muted-foreground">Peak day</span>
                            <span class="text-base font-medium tabular-nums text-foreground">{{ seriesPeak }}</span>
                        </div>
                    </div>
                </header>
                <div class="mt-6">
                    <AreaChart :key="`area-${rangeKey}`" :series="dailySeries" :comparison="previousSeries" :height="240" />
                </div>
                <div class="mt-2 flex items-center justify-between text-[10px] tabular-nums text-muted-foreground">
                    <span>{{ dailySeries[0]?.label }}</span>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="block h-px w-4 bg-brand" />
                            Current
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span
                                class="block h-px w-4"
                                style="background-image: linear-gradient(to right, hsl(var(--muted-foreground)) 50%, transparent 0); background-size: 4px 1px; background-repeat: repeat-x"
                            />
                            Previous
                        </span>
                    </div>
                    <span>{{ dailySeries[dailySeries.length - 1]?.label }}</span>
                </div>
            </Motion>

            <section class="grid grid-cols-1 gap-4 lg:grid-cols-5">
                <Motion as="article" v-bind="fade(0.3)" class="rounded-3xl bg-card p-6 ring-1 ring-border/60 lg:col-span-3">
                    <header class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                                Pipeline distribution
                            </p>
                            <h2 class="mt-1 text-lg font-medium tracking-tight text-foreground">
                                Where leads sit right now
                            </h2>
                        </div>
                        <Link :href="route('leads.index')" class="text-xs font-medium text-brand hover:underline">
                            View all
                        </Link>
                    </header>
                    <div class="mt-6">
                        <Donut :key="`donut-${rangeKey}`" :slices="donutSlices" :size="220" :thickness="28" />
                    </div>
                </Motion>

                <Motion as="article" v-bind="fade(0.35)" class="rounded-3xl bg-card p-6 ring-1 ring-border/60 lg:col-span-2">
                    <header class="flex items-center gap-2">
                        <MapPin class="size-3.5 text-muted-foreground" />
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                            Top regions
                        </p>
                    </header>
                    <h2 class="mt-1 text-lg font-medium tracking-tight text-foreground">
                        Where leads come from
                    </h2>

                    <ul v-if="regionStats.length" class="mt-5 space-y-3.5">
                        <li v-for="(r, i) in regionStats" :key="r.region" class="space-y-1.5">
                            <div class="flex items-baseline justify-between text-sm">
                                <span class="text-foreground">{{ r.region }}</span>
                                <span class="text-xs tabular-nums text-muted-foreground">{{ r.count }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                                <Motion
                                    as="span"
                                    :initial="{ width: '0%' }"
                                    :animate="{ width: `${(r.count / regionMax) * 100}%` }"
                                    :transition="{ duration: 0.9, delay: 0.45 + i * 0.07, ease: [0.22, 1, 0.36, 1] }"
                                    class="block h-full rounded-full bg-brand"
                                />
                            </div>
                        </li>
                    </ul>
                    <div v-else class="mt-5 rounded-2xl bg-muted/60 px-4 py-8 text-center text-sm text-muted-foreground">
                        No region data in this window.
                    </div>
                </Motion>
            </section>

            <Motion as="section" v-bind="fade(0.4)" class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                <header class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                            Intake pattern
                        </p>
                        <h2 class="mt-1 text-lg font-medium tracking-tight text-foreground">
                            When applications come in
                        </h2>
                    </div>
                    <p v-if="busiestHour !== null" class="text-xs text-muted-foreground">
                        Busiest hour:
                        <span class="font-medium text-foreground">{{ hourLabel(busiestHour) }}</span>
                    </p>
                </header>
                <div :key="`hourly-${rangeKey}`" class="mt-5 flex h-32 items-end gap-[3px] sm:h-40 sm:gap-1">
                    <div
                        v-for="(h, i) in hourly"
                        :key="`${rangeKey}-${h.hour}`"
                        class="group relative flex h-full flex-1 items-end"
                    >
                        <Motion
                            as="div"
                            class="w-full rounded-sm bg-brand/45 transition-colors group-hover:bg-brand"
                            :initial="{ height: '0%' }"
                            :animate="{ height: `${Math.max(6, (h.count / hourPeak) * 100)}%` }"
                            :transition="{ duration: 0.7, delay: 0.5 + i * 0.015, ease: [0.22, 1, 0.36, 1] }"
                        />
                        <div
                            class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1.5 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-foreground px-1.5 py-0.5 text-[10px] tabular-nums text-background group-hover:block"
                        >
                            {{ h.count }} · {{ hourLabel(h.hour) }}
                        </div>
                    </div>
                </div>
                <div class="mt-2 flex justify-between text-[10px] tabular-nums text-muted-foreground">
                    <span>12a</span><span>6a</span><span>12p</span><span>6p</span><span>11p</span>
                </div>
            </Motion>

            <Motion as="section" v-bind="fade(0.45)" class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                <header class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                            Recent activity
                        </p>
                        <h2 class="mt-1 text-lg font-medium tracking-tight text-foreground">
                            Latest leads
                        </h2>
                    </div>
                    <Link :href="route('leads.index')" class="text-xs font-medium text-brand hover:underline">
                        See all
                    </Link>
                </header>

                <div v-if="recent.length === 0" class="mt-6 rounded-2xl bg-muted/60 px-4 py-10 text-center text-sm text-muted-foreground">
                    Nothing yet. New applications will land here.
                </div>

                <ul v-else class="mt-4 divide-y divide-border/60">
                    <Motion
                        v-for="(lead, i) in recent"
                        :key="lead.id"
                        as="li"
                        :initial="{ opacity: 0, x: -8 }"
                        :animate="{ opacity: 1, x: 0 }"
                        :transition="{ duration: 0.5, delay: 0.55 + i * 0.06, ease: [0.22, 1, 0.36, 1] }"
                    >
                        <Link
                            :href="route('leads.show', lead.id)"
                            class="group flex flex-wrap items-center gap-3 py-3.5 transition-colors hover:bg-muted/40 sm:gap-4 sm:px-1"
                        >
                            <span
                                class="grid size-9 shrink-0 place-items-center rounded-full bg-muted text-xs font-medium uppercase text-foreground"
                            >
                                {{ lead.name.charAt(0) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-foreground">{{ lead.name }}</p>
                                <p class="truncate text-xs text-muted-foreground">
                                    {{ lead.lead_type_label }} · {{ lead.phone }}
                                </p>
                            </div>
                            <StatusPill :status="lead.status" :label="lead.status_label" />
                            <span
                                class="hidden text-xs tabular-nums text-muted-foreground sm:inline"
                                :title="fullDate(lead.created_at)"
                            >
                                {{ relativeTime(lead.created_at) }}
                            </span>
                        </Link>
                    </Motion>
                </ul>
            </Motion>
        </div>
    </AppLayout>
</template>
