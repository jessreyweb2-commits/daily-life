<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatDateTimeInTimezone } from '@/modules/planner/utils/dateFormat';
import WellBeingTabs from '@/modules/wellbeing/components/WellBeingTabs.vue';
import { adaptiveQuestionService } from '@/modules/wellbeing/services/wellBeingService';
import type { AdaptiveQuestionListResponse, MoodValue } from '@/modules/wellbeing/types';
import { moodMeta, moodOptions } from '@/modules/wellbeing/utils/moodOptions';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
} = useApiError();

const response = ref<AdaptiveQuestionListResponse | null>(null);
const filterMood = ref<MoodValue | ''>('');
const promptMood = ref<MoodValue | ''>('');
const loading = ref(true);
const generating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const editAnswer = ref('');

const answerDrafts = reactive<Record<number, string>>({});

async function loadReflections(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        response.value = await adaptiveQuestionService.list(filterMood.value || undefined);
        if (!promptMood.value) {
            promptMood.value = response.value.meta.recommended_mood;
        }

        for (const item of response.value.data) {
            answerDrafts[item.id] = item.answer ?? '';
        }
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function generatePrompt(): Promise<void> {
    generating.value = true;
    clearMutationError();

    try {
        await adaptiveQuestionService.prompt({
            mood: promptMood.value || undefined,
        });
        await loadReflections();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        generating.value = false;
    }
}

async function saveAnswer(id: number, answer: string | null): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await adaptiveQuestionService.updateAnswer(id, answer?.trim() || null);
        editingId.value = null;
        await loadReflections();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteReflection(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await adaptiveQuestionService.remove(id);
        await loadReflections();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadReflections();
});
</script>

<template>
    <div class="space-y-6">
        <WellBeingTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">E03 Adaptive Mood Questions</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                Adaptive mood questions
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Receive reflective questions tailored to your current mood and local time of day,
                then save private answers when ready.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Adaptive mood reflections are private to user accounts"
            message="Administrator accounts cannot generate or view personal mood reflections."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="space-y-1.5">
                        <label
                            for="adaptive-mood-select"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Mood context
                            <span v-if="response" class="text-xs font-normal text-slate-500">
                                (Detected time: {{ response.meta.time_of_day }} · latest mood:
                                {{ response.meta.recommended_mood }})
                            </span>
                        </label>
                        <select
                            id="adaptive-mood-select"
                            v-model="promptMood"
                            class="block w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        >
                            <option
                                v-for="option in moodOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>

                    <BaseButton :loading="generating" @click="generatePrompt">
                        Get adaptive question
                    </BaseButton>
                </div>

                <AppState
                    v-if="mutationError"
                    class="mt-4"
                    variant="error"
                    title="Could not update reflection"
                    :message="mutationError.message"
                />
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">Your reflection prompts</h2>

                    <select
                        v-model="filterMood"
                        aria-label="Filter reflections by mood"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        @change="loadReflections"
                    >
                        <option value="">All moods</option>
                        <option
                            v-for="option in moodOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <AppState
                    v-if="loading"
                    class="mt-4"
                    variant="loading"
                    title="Loading adaptive questions"
                    message="Preparing your reflection prompts…"
                />

                <AppState
                    v-else-if="error"
                    class="mt-4"
                    variant="error"
                    title="Could not load adaptive questions"
                    :message="error.message"
                >
                    <BaseButton class="mt-3" variant="secondary" @click="loadReflections">
                        Try again
                    </BaseButton>
                </AppState>

                <AppState
                    v-else-if="!response || response.data.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No adaptive questions yet"
                    message="Click “Get adaptive question” above to generate a prompt tailored to your mood and time of day."
                />

                <ul v-else class="mt-4 space-y-4">
                    <li
                        v-for="item in response.data"
                        :key="item.id"
                        class="rounded-xl border border-slate-200 p-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                    :class="moodMeta(item.mood).badgeClass"
                                >
                                    {{ moodMeta(item.mood).label }}
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                                    {{ item.time_of_day }}
                                </span>
                            </div>
                            <span v-if="item.created_at" class="text-xs text-slate-400">
                                {{ formatDateTimeInTimezone(item.created_at, auth.user?.timezone) }}
                            </span>
                        </div>

                        <p class="mt-3 text-base font-semibold text-slate-900">
                            {{ item.question }}
                        </p>

                        <form
                            v-if="editingId === item.id || !item.answer"
                            class="mt-3 space-y-2"
                            @submit.prevent="
                                saveAnswer(
                                    item.id,
                                    editingId === item.id ? editAnswer : answerDrafts[item.id] ?? '',
                                )
                            "
                        >
                            <textarea
                                v-if="editingId === item.id"
                                v-model="editAnswer"
                                rows="3"
                                placeholder="Write your reflection…"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            />
                            <textarea
                                v-else
                                v-model="answerDrafts[item.id]"
                                rows="3"
                                placeholder="Write your reflection…"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            />

                            <div class="flex flex-wrap gap-2">
                                <BaseButton type="submit" :loading="busyId === item.id">
                                    Save answer
                                </BaseButton>
                                <BaseButton
                                    v-if="editingId === item.id"
                                    variant="secondary"
                                    @click="editingId = null"
                                >
                                    Cancel
                                </BaseButton>
                                <BaseButton
                                    variant="danger"
                                    :loading="busyId === item.id"
                                    @click="deleteReflection(item.id)"
                                >
                                    Delete
                                </BaseButton>
                            </div>
                        </form>

                        <div v-else class="mt-3 space-y-3">
                            <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                                {{ item.answer }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <BaseButton
                                    variant="secondary"
                                    @click="
                                        editingId = item.id;
                                        editAnswer = item.answer ?? '';
                                    "
                                >
                                    Edit answer
                                </BaseButton>
                                <BaseButton
                                    variant="danger"
                                    :loading="busyId === item.id"
                                    @click="deleteReflection(item.id)"
                                >
                                    Delete
                                </BaseButton>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
