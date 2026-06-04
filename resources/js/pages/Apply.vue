<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { GHANA_REGIONS, LEAD_TYPE_META } from '@/lib/leadTypes';
import type { SharedData } from '@/types';
import type { LeadType, Option } from '@/types/lead';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, Check, ShieldCheck } from 'lucide-vue-next';
import { computed, nextTick } from 'vue';

interface Props {
    leadTypes: Option<LeadType>[];
    defaultCurrency: string;
    vehicles: { value: string; label: string }[];
}

const props = defineProps<Props>();

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name ?? 'Mobility');

const form = useForm({
    lead_type: '' as LeadType | '',
    name: '',
    phone: '',
    email: '',
    region: '',
    vehicle_preference: '',
    notes: '',
    source: 'web',
});

function submit() {
    form
        .transform((data) => ({
            lead_type: data.lead_type,
            name: data.name,
            phone: data.phone,
            email: data.email || null,
            region: data.region || null,
            vehicle_preference: data.vehicle_preference || null,
            notes: data.notes || null,
            source: data.source,
        }))
        .post(route('get-started.store'), {
            onError: () => {
                const firstError = Object.keys(form.errors)[0];
                if (firstError) {
                    const el = document.querySelector(`[name="${firstError}"]`) as HTMLElement | null;
                    el?.focus();
                    el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            },
        });
}

function chooseType(t: LeadType) {
    form.lead_type = t;
    nextTick(() => document.getElementById('field-name')?.focus());
}

const orderedTypes = computed(() =>
    props.leadTypes.map((t) => ({
        ...t,
        meta: LEAD_TYPE_META[t.value],
    })),
);
</script>

<template>
    <Head :title="`Get started · ${brandName}`" />

    <MarketingLayout>
        <!-- COMPACT INTRO + IMAGE -->
        <section class="border-b border-border/40">
            <div class="mx-auto grid max-w-7xl grid-cols-12 gap-y-8 px-4 py-10 sm:gap-y-10 sm:px-6 sm:py-14 lg:gap-x-10 lg:px-10 lg:py-16">
                <div class="col-span-12 lg:col-span-7">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                        Get started
                    </p>
                    <h1 class="mt-3 text-3xl font-medium leading-tight tracking-tightest text-foreground sm:mt-4 sm:text-4xl lg:text-5xl">
                        Tell us about you.<br />
                        Then we talk.
                    </h1>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-muted-foreground sm:mt-5">
                        A real person reads every submission and gets back within 24 hours on the number you give us.
                        No long PDFs, no queueing at branches.
                    </p>
                    <div class="mt-5 inline-flex items-start gap-3 text-xs text-muted-foreground">
                        <ShieldCheck class="size-4 shrink-0 translate-y-0.5 text-foreground" />
                        <span class="leading-relaxed">
                            Your details stay with our staff and authorised partners. We never sell data.
                        </span>
                    </div>
                </div>
                <div class="col-span-12 lg:col-span-5">
                    <div class="relative aspect-[4/3] overflow-hidden rounded-3xl bg-muted/60 sm:aspect-[16/10] lg:aspect-[4/3]">
                        <img
                            src="/images/inventory/eado-ev460/exterior.jpg"
                            alt="Changan Eado EV460 on the lot"
                            class="size-full object-cover"
                            loading="eager"
                        />
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent p-4 pt-12 sm:p-5 sm:pt-16">
                            <p class="text-[10px] uppercase tracking-[0.22em] text-white/70">
                                Currently in inventory
                            </p>
                            <p class="mt-1 text-sm font-medium tracking-tight text-white sm:text-base">
                                Changan Eado EV460
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FORM -->
        <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16 lg:px-10 lg:py-20">
            <form class="space-y-10 sm:space-y-12" @submit.prevent="submit">
                <!-- Lead type chooser -->
                <fieldset>
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 01 · What brings you here?
                    </legend>
                    <div
                        class="mt-4 grid grid-cols-2 gap-2.5 sm:mt-5 sm:gap-3 lg:grid-cols-4"
                        role="radiogroup"
                        aria-label="Application type"
                    >
                        <button
                            v-for="t in orderedTypes"
                            :key="t.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.lead_type === t.value"
                            :class="[
                                'group relative flex flex-col items-start justify-between rounded-2xl bg-muted/40 p-4 text-left transition-all hover:bg-muted/70 sm:p-5',
                                'min-h-[140px] sm:min-h-[170px]',
                                form.lead_type === t.value
                                    ? 'bg-brand/10 ring-2 ring-brand'
                                    : 'ring-1 ring-transparent',
                            ]"
                            @click="chooseType(t.value)"
                        >
                            <div
                                :class="[
                                    'text-2xl font-medium tracking-tightest tabular-nums transition-colors sm:text-3xl lg:text-4xl',
                                    form.lead_type === t.value ? 'text-brand' : 'text-foreground/70 group-hover:text-foreground',
                                ]"
                            >
                                {{ t.meta.numeral }}
                            </div>
                            <div>
                                <div class="text-sm font-medium tracking-tight text-foreground">
                                    {{ t.label }}
                                </div>
                                <div class="mt-1 hidden text-xs leading-relaxed text-muted-foreground sm:block">
                                    {{ t.meta.blurb }}
                                </div>
                            </div>
                            <span
                                v-if="form.lead_type === t.value"
                                class="absolute right-3 top-3 inline-flex size-5 items-center justify-center rounded-full bg-brand text-brand-foreground sm:right-4 sm:top-4"
                            >
                                <Check class="size-3" />
                            </span>
                        </button>
                    </div>
                    <p v-if="form.errors.lead_type" class="mt-3 text-xs text-destructive">
                        {{ form.errors.lead_type }}
                    </p>
                    <input type="hidden" name="lead_type" :value="form.lead_type" />
                </fieldset>

                <!-- Contact -->
                <fieldset class="space-y-6">
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 02 · How do we reach you?
                    </legend>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="field-name" class="block text-xs font-medium text-foreground">
                                Full name
                            </label>
                            <input
                                id="field-name"
                                v-model="form.name"
                                name="name"
                                type="text"
                                autocomplete="name"
                                required
                                placeholder="Ama Boateng"
                                :aria-invalid="!!form.errors.name"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <label for="field-phone" class="block text-xs font-medium text-foreground">
                                Phone number
                            </label>
                            <input
                                id="field-phone"
                                v-model="form.phone"
                                name="phone"
                                type="tel"
                                autocomplete="tel"
                                required
                                placeholder="+233 24 000 0000"
                                :aria-invalid="!!form.errors.phone"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                            <p v-if="form.errors.phone" class="text-xs text-destructive">{{ form.errors.phone }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="field-email" class="block text-xs font-medium text-foreground">
                                Email <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <input
                                id="field-email"
                                v-model="form.email"
                                name="email"
                                type="email"
                                autocomplete="email"
                                placeholder="ama@example.com"
                                :aria-invalid="!!form.errors.email"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                            <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                        </div>
                        <div class="space-y-2">
                            <label for="field-region" class="block text-xs font-medium text-foreground">
                                Region <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <select
                                id="field-region"
                                v-model="form.region"
                                name="region"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                            >
                                <option value="">Select a region</option>
                                <option v-for="r in GHANA_REGIONS" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <!-- Vehicle + notes -->
                <fieldset class="space-y-6">
                    <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                        Step 03 · What you're looking for
                    </legend>

                    <div class="space-y-2">
                        <label for="field-vehicle" class="block text-xs font-medium text-foreground">
                            Vehicle you're interested in <span class="text-muted-foreground/70">(optional)</span>
                        </label>
                        <select
                            id="field-vehicle"
                            v-model="form.vehicle_preference"
                            name="vehicle_preference"
                            class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground focus:bg-muted/70"
                        >
                            <option value="" disabled hidden>Pick from inventory</option>
                            <option v-for="v in vehicles" :key="v.value" :value="v.value">
                                {{ v.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label for="field-notes" class="block text-xs font-medium text-foreground">
                            Anything else? <span class="text-muted-foreground/70">(optional)</span>
                        </label>
                        <textarea
                            id="field-notes"
                            v-model="form.notes"
                            name="notes"
                            rows="4"
                            placeholder="Timeline, budget, dealer reference, anything that helps."
                            class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                        />
                        <p v-if="form.errors.notes" class="text-xs text-destructive">{{ form.errors.notes }}</p>
                    </div>
                </fieldset>

                <!-- Submit -->
                <div class="flex flex-col gap-4 border-t border-border/40 pt-8 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-muted-foreground">
                        By sending this you agree to be contacted about your interest.
                    </p>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.lead_type"
                        class="group inline-flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-3.5 text-sm font-medium text-brand-foreground transition-all hover:translate-y-[-1px] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0"
                    >
                        <span v-if="!form.processing">Send</span>
                        <span v-else class="inline-flex items-center gap-2">
                            <span class="size-1.5 animate-pulse rounded-full bg-brand-foreground" />
                            Sending…
                        </span>
                        <ArrowRight v-if="!form.processing" class="size-4 transition-transform group-hover:translate-x-0.5" />
                    </button>
                </div>
            </form>
        </section>
    </MarketingLayout>
</template>
