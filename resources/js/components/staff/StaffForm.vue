<script setup lang="ts">
/* eslint-disable vue/no-mutating-props */
import { cn } from '@/lib/utils';
import type { Option } from '@/types/lead';
import type { InertiaForm } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';

interface FormShape {
    name: string;
    email: string;
    role: string;
    is_active?: boolean;
    send_invite?: boolean;
    [key: string]: unknown;
}

defineProps<{
    form: InertiaForm<FormShape>;
    roleOptions: Option[];
    mode: 'create' | 'edit';
}>();

function chooseRole(form: InertiaForm<FormShape>, value: string) {
    form.role = value;
}
</script>

<template>
    <div class="space-y-6">
        <label class="block space-y-1.5">
            <span class="text-xs font-medium text-foreground">Full name</span>
            <input
                v-model="form.name"
                type="text"
                placeholder="Ama Owusu"
                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
            />
            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
        </label>

        <label class="block space-y-1.5">
            <span class="text-xs font-medium text-foreground">Email</span>
            <input
                v-model="form.email"
                type="email"
                autocomplete="email"
                placeholder="ama@iscript.test"
                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
            />
            <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
            <p v-if="mode === 'create'" class="text-[11px] text-muted-foreground">An invitation link will be sent to this address.</p>
        </label>

        <fieldset class="space-y-2.5">
            <legend class="text-xs font-medium text-foreground">Role</legend>
            <p class="text-[11px] text-muted-foreground">Each staff member has one role. What that role can do is managed in Settings → Roles.</p>
            <div class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                <button
                    v-for="opt in roleOptions"
                    :key="opt.value"
                    type="button"
                    :class="
                        cn(
                            'inline-flex items-center gap-2 rounded-xl px-3.5 py-2.5 text-left text-sm transition-colors',
                            form.role === opt.value ? 'bg-brand text-brand-foreground' : 'bg-muted/40 text-foreground hover:bg-muted/70',
                        )
                    "
                    @click="chooseRole(form, opt.value)"
                >
                    <Check :class="['size-3.5', form.role === opt.value ? 'opacity-100' : 'opacity-0']" />
                    {{ opt.label }}
                </button>
            </div>
            <p v-if="form.errors.role" class="text-xs text-destructive">{{ form.errors.role }}</p>
        </fieldset>

        <label v-if="mode === 'edit'" class="flex items-center gap-3 rounded-2xl bg-muted/40 px-4 py-3">
            <input v-model="form.is_active" type="checkbox" class="size-4" />
            <span class="text-sm text-foreground">Active</span>
            <span class="ml-auto text-[11px] text-muted-foreground">Disabled users can't sign in.</span>
        </label>

        <label v-if="mode === 'create'" class="flex items-center gap-3 rounded-2xl bg-muted/40 px-4 py-3">
            <input v-model="form.send_invite" type="checkbox" class="size-4" />
            <span class="text-sm text-foreground">Send invitation email now</span>
        </label>
    </div>
</template>
