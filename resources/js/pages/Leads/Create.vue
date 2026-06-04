<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { GHANA_REGIONS, LEAD_TYPE_META } from '@/lib/leadTypes';
import type { BreadcrumbItemType } from '@/types';
import type { LeadAssignee, LeadStatus, LeadType, Option } from '@/types/lead';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowRight, Check } from 'lucide-vue-next';
import { computed } from 'vue';

interface Vehicle { value: string; label: string; }

interface Props {
    leadTypes: Option<LeadType>[];
    statuses: Option<LeadStatus>[];
    assignableUsers: LeadAssignee[];
    defaultCurrency: string;
    vehicles: Vehicle[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Leads', href: '/leads' },
    { title: 'New', href: '/leads/create' },
];

const form = useForm({
    lead_type: '' as LeadType | '',
    name: '',
    phone: '',
    email: '',
    region: '',
    occupation: '',
    income_major: '' as string,
    downpayment_major: '' as string,
    vehicle_preference: '',
    notes: '',
    source: 'internal',
    status: 'new' as LeadStatus,
    assigned_to_user_id: '' as string | number,
});

const incomeMinor = computed(() => {
    if (form.income_major === '' || form.income_major === null) return null;
    const n = Number(form.income_major);
    if (Number.isNaN(n) || n < 0) return null;
    return Math.round(n * 100);
});

const downpaymentMinor = computed(() => {
    if (form.downpayment_major === '' || form.downpayment_major === null) return null;
    const n = Number(form.downpayment_major);
    if (Number.isNaN(n) || n < 0) return null;
    return Math.round(n * 100);
});

const intakeStatuses = computed(() =>
    props.statuses.filter((s) => ['new', 'contacted', 'interview'].includes(s.value)),
);

const orderedTypes = computed(() =>
    props.leadTypes.map((t) => ({ ...t, meta: LEAD_TYPE_META[t.value] })),
);

function submit() {
    form
        .transform((data) => ({
            lead_type: data.lead_type,
            name: data.name,
            phone: data.phone,
            email: data.email || null,
            region: data.region || null,
            occupation: data.occupation || null,
            monthly_income_minor: incomeMinor.value,
            monthly_income_currency: props.defaultCurrency,
            downpayment_minor: downpaymentMinor.value,
            downpayment_currency: props.defaultCurrency,
            vehicle_preference: data.vehicle_preference || null,
            notes: data.notes || null,
            source: data.source || 'internal',
            status: data.status,
            assigned_to_user_id: data.assigned_to_user_id || null,
        }))
        .post(route('leads.store'), {
            preserveScroll: true,
        });
}
</script>

<template>
    <Head title="New lead" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-8 p-4 sm:p-6 lg:p-8">
            <header>
                <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                    Intake
                </p>
                <h1 class="mt-1.5 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">
                    New lead
                </h1>
                <p class="mt-2 max-w-xl text-sm text-muted-foreground">
                    Logging a walk-in, phone, or WhatsApp lead. Anything you can capture here saves a callback later.
                </p>
            </header>

