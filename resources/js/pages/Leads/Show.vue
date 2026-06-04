<script setup lang="ts">
import StatusPill from '@/components/StatusPill.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { statusVisual } from '@/lib/statusColors';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Lead, LeadStatus, Option } from '@/types/lead';
import { Head, useForm } from '@inertiajs/vue3';
import { Download, FileText, Mail, MapPin, Phone, ShieldCheck, User } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface LeadDocument {
    id: number;
    kind: string;
    description: string | null;
    original_filename: string | null;
    mime: string | null;
    size_bytes: number | null;
    created_at: string;
}

interface Guarantor {
    id: number;
    position: number;
    name: string;
    phone: string;
    email: string | null;
    address: string | null;
    occupation: string | null;
    relationship: string | null;
    signature_text: string | null;
    signed_at: string | null;
    documents: LeadDocument[];
}

interface DetailedLead extends Lead {
    documents: LeadDocument[];
    guarantors: Guarantor[];
}

interface Props {
    lead: DetailedLead;
    nextAllowed: Option<LeadStatus>[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItemType[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Leads', href: '/leads' },
    { title: props.lead.name, href: route('leads.show', props.lead.id) },
]);

const isTerminal = computed(() => props.nextAllowed.length === 0);

const selectedTransition = ref<LeadStatus | null>(null);
const transitionForm = useForm({
    status: '' as LeadStatus | '',
    reason: '',
});

function selectTransition(status: LeadStatus) {
    selectedTransition.value = status;
    transitionForm.status = status;
}

function cancelTransition() {
    selectedTransition.value = null;
    transitionForm.status = '';
    transitionForm.reason = '';
    transitionForm.clearErrors();
}

function submitTransition() {
    if (!transitionForm.status) return;
    transitionForm.post(route('leads.status', props.lead.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedTransition.value = null;
            transitionForm.reset('reason');
        },
    });
}

const leadTypeLabel: Record<string, string> = {
    work_and_pay: 'Work & Pay',
    buyer: 'Outright Buyer',
    renter: 'Renter',
    fleet_customer: 'Fleet Customer',
};

const docKindLabel: Record<string, string> = {
    selfie: 'Selfie',
    id_front: 'National ID, front',
    id_back: 'National ID, back',
    license_front: "Driver's licence, front",
    license_back: "Driver's licence, back",
    police_clearance: 'Police clearance',
    proof_of_tenancy: 'Proof of tenancy',
    utility_bill: 'Utility bill',
    bank_statement: 'Bank statement',
    other: 'Other',
};

function docTitle(d: LeadDocument): string {
    if (d.kind === 'other' && d.description) return d.description;
    return docKindLabel[d.kind] ?? d.kind;
}

