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
const hasPing = computed(() => isNew.value || isConverted.value);

const breatheClass = computed(() =>
    isConverted.value ? 'status-dot-breathe-strong' : isNew.value ? 'status-dot-breathe' : '',
);

const ringClass = computed(() =>
    isConverted.value ? 'status-ring-strong' : isNew.value ? 'status-ring' : '',
);

const dotSize = computed(() => (props.size === 'sm' ? 'size-2' : 'size-2.5'));

const dotStyle = computed(() => {
    if (isMuted.value) {
        return {
            backgroundColor: 'hsl(var(--muted-foreground) / 0.55)',
        };
    }
    const c = `hsl(var(--status-${props.status}))`;
    const cGlow = `hsl(var(--status-${props.status}) / 0.7)`;
    const cRing = `hsl(var(--status-${props.status}) / 0.28)`;
    return {
        backgroundColor: c,
        boxShadow: `0 0 10px ${cGlow}, 0 0 0 3px ${cRing}`,
    };
});

const ringStyle = computed(() => ({
    backgroundColor: `hsl(var(--status-${props.status}))`,
}));
</script>

<template>
    <span
        v-if="dotOnly"
        class="relative inline-flex shrink-0"
        :class="dotSize"
        :aria-label="text"
    >
        <span
            v-if="hasPing"
            class="absolute inset-0 rounded-full"
            :class="ringClass"
            :style="ringStyle"
            aria-hidden="true"
        />
        <span
            class="relative inline-block rounded-full"
            :class="[dotSize, breatheClass]"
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
        <span class="relative inline-flex shrink-0" :class="dotSize" aria-hidden="true">
            <span
                v-if="hasPing"
                class="absolute inset-0 rounded-full"
                :class="ringClass"
                :style="ringStyle"
            />
            <span
                class="relative inline-block rounded-full"
                :class="[dotSize, breatheClass]"
                :style="dotStyle"
            />
        </span>
        {{ text }}
    </span>
</template>
