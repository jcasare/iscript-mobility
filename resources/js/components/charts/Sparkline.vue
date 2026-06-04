<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    values: number[];
    color?: string;
    height?: number;
    fill?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    color: 'hsl(var(--brand))',
    height: 36,
    fill: true,
});

const W = 100;
const pad = 1.5;

const series = computed(() => (props.values.length === 0 ? [0, 0] : props.values));

const points = computed(() => {
    const max = Math.max(1, ...series.value);
    const step = series.value.length > 1 ? (W - pad * 2) / (series.value.length - 1) : 0;
    return series.value.map((v, i) => ({
        x: pad + step * i,
        y: pad + (props.height - pad * 2) - (v / max) * (props.height - pad * 2),
    }));
});

function smoothPath(): string {
    const pts = points.value;
    if (pts.length === 0) return '';
    let d = `M ${pts[0].x} ${pts[0].y}`;
    for (let i = 1; i < pts.length; i++) {
        const p0 = pts[i - 1];
        const p1 = pts[i];
        const mid = (p0.x + p1.x) / 2;
        d += ` C ${mid} ${p0.y}, ${mid} ${p1.y}, ${p1.x} ${p1.y}`;
    }
    return d;
}

const linePath = computed(() => smoothPath());
const fillPath = computed(() => {
    if (points.value.length === 0) return '';
    const baseY = props.height;
    const first = points.value[0];
    const last = points.value[points.value.length - 1];
    return `${linePath.value} L ${last.x} ${baseY} L ${first.x} ${baseY} Z`;
});

const gradId = computed(() => `spark-${Math.random().toString(36).slice(2, 9)}`);
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${height}`" preserveAspectRatio="none" class="block w-full" :style="{ height: `${height}px` }">
        <defs v-if="fill">
            <linearGradient :id="gradId" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0" :stop-color="color" stop-opacity="0.32" />
                <stop offset="1" :stop-color="color" stop-opacity="0" />
            </linearGradient>
        </defs>
        <path v-if="fill" :d="fillPath" :fill="`url(#${gradId})`" />
        <path
            :d="linePath"
            fill="none"
            :stroke="color"
            stroke-width="1.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            vector-effect="non-scaling-stroke"
        />
    </svg>
</template>
