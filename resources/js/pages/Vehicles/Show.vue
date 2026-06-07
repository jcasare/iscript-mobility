<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import { fullDate, relativeTime } from '@/lib/relativeTime';
import { cn } from '@/lib/utils';
import { VEHICLE_STATUS_CLASSES } from '@/lib/vehicleColors';
import type { BreadcrumbItemType } from '@/types';
import type { Option } from '@/types/lead';
import type { Vehicle } from '@/types/vehicle';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronLeft, Copy, Loader2, Pencil, Plus, Star, Trash2, Upload, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    vehicle: Vehicle;
    statuses: Option[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItemType[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Inventory', href: '/vehicles' },
    { title: props.vehicle.display_name, href: '#' },
];

const page = usePage();
const flash = computed(() => (page.props.flash as { success?: string | null } | undefined)?.success ?? null);

const statusLabel = (value: string) => props.statuses.find((s) => s.value === value)?.label ?? value;
const activeImage = ref(0);
const showDuplicate = ref(false);
const duplicateCount = ref(1);

const duplicateForm = useForm({ count: 1 });
const photoForm = useForm({ photos: [] as File[] });
const fileInput = ref<HTMLInputElement | null>(null);

function photoUrl(ulid: string): string {
    return route('vehicle-photos.view', ulid);
}

function pickFiles() {
    fileInput.value?.click();
}

function onFiles(e: Event) {
    const target = e.target as HTMLInputElement;
    photoForm.photos = Array.from(target.files ?? []);
    if (photoForm.photos.length) {
        photoForm.post(route('vehicles.photos.store', props.vehicle.ulid), {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                photoForm.reset();
                if (fileInput.value) fileInput.value.value = '';
            },
        });
    }
}

function destroyPhoto(photoUlid: string) {
    if (!confirm('Remove this photo?')) return;
    router.delete(route('vehicles.photos.destroy', [props.vehicle.ulid, photoUlid]), { preserveScroll: true });
}

function makePrimary(photoUlid: string) {
    router.post(route('vehicles.photos.primary', [props.vehicle.ulid, photoUlid]), {}, { preserveScroll: true });
}

function submitDuplicate() {
    duplicateForm.count = duplicateCount.value;
    duplicateForm.post(route('vehicles.duplicate', props.vehicle.ulid), {
        onFinish: () => {
            showDuplicate.value = false;
        },
    });
}

function destroyVehicle() {
    if (!confirm(`Delete ${props.vehicle.display_name}? This cannot be undone.`)) return;
    router.delete(route('vehicles.destroy', props.vehicle.ulid));
}
</script>

