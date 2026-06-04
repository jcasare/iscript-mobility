<script setup lang="ts">
import { useReducedMotion } from 'motion-v';
import { computed, ref } from 'vue';

interface Point { label: string; count: number; }

interface Props {
    series: Point[];
    comparison?: Point[];
    height?: number;
    color?: string;
}

const props = withDefaults(defineProps<Props>(), {
    height: 200,
    color: 'hsl(var(--brand))',
    comparison: () => [],
});

const W = 600;
const H = computed(() => props.height);
const padL = 4;
const padR = 4;
const padT = 12;
const padB = 24;

const max = computed(() =>
    Math.max(1, ...props.series.map((p) => p.count), ...(props.comparison ?? []).map((p) => p.count)),
);

function projectSeries(series: Point[]): { x: number; y: number; label: string; count: number }[] {
    if (series.length === 0) return [];
    const innerW = W - padL - padR;
    const innerH = H.value - padT - padB;
    const step = series.length > 1 ? innerW / (series.length - 1) : 0;
    return series.map((p, i) => ({
        x: padL + step * i,
        y: padT + innerH - (p.count / max.value) * innerH,
        label: p.label,
        count: p.count,
    }));
}

const comparisonPoints = computed(() => projectSeries(props.comparison ?? []));
const comparisonPath = computed(() => {
    if (comparisonPoints.value.length === 0) return '';
    return smoothPath(comparisonPoints.value);
});

const points = computed(() => projectSeries(props.series));

function smoothPath(pts: { x: number; y: number }[]): string {
    if (pts.length === 0) return '';
    if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;
    let d = `M ${pts[0].x} ${pts[0].y}`;
    for (let i = 1; i < pts.length; i++) {
        const p0 = pts[i - 1];
        const p1 = pts[i];
        const midX = (p0.x + p1.x) / 2;
        d += ` C ${midX} ${p0.y}, ${midX} ${p1.y}, ${p1.x} ${p1.y}`;
    }
    return d;
}

const linePath = computed(() => smoothPath(points.value));
const fillPath = computed(() => {
    if (points.value.length === 0) return '';
    const baseY = H.value - padB;
    const first = points.value[0];
    const last = points.value[points.value.length - 1];
    return `${linePath.value} L ${last.x} ${baseY} L ${first.x} ${baseY} Z`;
});

const lineRef = ref<SVGPathElement | null>(null);
const pathLength = ref(0);
const reduced = useReducedMotion();
const animKey = computed(() => props.series.map((p) => p.count).join(','));

function measure() {
    if (lineRef.value) pathLength.value = lineRef.value.getTotalLength();
}

const hover = ref<number | null>(null);
const hoverX = ref(0);
const hoverY = ref(0);

function onMove(e: MouseEvent) {
    const svg = (e.currentTarget as SVGSVGElement).getBoundingClientRect();
    const x = ((e.clientX - svg.left) / svg.width) * W;
    let nearest = 0;
    let best = Infinity;
    points.value.forEach((p, i) => {
        const d = Math.abs(p.x - x);
        if (d < best) {
            best = d;
            nearest = i;
        }
    });
    hover.value = nearest;
    hoverX.value = points.value[nearest]?.x ?? 0;
    hoverY.value = points.value[nearest]?.y ?? 0;
}

function clearHover() {
    hover.value = null;
}

const hovered = computed(() => (hover.value === null ? null : props.series[hover.value]));
</script>

<template>
    <div class="relative w-full">
        <svg
            :viewBox="`0 0 ${W} ${H}`"
            preserveAspectRatio="none"
            class="block h-[var(--h)] w-full"
            :style="{ '--h': `${H}px` }"
            @mousemove="onMove"
            @mouseleave="clearHover"
        >
            <defs>
                <linearGradient :id="`area-grad-${animKey}`" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" :stop-color="color" stop-opacity="0.35" />
                    <stop offset="1" :stop-color="color" stop-opacity="0" />
                </linearGradient>
            </defs>

            <line
                v-for="i in 4"
                :key="i"
                :x1="padL"
                :x2="W - padR"
                :y1="padT + ((H - padT - padB) / 4) * i"
                :y2="padT + ((H - padT - padB) / 4) * i"
                stroke="hsl(var(--border))"
                stroke-width="0.5"
                stroke-dasharray="2 4"
            />

            <path
                :d="fillPath"
                :fill="`url(#area-grad-${animKey})`"
                class="origin-bottom"
                :style="{
                    animation: reduced ? 'none' : 'area-fade 0.9s 0.3s cubic-bezier(0.22, 1, 0.36, 1) both',
                }"
            />

            <path
                v-if="comparisonPath"
                :d="comparisonPath"
                fill="none"
                stroke="hsl(var(--muted-foreground))"
                stroke-width="1"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-dasharray="3 4"
                opacity="0.55"
                vector-effect="non-scaling-stroke"
                :style="{
                    animation: reduced ? 'none' : 'ghost-fade 1s 0.6s ease-out both',
                }"
            />

            <path
                ref="lineRef"
                :d="linePath"
                fill="none"
                :stroke="color"
                stroke-width="1.75"
                stroke-linecap="round"
                stroke-linejoin="round"
                :style="{
                    strokeDasharray: reduced ? 'none' : pathLength,
                    strokeDashoffset: reduced ? 0 : pathLength,
                    animation: reduced ? 'none' : 'line-draw 1.4s cubic-bezier(0.22, 1, 0.36, 1) forwards',
                }"
                @load="measure"
                vector-effect="non-scaling-stroke"
            />

            <g v-if="hover !== null">
                <line
                    :x1="hoverX"
                    :x2="hoverX"
                    :y1="padT"
                    :y2="H - padB"
                    stroke="hsl(var(--border))"
                    stroke-width="0.75"
                />
                <circle :cx="hoverX" :cy="hoverY" r="6" :fill="color" fill-opacity="0.18" />
                <circle :cx="hoverX" :cy="hoverY" r="3.5" :fill="color" />
            </g>
        </svg>

        <div
            v-if="hovered"
            class="pointer-events-none absolute -translate-x-1/2 -translate-y-full rounded-lg bg-foreground px-2.5 py-1.5 text-[11px] font-medium text-background shadow-lg"
            :style="{ left: `${(hoverX / W) * 100}%`, top: `${(hoverY / H) * 100}%` }"
        >
            <span class="block tabular-nums">{{ hovered.count }} lead{{ hovered.count === 1 ? '' : 's' }}</span>
            <span class="block text-[10px] opacity-70">{{ hovered.label }}</span>
        </div>
    </div>
</template>

<style scoped>
@keyframes line-draw {
    to { stroke-dashoffset: 0; }
}
@keyframes area-fade {
    from { opacity: 0; transform: scaleY(0.6); }
    to { opacity: 1; transform: scaleY(1); }
}
@keyframes ghost-fade {
    from { opacity: 0; }
    to { opacity: 0.55; }
}
</style>
