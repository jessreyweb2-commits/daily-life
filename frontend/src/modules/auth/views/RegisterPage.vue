<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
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
    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <RouterLink :to="{ name: 'login' }" class="inline-flex items-center gap-2">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">
                        DP
                    </span>
                    <span class="text-lg font-semibold text-slate-900">Daily Planner</span>
                </RouterLink>
                <h1 class="mt-6 text-2xl font-bold text-slate-900">Create your account</h1>
                <p class="mt-1 text-sm text-slate-500">Start with a simple, private daily planner.</p>
            </div>

            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <AppState v-if="error" variant="error" title="Registration failed" :message="error.message" />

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

                <p class="text-center text-sm text-slate-500">
                    Already registered?
                    <RouterLink :to="{ name: 'login' }" class="font-semibold text-indigo-600 hover:text-indigo-500">
                        Sign in
                    </RouterLink>
                </p>
            </div>
        </div>
    </div>
</template>
