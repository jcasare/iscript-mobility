<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { BreadcrumbItemType } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, Grid3X3, List, Loader2, Lock, Search, ShieldCheck, Users, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface PermissionItem {
    value: string;
    label: string;
    description: string;
}

interface PermissionGroup {
    group: string;
    label: string;
    description: string;
    items: PermissionItem[];
}

interface Role {
    id: number;
    name: string;
    label: string;
    permissions: string[];
    users_count: number;
    is_super_admin: boolean;
}

interface Props {
    roles: Role[];
    permissions: PermissionGroup[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff' },
    { title: 'Roles & permissions', href: '#' },
];

const activeRoleId = ref<number>(props.roles.find((r) => !r.is_super_admin)?.id ?? props.roles[0].id);
const activeRole = computed(() => props.roles.find((r) => r.id === activeRoleId.value) ?? props.roles[0]);

// Mutable local copy of permissions for the active role
const draft = reactive<Record<number, string[]>>(Object.fromEntries(props.roles.map((r) => [r.id, [...r.permissions]])));

const saving = ref(false);
const page = usePage();
const flash = computed(() => (page.props.flash as { success?: string | null } | undefined)?.success ?? null);

function toggle(perm: string) {
    if (activeRole.value.is_super_admin) return;
    const list = draft[activeRole.value.id] ?? [];
    draft[activeRole.value.id] = list.includes(perm) ? list.filter((p) => p !== perm) : [...list, perm];
}

function hasPerm(perm: string): boolean {
    if (activeRole.value.is_super_admin) return true;
    return (draft[activeRole.value.id] ?? []).includes(perm);
}

function isRoleDirty(role: Role): boolean {
    if (role.is_super_admin) return false;
    const next = [...(draft[role.id] ?? [])].sort();
    const current = [...role.permissions].sort();
    if (next.length !== current.length) return true;
    return next.some((p, i) => p !== current[i]);
}

const dirtyRoles = computed(() => props.roles.filter(isRoleDirty));
const anyDirty = computed(() => dirtyRoles.value.length > 0);

async function save() {
    if (saving.value) return;
    const targets = dirtyRoles.value;
    if (targets.length === 0) return;
    saving.value = true;
    try {
        for (const role of targets) {
            await new Promise<void>((resolve) => {
                router.post(
                    route('roles.update', role.name),
                    { permissions: draft[role.id] ?? [] },
                    {
                        preserveScroll: true,
                        preserveState: true,
                        onFinish: () => resolve(),
                    },
                );
            });
        }
    } finally {
        saving.value = false;
    }
}

function reset() {
    for (const role of props.roles) {
        draft[role.id] = [...role.permissions];
    }
}

const totalGranted = computed(() => {
    if (activeRole.value.is_super_admin) {
        return props.permissions.reduce((s, g) => s + g.items.length, 0);
    }
    return (draft[activeRole.value.id] ?? []).length;
});

const totalPossible = computed(() => props.permissions.reduce((s, g) => s + g.items.length, 0));

// All groups collapsed by default — admins expand the one they want to
// edit so the matrix stays scannable as the catalogue grows.
const expanded = reactive<Record<string, boolean>>({});

function toggleGroup(key: string) {
    expanded[key] = !expanded[key];
}

function grantedInGroup(items: { value: string }[]): number {
    if (activeRole.value.is_super_admin) return items.length;
    const list = draft[activeRole.value.id] ?? [];
    return items.filter((i) => list.includes(i.value)).length;
}

const query = ref('');
const normalizedQuery = computed(() => query.value.trim().toLowerCase());
const searchActive = computed(() => normalizedQuery.value !== '');

function itemMatches(item: PermissionItem): boolean {
    if (!searchActive.value) return true;
    const q = normalizedQuery.value;
    return item.label.toLowerCase().includes(q) || item.description.toLowerCase().includes(q) || item.value.toLowerCase().includes(q);
}

// Groups become filtered copies; auto-expanded while searching so hits surface.
const filteredGroups = computed(() => props.permissions.map((g) => ({ ...g, items: g.items.filter(itemMatches) })).filter((g) => g.items.length > 0));

function isGroupOpen(key: string): boolean {
    return searchActive.value || !!expanded[key];
}

// Matrix-mode toggle: hit any (role, perm) cell.
type Mode = 'role' | 'matrix';
const mode = ref<Mode>('role');

function cellGranted(role: Role, perm: string): boolean {
    if (role.is_super_admin) return true;
    return (draft[role.id] ?? []).includes(perm);
}

function cellToggle(role: Role, perm: string) {
    if (role.is_super_admin) return;
    const list = draft[role.id] ?? [];
    draft[role.id] = list.includes(perm) ? list.filter((p) => p !== perm) : [...list, perm];
}
</script>

<template>
    <Head title="Roles & permissions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header>
                <Link :href="route('staff.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                    <ChevronLeft class="size-3.5" />
                    Staff
                </Link>
                <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">Roles &amp; permissions</h1>
                <p class="mt-2 max-w-2xl text-sm text-muted-foreground">
                    Pick a role on the left and toggle what it can do on the right. Changes apply to every member of that role right away. Super admin
                    bypasses every check.
                </p>
            </header>

