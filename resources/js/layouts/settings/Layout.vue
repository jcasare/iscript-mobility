<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleUser, KeyRound, Palette } from 'lucide-vue-next';
import { computed } from 'vue';

interface NavLink {
    title: string;
    href: string;
    icon: typeof CircleUser;
    description: string;
}

const items: NavLink[] = [
    { title: 'Profile', href: '/settings/profile', icon: CircleUser, description: 'Name, email, avatar' },
    { title: 'Password', href: '/settings/password', icon: KeyRound, description: 'Change sign-in password' },
    { title: 'Appearance', href: '/settings/appearance', icon: Palette, description: 'Light, dark, or auto' },
];

const currentPath = computed(() => (typeof window !== 'undefined' ? window.location.pathname : '/settings/profile'));
</script>

<template>
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <header>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand">Account</p>
            <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Settings</h1>
            <p class="mt-2 text-sm text-muted-foreground">Manage how you appear inside the workspace.</p>
        </header>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[260px_1fr]">
            <aside>
                <nav class="space-y-1.5">
                    <Link
                        v-for="item in items"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'group flex items-start gap-3 rounded-2xl px-3.5 py-3 transition-colors',
                            currentPath === item.href ? 'bg-foreground/5 ring-1 ring-border/60' : 'hover:bg-muted/60',
                        ]"
                    >
                        <span
                            :class="[
                                'mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-lg transition-colors',
                                currentPath === item.href
                                    ? 'bg-brand text-brand-foreground'
                                    : 'bg-muted text-foreground group-hover:bg-foreground/10',
                            ]"
                        >
                            <component :is="item.icon" class="size-3.5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium text-foreground">{{ item.title }}</span>
                            <span class="block text-[11px] text-muted-foreground">{{ item.description }}</span>
                        </span>
                    </Link>
                </nav>
            </aside>

            <section class="min-w-0">
                <slot />
            </section>
        </div>
    </div>
</template>
