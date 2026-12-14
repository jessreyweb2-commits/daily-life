<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatCalendarDate } from '@/modules/planner/utils/dateFormat';
import MotivationTabs from '@/modules/motivation/components/MotivationTabs.vue';
import { dailyAffirmationService } from '@/modules/motivation/services/motivationService';
import type { DailyAffirmation } from '@/modules/motivation/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
} = useApiError();

const todayAffirmation = ref<DailyAffirmation | null>(null);
const history = ref<DailyAffirmation[]>([]);
const favoritesOnly = ref(false);
const loading = ref(true);
const busyId = ref<number | null>(null);

async function loadData(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const [today, list] = await Promise.all([
            dailyAffirmationService.today(),
            dailyAffirmationService.list(favoritesOnly.value),
        ]);
        todayAffirmation.value = today;
        history.value = list;
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function updateItem(
    item: DailyAffirmation,
    payload: { acknowledged?: boolean; is_favorite?: boolean },
): Promise<void> {
    busyId.value = item.id;
    clearMutationError();

    try {
        const updated = await dailyAffirmationService.update(item.id, payload);

        if (todayAffirmation.value?.id === item.id) {
            todayAffirmation.value = updated;
        }

        history.value = await dailyAffirmationService.list(favoritesOnly.value);
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function switchFilter(nextFavoritesOnly: boolean): Promise<void> {
    favoritesOnly.value = nextFavoritesOnly;
    await loadData();
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadData();
});
</script>

<template>
    <div class="space-y-6">
        <MotivationTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">C01 Daily Affirmations</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                Today's affirmation
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                One steady reflection generated for your local day. Mark it affirmed or save
                favorites to revisit.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal affirmations are for user accounts"
            message="Administrator accounts review reports and do not generate personal motivation records."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Loading daily affirmation"
            message="Preparing today's affirmation in your timezone…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load daily affirmation"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadData">Try again</BaseButton>
        </AppState>

        <template v-else-if="todayAffirmation">
            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update affirmation"
                :message="mutationError.message"
            />

            <section class="rounded-2xl border border-indigo-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold capitalize text-indigo-700">
                        {{ todayAffirmation.theme }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">
                        {{ formatCalendarDate(todayAffirmation.date) }} · {{ todayAffirmation.timezone }}
                    </span>
                </div>

                <blockquote class="mt-5 text-xl font-semibold leading-relaxed text-slate-900 sm:text-2xl">
                    “{{ todayAffirmation.text }}”
                </blockquote>

                <div class="mt-6 flex flex-wrap gap-3">
                    <BaseButton
                        :variant="todayAffirmation.acknowledged ? 'secondary' : 'primary'"
                        :loading="busyId === todayAffirmation.id"
                        @click="
                            updateItem(todayAffirmation, {
                                acknowledged: !todayAffirmation.acknowledged,
                            })
                        "
                    >
                        {{ todayAffirmation.acknowledged ? 'Affirmed today' : 'Mark as affirmed' }}
                    </BaseButton>

                    <BaseButton
                        variant="secondary"
                        :loading="busyId === todayAffirmation.id"
                        @click="
                            updateItem(todayAffirmation, {
                                is_favorite: !todayAffirmation.is_favorite,
                            })
                        "
                    >
                        {{ todayAffirmation.is_favorite ? 'Favorited' : 'Save to favorites' }}
                    </BaseButton>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Recent affirmations</h2>

                    <div class="flex gap-1.5">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition"
                            :class="
                                !favoritesOnly
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="switchFilter(false)"
                        >
                            All
                        </button>
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition"
                            :class="
                                favoritesOnly
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="switchFilter(true)"
                        >
                            Favorites
                        </button>
                    </div>
                </div>

                <AppState
                    v-if="history.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No affirmations in this view"
                    message="Save favorites or return on future days to build your archive."
                />

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="item in history"
                        :key="item.id"
                        class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-slate-500">
                                    {{ formatCalendarDate(item.date) }}
                                </span>
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold capitalize text-slate-700">
                                    {{ item.theme }}
                                </span>
                                <span
                                    v-if="item.acknowledged"
                                    class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700"
                                >
                                    Affirmed
                                </span>
                            </div>
                            <p class="text-sm font-medium text-slate-800">{{ item.text }}</p>
                        </div>

                        <button
                            type="button"
                            :disabled="busyId === item.id"
                            class="self-start rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 sm:self-auto"
                            @click="updateItem(item, { is_favorite: !item.is_favorite })"
                        >
                            {{ item.is_favorite ? 'Unfavorite' : 'Favorite' }}
                        </button>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
