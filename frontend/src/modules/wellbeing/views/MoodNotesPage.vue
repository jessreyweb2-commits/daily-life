<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatCalendarDate } from '@/modules/planner/utils/dateFormat';
import WellBeingTabs from '@/modules/wellbeing/components/WellBeingTabs.vue';
import { moodEntryService } from '@/modules/wellbeing/services/wellBeingService';
import type { MoodEntry } from '@/modules/wellbeing/types';
import { moodMeta } from '@/modules/wellbeing/utils/moodOptions';

const route = useRoute();
const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
} = useApiError();

const entries = ref<MoodEntry[]>([]);
const selectedId = ref<number | null>(null);
const notesOnly = ref(false);
const noteDraft = ref('');
const loading = ref(true);
const saving = ref(false);
const savedBanner = ref(false);

const selectedEntry = computed(
    () => entries.value.find((entry) => entry.id === selectedId.value) ?? null,
);

watch(selectedEntry, (entry) => {
    clearMutationError();
    savedBanner.value = false;
    noteDraft.value = entry?.notes ?? '';
});

async function loadEntries(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const result = await moodEntryService.list({
            with_notes: notesOnly.value || undefined,
        });
        entries.value = result.data;

        const queryId = Number(route.query.entry);
        if (queryId && entries.value.some((item) => item.id === queryId)) {
            selectedId.value = queryId;
        } else if (selectedId.value && entries.value.some((item) => item.id === selectedId.value)) {
            noteDraft.value = selectedEntry.value?.notes ?? '';
        } else {
            selectedId.value = entries.value[0]?.id ?? null;
        }
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function saveNotes(clearNote = false): Promise<void> {
    if (!selectedEntry.value) {
        return;
    }

    saving.value = true;
    clearMutationError();
    savedBanner.value = false;

    try {
        const payload = clearNote ? null : noteDraft.value.trim() || null;
        const updated = await moodEntryService.updateNotes(selectedEntry.value.id, payload);
        entries.value = entries.value.map((item) => (item.id === updated.id ? updated : item));
        noteDraft.value = updated.notes ?? '';
        savedBanner.value = true;
    } catch (cause) {
        setMutationError(cause);
    } finally {
        saving.value = false;
    }
}

async function toggleFilter(next: boolean): Promise<void> {
    notesOnly.value = next;
    await loadEntries();
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadEntries();
});
</script>

<template>
    <div class="space-y-6">
        <WellBeingTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">E02 Mood Notes</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Mood notes</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Write, update, or clear private context notes on any mood entry.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Mood notes are private to user accounts"
            message="Administrator accounts cannot read or edit personal mood notes."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex gap-2">
                        <BaseButton
                            :variant="!notesOnly ? 'primary' : 'secondary'"
                            @click="toggleFilter(false)"
                        >
                            All mood entries
                        </BaseButton>
                        <BaseButton
                            :variant="notesOnly ? 'primary' : 'secondary'"
                            @click="toggleFilter(true)"
                        >
                            With notes only
                        </BaseButton>
                    </div>
                </div>
            </section>

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading mood notes"
                message="Fetching your mood entries…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load mood notes"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadEntries">
                    Try again
                </BaseButton>
            </AppState>

            <AppState
                v-else-if="entries.length === 0"
                variant="empty"
                title="No mood entries found"
                message="Log a mood entry in E01 first, or switch off the notes-only filter."
            >
                <RouterLink
                    :to="{ name: 'wellbeing-mood' }"
                    class="mt-3 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                >
                    Go to E01 Mood Tracker
                </RouterLink>
            </AppState>

            <div v-else class="grid gap-6 lg:grid-cols-[1fr_1.3fr]">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Select entry</h2>
                    <ul class="mt-3 space-y-2">
                        <li v-for="entry in entries" :key="entry.id">
                            <button
                                type="button"
                                class="w-full rounded-xl border p-3 text-left transition"
                                :class="
                                    selectedId === entry.id
                                        ? 'border-indigo-500 bg-indigo-50/70'
                                        : 'border-slate-200 hover:bg-slate-50'
                                "
                                @click="selectedId = entry.id"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="moodMeta(entry.mood).badgeClass"
                                    >
                                        {{ moodMeta(entry.mood).label }}
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        {{ formatCalendarDate(entry.entry_date) }}
                                    </span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-xs text-slate-600">
                                    {{ entry.notes || 'No note written yet.' }}
                                </p>
                            </button>
                        </li>
                    </ul>
                </section>

                <section
                    v-if="selectedEntry"
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-slate-900">
                            {{ formatCalendarDate(selectedEntry.entry_date) }}
                        </h2>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="moodMeta(selectedEntry.mood).badgeClass"
                        >
                            {{ moodMeta(selectedEntry.mood).label }} ({{ selectedEntry.mood_score }}/5)
                        </span>
                    </div>

                    <AppState
                        v-if="mutationError"
                        class="mt-4"
                        variant="error"
                        title="Could not update mood note"
                        :message="mutationError.message"
                    />

                    <AppState
                        v-else-if="savedBanner"
                        class="mt-4"
                        variant="success"
                        title="Mood note saved"
                        message="Your private reflection note has been updated."
                    />

                    <form class="mt-4 space-y-4" @submit.prevent="saveNotes(false)">
                        <div class="space-y-1.5">
                            <label
                                for="selected-mood-note"
                                class="block text-sm font-medium text-slate-700"
                            >
                                Mood note
                            </label>
                            <textarea
                                id="selected-mood-note"
                                v-model="noteDraft"
                                rows="6"
                                placeholder="Capture context, triggers, gratitude, or observations…"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            />
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <BaseButton type="submit" :loading="saving">Save note</BaseButton>
                            <BaseButton
                                variant="secondary"
                                :loading="saving"
                                @click="saveNotes(true)"
                            >
                                Clear note
                            </BaseButton>
                        </div>
                    </form>
                </section>
            </div>
        </template>
    </div>
</template>
