<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, type HTMLAttributes } from 'vue';

interface Props {
    class?: HTMLAttributes['class'];
}

defineProps<Props>();

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name ?? 'iScript Autos');
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center rounded-md bg-brand text-brand-foreground">
        <AppLogoIcon class="text-[11px]" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate font-semibold leading-none">{{ brandName }}</span>
    </div>
</template>
