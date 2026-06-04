<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Bug, ImagePlus, Send, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const open = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);
const screenshotPreview = ref<string | null>(null);
const page = usePage();

const form = useForm({
    description: '',
    url: '' as string,
    screenshot: null as File | null,
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.url = window.location.href;
    } else {
        form.reset();
        form.clearErrors();
        if (screenshotPreview.value) URL.revokeObjectURL(screenshotPreview.value);
        screenshotPreview.value = null;
        if (fileInput.value) fileInput.value.value = '';
    }
});

const screenshotSizeKb = computed(() => {
    if (!form.screenshot) return '';
    const kb = form.screenshot.size / 1024;
    return kb < 1024 ? `${kb.toFixed(0)} KB` : `${(kb / 1024).toFixed(1)} MB`;
});

function pickFile() {
    fileInput.value?.click();
}

function onFile(e: Event) {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    form.screenshot = file;
    if (screenshotPreview.value) URL.revokeObjectURL(screenshotPreview.value);
    screenshotPreview.value = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
}

function clearFile() {
    form.screenshot = null;
    if (screenshotPreview.value) URL.revokeObjectURL(screenshotPreview.value);
    screenshotPreview.value = null;
    if (fileInput.value) fileInput.value.value = '';
}

function submit() {
    form
        .transform((data) => ({
            description: data.description,
            url: data.url || window.location.href,
            screenshot: data.screenshot,
        }))
        .post(route('bug-reports.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        });
}

const flash = computed(() => (page.props.flash as { success?: string | null } | undefined)?.success ?? null);
</script>

<template>
    <button
        type="button"
        class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 rounded-full bg-foreground px-4 py-2.5 text-xs font-medium text-background shadow-lg transition-transform hover:translate-y-[-1px] sm:bottom-6 sm:right-6"
        :aria-label="'Report a bug'"
        @click="open = true"
    >
        <Bug class="size-3.5" />
        <span class="hidden sm:inline">Report a bug</span>
    </button>

    <transition
        enter-active-class="transition ease-out duration-150"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-3 backdrop-blur-sm sm:items-center sm:p-6"
            @click.self="open = false"
        >
            <div class="flex w-full max-w-lg flex-col gap-5 rounded-3xl bg-background p-6 shadow-2xl sm:p-8">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground/70">
                            Report a bug
                        </p>
                        <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground sm:text-2xl">
                            Tell us what went wrong.
                        </h2>
                    </div>
                    <button
                        type="button"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        aria-label="Close"
                        @click="open = false"
                    >
                        <X class="size-4" />
                    </button>
                </div>

                <p v-if="flash" class="rounded-2xl bg-success/15 px-4 py-3 text-sm text-success">
                    {{ flash }}
                </p>

                <form class="space-y-5" @submit.prevent="submit">
                    <div class="space-y-2">
                        <label for="bug-description" class="block text-xs font-medium text-foreground">
                            What happened?
                        </label>
                        <textarea
                            id="bug-description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Steps to reproduce, what you expected, what actually happened."
                            class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                        />
                        <p v-if="form.errors.description" class="text-xs text-destructive">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-medium text-foreground">
                            Screenshot <span class="text-muted-foreground/70">(optional)</span>
                        </label>
                        <input
                            ref="fileInput"
                            type="file"
                            class="sr-only"
                            accept="image/png,image/jpeg,image/webp"
                            @change="onFile"
                        />
                        <div
                            v-if="!form.screenshot"
                            class="flex items-center justify-between gap-3 rounded-2xl bg-muted/40 px-4 py-3 text-xs text-muted-foreground"
                        >
                            <span>PNG, JPG or WEBP. Helps a lot.</span>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-3 py-1.5 text-xs font-medium text-background transition-opacity hover:opacity-90"
                                @click="pickFile"
                            >
                                <ImagePlus class="size-3.5" />
                                Add
                            </button>
                        </div>
                        <div v-else class="flex items-center gap-3 rounded-2xl bg-muted/50 p-3">
                            <img
                                v-if="screenshotPreview"
                                :src="screenshotPreview"
                                alt=""
                                class="size-14 shrink-0 rounded-xl object-cover"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-foreground">
                                    {{ form.screenshot.name }}
                                </p>
                                <p class="text-[11px] tabular-nums text-muted-foreground">
                                    {{ screenshotSizeKb }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex size-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-background hover:text-destructive"
                                aria-label="Remove screenshot"
                                @click="clearFile"
                            >
                                <X class="size-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.screenshot" class="text-xs text-destructive">
                            {{ form.errors.screenshot }}
                        </p>
                    </div>

                    <p class="text-[11px] leading-relaxed text-muted-foreground">
                        We automatically attach the page URL and your browser info so we can reproduce.
                        No personal data beyond that is captured.
                    </p>

                    <div class="flex items-center justify-end gap-2 border-t border-border/40 pt-4">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1.5 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            @click="open = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                        >
                            <Send v-if="!form.processing" class="size-3.5" />
                            {{ form.processing ? 'Sending…' : 'Send report' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </transition>
</template>
