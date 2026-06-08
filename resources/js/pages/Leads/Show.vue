<script setup lang="ts">
import StatusPill from '@/components/StatusPill.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { can, canWriteLeads } from '@/lib/permissions';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { statusVisual } from '@/lib/statusColors';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType, SharedData } from '@/types';
import type { Lead, LeadStatus, Option } from '@/types/lead';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, ArrowUp, ChevronDown, Download, FileText, Loader2, Mail, MapPin, Phone, Search, ShieldCheck, User, X } from 'lucide-vue-next';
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

interface AssignableVehicle {
    ulid: string;
    label: string;
    color: string | null;
    vin: string | null;
    registration_number: string | null;
    price_minor: number | null;
    work_and_pay_price_minor: number | null;
    price_currency: string;
}

interface Props {
    lead: DetailedLead;
    nextAllowed: Option<LeadStatus>[];
    assignableVehicles: AssignableVehicle[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItemType[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Leads', href: '/leads' },
    { title: props.lead.name, href: route('leads.show', props.lead.ulid) },
]);

const isTerminal = computed(() => props.nextAllowed.length === 0);

const page = usePage<SharedData>();
const canWrite = computed(() => canWriteLeads(page.props.auth?.user));
const canConvert = computed(() => can(page.props.auth?.user, 'leads.convert'));

const convertOpen = ref(false);
const convertFrequency = ref<'weekly' | 'biweekly' | 'monthly'>('weekly');
const convertAmountMajor = ref<number | null>(null);
const convertDownpaymentMajor = ref<number | null>(null);
const converting = ref(false);

const FREQUENCY_DAYS: Record<'weekly' | 'biweekly' | 'monthly', number> = {
    weekly: 7,
    biweekly: 14,
    monthly: 30,
};

const wpVehiclePrice = computed<number>(() => Number((props.lead as DetailedLead).vehicle?.work_and_pay_price_minor ?? 0));
const wpLeadDownpayment = computed<number>(() => Number((props.lead as DetailedLead).downpayment_minor ?? 0));
const wpDownpayment = computed<number>(() => {
    if (convertDownpaymentMajor.value !== null && convertDownpaymentMajor.value >= 0) {
        return Math.round(convertDownpaymentMajor.value * 100);
    }
    return wpLeadDownpayment.value;
});
const wpRemaining = computed<number>(() => Math.max(0, wpVehiclePrice.value - wpDownpayment.value));
const wpCurrency = computed<string>(() => (props.lead as DetailedLead).vehicle?.currency_code ?? 'GHS');

const wpDerivedCount = computed<number | null>(() => {
    if (!convertAmountMajor.value || convertAmountMajor.value <= 0) return null;
    const perMinor = Math.round(convertAmountMajor.value * 100);
    if (perMinor <= 0) return null;
    if (wpRemaining.value === 0) return 1;
    return Math.min(520, Math.ceil(wpRemaining.value / perMinor));
});

const wpDerivedDurationLabel = computed<string | null>(() => {
    const n = wpDerivedCount.value;
    if (!n) return null;
    const days = n * FREQUENCY_DAYS[convertFrequency.value];
    const months = Math.max(1, Math.round(days / 30));
    const monthLabel = `${months} ${months === 1 ? 'month' : 'months'}`;
    if (days < 365) {
        return monthLabel;
    }
    const years = (days / 365).toFixed(1).replace(/\.0$/, '');
    return `${monthLabel} (~${years} ${years === '1' ? 'year' : 'years'})`;
});

const wpFinalDelta = computed<number | null>(() => {
    const n = wpDerivedCount.value;
    if (!n || !convertAmountMajor.value) return null;
    const perMinor = Math.round(convertAmountMajor.value * 100);
    const totalIfEven = perMinor * n;
    return totalIfEven - wpRemaining.value;
});

const vehicleForm = useForm({ vehicle_ulid: '' });
const vehicleQuery = ref('');
const manuallyExpanded = ref<Set<string>>(new Set());

interface VehicleGroup {
    key: string;
    label: string;
    units: AssignableVehicle[];
}

const filteredVehicles = computed<AssignableVehicle[]>(() => {
    const q = vehicleQuery.value.trim().toLowerCase();
    if (!q) return props.assignableVehicles;
    return props.assignableVehicles.filter((v) => {
        const haystack = [v.label, v.color ?? '', v.vin ?? '', v.registration_number ?? ''].join(' ').toLowerCase();
        return haystack.includes(q);
    });
});

const vehicleGroups = computed<VehicleGroup[]>(() => {
    const map = new Map<string, VehicleGroup>();
    for (const v of filteredVehicles.value) {
        if (!map.has(v.label)) map.set(v.label, { key: v.label, label: v.label, units: [] });
        map.get(v.label)!.units.push(v);
    }
    return Array.from(map.values());
});

function isExpanded(group: VehicleGroup): boolean {
    if (vehicleQuery.value.trim() !== '') return true;
    if (manuallyExpanded.value.has(group.key)) return true;
    return group.units.some((u) => u.ulid === vehicleForm.vehicle_ulid);
}

function toggleGroup(group: VehicleGroup) {
    if (vehicleQuery.value.trim() !== '') return;
    const next = new Set(manuallyExpanded.value);
    if (next.has(group.key)) next.delete(group.key);
    else next.add(group.key);
    manuallyExpanded.value = next;
}

function pickVehicle(ulid: string) {
    vehicleForm.vehicle_ulid = vehicleForm.vehicle_ulid === ulid ? '' : ulid;
}

function submitVehicle() {
    if (!vehicleForm.vehicle_ulid) return;
    vehicleForm.post(route('leads.assign-vehicle', props.lead.ulid), {
        preserveScroll: true,
        onSuccess: () => {
            vehicleForm.reset();
            vehicleQuery.value = '';
        },
    });
}

const unassigning = ref(false);

function unassignVehicle() {
    unassigning.value = true;
    router.delete(route('leads.unassign-vehicle', props.lead.ulid), {
        preserveScroll: true,
        onFinish: () => {
            unassigning.value = false;
        },
    });
}

function openConvert() {
    if (props.lead.lead_type === 'work_and_pay') {
        convertDownpaymentMajor.value = wpLeadDownpayment.value / 100;
        convertOpen.value = true;
    } else {
        confirmConvert();
    }
}

function confirmConvert() {
    converting.value = true;
    router.post(
        route('leads.convert', props.lead.ulid),
        props.lead.lead_type === 'work_and_pay'
            ? {
                  frequency: convertFrequency.value,
                  installment_amount_major: convertAmountMajor.value ?? undefined,
                  downpayment_major: convertDownpaymentMajor.value ?? undefined,
              }
            : {},
        {
            onFinish: () => {
                converting.value = false;
                convertOpen.value = false;
            },
        },
    );
}

const selectedTransition = ref<LeadStatus | null>(null);

// (convert dialog state declared above, near canConvert)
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
    transitionForm.post(route('leads.status', props.lead.ulid), {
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

const incomeDisplay = computed(() => formatMoney(props.lead.monthly_income_minor, props.lead.monthly_income_currency ?? 'GHS'));

const downpaymentDisplay = computed(() => formatMoney(props.lead.downpayment_minor, props.lead.downpayment_currency ?? 'GHS'));

const showDownpaymentTopUp = ref(false);
const downpaymentTopUpForm = useForm({ amount_major: 0 });

function openDownpaymentTopUp() {
    downpaymentTopUpForm.reset();
    showDownpaymentTopUp.value = true;
}

function submitDownpaymentTopUp() {
    downpaymentTopUpForm.post(route('leads.downpayment.top-up', props.lead.ulid), {
        preserveScroll: true,
        onSuccess: () => {
            showDownpaymentTopUp.value = false;
            downpaymentTopUpForm.reset();
        },
    });
}

const showStatusChanges = computed(() => props.lead.status_changes ?? []);

const transitionOptions = computed<LeadStatus[]>(() => {
    const allowed = new Set<LeadStatus>(props.nextAllowed.map((o) => o.value));
    allowed.add(props.lead.status);
    return (['new', 'contacted', 'interview', 'qualified', 'rejected'] as LeadStatus[]).filter((s) => allowed.has(s));
});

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
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Contact</h2>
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
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Profile</h2>
                        <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                            <div v-if="lead.occupation">
                                <dt class="text-xs text-muted-foreground">Occupation</dt>
                                <dd class="mt-1 font-medium text-foreground">{{ lead.occupation }}</dd>
                            </div>
                            <div v-if="lead.monthly_income_minor">
                                <dt class="text-xs text-muted-foreground">Monthly income</dt>
                                <dd class="mt-1 font-medium tabular-nums text-foreground">{{ incomeDisplay }}</dd>
                            </div>
                            <div v-if="lead.downpayment_minor || (canConvert && lead.status !== 'converted')">
                                <dt class="text-xs text-muted-foreground">Downpayment</dt>
                                <dd class="mt-1 flex items-center gap-3">
                                    <span class="text-lg font-medium tabular-nums text-foreground">
                                        {{ lead.downpayment_minor ? downpaymentDisplay : '—' }}
                                    </span>
                                    <button
                                        v-if="canConvert && lead.status !== 'converted'"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-full bg-brand px-2.5 py-1 text-[11px] font-semibold text-brand-foreground shadow-sm transition-opacity hover:opacity-90"
                                        @click="openDownpaymentTopUp"
                                    >
                                        <ArrowUp class="size-3" />
                                        Top up
                                    </button>
                                </dd>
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
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Signature</h2>
                        <p class="font-signature mt-4 text-3xl leading-tight text-foreground sm:text-4xl">
                            {{ lead.signature_text }}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Signed {{ relativeTime(lead.signed_at) }}
                            <span v-if="lead.signed_at"> · {{ fullDate(lead.signed_at) }}</span>
                        </p>
                    </article>

                    <!-- Documents -->
                    <article v-if="lead.documents.length" class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Documents</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <li v-for="d in lead.documents" :key="d.id">
                                <a
                                    :href="route('lead-documents.view', d.ulid)"
                                    target="_blank"
                                    rel="noopener"
                                    class="group block overflow-hidden rounded-2xl bg-background/60 transition-colors hover:bg-background"
                                >
                                    <div v-if="isImage(d)" class="relative aspect-[4/3] overflow-hidden bg-muted/40">
                                        <img
                                            :src="route('lead-documents.view', d.ulid)"
                                            :alt="docTitle(d)"
                                            class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                            loading="lazy"
                                        />
                                    </div>
                                    <div v-else class="flex aspect-[4/3] items-center justify-center bg-muted/40 text-muted-foreground">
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
                                            :href="route('lead-documents.download', d.ulid)"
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
                    <article v-for="g in lead.guarantors" :key="g.id" class="rounded-3xl bg-muted/30 p-6 sm:p-8">
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Guarantor {{ g.position }}</h2>
                            <span
                                v-if="g.signed_at"
                                class="inline-flex items-center gap-1 text-[10px] uppercase tracking-wider text-muted-foreground"
                            >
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
                            <p class="font-signature mt-1 text-2xl leading-tight text-foreground sm:text-3xl">
                                {{ g.signature_text }}
                            </p>
                        </div>
                        <div v-if="g.documents.length" class="mt-5">
                            <p class="text-xs text-muted-foreground">Documents</p>
                            <ul class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <li v-for="d in g.documents" :key="d.id">
                                    <a
                                        :href="route('guarantor-documents.view', d.ulid)"
                                        target="_blank"
                                        rel="noopener"
                                        class="group block overflow-hidden rounded-2xl bg-background/60 transition-colors hover:bg-background"
                                    >
                                        <div v-if="isImage(d)" class="relative aspect-[4/3] overflow-hidden bg-muted/40">
                                            <img
                                                :src="route('guarantor-documents.view', d.ulid)"
                                                :alt="docTitle(d)"
                                                class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                                loading="lazy"
                                            />
                                        </div>
                                        <div v-else class="flex aspect-[4/3] items-center justify-center bg-muted/40 text-muted-foreground">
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
                                                :href="route('guarantor-documents.download', d.ulid)"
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
                <aside v-if="canWrite" class="space-y-6 lg:col-span-4">
                    <article v-if="canConvert && lead.status !== 'converted'" class="space-y-3 rounded-3xl bg-brand/5 p-6 ring-1 ring-brand/30">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">Convert lead</p>
                            <p class="mt-1.5 text-sm text-foreground">
                                {{
                                    lead.lead_type === 'work_and_pay'
                                        ? 'Sign this driver into a Work & Pay contract.'
                                        : lead.lead_type === 'buyer'
                                          ? 'Close as an outright sale.'
                                          : lead.lead_type === 'renter'
                                            ? 'Spin up a rental agreement.'
                                            : 'Register as a fleet customer.'
                                }}
                            </p>
                        </div>

                        <form
                            v-if="!lead.vehicle_id"
                            class="space-y-3 border-t border-brand/20 pt-3"
                            @submit.prevent="submitVehicle"
                        >
                            <div class="flex items-baseline justify-between gap-2">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted-foreground">
                                    Assign vehicle
                                </p>
                                <p class="text-[10px] tabular-nums text-muted-foreground">
                                    {{ filteredVehicles.length }} / {{ assignableVehicles.length }}
                                </p>
                            </div>

                            <p v-if="assignableVehicles.length === 0" class="text-[11px] text-muted-foreground">
                                No available vehicles in inventory. Add one in Inventory.
                            </p>

                            <template v-else>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                    <input
                                        v-model="vehicleQuery"
                                        type="search"
                                        placeholder="Search make, VIN, plate…"
                                        class="block w-full rounded-full bg-background/80 py-2 pl-9 pr-3 text-xs text-foreground ring-1 ring-border/60 placeholder:text-muted-foreground/60 focus:outline-none focus:ring-2 focus:ring-brand/50"
                                    />
                                </div>

                                <ul class="max-h-80 space-y-2 overflow-y-auto pr-1">
                                    <li v-for="group in vehicleGroups" :key="group.key" class="rounded-2xl bg-background/60 ring-1 ring-border/40">
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left"
                                            @click="toggleGroup(group)"
                                        >
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-foreground">{{ group.label }}</p>
                                                <p class="text-[10px] uppercase tracking-wider text-muted-foreground">
                                                    {{ group.units.length }} {{ group.units.length === 1 ? 'unit' : 'units' }}
                                                </p>
                                            </div>
                                            <ChevronDown
                                                :class="cn('size-4 shrink-0 text-muted-foreground transition-transform', isExpanded(group) && 'rotate-180')"
                                            />
                                        </button>

                                        <ul v-if="isExpanded(group)" class="space-y-1.5 border-t border-border/40 p-2">
                                            <li v-for="v in group.units" :key="v.ulid">
                                                <button
                                                    type="button"
                                                    :class="
                                                        cn(
                                                            'block w-full cursor-pointer rounded-xl border bg-background/80 p-2.5 text-left transition-all',
                                                            vehicleForm.vehicle_ulid === v.ulid
                                                                ? 'border-brand ring-2 ring-brand/40'
                                                                : 'border-border/60 hover:border-foreground/40',
                                                        )
                                                    "
                                                    @click="pickVehicle(v.ulid)"
                                                >
                                                    <div class="flex items-start justify-between gap-2">
                                                        <div class="min-w-0 space-y-0.5">
                                                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-[11px] font-mono text-foreground">
                                                                <span v-if="v.vin">{{ v.vin }}</span>
                                                                <span v-if="v.registration_number" class="text-muted-foreground">{{ v.registration_number }}</span>
                                                                <span v-if="!v.vin && !v.registration_number" class="italic text-muted-foreground">No VIN / plate</span>
                                                            </div>
                                                            <p v-if="v.color" class="text-[11px] text-muted-foreground">{{ v.color }}</p>
                                                        </div>
                                                        <div class="shrink-0 text-right">
                                                            <p v-if="v.work_and_pay_price_minor !== null" class="text-[11px] font-medium tabular-nums text-foreground">
                                                                {{ formatMoney(v.work_and_pay_price_minor, v.price_currency) }}
                                                            </p>
                                                            <p class="text-[9px] uppercase tracking-wider text-muted-foreground">W&amp;P</p>
                                                        </div>
                                                    </div>
                                                </button>
                                            </li>
                                        </ul>
                                    </li>
                                    <li v-if="vehicleGroups.length === 0" class="rounded-2xl bg-background/40 px-3 py-4 text-center text-[11px] text-muted-foreground">
                                        No matches.
                                    </li>
                                </ul>
                            </template>

                            <p v-if="vehicleForm.errors.vehicle_ulid" class="text-[11px] text-destructive">
                                {{ vehicleForm.errors.vehicle_ulid }}
                            </p>

                            <button
                                type="submit"
                                :disabled="!vehicleForm.vehicle_ulid || vehicleForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-3.5 py-1.5 text-xs font-medium text-background transition-opacity hover:opacity-90 disabled:opacity-40"
                            >
                                Assign
                            </button>
                        </form>

                        <div v-if="lead.vehicle_id && lead.vehicle" class="space-y-2 border-t border-brand/20 pt-3">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted-foreground">Assigned vehicle</p>
                            <div class="rounded-2xl bg-background/80 p-3 ring-1 ring-border/60">
                                <p class="text-sm font-medium text-foreground">
                                    {{ lead.vehicle.year_made }} {{ lead.vehicle.make }} {{ lead.vehicle.model }}
                                    <span v-if="lead.vehicle.trim" class="text-muted-foreground">{{ lead.vehicle.trim }}</span>
                                </p>
                                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] font-mono text-muted-foreground">
                                    <span v-if="lead.vehicle.vin">VIN {{ lead.vehicle.vin }}</span>
                                    <span v-if="lead.vehicle.registration_number">{{ lead.vehicle.registration_number }}</span>
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="unassigning"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground transition-colors hover:text-destructive disabled:opacity-40"
                                @click="unassignVehicle"
                            >
                                <X class="size-3" />
                                {{ unassigning ? 'Unassigning…' : 'Unassign or change' }}
                            </button>
                        </div>

                        <button
                            type="button"
                            :disabled="!lead.vehicle_id || convertOpen"
                            class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-40"
                            @click="openConvert"
                        >
                            <ArrowRight class="size-3.5" />
                            Convert
                        </button>
                    </article>

                    <article class="rounded-3xl bg-muted/30 p-6">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Pipeline</h2>
                            <span v-if="isTerminal" class="text-[10px] uppercase tracking-wider text-muted-foreground"> Terminal </span>
                        </div>

                        <p class="mt-3 text-xs text-muted-foreground">Current</p>
                        <div class="mt-1.5">
                            <StatusPill :status="lead.status" />
                        </div>

                        <p class="mt-6 text-xs text-muted-foreground">Move to</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <button
                                v-for="s in transitionOptions"
                                :key="s"
                                type="button"
                                :disabled="s === lead.status"
                                :class="
                                    cn(
                                        'group inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition-all',
                                        s === lead.status
                                            ? 'cursor-default bg-foreground/5 text-muted-foreground opacity-60'
                                            : selectedTransition === s
                                              ? statusVisual(s).pill + ' ring-2 ring-offset-2 ring-offset-muted/30'
                                              : statusVisual(s).pill + ' hover:translate-y-[-1px]',
                                    )
                                "
                                @click="s !== lead.status && selectTransition(s)"
                            >
                                <span :class="['inline-block size-1.5 rounded-full', statusVisual(s).dot]" aria-hidden="true" />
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
                <h2 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Timeline</h2>
                <ol class="mt-6 space-y-5">
                    <li v-for="(c, i) in showStatusChanges" :key="c.id" class="relative flex gap-4">
                        <div class="flex flex-col items-center">
                            <span :class="['inline-block size-2 rounded-full', statusVisual(c.to_status).dot]" aria-hidden="true" />
                            <span v-if="i < showStatusChanges.length - 1" class="mt-1 w-px flex-1 bg-border/60" aria-hidden="true" />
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

        <!-- Convert dialog (W&P) -->
        <transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="convertOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4 backdrop-blur-sm"
                @click.self="convertOpen = false"
            >
                <div class="w-full max-w-md rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Work & Pay conversion</p>
                            <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">Set the installment plan</h2>
                            <p class="mt-1 text-xs text-muted-foreground">
                                A contract + payment schedule will be created and the vehicle reassigned to this driver.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            @click="convertOpen = false"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <div class="mt-6 space-y-4">
                        <div class="rounded-2xl bg-muted/40 p-4">
                            <div class="flex items-baseline justify-between text-xs text-muted-foreground">
                                <span>Work &amp; Pay price</span>
                                <span class="font-medium tabular-nums text-foreground">{{ formatMoney(wpVehiclePrice, wpCurrency) }}</span>
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-3 text-xs">
                                <span class="text-muted-foreground">Downpayment received</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-muted-foreground">{{ wpCurrency }}</span>
                                    <input
                                        v-model.number="convertDownpaymentMajor"
                                        type="number"
                                        min="0"
                                        step="1"
                                        class="w-28 rounded-lg bg-background/80 px-2.5 py-1.5 text-right text-xs tabular-nums text-foreground ring-1 ring-border/60 focus:outline-none focus:ring-2 focus:ring-brand/40"
                                    />
                                </div>
                            </div>
                            <p v-if="(convertDownpaymentMajor ?? 0) * 100 !== wpLeadDownpayment" class="text-[10px] text-muted-foreground">
                                On confirm, the lead's downpayment will be updated from {{ formatMoney(wpLeadDownpayment, wpCurrency) }} to this value.
                            </p>
                            <div class="mt-2 flex items-baseline justify-between border-t border-border/40 pt-2 text-xs">
                                <span class="font-medium text-foreground">Balance to amortize</span>
                                <span class="font-medium tabular-nums text-foreground">{{ formatMoney(wpRemaining, wpCurrency) }}</span>
                            </div>
                        </div>

                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Frequency</span>
                            <select v-model="convertFrequency" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground">
                                <option value="weekly">Weekly</option>
                                <option value="biweekly">Every two weeks</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </label>

                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Amount per installment ({{ wpCurrency }})</span>
                            <input
                                v-model.number="convertAmountMajor"
                                type="number"
                                min="1"
                                step="1"
                                placeholder="e.g. 500"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums text-foreground placeholder:text-muted-foreground/60"
                            />
                            <p class="text-[11px] text-muted-foreground">What the driver pays at each {{ convertFrequency }} touchpoint. We derive the count.</p>
                        </label>

                        <div v-if="wpDerivedCount" class="rounded-2xl bg-brand/10 p-4 ring-1 ring-brand/20">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Projected schedule</p>
                            <div class="mt-2 grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <p class="text-muted-foreground">Installments</p>
                                    <p class="mt-0.5 text-base font-medium tabular-nums text-foreground">{{ wpDerivedCount }}</p>
                                </div>
                                <div>
                                    <p class="text-muted-foreground">Duration</p>
                                    <p class="mt-0.5 text-base font-medium tabular-nums text-foreground">{{ wpDerivedDurationLabel }}</p>
                                </div>
                            </div>
                            <p v-if="wpFinalDelta !== null && wpFinalDelta > 0" class="mt-3 text-[11px] text-muted-foreground">
                                The last payment will be smaller by {{ formatMoney(wpFinalDelta, wpCurrency) }} to settle the balance exactly.
                            </p>
                        </div>
                        <p v-else-if="convertAmountMajor !== null && convertAmountMajor <= 0" class="text-[11px] text-destructive">
                            Enter an amount greater than zero.
                        </p>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-border/40 pt-5">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1.5 text-xs text-muted-foreground hover:bg-muted hover:text-foreground"
                            @click="convertOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            :disabled="converting || !wpDerivedCount"
                            class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-40"
                            @click="confirmConvert"
                        >
                            <Loader2 v-if="converting" class="size-3 animate-spin" />
                            <ArrowRight v-else class="size-3.5" />
                            Convert &amp; create contract
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showDownpaymentTopUp"
                class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4 backdrop-blur-sm"
                @click.self="showDownpaymentTopUp = false"
            >
                <div class="w-full max-w-sm rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Downpayment</p>
                            <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">Record top-up</h2>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Adds to the recorded downpayment. Current: {{ downpaymentDisplay }}.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                            @click="showDownpaymentTopUp = false"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <form class="mt-6 space-y-4" @submit.prevent="submitDownpaymentTopUp">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Amount ({{ lead.downpayment_currency ?? lead.monthly_income_currency ?? 'GHS' }})</span>
                            <input
                                v-model.number="downpaymentTopUpForm.amount_major"
                                type="number"
                                min="1"
                                step="1"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums text-foreground placeholder:text-muted-foreground/60"
                            />
                            <p v-if="downpaymentTopUpForm.errors.amount_major" class="text-xs text-destructive">
                                {{ downpaymentTopUpForm.errors.amount_major }}
                            </p>
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t border-border/40 pt-4">
                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-xs text-muted-foreground hover:bg-muted hover:text-foreground"
                                @click="showDownpaymentTopUp = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="downpaymentTopUpForm.processing || downpaymentTopUpForm.amount_major <= 0"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground hover:opacity-90 disabled:opacity-40"
                            >
                                <Loader2 v-if="downpaymentTopUpForm.processing" class="size-3 animate-spin" />
                                Save top-up
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>
    </AppLayout>
</template>
