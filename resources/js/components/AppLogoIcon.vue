<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, type HTMLAttributes } from 'vue';

defineOptions({ inheritAttrs: false });

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();

const page = usePage<SharedData>();

const initial = computed(() => {
    const raw = (page.props.branding?.name ?? page.props.name ?? 'iScript Autos').trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return parts[0]?.slice(0, 2).toUpperCase() ?? 'IA';
});
</script>

<template>
    <span v-bind="$attrs" class="font-semibold leading-none tracking-tight">
        {{ initial }}
    </span>
</template>
