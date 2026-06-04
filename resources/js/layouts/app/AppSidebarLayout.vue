<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import BugReporterTrigger from '@/components/BugReporterTrigger.vue';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<SharedData>();
const impersonating = computed(() => page.props.impersonation?.active ?? false);
const impersonator = computed(() => page.props.impersonation?.impersonator ?? null);
const currentName = computed(() => page.props.auth?.user?.name ?? 'this user');
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar">
            <div
                v-if="impersonating"
                class="flex flex-wrap items-center justify-between gap-3 bg-destructive px-4 py-2.5 text-destructive-foreground sm:px-6"
            >
                <div class="flex items-center gap-2.5 text-xs sm:text-sm">
                    <ShieldAlert class="size-4 shrink-0" />
                    <span>
                        Signed in as
                        <span class="font-semibold">{{ currentName }}</span>
                        <span v-if="impersonator" class="opacity-80">
                            · originally <span class="font-medium">{{ impersonator.name }}</span>
                        </span>
                    </span>
                </div>
                <Link
                    :href="route('impersonate.leave')"
                    method="post"
                    as="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-destructive-foreground/15 px-3.5 py-1.5 text-xs font-medium text-destructive-foreground transition-colors hover:bg-destructive-foreground/25"
                >
                    <ArrowLeft class="size-3.5" />
                    Return to your account
                </Link>
            </div>
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <BugReporterTrigger />
    </AppShell>
</template>
