<script setup lang="ts">
import FileField from '@/components/apply/FileField.vue';
import SignatureField from '@/components/apply/SignatureField.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Check, Plus, ShieldCheck, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

interface DocOption { value: string; label: string; }

interface Props {
    lead: {
        id: number;
        name: string;
        phone: string;
        email: string | null;
        region: string | null;
        vehicle_preference: string | null;
    };
    completeUrl: string;
    documentKinds: {
        applicant: DocOption[];
        guarantor: DocOption[];
    };
    maxFileKb: number;
    acceptedMimes: string[];
}

const props = defineProps<Props>();
const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name);

const persistenceKey = computed(() => `iscript:apply-continue:${props.lead.id}`);

interface ExtraDoc {
    label: string;
    file: File | null;
}

interface GuarantorState {
    name: string;
    phone: string;
    email: string;
    address: string;
    occupation: string;
    relationship: string;
    signature_text: string;
    documents: Record<string, File | null>;
    extras: ExtraDoc[];
}

function blankGuarantor(): GuarantorState {
    return {
        name: '',
        phone: '',
        email: '',
        address: '',
        occupation: '',
        relationship: '',
        signature_text: '',
        documents: { id_front: null, id_back: null, bank_statement: null },
        extras: [],
    };
}

const MIN_DOWNPAYMENT_MAJOR = 10000;

const form = useForm({
    occupation: '',
    monthly_income_major: '' as string,
    downpayment_major: '' as string,
    emergency_contact_name: '',
    emergency_contact_phone: '',
    signature_text: '',
    documents: {
        selfie: null as File | null,
        id_front: null as File | null,
        id_back: null as File | null,
        license_front: null as File | null,
        license_back: null as File | null,
        police_clearance: null as File | null,
        proof_of_tenancy: null as File | null,
        utility_bill: null as File | null,
    },
    extras: [] as ExtraDoc[],
    guarantors: [blankGuarantor(), blankGuarantor()],
});

const downpaymentMajorNumeric = computed(() => {
    const raw = form.downpayment_major.trim();
    if (raw === '') return null;
    const n = Number(raw);
    return Number.isNaN(n) ? null : n;
});
const downpaymentValid = computed(
    () => downpaymentMajorNumeric.value !== null && downpaymentMajorNumeric.value >= MIN_DOWNPAYMENT_MAJOR,
);

function addApplicantExtra() {
    form.extras.push({ label: '', file: null });
}
function removeApplicantExtra(i: number) {
    form.extras.splice(i, 1);
}
function addGuarantorExtra(gi: number) {
    form.guarantors[gi].extras.push({ label: '', file: null });
}
function removeGuarantorExtra(gi: number, i: number) {
    form.guarantors[gi].extras.splice(i, 1);
}

const consentApplicant = ref(false);
const consentGuarantor1 = ref(false);
const consentGuarantor2 = ref(false);
const consentFinal = ref(false);

const step = ref(1);
const stepLabels = ['Your identity', 'Guarantor 1', 'Guarantor 2', 'Review & submit'];
const totalSteps = stepLabels.length;

const hint = computed(() => {
    const mb = Math.round(props.maxFileKb / 1024);
    const mimes = props.acceptedMimes.map((m) => m.toUpperCase()).join(', ');
    return `${mimes} · max ${mb} MB · recommended under 2 MB`;
});

const applicantDocsValid = computed(() =>
    props.documentKinds.applicant.every((d) => form.documents[d.value] !== null),
);

function guarantorValid(i: number): boolean {
    const g = form.guarantors[i];
    if (!g.name.trim() || !g.phone.trim() || !g.address.trim() || !g.signature_text.trim()) return false;
    return props.documentKinds.guarantor.every((d) => g.documents[d.value] !== null);
}

const emergencyContactValid = computed(
    () => form.emergency_contact_name.trim().length > 0 && form.emergency_contact_phone.trim().length >= 7,
);

