<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatCalendarDate, todayDateInTimezone } from '@/modules/planner/utils/dateFormat';
import WellBeingTabs from '@/modules/wellbeing/components/WellBeingTabs.vue';
import { moodEntryService } from '@/modules/wellbeing/services/wellBeingService';
import type { MoodEntry, MoodEntryListResponse, MoodValue } from '@/modules/wellbeing/types';
import { moodMeta, moodOptions, parseTagsInput } from '@/modules/wellbeing/utils/moodOptions';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const response = ref<MoodEntryListResponse | null>(null);
const filterDate = ref('');
const filterMood = ref<MoodValue | ''>('');
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);

const createForm = reactive({
    mood: 'good' as MoodValue,
    entry_date: todayDateInTimezone(auth.user?.timezone),
    energy_level: '3',
    stress_level: '2',
    tags: '',
    notes: '',
});

const editForm = reactive({
    mood: 'good' as MoodValue,
    entry_date: '',
    energy_level: '3',
    stress_level: '2',
    tags: '',
    notes: '',
});

async function loadEntries(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        response.value = await moodEntryService.list({
            ...(filterDate.value ? { date: filterDate.value } : {}),
            ...(filterMood.value ? { mood: filterMood.value } : {}),
        });
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createEntry(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await moodEntryService.create({
            mood: createForm.mood,
            entry_date: createForm.entry_date || undefined,
            energy_level: createForm.energy_level ? Number(createForm.energy_level) : null,
            stress_level: createForm.stress_level ? Number(createForm.stress_level) : null,
            tags: parseTagsInput(createForm.tags),
            notes: createForm.notes.trim() || null,
        });

        createForm.tags = '';
        createForm.notes = '';
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(entry: MoodEntry): void {
    clearMutationError();
    editingId.value = entry.id;
    editForm.mood = entry.mood;
    editForm.entry_date = entry.entry_date;
    editForm.energy_level = entry.energy_level !== null ? String(entry.energy_level) : '';
    editForm.stress_level = entry.stress_level !== null ? String(entry.stress_level) : '';
    editForm.tags = entry.tags.join(', ');
    editForm.notes = entry.notes ?? '';
}

async function saveEdit(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await moodEntryService.update(id, {
            mood: editForm.mood,
            entry_date: editForm.entry_date,
            energy_level: editForm.energy_level ? Number(editForm.energy_level) : null,
            stress_level: editForm.stress_level ? Number(editForm.stress_level) : null,
            tags: parseTagsInput(editForm.tags),
            notes: editForm.notes.trim() || null,
        });

        editingId.value = null;
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteEntry(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await moodEntryService.remove(id);
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function clearFilters(): Promise<void> {
    filterDate.value = '';
    filterMood.value = '';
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
            <p class="text-sm font-medium text-indigo-600">E01 Daily Mood Tracker</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Daily mood tracker</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Log how you are feeling today, track energy and stress levels, and spot patterns in
                your private well-being workspace.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Mood records are private to user accounts"
            message="Administrator accounts cannot view or manage personal mood and well-being records."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Log mood</h2>

                <AppState
                    v-if="mutationError"
                    class="mt-4"
                    variant="error"
                    title="Could not save mood entry"
                    :message="mutationError.message"
                />

                <form class="mt-4 space-y-4" @submit.prevent="createEntry">
                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-slate-700">How do you feel?</span>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="option in moodOptions"
                                :key="option.value"
                                type="button"
                                class="rounded-xl border px-3.5 py-2 text-sm font-semibold transition"
                                :class="
                                    createForm.mood === option.value
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                                "
                                @click="createForm.mood = option.value"
                            >
                                {{ option.label }} ({{ option.score }}/5)
                            </button>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <BaseInput
                            v-model="createForm.entry_date"
                            label="Date"
                            type="date"
                            required
                            :error="fieldError('entry_date')"
                        />

                        <div class="space-y-1.5">
                            <label for="mood-energy" class="block text-sm font-medium text-slate-700">
                                Energy level (1–5)
                            </label>
                            <select
                                id="mood-energy"
                                v-model="createForm.energy_level"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="">Not specified</option>
                                <option v-for="level in [1, 2, 3, 4, 5]" :key="level" :value="String(level)">
                                    {{ level }} / 5
                                </option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="mood-stress" class="block text-sm font-medium text-slate-700">
                                Stress level (1–5)
                            </label>
                            <select
                                id="mood-stress"
                                v-model="createForm.stress_level"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="">Not specified</option>
                                <option v-for="level in [1, 2, 3, 4, 5]" :key="level" :value="String(level)">
                                    {{ level }} / 5
                                </option>
                            </select>
                        </div>

                        <BaseInput
                            v-model="createForm.tags"
                            label="Tags (comma separated)"
                            placeholder="sleep, exercise, work"
                            :error="fieldError('tags')"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label for="mood-notes-input" class="block text-sm font-medium text-slate-700">
                            Quick note (optional)
                        </label>
                        <textarea
                            id="mood-notes-input"
                            v-model="createForm.notes"
                            rows="2"
                            placeholder="What is influencing your mood today?"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        />
                    </div>

                    <BaseButton type="submit" :loading="creating">Save mood entry</BaseButton>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Mood log</h2>
                        <p class="text-sm text-slate-500">
                            Recent mood history and average score in your timezone.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div class="space-y-1">
                            <label for="mood-filter-date" class="block text-xs font-medium text-slate-600">
                                Date
                            </label>
                            <input
                                id="mood-filter-date"
                                v-model="filterDate"
                                type="date"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                @change="loadEntries"
                            >
                        </div>

                        <div class="space-y-1">
                            <label for="mood-filter-mood" class="block text-xs font-medium text-slate-600">
                                Mood
                            </label>
                            <select
                                id="mood-filter-mood"
                                v-model="filterMood"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                @change="loadEntries"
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

                        <BaseButton
                            v-if="filterDate || filterMood"
                            variant="secondary"
                            @click="clearFilters"
                        >
                            Reset
                        </BaseButton>
                    </div>
                </div>

                <AppState
                    v-if="loading"
                    class="mt-4"
                    variant="loading"
                    title="Loading mood log"
                    message="Fetching your private well-being entries…"
                />

                <AppState
                    v-else-if="error"
                    class="mt-4"
                    variant="error"
                    title="Could not load mood entries"
                    :message="error.message"
                >
                    <BaseButton class="mt-3" variant="secondary" @click="loadEntries">
                        Try again
                    </BaseButton>
                </AppState>

                <template v-else-if="response">
                    <div
                        v-if="response.meta.count > 0"
                        class="mt-4 grid gap-3 sm:grid-cols-3"
                    >
                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Entries shown
                            </p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ response.meta.count }}
                            </p>
                        </article>

                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Average mood score
                            </p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ response.meta.average_score ?? '–' }} / 5
                            </p>
                        </article>

                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Latest logged mood
                            </p>
                            <p class="mt-1 text-xl font-bold capitalize text-indigo-700">
                                {{ response.meta.latest_mood ?? '–' }}
                            </p>
                        </article>
                    </div>

                    <AppState
                        v-if="response.data.length === 0"
                        class="mt-5"
                        variant="empty"
                        title="No mood entries yet"
                        message="Log your mood above to start tracking daily emotional trends."
                    />

                    <ul v-else class="mt-5 space-y-3">
                        <li
                            v-for="entry in response.data"
                            :key="entry.id"
                            class="rounded-xl border border-slate-200 p-4"
                        >
                            <form
                                v-if="editingId === entry.id"
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                                @submit.prevent="saveEdit(entry.id)"
                            >
                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">Mood</label>
                                    <select
                                        v-model="editForm.mood"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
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

                                <BaseInput
                                    v-model="editForm.entry_date"
                                    label="Date"
                                    type="date"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.energy_level"
                                    label="Energy (1–5)"
                                    type="number"
                                />
                                <BaseInput
                                    v-model="editForm.stress_level"
                                    label="Stress (1–5)"
                                    type="number"
                                />

                                <div class="sm:col-span-2">
                                    <BaseInput v-model="editForm.tags" label="Tags" />
                                </div>

                                <div class="sm:col-span-2">
                                    <BaseInput v-model="editForm.notes" label="Notes" />
                                </div>

                                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                                    <BaseButton type="submit" :loading="busyId === entry.id">
                                        Save changes
                                    </BaseButton>
                                    <BaseButton variant="secondary" @click="editingId = null">
                                        Cancel
                                    </BaseButton>
                                </div>
                            </form>

                            <div
                                v-else
                                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                            :class="moodMeta(entry.mood).badgeClass"
                                        >
                                            {{ moodMeta(entry.mood).label }} ({{ entry.mood_score }}/5)
                                        </span>
                                        <span class="text-sm font-semibold text-slate-900">
                                            {{ formatCalendarDate(entry.entry_date) }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-500">
                                        <span v-if="entry.energy_level !== null">
                                            Energy: {{ entry.energy_level }}/5
                                        </span>
                                        <span v-if="entry.energy_level !== null && entry.stress_level !== null">
                                            ·
                                        </span>
                                        <span v-if="entry.stress_level !== null">
                                            Stress: {{ entry.stress_level }}/5
                                        </span>
                                    </p>

                                    <div v-if="entry.tags.length > 0" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="tag in entry.tags"
                                            :key="tag"
                                            class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-600"
                                        >
                                            #{{ tag }}
                                        </span>
                                    </div>

                                    <p v-if="entry.notes" class="text-sm text-slate-700">
                                        {{ entry.notes }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <RouterLink
                                        :to="{ name: 'wellbeing-notes', query: { entry: String(entry.id) } }"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                                    >
                                        Mood notes
                                    </RouterLink>
                                    <BaseButton variant="secondary" @click="startEdit(entry)">
                                        Edit
                                    </BaseButton>
                                    <BaseButton
                                        variant="danger"
                                        :loading="busyId === entry.id"
                                        @click="deleteEntry(entry.id)"
                                    >
                                        Delete
                                    </BaseButton>
                                </div>
                            </div>
                        </li>
                    </ul>
                </template>
            </section>
        </template>
    </div>
</template>
