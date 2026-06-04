<script setup lang="ts">
import { animate, useReducedMotion } from 'motion-v';
import { onMounted, ref, watch } from 'vue';

interface Props {
    value: number;
    duration?: number;
    decimals?: number;
    suffix?: string;
}

const props = withDefaults(defineProps<Props>(), {
    duration: 1.2,
    decimals: 0,
    suffix: '',
});

const display = ref(0);
const reduced = useReducedMotion();

function format(n: number): string {
    if (props.decimals > 0) return n.toFixed(props.decimals);
    return Math.round(n).toLocaleString();
}

function run(to: number) {
    if (reduced.value) {
        display.value = to;
        return;
    }
    animate(display.value, to, {
        duration: props.duration,
        ease: [0.22, 1, 0.36, 1],
        onUpdate: (v) => {
            display.value = v;
        },
    });
}

onMounted(() => run(props.value));
watch(
    () => props.value,
    (to) => run(to),
);
</script>

<template>
    <span class="tabular-nums"
        >{{ format(display) }}<span v-if="suffix" class="text-muted-foreground">{{ suffix }}</span></span
    >
</template>
