<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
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
    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <RouterLink :to="{ name: 'login' }" class="inline-flex items-center gap-2">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">
                        DP
                    </span>
                    <span class="text-lg font-semibold text-slate-900">Daily Planner</span>
                </RouterLink>
                <h1 class="mt-6 text-2xl font-bold text-slate-900">Welcome back</h1>
                <p class="mt-1 text-sm text-slate-500">Sign in to continue planning your day.</p>
            </div>

            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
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

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Remember me
                    </label>

                    <BaseButton type="submit" block :loading="submitting || auth.loading">
                        Sign in
                    </BaseButton>
                </form>

                <p class="text-center text-sm text-slate-500">
                    No account yet?
                    <RouterLink :to="{ name: 'register' }" class="font-semibold text-indigo-600 hover:text-indigo-500">
                        Create one
                    </RouterLink>
                </p>
            </div>
        </div>
    </div>
</template>
