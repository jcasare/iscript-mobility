<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import type { Contract, ScheduleItem } from '@/types/contract';
import type { Option } from '@/types/lead';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, CheckCircle2, ChevronLeft, Loader2, Plus, ReceiptText, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    contract: Contract;
    totals: { paid_minor: number; outstanding_minor: number; paid_pct: number };
    paymentMethods: Option[];
    canRecordPayment: boolean;
    canManage: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Contracts', href: '/contracts' },
    { title: props.contract.reference, href: '#' },
];

const page = usePage();
const flash = computed(() => (page.props.flash as { success?: string; error?: string } | undefined) ?? {});

const paymentItemColor: Record<string, string> = {
    pending: 'bg-muted text-muted-foreground ring-1 ring-border/60',
    paid: 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
    partial: 'bg-amber-500/15 text-amber-700 ring-1 ring-amber-500/30 dark:text-amber-300',
    overdue: 'bg-destructive/15 text-destructive ring-1 ring-destructive/30',
    waived: 'bg-muted text-muted-foreground ring-1 ring-border/60',
};

const showPaymentForm = ref(false);
const selectedItem = ref<ScheduleItem | null>(null);

const paymentForm = useForm({
    paid_at: new Date().toISOString().slice(0, 10),
    amount_major: 0,
    method: 'cash',
    schedule_item_id: null as number | null,
    reference: '',
    notes: '',
});

function openPaymentForm(item: ScheduleItem | null) {
    selectedItem.value = item;
    paymentForm.schedule_item_id = item?.id ?? null;
    paymentForm.amount_major = item
        ? Math.max(0, (item.amount_minor - item.paid_amount_minor) / 100)
        : Math.max(0, props.totals.outstanding_minor / 100);
    paymentForm.paid_at = new Date().toISOString().slice(0, 10);
    paymentForm.reference = '';
    paymentForm.notes = '';
    paymentForm.method = 'cash';
    showPaymentForm.value = true;
}

const contractTypeLabel: Record<string, string> = {
    work_and_pay: 'Work & Pay',
    outright: 'Outright sale',
    rental: 'Rental',
};

function humanize(value: string | null | undefined): string {
    if (!value) return '';
    return contractTypeLabel[value] ?? value.replace(/_/g, ' ');
}

function submitPayment() {
    paymentForm.post(route('contracts.payments.store', props.contract.ulid), {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentForm.value = false;
            paymentForm.reset();
        },
    });
}

const showTopUpForm = ref(false);

const topUpForm = useForm({
    paid_at: new Date().toISOString().slice(0, 10),
    amount_major: 0,
    method: 'cash',
    reference: '',
    notes: '',
});

function openTopUpForm() {
    topUpForm.reset();
    topUpForm.paid_at = new Date().toISOString().slice(0, 10);
    topUpForm.method = 'cash';
    showTopUpForm.value = true;
}

function submitTopUp() {
    topUpForm.post(route('contracts.downpayment.top-up', props.contract.ulid), {
        preserveScroll: true,
        onSuccess: () => {
            showTopUpForm.value = false;
            topUpForm.reset();
        },
    });
}

const openInstallmentsCount = computed(() =>
    (props.contract.schedule_items ?? []).filter((i) => i.status === 'pending' || i.status === 'partial' || i.status === 'overdue').length,
);
</script>