const step1Valid = computed(
    () =>
        form.signature_text.trim().length > 0 &&
        applicantDocsValid.value &&
        downpaymentValid.value &&
        emergencyContactValid.value &&
        consentApplicant.value,
);
const step2Valid = computed(() => guarantorValid(0) && consentGuarantor1.value);
const step3Valid = computed(() => guarantorValid(1) && consentGuarantor2.value);
const step4Valid = computed(
    () => step1Valid.value && step2Valid.value && step3Valid.value && consentFinal.value,
);

function next() {
    if (step.value === 1 && !step1Valid.value) return;
    if (step.value === 2 && !step2Valid.value) return;
    if (step.value === 3 && !step3Valid.value) return;
    step.value = Math.min(step.value + 1, totalSteps);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function back() {
    step.value = Math.max(1, step.value - 1);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submit() {
    if (!step4Valid.value) return;
    form
        .transform((data) => {
            const incomeMajor = (data.monthly_income_major ?? '').toString().trim();
            const incomeMinor = incomeMajor === '' ? null : Math.round(Number(incomeMajor) * 100);
            const dpMajor = (data.downpayment_major ?? '').toString().trim();
            const downpaymentMinor = dpMajor === '' ? null : Math.round(Number(dpMajor) * 100);
            return { ...data, monthly_income_minor: incomeMinor, downpayment_minor: downpaymentMinor };
        })
        .post(props.completeUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                try {
                    localStorage.removeItem(persistenceKey.value);
                } catch {
                    /* swallow */
                }
            },
        });
}

interface PersistedGuarantor {
    name: string;
    phone: string;
    email: string;
    address: string;
    occupation: string;
    relationship: string;
    signature_text: string;
    extra_labels: string[];
}

interface PersistedShape {
    occupation: string;
    monthly_income_major: string;
    downpayment_major: string;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    signature_text: string;
    extra_labels: string[];
    guarantors: PersistedGuarantor[];
    consents: { applicant: boolean; guarantor1: boolean; guarantor2: boolean; final: boolean };
    step: number;
}

function snapshot(): PersistedShape {
    return {
        occupation: form.occupation,
        monthly_income_major: form.monthly_income_major,
        downpayment_major: form.downpayment_major,
        emergency_contact_name: form.emergency_contact_name,
        emergency_contact_phone: form.emergency_contact_phone,
        signature_text: form.signature_text,
        extra_labels: form.extras.map((e) => e.label),
        guarantors: form.guarantors.map((g) => ({
            name: g.name,
            phone: g.phone,
            email: g.email,
            address: g.address,
            occupation: g.occupation,
            relationship: g.relationship,
            signature_text: g.signature_text,
            extra_labels: g.extras.map((e) => e.label),
        })),
        consents: {
            applicant: consentApplicant.value,
            guarantor1: consentGuarantor1.value,
            guarantor2: consentGuarantor2.value,
            final: consentFinal.value,
        },
        step: step.value,
    };
}

function restore(data: PersistedShape) {
    form.occupation = data.occupation ?? '';
    form.monthly_income_major = data.monthly_income_major ?? '';
    form.downpayment_major = data.downpayment_major ?? '';
    form.emergency_contact_name = data.emergency_contact_name ?? '';
    form.emergency_contact_phone = data.emergency_contact_phone ?? '';
    form.signature_text = data.signature_text ?? '';
    form.extras = (data.extra_labels ?? []).map((label) => ({ label, file: null }));
    data.guarantors?.forEach((g, i) => {
        if (!form.guarantors[i]) return;
        form.guarantors[i].name = g.name ?? '';
        form.guarantors[i].phone = g.phone ?? '';
        form.guarantors[i].email = g.email ?? '';
        form.guarantors[i].address = g.address ?? '';
        form.guarantors[i].occupation = g.occupation ?? '';
        form.guarantors[i].relationship = g.relationship ?? '';
        form.guarantors[i].signature_text = g.signature_text ?? '';
        form.guarantors[i].extras = (g.extra_labels ?? []).map((label) => ({ label, file: null }));
    });
    consentApplicant.value = data.consents?.applicant ?? false;
    consentGuarantor1.value = data.consents?.guarantor1 ?? false;
    consentGuarantor2.value = data.consents?.guarantor2 ?? false;
    consentFinal.value = data.consents?.final ?? false;
    step.value = Math.min(Math.max(1, data.step ?? 1), totalSteps);
}