function fileSizeKb(bytes: number | null | undefined): string {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function isImage(d: LeadDocument): boolean {
    return !!d.mime && d.mime.startsWith('image/');
}

const incomeDisplay = computed(() =>
    formatMoney(props.lead.monthly_income_minor, props.lead.monthly_income_currency ?? 'GHS'),
);

const downpaymentDisplay = computed(() =>
    formatMoney(props.lead.downpayment_minor, props.lead.downpayment_currency ?? 'GHS'),
);

const showStatusChanges = computed(() => props.lead.status_changes ?? []);

const allStatuses: LeadStatus[] = ['new', 'contacted', 'interview', 'qualified', 'converted', 'rejected'];

const statusOrderLabel: Record<LeadStatus, string> = {
    new: 'New',
    contacted: 'Contacted',
    interview: 'Interview',
    qualified: 'Qualified',
    converted: 'Converted',
    rejected: 'Rejected',
};
</script>

<template>
    <Head :title="`${lead.name} · Leads`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-4 sm:p-6 lg:p-8">
            <!-- Header -->
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                        Lead #{{ lead.id }} · {{ leadTypeLabel[lead.lead_type] ?? lead.lead_type }}
                    </p>
                    <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                        {{ lead.name }}
                    </h1>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <StatusPill :status="lead.status" />
                        <span class="text-xs text-muted-foreground" :title="fullDate(lead.created_at)">
                            Created {{ relativeTime(lead.created_at) }}
                        </span>
                    </div>
                </div>
            </header>

            <!-- Main grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-8">
                <!-- Identity column -->
                <section class="space-y-6 lg:col-span-8">
                    <article class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                            Contact
                        </h2>
                        <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                            <div>
                                <dt class="flex items-center gap-2 text-xs text-muted-foreground">
                                    <Phone class="size-3.5" />
                                    Phone
                                </dt>
                                <dd class="mt-1 font-medium tabular-nums text-foreground">
                                    <a :href="`tel:${lead.phone}`" class="hover:text-brand">{{ lead.phone }}</a>
                                </dd>
                            </div>
                            <div v-if="lead.email">
                                <dt class="flex items-center gap-2 text-xs text-muted-foreground">
                                    <Mail class="size-3.5" />
                                    Email
                                </dt>
                                <dd class="mt-1 font-medium text-foreground">
                                    <a :href="`mailto:${lead.email}`" class="hover:text-brand">{{ lead.email }}</a>
                                </dd>
                            </div>
                            <div v-if="lead.region">
                                <dt class="flex items-center gap-2 text-xs text-muted-foreground">
                                    <MapPin class="size-3.5" />
                                    Region
                                </dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.region }}</dd>
                            </div>
                            <div v-if="lead.assigned_to">
                                <dt class="flex items-center gap-2 text-xs text-muted-foreground">
                                    <User class="size-3.5" />
                                    Assigned to
                                </dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.assigned_to.name }}</dd>
                            </div>
                        </dl>
                    </article>

                    <article class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                            Profile
                        </h2>
                        <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                            <div v-if="lead.occupation">
                                <dt class="text-xs text-muted-foreground">Occupation</dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.occupation }}</dd>
                            </div>
                            <div v-if="lead.monthly_income_minor">
                                <dt class="text-xs text-muted-foreground">Monthly income</dt>
                                <dd class="mt-1 font-medium tabular-nums text-foreground">{{ incomeDisplay }}</dd>
                            </div>
                            <div v-if="lead.downpayment_minor">
                                <dt class="text-xs text-muted-foreground">Downpayment</dt>
                                <dd class="mt-1 font-medium tabular-nums text-foreground">{{ downpaymentDisplay }}</dd>
                            </div>
                            <div v-if="lead.emergency_contact_name">
                                <dt class="text-xs text-muted-foreground">Emergency contact</dt>
                                <dd class="mt-1 font-medium text-foreground">
                                    {{ lead.emergency_contact_name }}
                                    <span v-if="lead.emergency_contact_phone" class="ml-1 text-xs tabular-nums text-muted-foreground">
                                        · {{ lead.emergency_contact_phone }}
                                    </span>
                                </dd>
                            </div>
                            <div v-if="lead.vehicle_preference">
                                <dt class="text-xs text-muted-foreground">Vehicle of interest</dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.vehicle_label ?? lead.vehicle_preference }}</dd>
                            </div>
                            <div v-if="lead.source">
                                <dt class="text-xs text-muted-foreground">Source</dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.source }}</dd>
                            </div>
                        </dl>
                        <div v-if="lead.notes" class="mt-6 border-t border-border/40 pt-5">
                            <p class="text-xs text-muted-foreground">Notes</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-foreground">
                                {{ lead.notes }}
                            </p>
                        </div>
                    </article>

                    <!-- Signature -->
                    <article v-if="lead.signature_text" class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                            Signature
                        </h2>
                        <p class="mt-4 font-signature text-3xl leading-tight text-foreground sm:text-4xl">
                            {{ lead.signature_text }}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Signed {{ relativeTime(lead.signed_at) }}
                            <span v-if="lead.signed_at"> · {{ fullDate(lead.signed_at) }}</span>
                        </p>
                    </article>

                    <!-- Documents -->
                    <article v-if="lead.documents.length" class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                            Documents
                        </h2>
                        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <li v-for="d in lead.documents" :key="d.id">
                                <a
                                    :href="route('lead-documents.view', d.id)"
                                    target="_blank"
                                    rel="noopener"
                                    class="group block overflow-hidden rounded-2xl bg-background/60 transition-colors hover:bg-background"
                                >
                                    <div
                                        v-if="isImage(d)"
                                        class="relative aspect-[4/3] overflow-hidden bg-muted/40"
                                    >
                                        <img
                                            :src="route('lead-documents.view', d.id)"
                                            :alt="docTitle(d)"
                                            class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                            loading="lazy"
                                        />
                                    </div>
                                    <div
                                        v-else
                                        class="flex aspect-[4/3] items-center justify-center bg-muted/40 text-muted-foreground"
                                    >
                                        <FileText class="size-8" />
                                    </div>
                                    <div class="flex items-start gap-3 p-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-foreground">
                                                {{ docTitle(d) }}
                                            </p>
                                            <p class="mt-0.5 truncate text-xs text-muted-foreground">
                                                {{ d.original_filename ?? d.mime ?? '' }} · {{ fileSizeKb(d.size_bytes) }}
                                            </p>
                                        </div>
                                        <a
                                            :href="route('lead-documents.download', d.id)"
                                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                            :aria-label="`Download ${docTitle(d)}`"
                                            @click.stop
                                        >
                                            <Download class="size-4" />
                                        </a>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </article>

                    <!-- Guarantors -->
                    <article
                        v-for="g in lead.guarantors"
                        :key="g.id"
                        class="rounded-3xl bg-muted/30 p-6 sm:p-8"
                    >
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                                Guarantor {{ g.position }}
                            </h2>
                            <span v-if="g.signed_at" class="inline-flex items-center gap-1 text-[10px] uppercase tracking-wider text-muted-foreground">
                                <ShieldCheck class="size-3 text-brand-2" />
                                Signed
                            </span>
                        </div>
                        <h3 class="mt-3 text-xl font-medium tracking-tight text-foreground">
                            {{ g.name }}
                        </h3>
                        <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-muted-foreground">Phone</dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-foreground">
                                    <a :href="`tel:${g.phone}`" class="hover:text-brand">{{ g.phone }}</a>
                                </dd>
                            </div>
                            <div v-if="g.email">
                                <dt class="text-xs text-muted-foreground">Email</dt>
                                <dd class="mt-0.5 font-medium text-foreground">
                                    <a :href="`mailto:${g.email}`" class="hover:text-brand">{{ g.email }}</a>
                                </dd>
                            </div>
                            <div v-if="g.relationship">
                                <dt class="text-xs text-muted-foreground">Relationship</dt>
                                <dd class="mt-0.5 font-medium text-foreground">{{ g.relationship }}</dd>
                            </div>
                            <div v-if="g.occupation">
                                <dt class="text-xs text-muted-foreground">Occupation</dt>
                                <dd class="mt-0.5 font-medium text-foreground">{{ g.occupation }}</dd>
                            </div>
                            <div v-if="g.address" class="sm:col-span-2">
                                <dt class="text-xs text-muted-foreground">Address</dt>
                                <dd class="mt-0.5 whitespace-pre-line font-medium text-foreground">
                                    {{ g.address }}
                                </dd>
                            </div>
                        </dl>
                        <div v-if="g.signature_text" class="mt-5 border-t border-border/40 pt-4">
                            <p class="text-xs text-muted-foreground">Signature</p>
                            <p class="mt-1 font-signature text-2xl leading-tight text-foreground sm:text-3xl">
                                {{ g.signature_text }}
                            </p>
                        </div>
                        <div v-if="g.documents.length" class="mt-5">
                            <p class="text-xs text-muted-foreground">Documents</p>
                            <ul class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <li v-for="d in g.documents" :key="d.id">
                                    <a
                                        :href="route('guarantor-documents.view', d.id)"
                                        target="_blank"
                                        rel="noopener"
                                        class="group block overflow-hidden rounded-2xl bg-background/60 transition-colors hover:bg-background"
                                    >
                                        <div
                                            v-if="isImage(d)"
                                            class="relative aspect-[4/3] overflow-hidden bg-muted/40"
                                        >
                                            <img
                                                :src="route('guarantor-documents.view', d.id)"
                                                :alt="docTitle(d)"
                                                class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                                loading="lazy"
                                            />
                                        </div>
                                        <div
                                            v-else
                                            class="flex aspect-[4/3] items-center justify-center bg-muted/40 text-muted-foreground"
                                        >
                                            <FileText class="size-8" />
                                        </div>
                                        <div class="flex items-start gap-3 p-4">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-medium text-foreground">
                                                    {{ docTitle(d) }}
                                                </p>
                                                <p class="mt-0.5 truncate text-xs text-muted-foreground">
                                                    {{ d.original_filename ?? d.mime ?? '' }} · {{ fileSizeKb(d.size_bytes) }}
                                                </p>
                                            </div>
                                            <a
                                                :href="route('guarantor-documents.download', d.id)"
                                                class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                                :aria-label="`Download ${docTitle(d)}`"
                                                @click.stop
                                            >
                                                <Download class="size-4" />
                                            </a>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </article>
                </section>

                <!-- Status / actions column -->
                <aside class="space-y-6 lg:col-span-4">
                    <article class="rounded-3xl bg-muted/30 p-6">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                                Pipeline
                            </h2>
                            <span v-if="isTerminal" class="text-[10px] uppercase tracking-wider text-muted-foreground">
                                Terminal
                            </span>
                        </div>

                        <p class="mt-3 text-xs text-muted-foreground">Current</p>
                        <div class="mt-1.5">
                            <StatusPill :status="lead.status" />
                        </div>

                        <p class="mt-6 text-xs text-muted-foreground">Move to</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <button
                                v-for="s in allStatuses"
                                :key="s"
                                type="button"
                                :disabled="s === lead.status"
                                :class="
                                    cn(
                                        'group inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition-all',
                                        s === lead.status
                                            ? 'bg-foreground/5 text-muted-foreground cursor-default opacity-60'
                                            : selectedTransition === s
                                              ? statusVisual(s).pill + ' ring-2 ring-offset-2 ring-offset-muted/30'
                                              : statusVisual(s).pill + ' hover:translate-y-[-1px]',
                                    )
                                "
                                @click="s !== lead.status && selectTransition(s)"
                            >
                                <span
                                    :class="['inline-block size-1.5 rounded-full', statusVisual(s).dot]"
                                    aria-hidden="true"
                                />
                                {{ statusOrderLabel[s] }}
                            </button>
                        </div>

                        <form
                            v-if="selectedTransition !== null"
                            class="mt-6 space-y-4 border-t border-border/40 pt-5"
                            @submit.prevent="submitTransition"
                        >
                            <div>
                                <p class="text-xs text-muted-foreground">Confirm change</p>
                                <div class="mt-2 flex items-center gap-2 text-sm">
                                    <StatusPill :status="lead.status" size="sm" />
                                    <span class="text-muted-foreground">→</span>
                                    <StatusPill :status="selectedTransition" size="sm" />
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label for="reason" class="block text-xs font-medium text-foreground">
                                    Reason <span class="text-muted-foreground/70">(optional, but recommended)</span>
                                </label>
                                <textarea
                                    id="reason"
                                    v-model="transitionForm.reason"
                                    rows="3"
                                    placeholder="A note for the audit log."
                                    class="block w-full resize-none rounded-xl bg-background/70 px-4 py-2.5 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground/60 focus:bg-background"
                                />
                                <p v-if="transitionForm.errors.reason" class="text-xs text-destructive">
                                    {{ transitionForm.errors.reason }}
                                </p>
                            </div>
                            <p v-if="transitionForm.errors.status" class="text-xs text-destructive">
                                {{ transitionForm.errors.status }}
                            </p>
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="rounded-full px-3 py-1.5 text-xs text-muted-foreground transition-colors hover:bg-background hover:text-foreground"
                                    @click="cancelTransition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="transitionForm.processing"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                                >
                                    {{ transitionForm.processing ? 'Saving...' : 'Confirm change' }}
                                </button>
                            </div>
                        </form>
                    </article>
                </aside>
            </div>

            <!-- Timeline -->
            <section v-if="showStatusChanges.length" class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                    Timeline
                </h2>
                <ol class="mt-6 space-y-5">
                    <li
                        v-for="(c, i) in showStatusChanges"
                        :key="c.id"
                        class="relative flex gap-4"
                    >
                        <div class="flex flex-col items-center">
                            <span
                                :class="['inline-block size-2 rounded-full', statusVisual(c.to_status).dot]"
                                aria-hidden="true"
                            />
                            <span
                                v-if="i < showStatusChanges.length - 1"
                                class="mt-1 w-px flex-1 bg-border/60"
                                aria-hidden="true"
                            />
                        </div>
                        <div class="flex-1 pb-2">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span v-if="c.from_status" class="inline-flex items-center gap-2">
                                    <StatusPill :status="c.from_status" size="sm" />
                                    <span class="text-muted-foreground">→</span>
                                </span>
                                <StatusPill :status="c.to_status" size="sm" />
                            </div>
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                {{ c.changed_by?.name ?? 'System' }} ·
                                <span :title="fullDate(c.created_at)">{{ relativeTime(c.created_at) }}</span>
                            </p>
                            <p v-if="c.reason" class="mt-2 text-sm leading-relaxed text-foreground">
                                {{ c.reason }}
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>
    </AppLayout>
</template>
