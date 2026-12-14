<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import WnbLogo from '@/shared/components/ui/WnbLogo.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const { error, setError, clearError, fieldError } = useApiError();

const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submitting = ref(false);

async function submit(): Promise<void> {
    clearError();
    submitting.value = true;

    try {
        await auth.register({ ...form });
        await router.push({ name: 'dashboard' });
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
                    Create your account
                </h1>
                <p class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
                    Start with a simple, private daily planner.
                </p>
            </div>

            <div class="wnb-card space-y-4 p-6">
                <AppState
                    v-if="error"
                    variant="error"
                    title="Registration failed"
                    :message="error.message"
                />

                <form class="space-y-4" novalidate @submit.prevent="submit">
                    <BaseInput
                        id="register-name"
                        v-model="form.name"
                        label="Full name"
                        autocomplete="name"
                        required
                        :error="fieldError('name')"
                    />

                    <BaseInput
                        id="register-email"
                        v-model="form.email"
                        label="Email"
                        type="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        required
                        :error="fieldError('email')"
                    />

                    <BaseInput
                        id="register-password"
                        v-model="form.password"
                        label="Password"
                        type="password"
                        autocomplete="new-password"
                        required
                        :error="fieldError('password')"
                    />

                    <BaseInput
                        id="register-password-confirmation"
                        v-model="form.password_confirmation"
                        label="Confirm password"
                        type="password"
                        autocomplete="new-password"
                        required
                        :error="fieldError('password_confirmation')"
                    />

                    <BaseButton type="submit" block :loading="submitting || auth.loading">
                        Create account
                    </BaseButton>
                </form>

                <p class="text-center text-sm" style="color: var(--wnb-text-muted)">
                    Already registered?
                    <RouterLink
                        :to="{ name: 'login' }"
                        class="font-semibold underline underline-offset-2"
                        style="color: var(--wnb-text)"
                    >
                        Sign in
                    </RouterLink>
                </p>
            </div>
        </div>
    </div>
</template>
