<script setup lang="ts">
import StatusPill from '@/components/StatusPill.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { relativeTime } from '@/lib/relativeTime';
import type { BreadcrumbItemType } from '@/types';
import type { Lead, LeadFilters, Option, Paginator } from '@/types/lead';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ChevronLeft, ChevronRight, ChevronsUpDown, Inbox, Plus, Search, X } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

interface Props {
    leads: Paginator<Lead>;
    filters: LeadFilters;
    statuses: Option[];
    types: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Leads', href: '/leads' },
];

const local = reactive<LeadFilters>({
    status: props.filters.status ?? '',
    type: props.filters.type ?? '',
    q: props.filters.q ?? '',
    sort: props.filters.sort ?? 'created_at',
    direction: props.filters.direction ?? 'desc',
});

const hasActiveFilter = computed(
    () => local.status !== '' || local.type !== '' || local.q.trim() !== '',
);

function apply() {
    router.get(
        route('leads.index'),
        Object.fromEntries(Object.entries(local).filter(([, v]) => v !== '')),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function reset() {
    local.status = '';
    local.type = '';
    local.q = '';
    local.sort = 'created_at';
    local.direction = 'desc';
    apply();
}

function setSort(column: string) {
    if (local.sort === column) {
        local.direction = local.direction === 'asc' ? 'desc' : 'asc';
    } else {
        local.sort = column;
        local.direction = 'desc';
    }
    apply();
}

function isSortedBy(column: string): 'asc' | 'desc' | null {
    if (local.sort !== column) return null;
    return local.direction;
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
    () => local.q,
    () => {
        if (searchTimer) clearTimeout(searchTimer);
        searchTimer = setTimeout(apply, 300);
    },
);

function go(id: number) {
    router.visit(route('leads.show', id));
}

function typeLabel(value: string): string {
    return props.types.find((t) => t.value === value)?.label ?? value;
}

function pageNumberFromLabel(label: string): string {
    return label.replace(/<[^>]+>/g, '').trim();
}
</script>

<template>
    <Head title="Leads" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:gap-8 sm:p-6 lg:p-8">
            <!-- Heading -->
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                        Inbox
                    </p>
                    <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                        Leads
                    </h1>
                    <p class="mt-2 text-sm tabular-nums text-muted-foreground">
                        {{ leads.total }} total
                        <span v-if="hasActiveFilter">· {{ leads.from ?? 0 }}-{{ leads.to ?? 0 }} showing</span>
                    </p>
                </div>
                <Link
                    :href="route('leads.create')"
                    class="group inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2.5 text-sm font-medium text-brand-foreground transition-transform hover:translate-y-[-1px]"
                >
                    <Plus class="size-4" />
                    New lead
                </Link>
            </header>

            <!-- Filters -->
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 min-w-0 sm:max-w-md">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="local.q"
                        type="search"
                        placeholder="Name, phone, email…"
                        class="block w-full rounded-full bg-muted/50 py-2.5 pl-10 pr-4 text-sm text-foreground placeholder:text-muted-foreground/70 focus:bg-muted/80"
                    />
                </div>
                <div class="flex flex-wrap gap-2">
                    <select
                        v-model="local.status"
                        class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground focus:bg-muted/80"
                        @change="apply"
                    >
                        <option value="">All statuses</option>
                        <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select>
                    <select
                        v-model="local.type"
                        class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground focus:bg-muted/80"
                        @change="apply"
                    >
                        <option value="">All types</option>
                        <option v-for="t in types" :key="t.value" :value="t.value">{{ t.label }}</option>
                    </select>
                    <button
                        v-if="hasActiveFilter"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-muted/30 px-3 py-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted/50 hover:text-foreground"
                        @click="reset"
                    >
                        <X class="size-3.5" />
                        Clear
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div v-if="leads.data.length" class="-mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-[10px] uppercase tracking-wider text-muted-foreground">
                            <th class="group py-3 pl-4 pr-4 font-medium sm:pl-6 lg:pl-8">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('name')"
                                >
                                    Name
                                    <ArrowUp v-if="isSortedBy('name') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('name') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                            <th class="group px-4 py-3 font-medium">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('phone')"
                                >
                                    Phone
                                    <ArrowUp v-if="isSortedBy('phone') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('phone') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                            <th class="group px-4 py-3 font-medium">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('lead_type')"
                                >
                                    Type
                                    <ArrowUp v-if="isSortedBy('lead_type') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('lead_type') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                            <th class="group px-4 py-3 font-medium">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('status')"
                                >
                                    Status
                                    <ArrowUp v-if="isSortedBy('status') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('status') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                            <th class="group px-4 py-3 font-medium">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('region')"
                                >
                                    Region
                                    <ArrowUp v-if="isSortedBy('region') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('region') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium">Assigned</th>
                            <th class="group px-4 py-3 pr-4 font-medium sm:pr-6 lg:pr-8">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                                    @click="setSort('created_at')"
                                >
                                    Created
                                    <ArrowUp v-if="isSortedBy('created_at') === 'asc'" class="size-3 text-foreground" />
                                    <ArrowDown v-else-if="isSortedBy('created_at') === 'desc'" class="size-3 text-foreground" />
                                    <ChevronsUpDown v-else class="size-3 opacity-0 transition-opacity group-hover:opacity-50" />
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="l in leads.data"
                            :key="l.id"
                            tabindex="0"
                            class="group cursor-pointer border-t border-border/40 transition-colors hover:bg-muted/40 focus:bg-muted/40 focus:outline-none"
                            @click="go(l.id)"
                            @keydown.enter="go(l.id)"
                        >
                            <td class="py-4 pl-4 pr-4 sm:pl-6 lg:pl-8">
                                <div class="font-medium text-foreground">{{ l.name }}</div>
                                <div v-if="l.email" class="mt-0.5 text-xs text-muted-foreground">{{ l.email }}</div>
                            </td>
                            <td class="px-4 py-4 tabular-nums text-muted-foreground">
                                {{ l.phone }}
                            </td>
                            <td class="px-4 py-4 text-foreground">
                                {{ typeLabel(l.lead_type) }}
                            </td>
                            <td class="px-4 py-4">
                                <StatusPill :status="l.status" size="sm" />
                            </td>
                            <td class="px-4 py-4 text-muted-foreground">
                                {{ l.region || '' }}
                            </td>
                            <td class="px-4 py-4 text-muted-foreground">
                                {{ l.assigned_to?.name || '' }}
                            </td>
                            <td class="px-4 py-4 pr-4 text-muted-foreground sm:pr-6 lg:pr-8">
                                {{ relativeTime(l.created_at) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Empty state -->
            <div
                v-else
                class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center"
            >
                <div class="inline-flex size-12 items-center justify-center rounded-full bg-background/80 text-muted-foreground">
                    <Inbox class="size-5" />
                </div>
                <p class="text-base font-medium text-foreground">
                    {{ hasActiveFilter ? 'No leads match these filters.' : 'No leads yet.' }}
                </p>
                <p class="max-w-md text-sm text-muted-foreground">
                    {{
                        hasActiveFilter
                            ? 'Try widening the search or clearing the filters.'
                            : 'Share /apply with prospects, or create one yourself.'
                    }}
                </p>
                <div class="mt-3 flex gap-3">
                    <button
                        v-if="hasActiveFilter"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-muted/60 px-4 py-2 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        @click="reset"
                    >
                        Clear filters
                    </button>
                    <Link
                        :href="route('leads.create')"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-4 py-2 text-xs font-medium text-background transition-opacity hover:opacity-90"
                    >
                        <Plus class="size-3.5" />
                        New lead
                    </Link>
                </div>
            </div>

            <!-- Pagination -->
            <nav
                v-if="leads.data.length && leads.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3"
            >
                <span class="text-xs tabular-nums text-muted-foreground">
                    Page {{ leads.current_page }} of {{ leads.last_page }}
                </span>
                <div class="flex items-center gap-1">
                    <component
                        v-for="(link, i) in leads.links"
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
                        <ChevronLeft v-if="pageNumberFromLabel(link.label).toLowerCase().includes('previous')" class="size-3.5" />
                        <ChevronRight v-else-if="pageNumberFromLabel(link.label).toLowerCase().includes('next')" class="size-3.5" />
                        <span v-else>{{ pageNumberFromLabel(link.label) }}</span>
                    </component>
                </div>
            </nav>
        </div>
    </AppLayout>
</template>