            <p v-if="flash" class="rounded-2xl bg-success/15 px-4 py-3 text-sm text-success">{{ flash }}</p>

            <!-- Toolbar: search + mode tabs + global save/discard -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[220px] flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="query"
                        type="search"
                        :placeholder="searchActive ? 'Filtering…' : 'Search permissions (label, description, slug)'"
                        class="block w-full rounded-full bg-muted/50 py-2.5 pl-9 pr-4 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/80"
                    />
                    <button
                        v-if="searchActive"
                        type="button"
                        class="absolute right-2 top-1/2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="query = ''"
                    >
                        <X class="size-3" />
                    </button>
                </div>

                <div class="inline-flex items-center gap-0.5 rounded-full bg-muted p-0.5">
                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                            mode === 'role'
                                ? 'bg-card text-foreground shadow-sm ring-1 ring-border/60'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="mode = 'role'"
                    >
                        <List class="size-3" />
                        By role
                    </button>
                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                            mode === 'matrix'
                                ? 'bg-card text-foreground shadow-sm ring-1 ring-border/60'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="mode = 'matrix'"
                    >
                        <Grid3X3 class="size-3" />
                        Matrix
                    </button>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    <span v-if="anyDirty" class="text-[11px] tabular-nums text-muted-foreground">
                        {{ dirtyRoles.length }} role{{ dirtyRoles.length === 1 ? '' : 's' }} unsaved
                    </span>
                    <button
                        type="button"
                        class="rounded-full px-3 py-1.5 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:opacity-40"
                        :disabled="!anyDirty || saving"
                        @click="reset"
                    >
                        Discard
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-40"
                        :disabled="!anyDirty || saving"
                        @click="save"
                    >
                        <Loader2 v-if="saving" class="size-3 animate-spin" />
                        {{ saving ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </div>

            <!-- ============== BY-ROLE VIEW ============== -->
            <div v-if="mode === 'role'" class="grid grid-cols-1 gap-6 lg:grid-cols-[280px_1fr]">
                <aside class="space-y-1.5">
                    <button
                        v-for="r in roles"
                        :key="r.id"
                        type="button"
                        :class="[
                            'group flex w-full items-start gap-3 rounded-2xl px-3.5 py-3 text-left transition-colors',
                            r.id === activeRoleId ? 'bg-foreground/5 ring-1 ring-border/60' : 'hover:bg-muted/60',
                        ]"
                        @click="activeRoleId = r.id"
                    >
                        <span
                            :class="[
                                'mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-lg transition-colors',
                                r.id === activeRoleId ? 'bg-brand text-brand-foreground' : 'bg-muted text-foreground',
                            ]"
                        >
                            <ShieldCheck v-if="r.is_super_admin" class="size-3.5" />
                            <Users v-else class="size-3.5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium text-foreground">{{ r.label }}</span>
                            <span class="block text-[11px] text-muted-foreground">
                                {{ r.users_count }} member{{ r.users_count === 1 ? '' : 's' }}
                                <template v-if="!r.is_super_admin">
                                    · {{ r.permissions.length }} permission{{ r.permissions.length === 1 ? '' : 's' }}
                                </template>
                                <template v-else>· all access</template>
                            </span>
                            <span
                                v-if="isRoleDirty(r)"
                                class="mt-1 inline-flex rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[9px] font-medium uppercase tracking-wider text-amber-700 dark:text-amber-300"
                            >
                                Unsaved
                            </span>
                        </span>
                    </button>
                </aside>

