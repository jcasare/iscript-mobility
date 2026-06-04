<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, MoveDown } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name ?? 'Mobility');

const propositions = [
    { n: '01', title: 'Transparent terms', body: 'Every figure printed, every milestone visible. No surprise fees, ever.' },
    { n: '02', title: 'Flexible installments', body: 'Weekly, bi-weekly or monthly. Pay on the cadence that fits your income.' },
    { n: '03', title: 'Local support', body: 'A real person picks up. Office in Accra, agents across the country.' },
    { n: '04', title: 'Road to ownership', body: 'Work & Pay programs that end with your name on the registration.' },
];

const spotlight = {
    name: 'Changan Eado EV460',
    tag: 'Available now · Electric sedan',
    tagline: 'A quiet, capable daily. Built for Accra mornings and Tema coast runs.',
    pricing: [
        { label: 'Outright', value: 'GHS 210,000', note: 'Negotiable. 1 year warranty included.' },
        { label: 'Work & Pay', value: 'GHS 236,000', note: 'Total all-in. 1 year comprehensive insurance included.' },
    ],
    images: {
        hero: '/images/inventory/eado-ev460/exterior.jpg',
        interior: '/images/inventory/eado-ev460/interior.jpg',
        detail: '/images/inventory/eado-ev460/front.jpg',
    },
    specs: [
        { label: 'Range', value: '405 km' },
        { label: 'Powertrain', value: 'Electric' },
        { label: 'Seats', value: '5' },
        { label: 'Fast charge', value: '30 min' },
        { label: 'Body', value: 'Sedan' },
        { label: 'Drive', value: 'Front' },
    ],
};
</script>