            <form class="space-y-10" @submit.prevent="submit">
                <!-- Lead type -->
                <fieldset>
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 01 · What kind of lead is this?
                    </legend>
                    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-4" role="radiogroup">
                        <button
                            v-for="t in orderedTypes"
                            :key="t.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.lead_type === t.value"
                            :class="[
                                'group relative flex flex-col items-start justify-between rounded-2xl bg-muted/40 p-4 text-left transition-all hover:bg-muted/70 sm:p-5',
                                'min-h-[120px] sm:min-h-[140px]',
                                form.lead_type === t.value
                                    ? 'bg-brand/10 ring-2 ring-brand'
                                    : 'ring-1 ring-transparent',
                            ]"
                            @click="form.lead_type = t.value"
                        >
                            <div
                                :class="[
                                    'text-2xl font-medium tracking-tightest tabular-nums transition-colors sm:text-3xl',
                                    form.lead_type === t.value ? 'text-brand' : 'text-foreground/70 group-hover:text-foreground',
                                ]"
                            >
                                {{ t.meta.numeral }}
                            </div>
                            <div class="text-sm font-medium tracking-tight text-foreground">
                                {{ t.label }}
                            </div>
                            <span
                                v-if="form.lead_type === t.value"
                                class="absolute right-3 top-3 inline-flex size-5 items-center justify-center rounded-full bg-brand text-brand-foreground"
                            >
                                <Check class="size-3" />
                            </span>
                        </button>
                    </div>
                    <p v-if="form.errors.lead_type" class="mt-3 text-xs text-destructive">{{ form.errors.lead_type }}</p>
                </fieldset>

                <!-- Contact -->
                <fieldset class="space-y-6">
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 02 · Their details
                    </legend>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="name" class="block text-xs font-medium text-foreground">Full name</label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                placeholder="Ama Boateng"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            />
                            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <label for="phone" class="block text-xs font-medium text-foreground">Phone</label>
                            <input
                                id="phone"
                                v-model="form.phone"
                                type="tel"
                                placeholder="+233 24 000 0000"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            />
                            <p v-if="form.errors.phone" class="text-xs text-destructive">{{ form.errors.phone }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="email" class="block text-xs font-medium text-foreground">
                                Email <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                placeholder="ama@example.com"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            />
                        </div>
                        <div class="space-y-2">
                            <label for="region" class="block text-xs font-medium text-foreground">
                                Region <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <select
                                id="region"
                                v-model="form.region"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            >
                                <option value="">Select a region</option>
                                <option v-for="r in GHANA_REGIONS" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="occupation" class="block text-xs font-medium text-foreground">
                                Occupation <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <input
                                id="occupation"
                                v-model="form.occupation"
                                type="text"
                                placeholder="Trader, driver, teacher…"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            />
                        </div>
                        <div class="space-y-2">
                            <label for="income" class="block text-xs font-medium text-foreground">
                                Monthly income <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-4 inline-flex items-center text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                    {{ defaultCurrency }}
                                </span>
                                <input
                                    id="income"
                                    v-model="form.income_major"
                                    type="number"
                                    inputmode="decimal"
                                    min="0"
                                    step="50"
                                    placeholder="0"
                                    class="block w-full rounded-xl bg-muted/40 px-4 py-3 pl-14 text-sm tabular-nums text-foreground focus:bg-muted/70"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="downpayment" class="flex items-center justify-between text-xs font-medium text-foreground">
                            <span>Downpayment <span class="text-muted-foreground/70">(optional)</span></span>
                            <span class="text-[10px] uppercase tracking-wider text-muted-foreground">
                                W&amp;P min GHS 10,000
                            </span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 inline-flex items-center text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                {{ defaultCurrency }}
                            </span>
                            <input
                                id="downpayment"
                                v-model="form.downpayment_major"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                step="100"
                                placeholder="0"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 pl-14 text-sm tabular-nums text-foreground focus:bg-muted/70"
                            />
                        </div>
                    </div>
                </fieldset>

                <!-- Interest + staff context -->
                <fieldset class="space-y-6">
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 03 · Internal context
                    </legend>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="vehicle" class="block text-xs font-medium text-foreground">
                                Vehicle of interest <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <select
                                id="vehicle"
                                v-model="form.vehicle_preference"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            >
                                <option value="" disabled hidden>Pick from inventory</option>
                                <option v-for="v in vehicles" :key="v.value" :value="v.value">{{ v.label }}</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label for="source" class="block text-xs font-medium text-foreground">Source</label>
                            <input
                                id="source"
                                v-model="form.source"
                                type="text"
                                placeholder="walk-in, whatsapp, referral…"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="block text-xs font-medium text-foreground">Initial status</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="s in intakeStatuses"
                                    :key="s.value"
                                    type="button"
                                    :class="[
                                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-medium transition-colors',
                                        form.status === s.value
                                            ? 'bg-brand text-brand-foreground'
                                            : 'bg-muted/40 text-foreground hover:bg-muted/70',
                                    ]"
                                    @click="form.status = s.value"
                                >
                                    {{ s.label }}
                                </button>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label for="assigned" class="block text-xs font-medium text-foreground">
                                Assign to <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <select
                                id="assigned"
                                v-model="form.assigned_to_user_id"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="u in assignableUsers" :key="u.id" :value="u.id">{{ u.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="notes" class="block text-xs font-medium text-foreground">
                            Notes <span class="text-muted-foreground/70">(optional)</span>
                        </label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="4"
                            placeholder="Walk-in context, follow-up plan, anything we should remember."
                            class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm leading-relaxed text-foreground focus:bg-muted/70"
                        />
                    </div>
                </fieldset>

                <!-- Submit -->
                <div class="flex items-center justify-end gap-3 border-t border-border/40 pt-8">
                    <button
                        type="submit"
                        :disabled="form.processing || !form.lead_type"
                        class="group inline-flex items-center gap-2 rounded-full bg-brand px-5 py-3 text-sm font-medium text-brand-foreground transition-all hover:translate-y-[-1px] disabled:opacity-50 disabled:hover:translate-y-0"
                    >
                        <span v-if="!form.processing">Create lead</span>
                        <span v-else class="inline-flex items-center gap-2">
                            <span class="size-1.5 animate-pulse rounded-full bg-brand-foreground" />
                            Saving…
                        </span>
                        <ArrowRight v-if="!form.processing" class="size-4 transition-transform group-hover:translate-x-0.5" />
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
