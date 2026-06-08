<script setup lang="ts">
// The `form` prop is Inertia's useForm() reactive object. We intentionally
// mutate it from the child (it's the supported pattern for shared form
// state) and disable the strict prop-mutation rule for this file.
/* eslint-disable vue/no-mutating-props */
import type { Option } from '@/types/lead';
import type { Vehicle } from '@/types/vehicle';
import type { InertiaForm } from '@inertiajs/vue3';
import { Plus, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface FormShape {
    make: string;
    model: string;
    year_made: number | string;
    trim: string;
    vin: string;
    registration_number: string;
    color: string;
    mileage_km: number | string;
    condition: string;
    body_type: string;
    fuel_type: string;
    transmission: string;
    seats: number | string;
    price_minor: number | string;
    work_and_pay_price_minor: number | string;
    currency_code: string;
    status: string;
    description: string;
    features: string[];
    [key: string]: unknown;
}

interface Options {
    statuses: Option[];
    conditions: Option[];
    body_types: Option[];
    fuel_types: Option[];
    transmissions: Option[];
}

defineProps<{
    form: InertiaForm<FormShape>;
    options: Options;
    vehicle?: Vehicle | null;
}>();

const featureDraft = ref('');

function addFeature(form: InertiaForm<FormShape>) {
    const v = featureDraft.value.trim();
    if (!v) return;
    form.features = [...form.features, v];
    featureDraft.value = '';
}

function removeFeature(form: InertiaForm<FormShape>, i: number) {
    form.features = form.features.filter((_, idx) => idx !== i);
}
</script>

<template>
    <div class="space-y-8">
        <fieldset class="space-y-5">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Identity</legend>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Make</span>
                    <input v-model="form.make" type="text" placeholder="Changan" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm" />
                    <p v-if="form.errors.make" class="text-xs text-destructive">{{ form.errors.make }}</p>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Model</span>
                    <input v-model="form.model" type="text" placeholder="Eado EV460" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm" />
                    <p v-if="form.errors.model" class="text-xs text-destructive">{{ form.errors.model }}</p>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Year</span>
                    <input
                        v-model.number="form.year_made"
                        type="number"
                        min="1990"
                        max="2050"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm tabular-nums"
                    />
                    <p v-if="form.errors.year_made" class="text-xs text-destructive">{{ form.errors.year_made }}</p>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Trim <span class="text-muted-foreground/70">(optional)</span></span>
                    <input
                        v-model="form.trim"
                        type="text"
                        placeholder="Premium, EV, etc."
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm"
                    />
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Unit details</legend>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">VIN <span class="text-muted-foreground/70">(per unit)</span></span>
                    <input
                        v-model="form.vin"
                        type="text"
                        placeholder="17-char VIN"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 font-mono text-xs uppercase"
                    />
                    <p v-if="form.errors.vin" class="text-xs text-destructive">{{ form.errors.vin }}</p>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Registration / plate</span>
                    <input
                        v-model="form.registration_number"
                        type="text"
                        placeholder="GR-0000-25"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 font-mono text-xs uppercase"
                    />
                    <p v-if="form.errors.registration_number" class="text-xs text-destructive">{{ form.errors.registration_number }}</p>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Color</span>
                    <input v-model="form.color" type="text" placeholder="Pearl White" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm" />
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Mileage (km)</span>
                    <input
                        v-model.number="form.mileage_km"
                        type="number"
                        min="0"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm tabular-nums"
                    />
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Specs</legend>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Condition</span>
                    <select v-model="form.condition" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm">
                        <option v-for="o in options.conditions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Body</span>
                    <select v-model="form.body_type" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm">
                        <option value="">—</option>
                        <option v-for="o in options.body_types" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Fuel</span>
                    <select v-model="form.fuel_type" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm">
                        <option value="">—</option>
                        <option v-for="o in options.fuel_types" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Transmission</span>
                    <select v-model="form.transmission" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm">
                        <option value="">—</option>
                        <option v-for="o in options.transmissions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Seats</span>
                    <input
                        v-model.number="form.seats"
                        type="number"
                        min="1"
                        max="50"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm tabular-nums"
                    />
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Status</span>
                    <select v-model="form.status" class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm">
                        <option v-for="o in options.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Pricing</legend>
            <p class="text-xs text-muted-foreground">Enter amounts in the smallest unit (pesewas for GHS · 100 pesewas = 1 GHS).</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Currency</span>
                    <input
                        v-model="form.currency_code"
                        type="text"
                        maxlength="3"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm uppercase"
                    />
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Outright price (minor)</span>
                    <input
                        v-model.number="form.price_minor"
                        type="number"
                        min="0"
                        placeholder="21000000"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm tabular-nums"
                    />
                </label>
                <label class="block space-y-1.5">
                    <span class="text-xs font-medium text-foreground">Work &amp; Pay total (minor)</span>
                    <input
                        v-model.number="form.work_and_pay_price_minor"
                        type="number"
                        min="0"
                        placeholder="23600000"
                        class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm tabular-nums"
                    />
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Description</legend>
            <textarea
                v-model="form.description"
                rows="4"
                placeholder="One paragraph for the public catalog."
                class="block w-full resize-none rounded-xl bg-muted/40 px-4 py-3 text-foreground placeholder:text-muted-foreground/60 text-sm leading-relaxed"
            />
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="text-[11px] font-semibold uppercase tracking-[0.14em] text-foreground">Features</legend>
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="(f, i) in form.features"
                    :key="i"
                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-xs text-foreground"
                >
                    {{ f }}
                    <button type="button" class="text-muted-foreground transition-colors hover:text-destructive" @click="removeFeature(form, i)">
                        <X class="size-3" />
                    </button>
                </span>
                <span v-if="!form.features.length" class="text-xs text-muted-foreground">None yet.</span>
            </div>
            <div class="flex gap-2">
                <input
                    v-model="featureDraft"
                    type="text"
                    placeholder="Bluetooth, reverse camera, etc."
                    class="block flex-1 rounded-xl bg-muted/40 px-4 py-2.5 text-foreground placeholder:text-muted-foreground/60 text-sm"
                    @keydown.enter.prevent="addFeature(form)"
                />
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-4 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10"
                    @click="addFeature(form)"
                >
                    <Plus class="size-3.5" />
                    Add
                </button>
            </div>
        </fieldset>
    </div>
</template>
