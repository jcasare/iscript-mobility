<script setup lang="ts">
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    size?: 'sm' | 'md' | 'lg';
    asLink?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    asLink: true,
});

const page = usePage<SharedData>();
const name = computed(() => page.props.branding?.name ?? page.props.name ?? 'iScript Autos');

const imageClass = computed(() => ({
    sm: 'h-6 sm:h-7',
    md: 'h-8 sm:h-9',
    lg: 'h-10 sm:h-12',
}[props.size]));

const textSize = computed(() => ({
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-lg',
}[props.size]));
</script>

<template>
    <component
        :is="asLink ? Link : 'span'"
        v-bind="asLink ? { href: '/' } : {}"
        class="inline-flex items-center"
        :aria-label="name"
    >
        <img
            src="/images/logo.png"
            :alt="name"
            :class="['w-auto select-none dark:hidden', imageClass]"
            draggable="false"
        />
        <span
            :class="[
                'hidden items-baseline gap-1.5 font-medium tracking-tight text-foreground dark:inline-flex',
                textSize,
            ]"
        >
            <span class="inline-flex size-1.5 translate-y-[-1px] rounded-full bg-brand" aria-hidden="true" />
            {{ name }}
        </span>
    </component>
</template>
