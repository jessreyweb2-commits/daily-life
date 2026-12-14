<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { onboardingService } from '@/modules/planner/onboarding/services/onboardingService';

type Step = 0 | 1 | 2 | 3;

const auth = useAuthStore();
const router = useRouter();
const { error, setError, clearError, fieldError } = useApiError();

const steps = ['Welcome', 'Details', 'Review'] as const;

const detectedTimezone =
    Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';

function supportedTimezones(): string[] {
    const intl = Intl as unknown as { supportedValuesOf?: (key: string) => string[] };

    if (typeof intl.supportedValuesOf !== 'function') {
        return [];
    }

    try {
        return intl.supportedValuesOf('timeZone');
    } catch {
        return [];
    }
}

const timezones = Array.from(
    new Set(['UTC', detectedTimezone, ...supportedTimezones()]),
).sort((left, right) => left.localeCompare(right));

const step = ref<Step>(0);
const submitting = ref(false);

const form = reactive({
    name: auth.user?.name ?? '',
    timezone: detectedTimezone,
});

const localErrors = reactive<{ name?: string; timezone?: string }>({});

function validateDetails(): boolean {
    const name = form.name.trim();
    const timezone = form.timezone.trim();

    localErrors.name =
        name.length === 0
            ? 'Enter the name you want to see in your planner.'
            : name.length > 255
              ? 'Your name must be 255 characters or fewer.'
              : undefined;

    localErrors.timezone =
        timezone.length === 0
            ? 'Choose or enter your timezone.'
            : timezone.length > 64
              ? 'Your timezone must be 64 characters or fewer.'
              : undefined;

    return !localErrors.name && !localErrors.timezone;
}

function showDetails(): void {
    clearError();
    step.value = 1;
}

function goToReview(): void {
    clearError();

    if (!validateDetails()) {
        return;
    }

    step.value = 2;
}

async function completeOnboarding(): Promise<void> {
    clearError();

    if (!validateDetails()) {
        step.value = 1;

        return;
    }

    submitting.value = true;

    try {
        const user = await onboardingService.complete({
            name: form.name.trim(),
            timezone: form.timezone.trim(),
        });

        auth.setUser(user);
        step.value = 3;
    } catch (cause) {
        setError(cause);
        step.value = 1;
    } finally {
        submitting.value = false;
    }
}

async function goToDashboard(): Promise<void> {
    await router.replace({ name: 'dashboard' });
}
</script>

<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <header class="space-y-2">
            <p class="text-sm font-medium text-indigo-600">A01 Onboarding</p>
            <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Set up your daily planner</h1>
            <p class="text-sm text-slate-500">
                A quick one-time setup so your planner uses the right name and local time.
            </p>
        </header>

        <ol v-if="step < 3" class="grid gap-2 sm:grid-cols-3" aria-label="Onboarding progress">
            <li
                v-for="(label, index) in steps"
                :key="label"
                class="flex items-center gap-2 rounded-xl border px-3 py-2 text-sm"
                :class="
                    index <= step
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                        : 'border-slate-200 bg-white text-slate-500'
                "
                :aria-current="index === step ? 'step' : undefined"
            >
                <span
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                    :class="index <= step ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'"
                >
                    {{ index + 1 }}
                </span>
                {{ label }}
            </li>
        </ol>

        <section v-if="step === 0" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Welcome, {{ auth.user?.name }}</h2>
            <p class="mt-2 text-sm text-slate-500">
                This setup takes less than a minute. Your planner data stays private to your account.
            </p>

            <ul class="mt-6 space-y-3 text-sm text-slate-600">
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">1</span>
                    Confirm the display name for your workspace.
                </li>
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">2</span>
                    Set your timezone for daily planning.
                </li>
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">3</span>
                    Review and finish. You can sign out at any time.
                </li>
            </ul>

            <div class="mt-8">
                <BaseButton @click="showDetails">Start setup</BaseButton>
            </div>
        </section>

        <section v-else-if="step === 1" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Your details</h2>
            <p class="mt-1 text-sm text-slate-500">
                We use your timezone for daily planning and check-ins. It never changes your device settings.
            </p>

            <AppState
                v-if="error"
                class="mt-5"
                variant="error"
                title="We could not save your details"
                :message="error.message"
            />

            <form class="mt-6 space-y-5" novalidate @submit.prevent="goToReview">
                <BaseInput
                    id="onboarding-name"
                    v-model="form.name"
                    label="Display name"
                    autocomplete="name"
                    placeholder="How should we greet you?"
                    required
                    :error="localErrors.name ?? fieldError('name')"
                />

                <div class="space-y-1.5">
                    <BaseInput
                        id="onboarding-timezone"
                        v-model="form.timezone"
                        label="Timezone"
                        list="onboarding-timezones"
                        autocomplete="off"
                        placeholder="Search for your timezone"
                        required
                        :error="localErrors.timezone ?? fieldError('timezone')"
                    />
                    <datalist id="onboarding-timezones">
                        <option v-for="timezone in timezones" :key="timezone" :value="timezone" />
                    </datalist>
                    <p class="text-xs text-slate-500">
                        Detected: {{ detectedTimezone }}. You can type another IANA timezone such as Asia/Manila.
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                    <BaseButton variant="secondary" @click="step = 0">Back</BaseButton>
                    <BaseButton type="submit">Review setup</BaseButton>
                </div>
            </form>
        </section>

        <section v-else-if="step === 2" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Review your setup</h2>
            <p class="mt-1 text-sm text-slate-500">Confirm these details before finishing onboarding.</p>

            <AppState
                v-if="error"
                class="mt-5"
                variant="error"
                title="We could not complete onboarding"
                :message="error.message"
            />

            <dl class="mt-6 divide-y divide-slate-200 rounded-xl border border-slate-200">
                <div class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <dt class="text-sm font-medium text-slate-500">Display name</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ form.name.trim() }}</dd>
                </div>
                <div class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <dt class="text-sm font-medium text-slate-500">Timezone</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ form.timezone.trim() }}</dd>
                </div>
            </dl>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <BaseButton variant="secondary" :disabled="submitting" @click="step = 1">Back</BaseButton>
                <BaseButton :loading="submitting" @click="completeOnboarding">Complete setup</BaseButton>
            </div>
        </section>

        <section v-else class="space-y-6">
            <AppState
                variant="success"
                title="Onboarding complete"
                message="Your planner is ready. The dashboard now reflects your setup."
            />

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-lg font-semibold text-slate-900">You are all set, {{ form.name.trim() }}</h2>
                <p class="mt-2 text-sm text-slate-500">
                    Your timezone is {{ form.timezone.trim() }}. You can continue to your dashboard and sign out at any time.
                </p>

                <div class="mt-6">
                    <BaseButton @click="goToDashboard">Go to dashboard</BaseButton>
                </div>
            </div>
        </section>
    </div>
</template>
