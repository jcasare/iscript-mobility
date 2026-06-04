<script setup lang="ts">
import { Calendar, Loader2 } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

interface Option { value: string; label: string; }

interface Props {
    current: { value: string; label: string; from: string; to: string };
    options: Option[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update', payload: Record<string, unknown>): void;
}>();

const showCustom = ref(props.current.value === 'custom');
const draft = reactive({ from: props.current.from, to: props.current.to });
const loading = ref(false);
const pending = ref<string | null>(null);

watch(
    () => props.current,
    (c) => {
        draft.from = c.from;
        draft.to = c.to;
        showCustom.value = c.value === 'custom';
    },
);

async function fetchData(params: Record<string, string>, key: string) {
    pending.value = key;
    loading.value = true;
    try {
        const url = new URL(route('dashboard.data'), window.location.origin);
        Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
        const res = await fetch(url.toString(), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        emit('update', data);
    } catch (err) {
        console.warn('Dashboard range fetch failed', err);
    } finally {
        loading.value = false;
        pending.value = null;
    }
}

function pick(value: string) {
    if (value === 'custom') {
        showCustom.value = true;
        return;
    }
    showCustom.value = false;
    if (value === props.current.value) return;
    fetchData({ range: value }, value);
}

function applyCustom() {
    if (!draft.from || !draft.to) return;
    fetchData({ range: 'custom', from: draft.from, to: draft.to }, 'custom');
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex items-center gap-0.5 rounded-full bg-muted p-0.5">
            <button
                v-for="opt in options"
                :key="opt.value"
                type="button"
                :class="[
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                    current.value === opt.value
                        ? 'bg-card text-foreground shadow-sm ring-1 ring-border/60'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                :disabled="loading"
                @click="pick(opt.value)"
            >
                <Loader2 v-if="pending === opt.value" class="size-3 animate-spin" />
                {{ opt.label.replace(/^Last /, '').replace(/^Year to date$/, 'YTD').replace(/^Custom range$/, 'Custom') }}
            </button>
        </div>
        <transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
        >
            <div
                v-if="showCustom"
                class="flex flex-wrap items-center gap-2 rounded-full bg-muted px-2 py-1.5"
            >
                <Calendar class="ml-1 size-3.5 text-muted-foreground" />
                <input
                    v-model="draft.from"
                    type="date"
                    class="bg-transparent text-xs tabular-nums text-foreground outline-none"
                />
                <span class="text-[10px] text-muted-foreground">→</span>
                <input
                    v-model="draft.to"
                    type="date"
                    class="bg-transparent text-xs tabular-nums text-foreground outline-none"
                />
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-full bg-brand px-3 py-1 text-[11px] font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-60"
                    :disabled="loading"
                    @click="applyCustom"
                >
                    <Loader2 v-if="pending === 'custom'" class="size-3 animate-spin" />
                    Apply
                </button>
            </div>
        </transition>
    </div>
</template>
