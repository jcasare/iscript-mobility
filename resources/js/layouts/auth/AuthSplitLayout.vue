<script setup lang="ts">
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const brandName = computed(() => page.props.branding?.name ?? page.props.name ?? 'iScript Autos');
const year = new Date().getFullYear();

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="grid min-h-svh lg:grid-cols-5">
        <!-- Image panel -->
        <aside class="relative hidden overflow-hidden bg-foreground lg:col-span-3 lg:block">
            <img
                src="/images/inventory/eado-ev460/front.jpg"
                alt=""
                class="absolute inset-0 size-full object-cover"
            />
            <div
                class="absolute inset-0 bg-gradient-to-tr from-black/85 via-black/40 to-transparent"
                aria-hidden="true"
            />
            <div class="relative z-10 flex h-full flex-col justify-between p-10 text-white xl:p-12">
                <Link
                    :href="route('home')"
                    class="inline-flex items-center gap-2 text-sm font-medium tracking-tight transition-opacity hover:opacity-80"
                >
                    <span class="inline-block size-1.5 rounded-full bg-brand-2" />
                    {{ brandName }}
                </Link>

                <div class="max-w-md space-y-4">
                    <p class="text-[10px] uppercase tracking-[0.22em] text-white/60">
                        Operations console
                    </p>
                    <h2 class="text-balance text-3xl font-medium leading-[1.05] tracking-tight sm:text-4xl xl:text-5xl">
                        Move every lead forward.
                    </h2>
                    <p class="text-pretty text-sm leading-relaxed text-white/75 sm:text-base">
                        One workspace for the customer pipeline, the inventory on the lot, the contracts
                        in motion, and the fleet on the road.
                    </p>
                </div>

                <div class="flex items-center justify-between text-xs text-white/60">
                    <span class="tabular-nums">&copy; {{ year }} {{ brandName }}</span>
                    <Link :href="route('home')" class="inline-flex items-center gap-1 transition-opacity hover:opacity-80">
                        Back to site <ArrowUpRight class="size-3.5" />
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Form panel -->
        <section class="flex items-center justify-center px-6 py-10 sm:px-10 lg:col-span-2 lg:p-10 xl:p-14">
            <div class="w-full max-w-sm space-y-10">
                <header class="space-y-6">
                    <Link :href="route('home')" class="inline-flex items-center" :aria-label="brandName">
                        <img
                            src="/images/logo.png"
                            :alt="brandName"
                            class="h-10 w-auto select-none dark:hidden sm:h-12"
                            draggable="false"
                        />
                        <span class="hidden items-baseline gap-2 text-lg font-medium tracking-tight text-foreground dark:inline-flex">
                            <span class="inline-block size-1.5 translate-y-[-1px] rounded-full bg-brand" />
                            {{ brandName }}
                        </span>
                    </Link>

                    <div class="space-y-1.5">
                        <p class="text-[10px] uppercase tracking-[0.2em] text-muted-foreground">
                            Staff sign-in
                        </p>
                        <h1 v-if="title" class="text-2xl font-medium tracking-tight text-foreground sm:text-3xl">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-sm leading-relaxed text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </header>

                <slot />

                <footer class="text-xs text-muted-foreground">
                    Trouble signing in? Talk to your platform admin.
                </footer>
            </div>
        </section>
    </div>
</template>