<template>
    <Head :title="contract.reference" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <Link :href="route('contracts.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                <ChevronLeft class="size-3.5" />
                Contracts
            </Link>

            <p v-if="flash.success" class="rounded-2xl bg-success/15 px-4 py-3 text-sm text-success">{{ flash.success }}</p>
            <p v-if="flash.error" class="rounded-2xl bg-destructive/15 px-4 py-3 text-sm text-destructive">{{ flash.error }}</p>

            <header class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand">{{ humanize(contract.type) }}</p>
                        <h1 class="mt-1 font-mono text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">{{ contract.reference }}</h1>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ contract.customer.name }} · {{ contract.vehicle.year_made }} {{ contract.vehicle.make }} {{ contract.vehicle.model }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] uppercase tracking-wider text-muted-foreground">Status</p>
                        <p class="mt-0.5 text-base font-medium capitalize text-foreground">{{ contract.status }}</p>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-muted/40 p-4">
                        <p class="text-[10px] uppercase tracking-wider text-muted-foreground">Total</p>
                        <p class="mt-1 text-xl font-medium tabular-nums text-foreground">
                            {{ formatMoney(contract.total_amount_minor, contract.currency_code) }}
                        </p>
                    </div>
                    <div class="rounded-2xl bg-muted/40 p-4">
                        <p class="text-[10px] uppercase tracking-wider text-muted-foreground">Paid to date</p>
                        <p class="mt-1 text-xl font-medium tabular-nums text-foreground">
                            {{ formatMoney(totals.paid_minor, contract.currency_code) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">{{ totals.paid_pct }}%</p>
                    </div>
                    <div class="rounded-2xl bg-muted/40 p-4">
                        <p class="text-[10px] uppercase tracking-wider text-muted-foreground">Outstanding</p>
                        <p class="mt-1 text-xl font-medium tabular-nums text-foreground">
                            {{ formatMoney(totals.outstanding_minor, contract.currency_code) }}
                        </p>
                    </div>
                </div>

                <div v-if="canRecordPayment" class="mt-6 flex flex-wrap items-center justify-end gap-2">
                    <button
                        v-if="contract.status === 'active' && openInstallmentsCount > 0"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-muted px-4 py-2 text-xs font-medium text-foreground transition-opacity hover:opacity-90"
                        @click="openTopUpForm"
                    >
                        <ArrowUpRight class="size-3.5" />
                        Top up downpayment
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90"
                        @click="openPaymentForm(null)"
                    >
                        <Plus class="size-3.5" />
                        Record payment
                    </button>
                </div>
            </header>

            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60 lg:col-span-2">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Payment schedule</p>
                    <ul v-if="contract.schedule_items?.length" class="mt-4 divide-y divide-border/60">
                        <li v-for="item in contract.schedule_items" :key="item.id" class="flex items-center gap-3 py-3.5">
                            <span
                                class="grid size-9 shrink-0 place-items-center rounded-full bg-muted text-xs font-medium tabular-nums text-foreground"
                                >#{{ item.position }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium tabular-nums text-foreground">
                                    {{ formatMoney(item.amount_minor, item.currency_code) }}
                                </p>
                                <p class="text-[11px] tabular-nums text-muted-foreground">
                                    Due {{ fullDate(item.due_date) }}
                                    <template v-if="item.paid_amount_minor > 0"
                                        >· paid {{ formatMoney(item.paid_amount_minor, item.currency_code) }}</template
                                    >
                                </p>
                            </div>
                            <span :class="cn('rounded-full px-2.5 py-1 text-[10px] font-medium', paymentItemColor[item.status])">{{
                                item.status
                            }}</span>
                            <button
                                v-if="canRecordPayment && item.status !== 'paid' && item.status !== 'waived'"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2.5 py-1 text-[11px] text-foreground hover:bg-foreground/10"
                                @click="openPaymentForm(item)"
                            >
                                <Plus class="size-3" />
                                Pay
                            </button>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted-foreground">No installments scheduled.</p>
                </article>

                <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Recent payments</p>
                    <ul v-if="contract.payments?.length" class="mt-4 divide-y divide-border/60">
                        <li v-for="p in contract.payments" :key="p.id" class="py-3">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="font-medium tabular-nums text-foreground">{{ formatMoney(p.amount_minor, p.currency_code) }}</p>
                                <p class="text-[11px] tabular-nums text-muted-foreground" :title="fullDate(p.paid_at)">
                                    {{ relativeTime(p.paid_at) }}
                                </p>
                            </div>
                            <p class="text-[11px] capitalize text-muted-foreground">
                                {{ humanize(p.method) }}
                                <template v-if="p.reference">· {{ p.reference }}</template>
                                <template v-if="p.recorded_by">· by {{ p.recorded_by.name }}</template>
                            </p>
                        </li>
                    </ul>
                    <div v-else class="mt-4 rounded-2xl bg-muted/40 px-4 py-6 text-center text-sm text-muted-foreground">
                        <ReceiptText class="mx-auto mb-2 size-5 text-muted-foreground" />
                        No payments recorded yet.
                    </div>
                </article>
            </section>
        </div>

        <transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showPaymentForm"
                class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4 backdrop-blur-sm"
                @click.self="showPaymentForm = false"
            >
                <div class="w-full max-w-md rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Record payment</p>
                            <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">
                                {{ selectedItem ? `Installment #${selectedItem.position}` : 'Ad-hoc payment' }}
                            </h2>
                        </div>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                            @click="showPaymentForm = false"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <form class="mt-6 space-y-4" @submit.prevent="submitPayment">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Date received</span>
                            <input
                                v-model="paymentForm.paid_at"
                                type="date"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums"
                            />
                            <p v-if="paymentForm.errors.paid_at" class="text-xs text-destructive">{{ paymentForm.errors.paid_at }}</p>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Amount ({{ contract.currency_code }})</span>
                            <input
                                v-model.number="paymentForm.amount_major"
                                type="number"
                                step="0.01"
                                min="0.01"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums"
                            />
                            <p v-if="paymentForm.errors.amount_major" class="text-xs text-destructive">{{ paymentForm.errors.amount_major }}</p>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Method</span>
                            <select v-model="paymentForm.method" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm">
                                <option v-for="m in paymentMethods" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground"
                                >Reference <span class="text-muted-foreground/70">(optional)</span></span
                            >
                            <input
                                v-model="paymentForm.reference"
                                type="text"
                                placeholder="Bank txn id, MoMo code, cheque #…"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm"
                            />
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Notes <span class="text-muted-foreground/70">(optional)</span></span>
                            <textarea
                                v-model="paymentForm.notes"
                                rows="2"
                                class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm"
                            />
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t border-border/40 pt-4">
                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-xs text-muted-foreground hover:bg-muted hover:text-foreground"
                                @click="showPaymentForm = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="paymentForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground hover:opacity-90 disabled:opacity-40"
                            >
                                <Loader2 v-if="paymentForm.processing" class="size-3 animate-spin" />
                                <CheckCircle2 v-else class="size-3.5" />
                                Save payment
                            </button>
                        </div>
                    </form>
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
                v-if="showTopUpForm"
                class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4 backdrop-blur-sm"
                @click.self="showTopUpForm = false"
            >
                <div class="w-full max-w-md rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Downpayment top-up</p>
                            <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">Apply windfall to principal</h2>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Adds to the contract's downpayment and re-amortizes the remaining {{ openInstallmentsCount }} installments at the same
                                cadence, lowering each one.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                            @click="showTopUpForm = false"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <form class="mt-6 space-y-4" @submit.prevent="submitTopUp">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Date received</span>
                            <input
                                v-model="topUpForm.paid_at"
                                type="date"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums text-foreground"
                            />
                            <p v-if="topUpForm.errors.paid_at" class="text-xs text-destructive">{{ topUpForm.errors.paid_at }}</p>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Amount ({{ contract.currency_code }})</span>
                            <input
                                v-model.number="topUpForm.amount_major"
                                type="number"
                                step="0.01"
                                min="1"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums text-foreground"
                            />
                            <p v-if="topUpForm.errors.amount_major" class="text-xs text-destructive">{{ topUpForm.errors.amount_major }}</p>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Method</span>
                            <select
                                v-model="topUpForm.method"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground"
                            >
                                <option v-for="m in paymentMethods" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground"
                                >Reference <span class="text-muted-foreground/70">(optional)</span></span
                            >
                            <input
                                v-model="topUpForm.reference"
                                type="text"
                                placeholder="Bank txn id, MoMo code, cheque #…"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60"
                            />
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Notes <span class="text-muted-foreground/70">(optional)</span></span>
                            <textarea
                                v-model="topUpForm.notes"
                                rows="2"
                                class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground"
                            />
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t border-border/40 pt-4">
                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-xs text-muted-foreground hover:bg-muted hover:text-foreground"
                                @click="showTopUpForm = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="topUpForm.processing || topUpForm.amount_major <= 0"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground hover:opacity-90 disabled:opacity-40"
                            >
                                <Loader2 v-if="topUpForm.processing" class="size-3 animate-spin" />
                                <ArrowUpRight v-else class="size-3.5" />
                                Apply and re-amortize
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>
    </AppLayout>
</template>
