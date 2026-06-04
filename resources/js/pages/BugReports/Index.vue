<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Option, Paginator } from '@/types/lead';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Bug, ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface Reporter { id: number; name: string; email: string; }

interface BugReport {
    id: number;
    reporter: Reporter | null;
    url: string | null;
    user_agent: string | null;
    description: string;
    screenshot_path: string | null;
    screenshot_mime: string | null;
    status: string;
    triage_notes: string | null;
    created_at: string;
}

interface Props {
    reports: Paginator<BugReport>;
    filters: { status: string };
    statuses: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Bug reports', href: '/bug-reports' },
];

const local = reactive({ status: props.filters.status ?? '' });

function apply() {
    router.get(
        route('bug-reports.index'),
        Object.fromEntries(Object.entries(local).filter(([, v]) => v !== '')),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const statusColor: Record<string, string> = {
    new: 'bg-rose-500/15 text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300',
    triaged: 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
    in_progress: 'bg-amber-500/15 text-amber-700 ring-1 ring-amber-500/30 dark:text-amber-300',
    resolved: 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
    wontfix: 'bg-muted/60 text-muted-foreground ring-1 ring-border/60',
};

const statusLabel = computed(() =>
    Object.fromEntries(props.statuses.map((s) => [s.value, s.label])),
);

const editing = ref<number | null>(null);
const transitionForm = useForm({ status: '', triage_notes: '' });

function startEdit(r: BugReport) {
    editing.value = r.id;
    transitionForm.status = r.status;
    transitionForm.triage_notes = r.triage_notes ?? '';
}

function cancelEdit() {
    editing.value = null;
    transitionForm.reset();
    transitionForm.clearErrors();
}

function saveStatus(id: number) {
    transitionForm.post(route('bug-reports.status', id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function pageLabel(label: string): string {
    return label.replace(/<[^>]+>/g, '').trim();
}
</script>

<template>
    <Head title="Bug reports" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:gap-8 sm:p-6 lg:p-8">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Quality
                    </p>
                    <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                        Bug reports
                    </h1>
                    <p class="mt-2 text-sm tabular-nums text-muted-foreground">
                        {{ reports.total }} total
                    </p>
                </div>
                <select
                    v-model="local.status"
                    class="rounded-full bg-muted/50 px-4 py-2.5 text-sm text-foreground focus:bg-muted/80"
                    @change="apply"
                >
                    <option value="">All statuses</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
            </header>

            <div v-if="reports.data.length" class="space-y-3">
                <article
                    v-for="r in reports.data"
                    :key="r.id"
                    class="rounded-3xl bg-muted/30 p-5 sm:p-6"
                >
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span :class="cn('rounded-full px-2.5 py-1 text-[11px] font-medium', statusColor[r.status] ?? statusColor.new)">
                                {{ statusLabel[r.status] ?? r.status }}
                            </span>
                            <span class="tabular-nums text-muted-foreground" :title="fullDate(r.created_at)">
                                {{ relativeTime(r.created_at) }}
                            </span>
                            <span v-if="r.reporter" class="text-muted-foreground">
                                · {{ r.reporter.name }}
                            </span>
                        </div>
                        <button
                            v-if="editing !== r.id"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                            @click="startEdit(r)"
                        >
                            Update
                        </button>
                    </header>

                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-foreground">
                        {{ r.description }}
                    </p>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <a
                            v-if="r.url"
                            :href="r.url"
                            target="_blank"
                            rel="noopener"
                            class="truncate rounded-2xl bg-background/60 px-3 py-2 text-xs text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {{ r.url }}
                        </a>
                        <p
                            v-if="r.user_agent"
                            class="truncate rounded-2xl bg-background/60 px-3 py-2 text-xs text-muted-foreground sm:col-span-2"
                            :title="r.user_agent"
                        >
                            {{ r.user_agent }}
                        </p>
                    </div>

                    <a
                        v-if="r.screenshot_path"
                        :href="route('bug-reports.screenshot', r.id)"
                        target="_blank"
                        rel="noopener"
                        class="mt-4 block overflow-hidden rounded-2xl bg-background/60"
                    >
                        <img
                            :src="route('bug-reports.screenshot', r.id)"
                            alt="Bug screenshot"
                            class="max-h-72 w-full object-contain"
                            loading="lazy"
                        />
                    </a>

                    <p v-if="r.triage_notes" class="mt-4 rounded-2xl bg-foreground/5 p-4 text-sm text-foreground">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Triage notes</span>
                        <span class="mt-1 block whitespace-pre-line">{{ r.triage_notes }}</span>
                    </p>

                    <form
                        v-if="editing === r.id"
                        class="mt-4 space-y-3 border-t border-border/40 pt-4"
                        @submit.prevent="saveStatus(r.id)"
                    >
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="s in statuses"
                                :key="s.value"
                                type="button"
                                :class="
                                    cn(
                                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                                        transitionForm.status === s.value
                                            ? statusColor[s.value] + ' ring-2'
                                            : statusColor[s.value],
                                    )
                                "
                                @click="transitionForm.status = s.value"
                            >
                                {{ s.label }}
                            </button>
                        </div>
                        <textarea
                            v-model="transitionForm.triage_notes"
                            rows="3"
                            placeholder="Triage notes (optional)"
                            class="block w-full resize-none rounded-xl bg-background/70 px-4 py-2.5 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground/60 focus:bg-background"
                        />
                        <div class="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-xs text-muted-foreground transition-colors hover:bg-background hover:text-foreground"
                                @click="cancelEdit"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="transitionForm.processing || !transitionForm.status"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                            >
                                {{ transitionForm.processing ? 'Saving…' : 'Save' }}
                            </button>
                        </div>
                    </form>
                </article>
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center gap-3 rounded-3xl bg-muted/30 px-6 py-16 text-center"
            >
                <div class="inline-flex size-12 items-center justify-center rounded-full bg-background/80 text-muted-foreground">
                    <Bug class="size-5" />
                </div>
                <p class="text-base font-medium text-foreground">
                    {{ local.status ? 'No reports match this status.' : 'No bug reports yet.' }}
                </p>
                <p v-if="!local.status" class="max-w-md text-sm text-muted-foreground">
                    Staff can file one any time from the floating "Report a bug" button.
                </p>
                <button
                    v-if="local.status"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-muted/60 px-3 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                    @click="local.status = ''; apply()"
                >
                    <X class="size-3.5" />
                    Clear filter
                </button>
            </div>

            <nav
                v-if="reports.data.length && reports.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3"
            >
                <span class="text-xs tabular-nums text-muted-foreground">
                    Page {{ reports.current_page }} of {{ reports.last_page }}
                </span>
                <div class="flex items-center gap-1">
                    <component
                        v-for="(link, i) in reports.links"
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