<template>
    <Head :title="vehicle.display_name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <Link :href="route('vehicles.index')" class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                        <ChevronLeft class="size-3.5" />
                        Inventory
                    </Link>
                    <h1 class="mt-2 text-3xl font-medium tracking-tightest text-foreground sm:text-4xl">{{ vehicle.display_name }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <span :class="cn('rounded-full px-3 py-1 text-[11px] font-medium', VEHICLE_STATUS_CLASSES[vehicle.status])">
                            {{ statusLabel(vehicle.status) }}
                        </span>
                        <span v-if="vehicle.vin" class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">
                            VIN · {{ vehicle.vin }}
                        </span>
                        <span v-if="vehicle.registration_number" class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">
                            Plate · {{ vehicle.registration_number }}
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                        @click="showDuplicate = true"
                    >
                        <Copy class="size-3.5" />
                        Duplicate
                    </button>
                    <Link
                        :href="route('vehicles.edit', vehicle.ulid)"
                        class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                    >
                        <Pencil class="size-3.5" />
                        Edit
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-destructive/10 px-3.5 py-2 text-xs font-medium text-destructive transition-colors hover:bg-destructive/15"
                        @click="destroyVehicle"
                    >
                        <Trash2 class="size-3.5" />
                        Delete
                    </button>
                </div>
            </header>

            <p v-if="flash" class="rounded-2xl bg-success/15 px-4 py-3 text-sm text-success">{{ flash }}</p>

            <section class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                <article class="rounded-3xl bg-card p-4 ring-1 ring-border/60 lg:col-span-3">
                    <div v-if="vehicle.photos && vehicle.photos.length" class="space-y-3">
                        <div class="aspect-[16/10] overflow-hidden rounded-2xl bg-muted">
                            <img
                                :src="photoUrl(vehicle.photos[activeImage].ulid)"
                                :alt="vehicle.photos[activeImage].alt_text ?? vehicle.display_name"
                                class="size-full object-cover"
                            />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="(p, i) in vehicle.photos"
                                :key="p.id"
                                type="button"
                                class="group relative size-16 overflow-hidden rounded-lg ring-2 transition-all"
                                :class="i === activeImage ? 'ring-brand' : 'ring-transparent hover:ring-border'"
                                @click="activeImage = i"
                            >
                                <img :src="photoUrl(p.ulid)" :alt="p.alt_text ?? ''" class="size-full object-cover" loading="lazy" />
                                <span v-if="p.is_primary" class="absolute right-0.5 top-0.5 rounded-full bg-brand p-0.5 text-brand-foreground">
                                    <Star class="size-2.5" />
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex size-16 items-center justify-center rounded-lg border-2 border-dashed border-border text-muted-foreground transition-colors hover:border-brand hover:text-brand"
                                @click="pickFiles"
                            >
                                <Plus class="size-4" />
                            </button>
                        </div>
                        <div v-if="vehicle.photos.length" class="flex items-center gap-2 text-[11px] text-muted-foreground">
                            <button
                                v-if="!vehicle.photos[activeImage].is_primary"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2 py-1 transition-colors hover:bg-foreground/10"
                                @click="makePrimary(vehicle.photos[activeImage].ulid)"
                            >
                                <Star class="size-3" />
                                Make primary
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2 py-1 transition-colors hover:bg-destructive/10 hover:text-destructive"
                                @click="destroyPhoto(vehicle.photos[activeImage].ulid)"
                            >
                                <X class="size-3" />
                                Remove
                            </button>
                        </div>
                    </div>

                    <div v-else class="flex aspect-[16/10] flex-col items-center justify-center gap-3 rounded-2xl bg-muted/50 text-center">
                        <p class="text-sm text-muted-foreground">No photos yet.</p>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-foreground px-4 py-2 text-xs font-medium text-background transition-opacity hover:opacity-90"
                            @click="pickFiles"
                        >
                            <Upload class="size-3.5" />
                            Upload photos
                        </button>
                    </div>
                    <input ref="fileInput" type="file" multiple accept="image/png,image/jpeg,image/webp" class="sr-only" @change="onFiles" />
                </article>

                <aside class="space-y-4 lg:col-span-2">
                    <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Pricing</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex items-baseline justify-between">
                                <dt class="text-muted-foreground">Outright</dt>
                                <dd class="font-medium tabular-nums text-foreground">
                                    {{ vehicle.price_minor !== null ? formatMoney(vehicle.price_minor, vehicle.currency_code) : '—' }}
                                </dd>
                            </div>
                            <div class="flex items-baseline justify-between">
                                <dt class="text-muted-foreground">Work &amp; Pay</dt>
                                <dd class="font-medium tabular-nums text-foreground">
                                    {{
                                        vehicle.work_and_pay_price_minor !== null
                                            ? formatMoney(vehicle.work_and_pay_price_minor, vehicle.currency_code)
                                            : '—'
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </article>

                    <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Specs</p>
                        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                            <dt class="text-muted-foreground">Year</dt>
                            <dd class="tabular-nums text-foreground">{{ vehicle.year_made }}</dd>
                            <template v-if="vehicle.body_type">
                                <dt class="text-muted-foreground">Body</dt>
                                <dd class="capitalize text-foreground">{{ vehicle.body_type.replace('_', ' ') }}</dd>
                            </template>
                            <template v-if="vehicle.fuel_type">
                                <dt class="text-muted-foreground">Fuel</dt>
                                <dd class="capitalize text-foreground">{{ vehicle.fuel_type.replace('_', ' ') }}</dd>
                            </template>
                            <template v-if="vehicle.transmission">
                                <dt class="text-muted-foreground">Gearbox</dt>
                                <dd class="capitalize text-foreground">{{ vehicle.transmission.replace('_', ' ') }}</dd>
                            </template>
                            <template v-if="vehicle.seats">
                                <dt class="text-muted-foreground">Seats</dt>
                                <dd class="tabular-nums text-foreground">{{ vehicle.seats }}</dd>
                            </template>
                            <template v-if="vehicle.color">
                                <dt class="text-muted-foreground">Color</dt>
                                <dd class="text-foreground">{{ vehicle.color }}</dd>
                            </template>
                            <dt class="text-muted-foreground">Mileage</dt>
                            <dd class="tabular-nums text-foreground">{{ vehicle.mileage_km.toLocaleString() }} km</dd>
                            <dt class="text-muted-foreground">Condition</dt>
                            <dd class="capitalize text-foreground">{{ vehicle.condition.replace('_', ' ') }}</dd>
                        </dl>
                    </article>

                    <article v-if="vehicle.features && vehicle.features.length" class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Features</p>
                        <ul class="mt-3 flex flex-wrap gap-1.5">
                            <li v-for="(f, i) in vehicle.features" :key="i" class="rounded-full bg-muted px-2.5 py-1 text-xs text-foreground">
                                {{ f }}
                            </li>
                        </ul>
                    </article>

                    <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Audit</p>
                        <dl class="mt-3 space-y-1.5 text-xs">
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Added by</dt>
                                <dd class="text-foreground">{{ vehicle.created_by?.name ?? 'System' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Added</dt>
                                <dd class="tabular-nums text-foreground" :title="fullDate(vehicle.created_at)">
                                    {{ relativeTime(vehicle.created_at) }}
                                </dd>
                            </div>
                            <div v-if="vehicle.listed_at" class="flex justify-between">
                                <dt class="text-muted-foreground">Listed</dt>
                                <dd class="tabular-nums text-foreground" :title="fullDate(vehicle.listed_at)">
                                    {{ relativeTime(vehicle.listed_at) }}
                                </dd>
                            </div>
                        </dl>
                    </article>
                </aside>
            </section>

            <section v-if="vehicle.description" class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Description</p>
                <p class="mt-3 max-w-3xl whitespace-pre-line text-sm leading-relaxed text-foreground">
                    {{ vehicle.description }}
                </p>
            </section>
        </div>

        <transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showDuplicate"
                class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4 backdrop-blur-sm"
                @click.self="showDuplicate = false"
            >
                <div class="w-full max-w-md rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-7">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Duplicate</p>
                    <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">How many copies?</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Each copy inherits specs, pricing, and photos. VIN, registration, and mileage are cleared so you can fill them in per unit.
                        Each copy lands as a Draft.
                    </p>

                    <label class="mt-5 block space-y-1.5">
                        <span class="text-xs font-medium text-foreground">Copies (1 to 50)</span>
                        <input
                            v-model.number="duplicateCount"
                            type="number"
                            min="1"
                            max="50"
                            class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm tabular-nums"
                        />
                    </label>

                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1.5 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            @click="showDuplicate = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                            :disabled="duplicateForm.processing || duplicateCount < 1 || duplicateCount > 50"
                            @click="submitDuplicate"
                        >
                            <Loader2 v-if="duplicateForm.processing" class="size-3 animate-spin" />
                            <Copy v-else class="size-3.5" />
                            Create {{ duplicateCount }} {{ duplicateCount === 1 ? 'copy' : 'copies' }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </AppLayout>
</template>
