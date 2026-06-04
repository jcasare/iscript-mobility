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

const isLive = computed(() => props.status === 'converted');

const dotSize = computed(() => (props.size === 'sm' ? 'size-1.5' : 'size-2'));

const dotStyle = computed(() => {
    const c = `hsl(var(--status-${props.status}))`;
    const cGlow = `hsl(var(--status-${props.status}) / 0.7)`;
    const cRing = `hsl(var(--status-${props.status}) / 0.18)`;
    return {
        backgroundColor: c,
        boxShadow: `0 0 6px ${cGlow}, 0 0 0 3px ${cRing}`,
        '--pulse-color': `hsl(var(--status-${props.status}) / 0.55)`,
        '--pulse-color-soft': `hsl(var(--status-${props.status}) / 0)`,
    } as Record<string, string>;
});
</script>

<template>
    <span
        v-if="dotOnly"
        :class="['relative inline-block rounded-full', dotSize, isLive ? 'status-dot-pulse' : '']"
        :style="dotStyle"
        :aria-label="text"
    />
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
        <span
            :class="[
                'relative inline-block rounded-full',
                dotSize,
                isLive ? 'status-dot-pulse' : '',
            ]"
            :style="dotStyle"
            aria-hidden="true"
        />
        {{ text }}
    </span>
</template>
