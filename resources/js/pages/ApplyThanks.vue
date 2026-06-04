<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { SharedData } from '@/types';
import type { LeadType } from '@/types/lead';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, PhoneCall } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    leadType: LeadType | null;
}

const props = defineProps<Props>();

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name);
const supportEmail = computed(() => page.props.branding?.support_email ?? '');

const isApplication = computed(() => props.leadType === 'work_and_pay');

const kicker = computed(() => (isApplication.value ? 'Application received' : 'Thanks for reaching out'));

const headline = computed(() =>
    isApplication.value
        ? { line1: 'We have it.', line2: 'Now we review.' }
        : { line1: 'We have it.', line2: 'Look out for our call.' },
);

const lede = computed(() =>
    isApplication.value
        ? `Thanks for trusting ${brandName.value}. Here's what happens next.`
        : `Thanks for trusting ${brandName.value}. A real person will be in touch shortly.`,
);

const steps = computed(() => {
    if (isApplication.value) {
        return [
            { n: '01', title: 'We review your details', body: 'A staff member reads through everything within the next business day.' },
            { n: '02', title: 'We call you', body: 'Expect a call on the number you gave us. We may ask a clarifying question or two.' },
            { n: '03', title: 'Decision and next step', body: 'If approved, we set a pickup window and walk you through the paperwork.' },
        ];
    }
    return [
        { n: '01', title: 'We read your message', body: 'A real person reads it within the next business day. No bots.' },
        { n: '02', title: 'We call you', body: 'A quick conversation about what you need, on the number you gave us.' },
        { n: '03', title: 'We make it happen', body: 'Test drive, paperwork, pickup window, fleet plan — whatever fits.' },
    ];
});
</script>

<template>
    <Head :title="`${kicker} · ${brandName}`" />

    <MarketingLayout>
        <section class="mx-auto max-w-4xl px-4 py-16 sm:px-6 sm:py-24 lg:px-10 lg:py-32">
            <div class="animate-fade-up">
                <p class="text-[10px] uppercase tracking-[0.2em] text-brand sm:text-xs">
                    {{ kicker }}
                </p>
                <h1 class="mt-3 text-4xl font-medium leading-[1.05] tracking-tightest text-foreground sm:text-5xl lg:text-6xl">
                    {{ headline.line1 }}<br />
                    {{ headline.line2 }}
                </h1>
                <p class="mt-6 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
                    {{ lede }}
                </p>
            </div>

            <ol class="mt-14 grid grid-cols-1 gap-y-10 sm:mt-20 sm:grid-cols-3 sm:gap-x-8">
                <li
                    v-for="(s, i) in steps"
                    :key="s.n"
                    class="animate-fade-up"
                    :style="{ animationDelay: `${100 + i * 80}ms` }"
                >
                    <div class="text-2xs font-medium uppercase tracking-[0.18em] text-brand tabular-nums">
                        {{ s.n }}
                    </div>
                    <h3 class="mt-3 text-lg font-medium tracking-tight text-foreground sm:text-xl">
                        {{ s.title }}
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        {{ s.body }}
                    </p>
                </li>
            </ol>

            <div
                class="mt-16 flex flex-col gap-3 border-t border-border/40 pt-8 sm:mt-24 sm:flex-row sm:items-center sm:justify-between"
            >
                <Link
                    :href="route('home')"
                    class="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    Back to home
                    <ArrowUpRight class="size-3.5" />
                </Link>
                <a
                    v-if="supportEmail"
                    :href="`mailto:${supportEmail}`"
                    class="inline-flex items-center gap-2 text-sm font-medium text-foreground transition-opacity hover:opacity-70"
                >
                    <PhoneCall class="size-4 text-brand" />
                    Need to reach us? {{ supportEmail }}
                </a>
            </div>
        </section>
    </MarketingLayout>
</template>
