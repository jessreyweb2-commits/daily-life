<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import WnbLogo from '@/shared/components/ui/WnbLogo.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const { error, setError, clearError, fieldError } = useApiError();

const form = reactive({
    email: '',
    password: '',
    remember: false,
});

const submitting = ref(false);
const redirectTarget = computed(() => {
    const value = route.query.redirect;

    return typeof value === 'string' && value.startsWith('/') ? value : '/';
});

async function submit(): Promise<void> {
    clearError();
    submitting.value = true;

    try {
        await auth.login({
            email: form.email,
            password: form.password,
            remember: form.remember,
        });

        await router.push(redirectTarget.value);
    } catch (cause) {
        setError(cause);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div
        class="wnb-shell flex min-h-screen items-center justify-center px-4 py-12"
        style="background-color: var(--wnb-bg)"
    >
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <RouterLink :to="{ name: 'login' }" class="inline-flex">
                    <WnbLogo />
                </RouterLink>
                <h1 class="mt-6 text-2xl font-bold" style="color: var(--wnb-text)">
                    Welcome back
                </h1>
                <p class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
                    Sign in to continue planning your day.
                </p>
            </div>

            <div class="wnb-card space-y-4 p-6">
                <AppState v-if="error" variant="error" title="Sign in failed" :message="error.message" />

                <form class="space-y-4" novalidate @submit.prevent="submit">
                    <BaseInput
                        id="login-email"
                        v-model="form.email"
                        label="Email"
                        type="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        required
                        :error="fieldError('email')"
                    />

                    <BaseInput
                        id="login-password"
                        v-model="form.password"
                        label="Password"
                        type="password"
                        autocomplete="current-password"
                        required
                        :error="fieldError('password')"
                    />

                    <label class="flex items-center gap-2 text-sm" style="color: var(--wnb-text-muted)">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border"
                            style="accent-color: var(--wnb-primary)"
                        >
                        Remember me
                    </label>

                    <BaseButton type="submit" block :loading="submitting || auth.loading">
                        Sign in
                    </BaseButton>
                </form>

                <p class="text-center text-sm" style="color: var(--wnb-text-muted)">
                    No account yet?
                    <RouterLink
                        :to="{ name: 'register' }"
                        class="font-semibold underline underline-offset-2"
                        style="color: var(--wnb-text)"
                    >
                        Create one
                    </RouterLink>
                </p>
            </div>
        </div>
    </div>
</template>
