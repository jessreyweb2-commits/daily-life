<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatCalendarDate } from '@/modules/planner/utils/dateFormat';
import MotivationTabs from '@/modules/motivation/components/MotivationTabs.vue';
import { dailyQuoteService } from '@/modules/motivation/services/motivationService';
import type { DailyQuote } from '@/modules/motivation/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
} = useApiError();

const todayQuote = ref<DailyQuote | null>(null);
const history = ref<DailyQuote[]>([]);
const favoritesOnly = ref(false);
const loading = ref(true);
const busyId = ref<number | null>(null);

async function loadData(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const [today, list] = await Promise.all([
            dailyQuoteService.today(),
            dailyQuoteService.list(favoritesOnly.value),
        ]);
        todayQuote.value = today;
        history.value = list;
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function toggleFavorite(quote: DailyQuote): Promise<void> {
    busyId.value = quote.id;
    clearMutationError();

    try {
        const updated = await dailyQuoteService.update(quote.id, {
            is_favorite: !quote.is_favorite,
        });

        if (todayQuote.value?.id === quote.id) {
            todayQuote.value = updated;
        }

        history.value = await dailyQuoteService.list(favoritesOnly.value);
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
            <p class="text-sm font-medium text-indigo-600">C03 Daily Quotes</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Daily quote</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                A curated quote for each local day to spark perspective and intention.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Daily quotes are for user accounts"
            message="Administrator accounts review reports and do not maintain personal quote feeds."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Loading daily quote"
            message="Fetching today's quote in your timezone…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load daily quote"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadData">Try again</BaseButton>
        </AppState>

        <template v-else-if="todayQuote">
            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update quote"
                :message="mutationError.message"
            />

            <section class="rounded-2xl border border-indigo-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold capitalize text-indigo-700">
                        {{ todayQuote.category }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">
                        {{ formatCalendarDate(todayQuote.date) }} · {{ todayQuote.timezone }}
                    </span>
                </div>

                <blockquote class="mt-5 text-xl font-semibold leading-relaxed text-slate-900 sm:text-2xl">
                    “{{ todayQuote.quote }}”
                </blockquote>
                <p class="mt-3 text-sm font-semibold text-slate-600">— {{ todayQuote.author }}</p>

                <div class="mt-6">
                    <BaseButton
                        :variant="todayQuote.is_favorite ? 'secondary' : 'primary'"
                        :loading="busyId === todayQuote.id"
                        @click="toggleFavorite(todayQuote)"
                    >
                        {{ todayQuote.is_favorite ? 'Saved in favorites' : 'Save quote' }}
                    </BaseButton>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Quote archive</h2>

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
                    title="No quotes in this view"
                    message="Save favorite quotes to revisit them anytime."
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
                                    {{ item.category }}
                                </span>
                            </div>
                            <p class="text-sm font-medium text-slate-900">“{{ item.quote }}”</p>
                            <p class="text-xs font-semibold text-slate-500">— {{ item.author }}</p>
                        </div>

                        <button
                            type="button"
                            :disabled="busyId === item.id"
                            class="self-start rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 sm:self-auto"
                            @click="toggleFavorite(item)"
                        >
                            {{ item.is_favorite ? 'Unfavorite' : 'Favorite' }}
                        </button>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