                <section class="space-y-4">
                    <article class="flex flex-wrap items-end justify-between gap-3 rounded-3xl bg-card p-5 ring-1 ring-border/60 sm:p-6">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">{{ activeRole.label }}</p>
                            <p class="mt-1 text-base font-medium text-foreground">{{ totalGranted }} / {{ totalPossible }} permissions</p>
                        </div>
                        <p
                            v-if="activeRole.is_super_admin"
                            class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1.5 text-xs text-muted-foreground"
                        >
                            <Lock class="size-3" />
                            Super admin bypasses every check
                        </p>
                    </article>

                    <p v-if="searchActive" class="text-[11px] tabular-nums text-muted-foreground">
                        {{ filteredGroups.reduce((s, g) => s + g.items.length, 0) }} matching permission(s) for "{{ query }}"
                    </p>

                    <article v-for="group in filteredGroups" :key="group.group" class="overflow-hidden rounded-3xl bg-card ring-1 ring-border/60">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition-colors hover:bg-muted/40 sm:px-6 sm:py-5"
                            @click="toggleGroup(group.group)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium tracking-tight text-foreground">{{ group.label }}</span>
                                <span class="mt-0.5 block text-[11px] text-muted-foreground">{{ group.description }}</span>
                            </span>
                            <span class="rounded-full bg-muted px-2.5 py-1 text-[10px] font-medium tabular-nums text-foreground">
                                {{ grantedInGroup(group.items) }} / {{ group.items.length }}
                            </span>
                            <ChevronDown
                                :class="[
                                    'size-4 shrink-0 text-muted-foreground transition-transform duration-200',
                                    isGroupOpen(group.group) ? 'rotate-180' : '',
                                ]"
                            />
                        </button>

                        <div v-show="isGroupOpen(group.group)" class="space-y-2 border-t border-border/40 p-4 sm:p-5">
                            <button
                                v-for="item in group.items"
                                :key="item.value"
                                type="button"
                                :disabled="activeRole.is_super_admin"
                                :aria-pressed="hasPerm(item.value)"
                                :class="
                                    cn(
                                        'group flex w-full items-center gap-4 rounded-2xl p-4 text-left transition-all',
                                        hasPerm(item.value)
                                            ? 'bg-brand/8 ring-1 ring-brand/40'
                                            : 'bg-muted/30 ring-1 ring-transparent hover:bg-muted/60 hover:ring-border/60',
                                        activeRole.is_super_admin && 'cursor-not-allowed opacity-70',
                                    )
                                "
                                @click="toggle(item.value)"
                            >
                                <span
                                    :class="
                                        cn(
                                            'inline-flex size-6 shrink-0 items-center justify-center rounded-md transition-colors',
                                            hasPerm(item.value)
                                                ? 'bg-brand text-brand-foreground shadow-sm'
                                                : 'bg-background text-muted-foreground ring-1 ring-border',
                                        )
                                    "
                                >
                                    <svg v-if="hasPerm(item.value)" class="size-3.5" viewBox="0 0 24 24" fill="none">
                                        <path
                                            d="M5 12.5l4 4 10-10"
                                            stroke="currentColor"
                                            stroke-width="2.75"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium text-foreground">{{ item.label }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-muted-foreground">{{ item.description }}</span>
                                </span>
                                <span
                                    :class="
                                        cn(
                                            'hidden shrink-0 rounded-full px-2.5 py-1 text-[10px] font-medium uppercase tracking-wider sm:inline-block',
                                            hasPerm(item.value) ? 'bg-brand text-brand-foreground' : 'bg-muted text-muted-foreground',
                                        )
                                    "
                                >
                                    {{ hasPerm(item.value) ? 'Granted' : 'Off' }}
                                </span>
                                <span class="hidden font-mono text-[10px] text-muted-foreground/60 md:block">{{ item.value }}</span>
                            </button>
                        </div>
                    </article>
                </section>
            </div>

            <!-- ============== MATRIX VIEW ============== -->
            <div v-else class="overflow-hidden rounded-3xl bg-card ring-1 ring-border/60">
                <div class="overflow-x-auto">
                    <table class="min-w-full border-separate" style="border-spacing: 0">
                        <thead>
                            <tr>
                                <th
                                    class="sticky left-0 z-10 bg-card px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground"
                                >
                                    Permission
                                </th>
                                <th
                                    v-for="r in roles"
                                    :key="r.id"
                                    class="border-b border-border/60 px-2 py-3 text-center text-[10px] font-medium uppercase tracking-wider text-muted-foreground"
                                >
                                    <div class="flex flex-col items-center gap-0.5">
                                        <ShieldCheck v-if="r.is_super_admin" class="size-3 text-brand" />
                                        <span>{{ r.label }}</span>
                                        <span v-if="isRoleDirty(r)" class="inline-block size-1.5 rounded-full bg-amber-500" title="Unsaved changes" />
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody v-for="group in filteredGroups" :key="group.group">
                            <tr>
                                <td
                                    :colspan="roles.length + 1"
                                    class="border-b border-t border-border/40 bg-muted/30 px-5 py-2.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-muted-foreground"
                                >
                                    {{ group.label }}
                                </td>
                            </tr>
                            <tr v-for="item in group.items" :key="item.value" class="border-b border-border/40 hover:bg-muted/30">
                                <td class="sticky left-0 z-10 border-b border-border/40 bg-card px-5 py-3">
                                    <div>
                                        <p class="text-sm font-medium text-foreground">{{ item.label }}</p>
                                        <p class="text-[11px] text-muted-foreground">{{ item.value }}</p>
                                    </div>
                                </td>
                                <td v-for="r in roles" :key="r.id" class="border-b border-border/40 px-2 py-3 text-center">
                                    <button
                                        type="button"
                                        :disabled="r.is_super_admin"
                                        :aria-pressed="cellGranted(r, item.value)"
                                        :class="
                                            cn(
                                                'inline-flex size-7 items-center justify-center rounded-md transition-colors',
                                                cellGranted(r, item.value)
                                                    ? 'bg-brand text-brand-foreground'
                                                    : 'bg-muted text-muted-foreground hover:bg-muted/80',
                                                r.is_super_admin && 'cursor-not-allowed opacity-70',
                                            )
                                        "
                                        @click="cellToggle(r, item.value)"
                                    >
                                        <svg v-if="cellGranted(r, item.value)" class="size-3.5" viewBox="0 0 24 24" fill="none">
                                            <path
                                                d="M5 12.5l4 4 10-10"
                                                stroke="currentColor"
                                                stroke-width="2.75"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tbody v-if="!filteredGroups.length">
                            <tr>
                                <td :colspan="roles.length + 1" class="px-5 py-12 text-center text-sm text-muted-foreground">
                                    No permissions match "{{ query }}".
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
