<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface Props {
    name: string;
    initials?: string | null;
    avatarUrl?: string | null;
    size?: 'sm' | 'md' | 'lg' | 'xl';
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    initials: null,
    avatarUrl: null,
    class: '',
});

const sizeClass = computed(() => {
    return {
        sm: 'size-8 text-[10px]',
        md: 'size-10 text-xs',
        lg: 'size-14 text-sm',
        xl: 'size-20 text-base',
    }[props.size];
});

// Stable hue from the name so each user gets a consistent tint
const tint = computed(() => {
    let hash = 0;
    for (let i = 0; i < props.name.length; i++) {
        hash = (hash * 31 + props.name.charCodeAt(i)) >>> 0;
    }
    return hash % 360;
});

const fallbackBg = computed(() => `hsl(${tint.value} 35% 88%)`);
const fallbackFg = computed(() => `hsl(${tint.value} 60% 30%)`);

const fallbackInitials = computed(() => {
    if (props.initials && props.initials.trim()) return props.initials.toUpperCase();
    const parts = props.name.trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return (parts[0] ?? '?').slice(0, 2).toUpperCase();
});
</script>

<template>
    <span
        :class="
            cn(
                'relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full font-semibold tracking-tight',
                sizeClass,
                $props.class,
            )
        "
        :style="!avatarUrl ? { backgroundColor: fallbackBg, color: fallbackFg } : undefined"
    >
        <img v-if="avatarUrl" :src="avatarUrl" :alt="name" class="size-full object-cover" />
        <template v-else>{{ fallbackInitials }}</template>
    </span>
</template>