<template>
    <Head :title="brandName" />

    <MarketingLayout>
        <!-- HERO -->
        <section class="relative overflow-hidden">
            <div class="mx-auto grid max-w-7xl grid-cols-12 gap-y-10 px-4 pb-16 pt-12 sm:gap-y-12 sm:px-6 sm:pb-20 sm:pt-20 lg:gap-x-10 lg:px-10 lg:pb-32 lg:pt-28">
                <div class="col-span-12 lg:col-span-8">
                    <p class="animate-fade-in mb-5 inline-flex items-center gap-2 text-[10px] uppercase tracking-[0.18em] text-muted-foreground sm:mb-6 sm:text-xs">
                        <span class="inline-block size-1 rounded-full bg-brand" aria-hidden="true" />
                        Mobility, financed.
                    </p>
                    <h1
                        class="animate-fade-up text-balance text-[2.5rem] font-medium leading-[1] tracking-tightest text-foreground sm:text-5xl md:text-6xl lg:text-7xl xl:text-[5.5rem]"
                        style="animation-delay: 60ms"
                    >
                        Your road.<br />
                        Your terms.
                    </h1>
                    <p
                        class="animate-fade-up mt-5 max-w-xl text-pretty text-sm text-muted-foreground sm:mt-7 sm:text-base md:text-lg"
                        style="animation-delay: 140ms"
                    >
                        Work & Pay, outright purchase, rental, or fleet.
                        <span class="text-foreground">{{ brandName }}</span> is the operating system
                        for the next vehicle you drive, own, or run a business on.
                    </p>
                    <div class="animate-fade-up mt-8 flex flex-wrap items-center gap-x-5 gap-y-3 sm:mt-10 sm:gap-x-6 sm:gap-y-4" style="animation-delay: 220ms">
                        <Link
                            :href="route('get-started')"
                            class="group inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2.5 text-sm font-medium text-brand-foreground transition-transform hover:translate-y-[-1px] sm:px-5 sm:py-3"
                        >
                            Get started
                            <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" />
                        </Link>
                        <a
                            href="#how"
                            class="inline-flex items-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                        >
                            How it works
                            <MoveDown class="size-3.5" />
                        </a>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-4">
                    <div
                        class="animate-fade-up relative aspect-[4/5] overflow-hidden rounded-3xl bg-muted/60 sm:aspect-[5/4] lg:aspect-[4/5]"
                        style="animation-delay: 280ms"
                    >
                        <img
                            :src="spotlight.images.detail"
                            :alt="`${spotlight.name}, front detail`"
                            class="size-full object-cover"
                            loading="eager"
                        />
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent p-5 pt-16 sm:p-6 sm:pt-20">
                            <p class="text-[10px] uppercase tracking-[0.22em] text-white/70">In the showroom</p>
                            <p class="mt-1.5 text-base font-medium tracking-tight text-white sm:text-lg">
                                {{ spotlight.name }}
                            </p>
                            <p class="text-[11px] text-white/70 tabular-nums">
                                Electric · 405 km range · 5 seats
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- APPROACH -->
        <section id="how" class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 sm:pb-24 lg:px-10">
            <div class="mb-8 flex items-end justify-between border-t border-border/40 pt-8 sm:mb-10 sm:pt-10">
                <h2 class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">The approach</h2>
                <span class="text-[10px] tabular-nums text-muted-foreground sm:text-xs">04 / commitments</span>
            </div>
            <ul class="grid grid-cols-1 gap-y-8 sm:grid-cols-2 sm:gap-x-10 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-10">
                <li
                    v-for="(p, i) in propositions"
                    :key="p.n"
                    class="group"
                    :style="{ animationDelay: `${i * 60}ms` }"
                >
                    <div class="text-2xs font-medium uppercase tracking-[0.18em] text-brand tabular-nums">
                        {{ p.n }}
                    </div>
                    <h3 class="mt-2.5 text-lg font-medium tracking-tight text-foreground sm:mt-3 sm:text-xl">
                        {{ p.title }}
                    </h3>
                    <p class="mt-2.5 text-sm leading-relaxed text-muted-foreground sm:mt-3">
                        {{ p.body }}
                    </p>
                </li>
            </ul>
        </section>

        <!-- INVENTORY SPOTLIGHT -->
        <section class="border-t border-border/40">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-10 lg:py-24">
                <div class="mb-8 flex items-end justify-between sm:mb-10">
                    <div>
                        <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                            Inventory spotlight
                        </p>
                        <h2 class="mt-2 text-2xl font-medium tracking-tight text-foreground sm:mt-3 sm:text-3xl lg:text-4xl">
                            On the lot now.
                        </h2>
                    </div>
                    <span class="text-[10px] tabular-nums text-muted-foreground sm:text-xs">
                        01 / available
                    </span>
                </div>

                <article class="grid grid-cols-12 gap-4 sm:gap-6 lg:gap-10">
                    <div class="col-span-12 grid grid-cols-12 gap-3 sm:gap-4 lg:col-span-7">
                        <div class="relative col-span-12 aspect-[16/10] overflow-hidden rounded-2xl bg-muted/40 sm:rounded-3xl">
                            <img
                                :src="spotlight.images.hero"
                                :alt="`${spotlight.name}, exterior`"
                                class="size-full object-cover"
                                loading="lazy"
                            />
                            <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-background/85 px-2.5 py-1 text-[10px] font-medium uppercase tracking-wider text-foreground backdrop-blur">
                                <span class="size-1 rounded-full bg-brand" />
                                {{ spotlight.tag }}
                            </span>
                        </div>
                        <div class="col-span-6 aspect-[5/4] overflow-hidden rounded-2xl bg-muted/40">
                            <img
                                :src="spotlight.images.interior"
                                :alt="`${spotlight.name}, interior`"
                                class="size-full object-cover"
                                loading="lazy"
                            />
                        </div>
                        <div class="col-span-6 aspect-[5/4] overflow-hidden rounded-2xl bg-muted/40">
                            <img
                                :src="spotlight.images.detail"
                                :alt="`${spotlight.name}, detail`"
                                class="size-full object-cover"
                                loading="lazy"
                            />
                        </div>
                    </div>

                    <div class="col-span-12 flex flex-col justify-between gap-6 lg:col-span-5 lg:gap-8 lg:py-2">
                        <div>
                            <h3 class="text-2xl font-medium tracking-tight text-foreground sm:text-3xl lg:text-4xl">
                                {{ spotlight.name }}
                            </h3>
                            <p class="mt-2 max-w-md text-sm leading-relaxed text-muted-foreground sm:mt-3 sm:text-base">
                                {{ spotlight.tagline }}
                            </p>

                            <div class="mt-6 grid gap-5 sm:mt-7 sm:grid-cols-2 sm:gap-6">
                                <div v-for="p in spotlight.pricing" :key="p.label">
                                    <p class="text-[10px] uppercase tracking-[0.14em] text-muted-foreground">
                                        {{ p.label }}
                                    </p>
                                    <p class="mt-1.5 text-xl font-medium tabular-nums text-foreground sm:text-2xl">
                                        {{ p.value }}
                                    </p>
                                    <p class="mt-1 text-[11px] leading-snug text-muted-foreground">
                                        {{ p.note }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <dl class="grid grid-cols-2 gap-x-6 gap-y-4 border-t border-border/40 pt-6 text-sm sm:grid-cols-3 sm:gap-y-5">
                            <div v-for="s in spotlight.specs" :key="s.label">
                                <dt class="text-[10px] uppercase tracking-wider text-muted-foreground">
                                    {{ s.label }}
                                </dt>
                                <dd class="mt-1 text-base font-medium tabular-nums text-foreground">
                                    {{ s.value }}
                                </dd>
                            </div>
                        </dl>

                        <Link
                            :href="route('get-started')"
                            class="group inline-flex w-full items-center justify-center gap-2 rounded-full bg-foreground px-5 py-3 text-sm font-medium text-background transition-opacity hover:opacity-90 sm:w-auto"
                        >
                            I'm interested
                            <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" />
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <!-- FINAL CTA -->
        <section class="border-t border-border/40">
            <div class="mx-auto flex max-w-7xl flex-col items-start gap-6 px-4 py-14 sm:flex-row sm:items-end sm:justify-between sm:px-6 sm:py-20 lg:px-10">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                        Ready when you are
                    </p>
                    <h2 class="mt-2 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        One short form. Then we talk.
                    </h2>
                    <p class="mt-3 max-w-md text-sm text-muted-foreground">
                        A real person reads every submission and gets back within 24 hours.
                    </p>
                </div>
                <Link
                    :href="route('get-started')"
                    class="group inline-flex items-center gap-2 rounded-full bg-brand px-5 py-3 text-sm font-medium text-brand-foreground transition-transform hover:translate-y-[-1px]"
                >
                    Get started
                    <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" />
                </Link>
            </div>
        </section>
    </MarketingLayout>
</template>
