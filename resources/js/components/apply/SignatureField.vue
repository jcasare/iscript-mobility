<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    modelValue: string;
    label?: string;
    error?: string;
    inputId?: string;
    placeholder?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: 'Type your full name as your signature',
    placeholder: 'Your full name',
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const value = computed({
    get: () => props.modelValue,
    set: (v: string) => emit('update:modelValue', v),
});

const hasContent = computed(() => value.value.trim().length > 0);
</script>

<template>
    <div>
        <label :for="inputId" class="block text-xs font-medium text-foreground">
            {{ label }}
        </label>
        <input
            :id="inputId"
            v-model="value"
            type="text"
            :placeholder="placeholder"
            autocomplete="name"
            class="mt-2 block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
        />
        <div
            class="mt-3 flex h-20 items-center rounded-xl bg-background/60 px-5 ring-1 ring-border/40"
        >
            <span
                v-if="hasContent"
                class="font-signature text-3xl leading-none text-foreground sm:text-4xl"
            >
                {{ value }}
            </span>
            <span v-else class="text-xs italic text-muted-foreground/60">
                Your signature will appear here.
            </span>
        </div>
        <p v-if="error" class="mt-2 text-xs text-destructive">{{ error }}</p>
    </div>
</template>
