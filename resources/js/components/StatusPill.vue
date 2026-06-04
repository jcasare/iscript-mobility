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
</script>

<template>
    <span
        v-if="dotOnly"
        :class="['inline-block size-1.5 rounded-full', visual.dot]"
        :aria-label="text"
    />
    <span
        v-else
        :class="
            cn(
                'inline-flex items-center gap-1.5 rounded-full font-medium tabular-nums',
                size === 'sm' ? 'px-2 py-0.5 text-2xs uppercase tracking-wider' : 'px-2.5 py-1 text-xs',
                visual.pill,
            )
        "
    >
        <span :class="['inline-block size-1.5 rounded-full', visual.dot]" aria-hidden="true" />
        {{ text }}
    </span>
</template>
