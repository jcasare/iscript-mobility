<script setup lang="ts">
import { useReducedMotion } from 'motion-v';
import { computed, ref } from 'vue';

interface Slice { value: string; label: string; count: number; color: string; }

interface Props {
    slices: Slice[];
    size?: number;
    thickness?: number;
}

const props = withDefaults(defineProps<Props>(), {
    size: 200,
    thickness: 26,
});

const total = computed(() => props.slices.reduce((s, x) => s + x.count, 0));
const radius = computed(() => props.size / 2 - props.thickness / 2);
const circumference = computed(() => 2 * Math.PI * radius.value);

const segments = computed(() => {
    if (total.value === 0) return [];
    let offset = 0;
    return props.slices
        .filter((s) => s.count > 0)
        .map((s) => {
            const share = s.count / total.value;
            const length = circumference.value * share;
            const seg = {
                ...s,
                share,
                length,
                offset: -offset,
            };
            offset += length;
            return seg;
        });
});

const hover = ref<string | null>(null);
const reduced = useReducedMotion();

const focused = computed(() => {
    if (hover.value) return segments.value.find((s) => s.value === hover.value);
    return null;
});
</script>

<template>
    <div class="flex flex-wrap items-center justify-center gap-6">
        <div class="relative" :style="{ width: `${size}px`, height: `${size}px` }">
            <svg
                :viewBox="`0 0 ${size} ${size}`"
                class="-rotate-90"
                :style="{ width: `${size}px`, height: `${size}px` }"
            >
                <circle
                    :cx="size / 2"
                    :cy="size / 2"
                    :r="radius"
                    fill="none"
                    stroke="hsl(var(--muted))"
                    :stroke-width="thickness"
                />
                <circle
                    v-for="(seg, i) in segments"
                    :key="seg.value"
                    :cx="size / 2"
                    :cy="size / 2"
                    :r="radius"
                    fill="none"
                    :stroke="seg.color"
                    :stroke-width="thickness"
                    stroke-linecap="butt"
                    :stroke-dasharray="`${seg.length} ${circumference - seg.length}`"
                    :stroke-dashoffset="seg.offset"
                    :class="hover && hover !== seg.value ? 'opacity-40' : 'opacity-100'"
                    :style="{
                        transition: 'opacity 0.2s, stroke-width 0.2s',
                        strokeWidth: hover === seg.value ? thickness + 4 : thickness,
                        animation: reduced
                            ? 'none'
                            : `donut-grow 0.9s ${i * 0.08}s cubic-bezier(0.22, 1, 0.36, 1) both`,
                    }"
                    @mouseenter="hover = seg.value"
                    @mouseleave="hover = null"
                />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                <span class="text-[10px] font-medium uppercase tracking-[0.14em] text-muted-foreground">
                    {{ focused ? focused.label : 'Total' }}
                </span>
                <span class="mt-1 text-3xl font-medium tabular-nums tracking-tight text-foreground">
                    {{ focused ? focused.count : total }}
                </span>
                <span v-if="focused" class="text-[10px] tabular-nums text-muted-foreground">
                    {{ Math.round(focused.share * 100) }}% of pipeline
                </span>
            </div>
        </div>

        <ul class="flex-1 space-y-2.5">
            <li
                v-for="seg in slices"
                :key="seg.value"
                class="flex items-center gap-2.5 rounded-md px-1.5 py-1 transition-colors"
                :class="hover === seg.value ? 'bg-muted/60' : ''"
                @mouseenter="hover = seg.value"
                @mouseleave="hover = null"
            >
                <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: seg.color }" />
                <span class="flex-1 truncate text-sm text-foreground">{{ seg.label }}</span>
                <span class="text-xs tabular-nums text-muted-foreground">{{ seg.count }}</span>
            </li>
        </ul>
    </div>
</template>

<style scoped>
@keyframes donut-grow {
    from { stroke-dasharray: 0 1000; }
}
</style>
