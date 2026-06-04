<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Clock, Mail, MapPin, Phone } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name ?? 'Mobility');
const supportEmail = computed(() => page.props.branding?.support_email ?? '');
const supportPhone = computed(() => page.props.branding?.support_phone ?? '');

const hours = [
    { day: 'Monday – Friday', time: '08:00 – 18:00' },
    { day: 'Saturday', time: '09:00 – 15:00' },
    { day: 'Sunday', time: 'Closed' },
];
</script>

<template>
    <Head :title="`Contact · ${brandName}`" />

    <MarketingLayout>
        <!-- HERO -->
        <section class="border-b border-border/40">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-10 lg:py-24">
                <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                    Contact
                </p>
                <h1 class="mt-3 text-4xl font-medium leading-[1.05] tracking-tightest text-foreground sm:mt-4 sm:text-5xl lg:text-6xl">
                    Get in touch.
                </h1>
                <p class="mt-5 max-w-2xl text-pretty text-sm leading-relaxed text-muted-foreground sm:text-base md:text-lg">
                    Questions about a vehicle, an application, or a fleet plan? A real person reads every
                    message and gets back within one business day. Walk-ins welcome.
                </p>
            </div>
        </section>

        <!-- CONTACT METHODS -->
        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-10 lg:py-20">
            <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-3">
                <article class="group rounded-3xl bg-muted/30 p-6 transition-colors hover:bg-muted/50 sm:p-8">
                    <div class="inline-flex size-10 items-center justify-center rounded-2xl bg-brand/10 text-brand">
                        <Mail class="size-4" />
                    </div>
                    <h2 class="mt-5 text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Email</h2>
                    <p class="mt-2 text-base font-medium tracking-tight text-foreground sm:text-lg">
                        Write to us
                    </p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        Anything that fits in writing — quotes, KYC questions, fleet enquiries.
                    </p>
                    <a
                        v-if="supportEmail"
                        :href="`mailto:${supportEmail}`"
                        class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-foreground transition-opacity hover:opacity-70"
                    >
                        {{ supportEmail }}
                        <ArrowRight class="size-3.5" />
                    </a>
                    <p v-else class="mt-5 text-sm text-muted-foreground">Coming soon</p>
                </article>

                <article class="group rounded-3xl bg-muted/30 p-6 transition-colors hover:bg-muted/50 sm:p-8">
                    <div class="inline-flex size-10 items-center justify-center rounded-2xl bg-brand/10 text-brand">
                        <Phone class="size-4" />
                    </div>
                    <h2 class="mt-5 text-[10px] uppercase tracking-[0.18em] text-muted-foreground">Phone</h2>
                    <p class="mt-2 text-base font-medium tracking-tight text-foreground sm:text-lg">
                        Talk to us
                    </p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        Fastest for time-sensitive things. WhatsApp on the same line.
                    </p>
                    <a
                        v-if="supportPhone"
                        :href="`tel:${supportPhone}`"
                        class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium tabular-nums text-foreground transition-opacity hover:opacity-70"
                    >
                        {{ supportPhone }}
                        <ArrowRight class="size-3.5" />
                    </a>
                    <p v-else class="mt-5 text-sm text-muted-foreground">Coming soon</p>
                </article>

                <article class="group rounded-3xl bg-muted/30 p-6 transition-colors hover:bg-muted/50 sm:p-8">
                    <div class="inline-flex size-10 items-center justify-center rounded-2xl bg-brand/10 text-brand">
                        <MapPin class="size-4" />
                    </div>
                    <h2 class="mt-5 text-[10px] uppercase tracking-[0.18em] text-muted-foreground">In person</h2>
                    <p class="mt-2 text-base font-medium tracking-tight text-foreground sm:text-lg">
                        Visit us
                    </p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        Drop by the showroom. Test drives by appointment work best.
                    </p>
                    <p class="mt-5 text-sm font-medium leading-relaxed text-foreground">
                        Accra, Ghana
                    </p>
                </article>
            </div>
        </section>

        <!-- HOURS + CTA -->
        <section class="border-t border-border/40">
            <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-10">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground sm:text-xs">
                        Office hours
                    </p>
                    <h2 class="mt-3 text-3xl font-medium tracking-tight text-foreground sm:text-4xl">
                        When we're around.
                    </h2>
                    <dl class="mt-8 divide-y divide-border/40">
                        <div
                            v-for="h in hours"
                            :key="h.day"
                            class="flex items-center justify-between py-4 text-sm"
                        >
                            <dt class="font-medium text-foreground">{{ h.day }}</dt>
                            <dd class="tabular-nums text-muted-foreground">{{ h.time }}</dd>
                        </div>
                    </dl>
                    <p class="mt-6 inline-flex items-center gap-2 text-xs text-muted-foreground">
                        <Clock class="size-3.5" />
                        Times are GMT (Africa/Accra).
                    </p>
                </div>

                <div class="flex flex-col justify-center rounded-3xl bg-foreground p-8 text-background sm:p-10">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-background/60 sm:text-xs">
                        Rather just start?
                    </p>
                    <h2 class="mt-3 text-2xl font-medium leading-tight tracking-tight sm:text-3xl">
                        Tell us about you in 60 seconds.
                    </h2>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-background/80">
                        Skip the call. Send a short form and a staff member will reach out within 24 hours.
                    </p>
                    <Link
                        :href="route('get-started')"
                        class="group mt-7 inline-flex items-center gap-2 self-start rounded-full bg-background px-5 py-3 text-sm font-medium text-foreground transition-transform hover:translate-y-[-1px]"
                    >
                        Get started
                        <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" />
                    </Link>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
