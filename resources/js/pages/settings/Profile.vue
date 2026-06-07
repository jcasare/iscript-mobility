<script setup lang="ts">
import DeleteUser from '@/components/DeleteUser.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, Loader2, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Profile', href: '/settings/profile' }];

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user!);

const form = useForm({
    name: user.value.name,
    email: user.value.email,
});

function submit() {
    form.patch(route('profile.update'), { preserveScroll: true });
}

const avatarForm = useForm({ avatar: null as File | null });
const fileInput = ref<HTMLInputElement | null>(null);

function pickFile() {
    fileInput.value?.click();
}

function onFile(e: Event) {
    const target = e.target as HTMLInputElement;
    avatarForm.avatar = target.files?.[0] ?? null;
    if (avatarForm.avatar) {
        avatarForm.post(route('avatar.store'), {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                avatarForm.reset();
                if (fileInput.value) fileInput.value.value = '';
            },
        });
    }
}

function removeAvatar() {
    if (!confirm('Remove your avatar?')) return;
    router.delete(route('avatar.destroy'), { preserveScroll: true });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Profile" />

        <SettingsLayout>
            <div class="space-y-8">
                <article class="rounded-3xl bg-card p-6 ring-1 ring-border/60 sm:p-8">
                    <header class="mb-6">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">Profile</p>
                        <h2 class="mt-1 text-xl font-medium tracking-tight text-foreground">Name, email and avatar</h2>
                    </header>

                    <div class="mb-8 flex flex-wrap items-center gap-5">
                        <UserAvatar :name="user.name" :initials="user.initials" :avatar-url="user.avatar_url" size="xl" />
                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-foreground/5 px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-foreground/10 disabled:opacity-50"
                                    :disabled="avatarForm.processing"
                                    @click="pickFile"
                                >
                                    <Loader2 v-if="avatarForm.processing" class="size-3.5 animate-spin" />
                                    <Camera v-else class="size-3.5" />
                                    {{ user.avatar_url ? 'Change photo' : 'Upload photo' }}
                                </button>
                                <button
                                    v-if="user.avatar_url"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-destructive/10 px-3.5 py-2 text-xs font-medium text-destructive transition-colors hover:bg-destructive/15"
                                    @click="removeAvatar"
                                >
                                    <Trash2 class="size-3.5" />
                                    Remove
                                </button>
                            </div>
                            <p class="text-[11px] text-muted-foreground">PNG, JPG or WEBP under 4 MB. Square works best.</p>
                            <input ref="fileInput" type="file" class="sr-only" accept="image/png,image/jpeg,image/webp" @change="onFile" />
                        </div>
                    </div>

                    <form class="space-y-5" @submit.prevent="submit">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Name</span>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                autocomplete="name"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                        </label>

                        <label class="block space-y-1.5">
                            <span class="text-xs font-medium text-foreground">Email address</span>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="username"
                                class="block w-full rounded-xl bg-muted/40 px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:bg-muted/70"
                            />
                            <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                        </label>

                        <div v-if="mustVerifyEmail" class="rounded-2xl bg-amber-500/10 px-4 py-3 text-xs text-amber-700 dark:text-amber-300">
                            Your email address is unverified.
                            <Link :href="route('verification.send')" method="post" as="button" class="ml-1 font-medium underline">
                                Re-send verification.
                            </Link>
                            <span v-if="status === 'verification-link-sent'" class="ml-1 font-medium text-success"> Sent. </span>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-border/40 pt-5">
                            <span v-if="form.recentlySuccessful" class="text-xs text-success">Saved.</span>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-medium text-brand-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                            >
                                {{ form.processing ? 'Saving…' : 'Save changes' }}
                            </button>
                        </div>
                    </form>
                </article>

                <DeleteUser />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
