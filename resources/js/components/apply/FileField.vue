<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Image as ImageIcon, RefreshCw, Upload, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Props {
    modelValue: File | null;
    label: string;
    error?: string;
    hint?: string;
    accept?: string;
    inputId?: string;
}

const props = withDefaults(defineProps<Props>(), {
    accept: 'image/jpeg,image/png,image/webp,application/pdf',
    hint: 'JPG, PNG, or PDF · max 5 MB · recommended under 2 MB',
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: File | null): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);

const isImage = computed(() => {
    if (!props.modelValue) return false;
    return props.modelValue.type.startsWith('image/');
});

const fileSizeKb = computed(() => {
    if (!props.modelValue) return '';
    return `${(props.modelValue.size / 1024).toFixed(0)} KB`;
});

watch(
    () => props.modelValue,
    (file) => {
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
            previewUrl.value = null;
        }
        if (file && file.type.startsWith('image/')) {
            previewUrl.value = URL.createObjectURL(file);
        }
    },
    { immediate: true },
);

function onChange(e: Event) {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    emit('update:modelValue', file);
}

function pickFile() {
    inputRef.value?.click();
}

function clearFile() {
    emit('update:modelValue', null);
    if (inputRef.value) inputRef.value.value = '';
}
</script>

<template>
    <div>
        <div class="flex items-baseline justify-between gap-3">
            <label
                :for="inputId"
                class="block text-xs font-medium text-foreground"
            >
                {{ label }}
            </label>
            <span v-if="error" class="text-[11px] text-destructive">{{ error }}</span>
        </div>

        <input
            :id="inputId"
            ref="inputRef"
            type="file"
            class="sr-only"
            :accept="accept"
            @change="onChange"
        />

        <div
            v-if="!modelValue"
            :class="
                cn(
                    'mt-2 flex flex-col items-center justify-center gap-2 rounded-2xl bg-muted/40 px-4 py-6 text-center transition-colors hover:bg-muted/70 sm:py-8',
                    error ? 'ring-1 ring-destructive/60' : '',
                )
            "
        >
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-full bg-foreground px-4 py-2 text-xs font-medium text-background transition-opacity hover:opacity-90"
                @click="pickFile"
            >
                <Upload class="size-3.5" />
                Upload file
            </button>
            <p class="text-[11px] leading-relaxed text-muted-foreground">{{ hint }}</p>
        </div>

        <div
            v-else
            class="mt-2 flex items-center gap-3 rounded-2xl bg-muted/50 p-3 sm:p-4"
        >
            <div class="size-14 shrink-0 overflow-hidden rounded-xl bg-background/60 sm:size-16">
                <img
                    v-if="isImage && previewUrl"
                    :src="previewUrl"
                    alt=""
                    class="size-full object-cover"
                />
                <div v-else class="flex size-full items-center justify-center text-muted-foreground">
                    <ImageIcon class="size-5" />
                </div>
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-foreground">
                    {{ modelValue.name }}
                </p>
                <p class="text-[11px] tabular-nums text-muted-foreground">
                    {{ fileSizeKb }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                <button
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-background hover:text-foreground"
                    aria-label="Replace file"
                    @click="pickFile"
                >
                    <RefreshCw class="size-4" />
                </button>
                <button
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-background hover:text-destructive"
                    aria-label="Remove file"
                    @click="clearFile"
                >
                    <X class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