onMounted(() => {
    try {
        const raw = localStorage.getItem(persistenceKey.value);
        if (raw) restore(JSON.parse(raw) as PersistedShape);
    } catch {
        /* ignore corrupt cache */
    }
});

watch(
    () => snapshot(),
    (val) => {
        try {
            localStorage.setItem(persistenceKey.value, JSON.stringify(val));
        } catch {
            /* storage full or disabled */
        }
    },
    { deep: true },
);

</script>

<template>
    <Head :title="`Continue · ${brandName}`" />

    <MarketingLayout>
        <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-10 lg:py-20">
            <!-- Header -->
            <div class="mb-8 sm:mb-10">
                <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                    Work &amp; Pay · KYC
                </p>
                <h1 class="mt-3 text-3xl font-medium leading-tight tracking-tightest text-foreground sm:text-4xl lg:text-5xl">
                    A few details and you're set, {{ lead.name.split(' ')[0] }}.
                </h1>
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
                    Documents stay encrypted in our vault. Your guarantors must agree to back this application;
                    we'll only contact them after you submit.
                </p>
            </div>

            <!-- Step indicator -->
            <ol class="mb-10 grid grid-cols-4 gap-2 sm:mb-12 sm:gap-3">
                <li
                    v-for="(label, i) in stepLabels"
                    :key="label"
                    class="flex flex-col gap-2"
                >
                    <span
                        :class="[
                            'h-0.5 rounded-full transition-colors',
                            step >= i + 1 ? 'bg-brand' : 'bg-border',
                        ]"
                    />
                    <div class="flex items-baseline gap-2">
                        <span
                            :class="[
                                'text-[10px] font-medium tabular-nums tracking-wider',
                                step >= i + 1 ? 'text-brand' : 'text-muted-foreground',
                            ]"
                        >
                            {{ String(i + 1).padStart(2, '0') }}
                        </span>
                        <span
                            :class="[
                                'truncate text-xs sm:text-sm',
                                step === i + 1 ? 'font-medium text-foreground' : 'text-muted-foreground',
                            ]"
                        >
                            {{ label }}
                        </span>
                    </div>
                </li>
            </ol>

            <form class="space-y-10" @submit.prevent="submit">
                <!-- ============================================================
                     STEP 1 — APPLICANT IDENTITY
                ============================================================ -->
                <section v-show="step === 1" class="space-y-10">
                    <!-- About you + downpayment -->
                    <fieldset class="space-y-6">
                        <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                            About you and your downpayment
                        </legend>
                        <p class="-mt-3 text-xs leading-relaxed text-muted-foreground">
                            The downpayment is required. Occupation and income are optional — if you're getting
                            this car to start earning (ride-hailing, deliveries), feel free to skip income and
                            our team will figure it out with you.
                        </p>

                        <div class="space-y-2 rounded-2xl bg-brand/5 p-5 ring-1 ring-brand/20">
                            <label for="applicant-downpayment" class="flex items-center justify-between text-xs font-medium text-foreground">
                                <span>Downpayment <span class="text-destructive">*</span></span>
                                <span class="text-[10px] uppercase tracking-wider text-muted-foreground">
                                    min GHS {{ MIN_DOWNPAYMENT_MAJOR.toLocaleString() }}
                                </span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-4 inline-flex items-center text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                    GHS
                                </span>
                                <input
                                    id="applicant-downpayment"
                                    v-model="form.downpayment_major"
                                    type="number"
                                    inputmode="decimal"
                                    :min="MIN_DOWNPAYMENT_MAJOR"
                                    step="100"
                                    :placeholder="String(MIN_DOWNPAYMENT_MAJOR)"
                                    :aria-invalid="!!form.errors.downpayment_minor"
                                    class="block w-full rounded-xl bg-background/80 px-4 py-3 pl-14 text-sm tabular-nums text-foreground placeholder:text-muted-foreground/60 focus:bg-background"
                                />
                            </div>
                            <p class="text-[11px] text-muted-foreground">
                                What you can put down today against the total Work &amp; Pay package.
                            </p>
                            <p v-if="form.errors.downpayment_minor" class="text-xs text-destructive">
                                {{ form.errors.downpayment_minor }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div class="space-y-2">
                                <label for="applicant-occupation" class="block text-xs font-medium text-foreground">
                                    Occupation <span class="text-muted-foreground/70">(optional)</span>
                                </label>
                                <input
                                    id="applicant-occupation"
                                    v-model="form.occupation"
                                    type="text"
                                    autocomplete="organization-title"
                                    placeholder="Ride-hail driver, trader, …"
                                    class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                                />
                            </div>
                            <div class="space-y-2">
                                <label for="applicant-income" class="block text-xs font-medium text-foreground">
                                    Monthly income <span class="text-muted-foreground/70">(optional)</span>
                                </label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-4 inline-flex items-center text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                        GHS
                                    </span>
                                    <input
                                        id="applicant-income"
                                        v-model="form.monthly_income_major"
                                        type="number"
                                        inputmode="decimal"
                                        min="0"
                                        step="50"
                                        placeholder="0"
                                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 pl-14 text-sm tabular-nums text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                                    />
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Emergency contact (required for W&P drivers) -->
                    <fieldset class="space-y-6">
                        <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                            Emergency contact
                        </legend>
                        <p class="-mt-3 text-xs leading-relaxed text-muted-foreground">
                            Someone we can reach if we can't reach you. Best to pick a family member or close
                            friend who knows about this application.
                        </p>
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div class="space-y-2">
                                <label for="emergency-name" class="block text-xs font-medium text-foreground">
                                    Full name <span class="text-destructive">*</span>
                                </label>
                                <input
                                    id="emergency-name"
                                    v-model="form.emergency_contact_name"
                                    type="text"
                                    autocomplete="name"
                                    placeholder="Akosua Mensah"
                                    :aria-invalid="!!form.errors.emergency_contact_name"
                                    class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                                />
                                <p v-if="form.errors.emergency_contact_name" class="text-xs text-destructive">
                                    {{ form.errors.emergency_contact_name }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <label for="emergency-phone" class="block text-xs font-medium text-foreground">
                                    Phone number <span class="text-destructive">*</span>
                                </label>
                                <input
                                    id="emergency-phone"
                                    v-model="form.emergency_contact_phone"
                                    type="tel"
                                    autocomplete="tel"
                                    placeholder="+233 24 000 0000"
                                    :aria-invalid="!!form.errors.emergency_contact_phone"
                                    class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                                />
                                <p v-if="form.errors.emergency_contact_phone" class="text-xs text-destructive">
                                    {{ form.errors.emergency_contact_phone }}
                                </p>
                            </div>
                        </div>
                    </fieldset>

                    <div>
                        <h2 class="text-xl font-medium tracking-tight text-foreground sm:text-2xl">
                            Your identity
                        </h2>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted-foreground">
                            Upload clear photos or scans. We need to see your full face for the selfie and all four
                            corners of each ID.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <FileField
                            v-for="d in documentKinds.applicant"
                            :key="d.value"
                            :input-id="`applicant-${d.value}`"
                            v-model="form.documents[d.value]"
                            :label="d.label"
                            :hint="hint"
                            :accept="acceptedMimes.map((m) => '.' + m).join(',')"
                            :error="form.errors[`documents.${d.value}`]"
                        />
                    </div>

                    <SignatureField
                        input-id="applicant-signature"
                        v-model="form.signature_text"
                        label="Type your full name as your signature"
                        :error="form.errors.signature_text"
                    />

                    <!-- Extra documents -->
                    <fieldset class="space-y-4">
                        <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                            Extra documents (optional)
                        </legend>
                        <p class="-mt-2 text-xs leading-relaxed text-muted-foreground">
                            Bank statement, utility bill, payslip, contract, anything else that helps your case.
                        </p>
                        <div v-for="(e, i) in form.extras" :key="`a-extra-${i}`" class="space-y-3 rounded-2xl bg-muted/30 p-4">
                            <div class="flex items-center gap-3">
                                <input
                                    v-model="e.label"
                                    type="text"
                                    placeholder="Document label (e.g. Utility bill)"
                                    class="block w-full rounded-xl bg-background/70 px-4 py-2.5 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-background"
                                />
                                <button
                                    type="button"
                                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-background hover:text-destructive"
                                    aria-label="Remove extra document"
                                    @click="removeApplicantExtra(i)"
                                >
                                    <X class="size-4" />
                                </button>
                            </div>
                            <FileField
                                v-model="e.file"
                                label="File"
                                :hint="hint"
                                :accept="acceptedMimes.map((m) => '.' + m).join(',')"
                            />
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-muted/60 px-4 py-2 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                            @click="addApplicantExtra"
                        >
                            <Plus class="size-3.5" />
                            Add another document
                        </button>
                    </fieldset>

                    <label class="flex items-start gap-3 rounded-2xl bg-muted/40 p-4 text-sm text-foreground">
                        <input
                            v-model="consentApplicant"
                            type="checkbox"
                            class="mt-0.5 size-4 shrink-0 rounded border-border accent-brand"
                        />
                        <span class="leading-relaxed">
                            I confirm the documents above are mine and the typed signature above is my own.
                            I authorise <span class="font-medium">{{ brandName }}</span> to verify them.
                        </span>
                    </label>
                </section>

                <!-- ============================================================
                     STEP 2 — GUARANTOR 1
                     STEP 3 — GUARANTOR 2
                ============================================================ -->
                <section
                    v-for="(g, gi) in form.guarantors"
                    v-show="step === gi + 2"
                    :key="`g-${gi}`"
                    class="space-y-10"
                >
                    <div>
                        <p class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground sm:text-xs">
                            Guarantor {{ gi + 1 }} of 2
                        </p>
                        <h2 class="mt-2 text-xl font-medium tracking-tight text-foreground sm:text-2xl">
                            Someone who'll vouch for you.
                        </h2>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted-foreground">
                            A guarantor agrees to support this application financially if you can't meet a payment.
                            Choose someone employed and reachable.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label :for="`g${gi}-name`" class="block text-xs font-medium text-foreground">
                                Full name
                            </label>
                            <input
                                :id="`g${gi}-name`"
                                v-model="g.name"
                                type="text"
                                autocomplete="name"
                                placeholder="Kwame Asante"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                        </div>
                        <div class="space-y-2">
                            <label :for="`g${gi}-phone`" class="block text-xs font-medium text-foreground">
                                Phone number
                            </label>
                            <input
                                :id="`g${gi}-phone`"
                                v-model="g.phone"
                                type="tel"
                                autocomplete="tel"
                                placeholder="+233 24 000 0000"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label :for="`g${gi}-email`" class="block text-xs font-medium text-foreground">
                                Email <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <input
                                :id="`g${gi}-email`"
                                v-model="g.email"
                                type="email"
                                placeholder="kwame@example.com"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                        </div>
                        <div class="space-y-2">
                            <label :for="`g${gi}-relationship`" class="block text-xs font-medium text-foreground">
                                Relationship to you <span class="text-muted-foreground/70">(optional)</span>
                            </label>
                            <input
                                :id="`g${gi}-relationship`"
                                v-model="g.relationship"
                                type="text"
                                placeholder="Father, friend, colleague…"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label :for="`g${gi}-address`" class="block text-xs font-medium text-foreground">
                            Residential address
                        </label>
                        <textarea
                            :id="`g${gi}-address`"
                            v-model="g.address"
                            rows="3"
                            placeholder="House number, street, area, city."
                            class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                        />
                    </div>

                    <div class="space-y-2">
                        <label :for="`g${gi}-occupation`" class="block text-xs font-medium text-foreground">
                            Occupation <span class="text-muted-foreground/70">(optional)</span>
                        </label>
                        <input
                            :id="`g${gi}-occupation`"
                            v-model="g.occupation"
                            type="text"
                            placeholder="Teacher, accountant, shop owner…"
                            class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <FileField
                            v-for="d in documentKinds.guarantor"
                            :key="d.value"
                            :input-id="`g${gi}-${d.value}`"
                            v-model="g.documents[d.value]"
                            :label="d.label"
                            :hint="hint"
                            :accept="acceptedMimes.map((m) => '.' + m).join(',')"
                            :error="form.errors[`guarantors.${gi}.documents.${d.value}`]"
                        />
                    </div>

                    <SignatureField
                        :input-id="`g${gi}-signature`"
                        v-model="g.signature_text"
                        label="Guarantor's typed signature (their full name)"
                        :error="form.errors[`guarantors.${gi}.signature_text`]"
                    />

                    <!-- Guarantor extras -->
                    <fieldset class="space-y-4">
                        <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground sm:text-xs">
                            Extra documents (optional)
                        </legend>
                        <p class="-mt-2 text-xs leading-relaxed text-muted-foreground">
                            Utility bill, employer letter, anything else that supports their guarantee.
                        </p>
                        <div v-for="(e, i) in g.extras" :key="`g${gi}-extra-${i}`" class="space-y-3 rounded-2xl bg-muted/30 p-4">
                            <div class="flex items-center gap-3">
                                <input
                                    v-model="e.label"
                                    type="text"
                                    placeholder="Document label (e.g. Utility bill)"
                                    class="block w-full rounded-xl bg-background/70 px-4 py-2.5 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-background"
                                />
                                <button
                                    type="button"
                                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-background hover:text-destructive"
                                    aria-label="Remove extra document"
                                    @click="removeGuarantorExtra(gi, i)"
                                >
                                    <X class="size-4" />
                                </button>
                            </div>
                            <FileField
                                v-model="e.file"
                                label="File"
                                :hint="hint"
                                :accept="acceptedMimes.map((m) => '.' + m).join(',')"
                            />
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-muted/60 px-4 py-2 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                            @click="addGuarantorExtra(gi)"
                        >
                            <Plus class="size-3.5" />
                            Add another document
                        </button>
                    </fieldset>

                    <label class="flex items-start gap-3 rounded-2xl bg-muted/40 p-4 text-sm text-foreground">
                        <input
                            type="checkbox"
                            :checked="gi === 0 ? consentGuarantor1 : consentGuarantor2"
                            class="mt-0.5 size-4 shrink-0 rounded border-border accent-brand"
                            @change="(e) => {
                                const checked = (e.target as HTMLInputElement).checked;
                                if (gi === 0) consentGuarantor1 = checked;
                                else consentGuarantor2 = checked;
                            }"
                        />
                        <span class="leading-relaxed">
                            I confirm Guarantor {{ gi + 1 }} has reviewed their information and agrees to vouch
                            for this application.
                        </span>
                    </label>
                </section>

                <!-- ============================================================
                     STEP 4 — REVIEW
                ============================================================ -->
                <section v-show="step === 4" class="space-y-10">
                    <div>
                        <h2 class="text-xl font-medium tracking-tight text-foreground sm:text-2xl">
                            Review and submit
                        </h2>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted-foreground">
                            A staff member will reach you within 24 hours on
                            <span class="font-medium text-foreground tabular-nums">{{ lead.phone }}</span>.
                            Make sure everything below is correct.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <article class="rounded-2xl bg-muted/40 p-5 sm:p-6">
                            <h3 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">You</h3>
                            <dl class="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt class="text-xs text-muted-foreground">Name</dt>
                                    <dd class="font-medium text-foreground">{{ lead.name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Phone</dt>
                                    <dd class="font-medium text-foreground tabular-nums">{{ lead.phone }}</dd>
                                </div>
                                <div v-if="lead.email">
                                    <dt class="text-xs text-muted-foreground">Email</dt>
                                    <dd class="font-medium text-foreground">{{ lead.email }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Documents uploaded</dt>
                                    <dd class="font-medium text-foreground tabular-nums">
                                        {{ documentKinds.applicant.length }} / {{ documentKinds.applicant.length }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Signature</dt>
                                    <dd class="mt-1 font-signature text-2xl text-foreground">
                                        {{ form.signature_text || '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </article>

                        <article
                            v-for="(g, gi) in form.guarantors"
                            :key="`r-g-${gi}`"
                            class="rounded-2xl bg-muted/40 p-5 sm:p-6"
                        >
                            <h3 class="text-[10px] uppercase tracking-[0.18em] text-muted-foreground">
                                Guarantor {{ gi + 1 }}
                            </h3>
                            <dl class="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt class="text-xs text-muted-foreground">Name</dt>
                                    <dd class="font-medium text-foreground">{{ g.name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Phone</dt>
                                    <dd class="font-medium text-foreground tabular-nums">{{ g.phone }}</dd>
                                </div>
                                <div v-if="g.relationship">
                                    <dt class="text-xs text-muted-foreground">Relationship</dt>
                                    <dd class="font-medium text-foreground">{{ g.relationship }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Documents uploaded</dt>
                                    <dd class="font-medium text-foreground tabular-nums">
                                        {{ documentKinds.guarantor.length }} / {{ documentKinds.guarantor.length }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Signature</dt>
                                    <dd class="mt-1 font-signature text-2xl text-foreground">
                                        {{ g.signature_text }}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    </div>

                    <label class="flex items-start gap-3 rounded-2xl bg-muted/40 p-4 text-sm text-foreground">
                        <input
                            v-model="consentFinal"
                            type="checkbox"
                            class="mt-0.5 size-4 shrink-0 rounded border-border accent-brand"
                        />
                        <span class="leading-relaxed">
                            I confirm all information and uploads above are accurate. I understand
                            <span class="font-medium">{{ brandName }}</span>
                            will verify the documents and contact me and my guarantors as part of the assessment.
                        </span>
                    </label>

                    <div class="flex items-start gap-3 rounded-2xl bg-brand/10 p-4 text-xs text-foreground sm:text-sm">
                        <ShieldCheck class="size-4 shrink-0 translate-y-0.5 text-brand" />
                        <span class="leading-relaxed">
                            Your Work &amp; Pay package includes 1 year comprehensive insurance.
                            Outright purchase comes with 1 year warranty.
                        </span>
                    </div>
                </section>

                <!-- Wizard nav -->
                <div class="flex flex-col-reverse gap-3 border-t border-border/40 pt-8 sm:flex-row sm:items-center sm:justify-between">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted/60 hover:text-foreground disabled:opacity-50"
                        :disabled="step === 1"
                        @click="back"
                    >
                        <ArrowLeft class="size-4" />
                        Back
                    </button>

                    <div class="flex items-center gap-3">
                        <span class="text-xs tabular-nums text-muted-foreground">
                            Step {{ step }} / {{ totalSteps }}
                        </span>
                        <button
                            v-if="step < totalSteps"
                            type="button"
                            class="group inline-flex items-center gap-2 rounded-full bg-brand px-5 py-3 text-sm font-medium text-brand-foreground transition-transform hover:translate-y-[-1px] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0"
                            :disabled="
                                (step === 1 && !step1Valid) ||
                                (step === 2 && !step2Valid) ||
                                (step === 3 && !step3Valid)
                            "
                            @click="next"
                        >
                            Continue
                            <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" />
                        </button>
                        <button
                            v-else
                            type="submit"
                            class="group inline-flex items-center gap-2 rounded-full bg-brand px-6 py-3 text-sm font-medium text-brand-foreground transition-transform hover:translate-y-[-1px] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0"
                            :disabled="!step4Valid || form.processing"
                        >
                            <span v-if="!form.processing" class="inline-flex items-center gap-2">
                                Submit application
                                <Check class="size-4" />
                            </span>
                            <span v-else class="inline-flex items-center gap-2">
                                <span class="size-1.5 animate-pulse rounded-full bg-brand-foreground" />
                                Submitting…
                            </span>
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </MarketingLayout>
</template>
