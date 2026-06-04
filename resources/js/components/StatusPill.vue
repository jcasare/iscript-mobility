<script setup lang="ts">
import { statusVisual } from '@/lib/statusColors';
import { cn } from '@/lib/utils';
import type { LeadStatus } from '@/types/lead';
import { computed } from 'vue';

interface Props {
    status: LeadStatus;
    size?: 'sm' | 'md';
    dotOnly?: boolean;
    label?: string;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    dotOnly: false,
});

const visual = computed(() => statusVisual(props.status));
const text = computed(() => props.label ?? visual.value.label);

const isMuted = computed(() => props.status === 'rejected');
const isNew = computed(() => props.status === 'new');
const isConverted = computed(() => props.status === 'converted');
const hasPulse = computed(() => isNew.value || isConverted.value);

const pulseClass = computed(() =>
    isConverted.value ? 'status-ping-strong' : isNew.value ? 'status-ping' : '',
);

const dotSize = computed(() => (props.size === 'sm' ? 'size-1.5' : 'size-2'));

const dotStyle = computed(() => {
    if (isMuted.value) {
        return {
            backgroundColor: 'hsl(var(--muted-foreground) / 0.6)',
        };
    }
    const c = `hsl(var(--status-${props.status}))`;
    const cGlow = `hsl(var(--status-${props.status}) / 0.65)`;
    const cRing = `hsl(var(--status-${props.status}) / 0.22)`;
    return {
        backgroundColor: c,
        boxShadow: `0 0 8px ${cGlow}, 0 0 0 3px ${cRing}`,
    };
});

const pingStyle = computed(() => ({
    backgroundColor: `hsl(var(--status-${props.status}))`,
}));
</script>

<template>
    <span
        v-if="dotOnly"
        class="relative inline-flex"
        :class="dotSize"
        :aria-label="text"
    >
        <span
            v-if="hasPulse"
            class="absolute inset-0 rounded-full"
            :class="pulseClass"
            :style="pingStyle"
            aria-hidden="true"
        />
        <span
            class="relative inline-block rounded-full"
            :class="dotSize"
            :style="dotStyle"
        />
    </span>
    <span
        v-else
        :class="
            cn(
                'inline-flex items-center gap-2 rounded-full font-medium tabular-nums',
                size === 'sm' ? 'px-2.5 py-1 text-2xs uppercase tracking-wider' : 'px-3 py-1.5 text-xs',
                visual.pill,
            )
        "
    >
        <span class="relative inline-flex" :class="dotSize" aria-hidden="true">
            <span
                v-if="hasPulse"
                class="absolute inset-0 rounded-full"
                :class="pulseClass"
                :style="pingStyle"
            />
            <span
                class="relative inline-block rounded-full"
                :class="dotSize"
                :style="dotStyle"
            />
        </span>
        {{ text }}
    </span>
</template>
