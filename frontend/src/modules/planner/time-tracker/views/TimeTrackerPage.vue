<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import MotivationTabs from '@/modules/motivation/components/MotivationTabs.vue';
import { timeEntryService } from '@/modules/planner/time-tracker/services/timeEntryService';
import type { TimeEntry } from '@/modules/planner/time-tracker/types';
import {
    formatCalendarDate,
    formatMinutesDuration,
    todayDateInTimezone,
} from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const selectedDate = ref(todayDateInTimezone(auth.user?.timezone));
const entries = ref<TimeEntry[]>([]);
const totalMinutes = ref(0);
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);

const presetMinutes = [15, 30, 45, 60, 90];

const createForm = reactive({
    title: '',
    minutes: '30',
});

const editForm = reactive({
    title: '',
    minutes: '30',
    entry_date: '',
});

const formattedTotal = computed(() => formatMinutesDuration(totalMinutes.value));

async function loadEntries(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const response = await timeEntryService.list(selectedDate.value);
        entries.value = response.data;
        totalMinutes.value = response.meta.total_minutes;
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
        await timeEntryService.create({
            title: createForm.title.trim(),
            entry_date: selectedDate.value,
            minutes: Number(createForm.minutes),
        });

        createForm.title = '';
        createForm.minutes = '30';
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(entry: TimeEntry): void {
    clearMutationError();
    editingId.value = entry.id;
    editForm.title = entry.title;
    editForm.minutes = String(entry.minutes);
    editForm.entry_date = entry.entry_date;
}

async function saveEdit(entryId: number): Promise<void> {
    busyId.value = entryId;
    clearMutationError();

    try {
        await timeEntryService.update(entryId, {
            title: editForm.title.trim(),
            minutes: Number(editForm.minutes),
            entry_date: editForm.entry_date,
        });

        editingId.value = null;
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteEntry(entryId: number): Promise<void> {
    busyId.value = entryId;
    clearMutationError();

    try {
        await timeEntryService.remove(entryId);
        await loadEntries();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

function sharePercent(minutes: number): number {
    if (totalMinutes.value <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((minutes / totalMinutes.value) * 100));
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
        <MotivationTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">A07 Daily Time Tracker</p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Daily time log</h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Record focused minutes spent on activities and review your daily total.
                    </p>
                </div>

                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Date
                    <input
                        v-model="selectedDate"
                        type="date"
                        class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        @change="loadEntries"
                    >
                </label>
            </div>

            <div
                v-if="!auth.isAdmin"
                class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3"
            >
                <span class="text-sm font-semibold text-slate-700">
                    {{ formatCalendarDate(selectedDate) }}
                </span>
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                    Total logged: {{ formattedTotal }} ({{ totalMinutes }} min)
                </span>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal time tracking is for user accounts"
            message="Administrator accounts review reports and do not log personal time entries."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Log time</h2>

                <form class="mt-4 space-y-4" @submit.prevent="createEntry">
                    <div class="grid gap-4 sm:grid-cols-[1fr_10rem_auto] sm:items-end">
                        <BaseInput
                            v-model="createForm.title"
                            label="Activity"
                            placeholder="e.g. Architecture review, Study session"
                            :error="fieldError('title')"
                            required
                        />

                        <BaseInput
                            v-model="createForm.minutes"
                            label="Minutes"
                            type="number"
                            :error="fieldError('minutes')"
                            required
                        />

                        <BaseButton type="submit" :loading="creating">Log entry</BaseButton>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-slate-500">Quick presets:</span>
                        <button
                            v-for="preset in presetMinutes"
                            :key="preset"
                            type="button"
                            class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                            @click="createForm.minutes = String(preset)"
                        >
                            {{ preset }}m
                        </button>
                    </div>
                </form>
            </section>

            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update time entry"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading time entries"
                message="Fetching your logged time for the selected date…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load time entries"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadEntries">
                    Try again
                </BaseButton>
            </AppState>

            <AppState
                v-else-if="entries.length === 0"
                variant="empty"
                title="No time logged for this date"
                message="Log your first activity above to start tracking your day."
            />

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-200 pb-4 text-lg font-semibold text-slate-900">
                    Entries ({{ entries.length }})
                </h2>

                <ul class="mt-4 space-y-3">
                    <li
                        v-for="entry in entries"
                        :key="entry.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                    >
                        <form
                            v-if="editingId === entry.id"
                            class="space-y-4"
                            @submit.prevent="saveEdit(entry.id)"
                        >
                            <div class="grid gap-4 sm:grid-cols-3">
                                <BaseInput
                                    v-model="editForm.title"
                                    label="Activity"
                                    :error="fieldError('title')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.minutes"
                                    label="Minutes"
                                    type="number"
                                    :error="fieldError('minutes')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.entry_date"
                                    label="Date"
                                    type="date"
                                    :error="fieldError('entry_date')"
                                    required
                                />
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <BaseButton variant="secondary" @click="editingId = null">
                                    Cancel
                                </BaseButton>
                                <BaseButton type="submit" :loading="busyId === entry.id">
                                    Save changes
                                </BaseButton>
                            </div>
                        </form>

                        <div v-else class="space-y-2">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">
                                        {{ entry.title }}
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        {{ formatMinutesDuration(entry.minutes) }} ({{ entry.minutes }}
                                        min · {{ sharePercent(entry.minutes) }}% of day)
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                        @click="startEdit(entry)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="busyId === entry.id"
                                        class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                        @click="deleteEntry(entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>

                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                <div
                                    class="h-full rounded-full bg-indigo-500 transition-all"
                                    :style="{ width: `${sharePercent(entry.minutes)}%` }"
                                />
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
