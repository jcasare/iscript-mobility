<script setup lang="ts">
import Wordmark from '@/components/Wordmark.vue';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const { appearance, updateAppearance } = useAppearance();

const supportEmail = computed(() => page.props.branding?.support_email ?? '');
const isDark = computed(() => appearance.value === 'dark');
const year = new Date().getFullYear();

function toggleTheme() {
    updateAppearance(isDark.value ? 'light' : 'dark');
}
</script>

<template>
    <div class="relative flex min-h-svh flex-col bg-background text-foreground antialiased">
        <header class="sticky top-0 z-30 w-full backdrop-blur-md">
            <div class="absolute inset-0 -z-10 bg-background/70" aria-hidden="true" />
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between px-4 sm:h-16 sm:px-6 lg:px-10">
                <Wordmark size="md" />
                <nav class="flex items-center gap-1 text-sm">
                    <Link
                        :href="route('inventory.index')"
                        class="hidden rounded-full px-3 py-1.5 text-muted-foreground transition-colors hover:text-foreground sm:inline-flex"
                    >
                        Inventory
                    </Link>
                    <Link
                        :href="route('contact')"
                        class="hidden rounded-full px-3 py-1.5 text-muted-foreground transition-colors hover:text-foreground sm:inline-flex"
                    >
                        Contact
                    </Link>
                    <Link
                        :href="route('login')"
                        class="hidden rounded-full px-3 py-1.5 text-muted-foreground transition-colors hover:text-foreground sm:inline-flex"
                    >
                        Staff login
                    </Link>
                    <Link
                        :href="route('get-started')"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-3 py-1.5 text-xs font-medium tracking-wide text-background transition-opacity hover:opacity-90 sm:px-3.5"
                    >
                        Get started
                    </Link>
                    <button
                        type="button"
                        class="ml-1 inline-flex size-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                        @click="toggleTheme"
                    >
                        <Sun v-if="isDark" class="size-4" />
                        <Moon v-else class="size-4" />
                    </button>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 border-t border-border/60 sm:mt-24">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-10 lg:px-10"
            >
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:gap-x-5">
                    <Wordmark size="md" />
                    <span class="text-xs"> Powered by <span class="font-medium tracking-tight text-foreground/80">iScript</span> </span>
                    <span class="text-xs tabular-nums">© {{ year }}</span>
                </div>
                <div class="flex flex-col gap-1 sm:items-end">
                    <span v-if="supportEmail">
                        Support ·
                        <a :href="`mailto:${supportEmail}`" class="font-medium text-foreground transition-opacity hover:opacity-70">
                            {{ supportEmail }}
                        </a>
                    </span>
                    <span class="text-xs">Built in Accra. For Ghana, and beyond.</span>
                </div>
            </div>
        </footer>

        <Toaster position="bottom-right" :toast-options="{ class: 'font-sans' }" />
    </div>
</template>
