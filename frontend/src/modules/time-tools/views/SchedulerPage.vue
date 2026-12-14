<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import {
    formatCalendarDate,
    formatClockTime,
    todayDateInTimezone,
} from '@/modules/planner/utils/dateFormat';
import TimeToolsTabs from '@/modules/time-tools/components/TimeToolsTabs.vue';
import { schedulerService } from '@/modules/time-tools/services/timeToolsService';
import type { ScheduledEvent, ScheduledEventStatus } from '@/modules/time-tools/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const events = ref<ScheduledEvent[]>([]);
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const filterDate = ref('');

const statusBadge: Record<ScheduledEventStatus, string> = {
    scheduled: 'bg-indigo-100 text-indigo-700',
    completed: 'bg-emerald-100 text-emerald-700',
    cancelled: 'bg-slate-200 text-slate-600',
};

const createForm = reactive({
    title: '',
    scheduled_date: todayDateInTimezone(auth.user?.timezone),
    start_time: '09:00',
    end_time: '10:00',
    notes: '',
});

const editForm = reactive({
    title: '',
    scheduled_date: '',
    start_time: '09:00',
    end_time: '10:00',
    notes: '',
    status: 'scheduled' as ScheduledEventStatus,
});

async function loadEvents(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        events.value = await schedulerService.list(
            filterDate.value ? { date: filterDate.value } : undefined,
        );
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createEvent(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await schedulerService.create({
            title: createForm.title.trim(),
            scheduled_date: createForm.scheduled_date,
            start_time: createForm.start_time,
            end_time: createForm.end_time,
            notes: createForm.notes.trim() || null,
        });

        createForm.title = '';
        createForm.notes = '';
        await loadEvents();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(event: ScheduledEvent): void {
    clearMutationError();
    editingId.value = event.id;
    editForm.title = event.title;
    editForm.scheduled_date = event.scheduled_date;
    editForm.start_time = event.start_time;
    editForm.end_time = event.end_time;
    editForm.notes = event.notes ?? '';
    editForm.status = event.status;
}

async function saveEdit(eventId: number): Promise<void> {
    busyId.value = eventId;
    clearMutationError();

    try {
        await schedulerService.update(eventId, {
            title: editForm.title.trim(),
            scheduled_date: editForm.scheduled_date,
            start_time: editForm.start_time,
            end_time: editForm.end_time,
            notes: editForm.notes.trim() || null,
            status: editForm.status,
        });

        editingId.value = null;
        await loadEvents();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function updateStatus(eventId: number, status: ScheduledEventStatus): Promise<void> {
    busyId.value = eventId;
    clearMutationError();

    try {
        const updated = await schedulerService.update(eventId, { status });
        events.value = events.value.map((item) => (item.id === eventId ? updated : item));
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteEvent(eventId: number): Promise<void> {
    busyId.value = eventId;
    clearMutationError();

    try {
        await schedulerService.remove(eventId);
        events.value = events.value.filter((item) => item.id !== eventId);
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

    void loadEvents();
});
</script>

<template>
    <div class="space-y-6">
        <TimeToolsTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">B03 Scheduler</p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                        Upcoming schedule
                    </h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Book time slots across today and future dates for meetings, sessions, and
                        planned commitments.
                    </p>
                </div>

                <div class="flex flex-wrap items-end gap-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Filter date
                        <input
                            v-model="filterDate"
                            type="date"
                            class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            @change="loadEvents"
                        >
                    </label>

                    <BaseButton
                        v-if="filterDate"
                        variant="secondary"
                        @click="filterDate = ''; loadEvents()"
                    >
                        Upcoming
                    </BaseButton>
                </div>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal scheduler is for user accounts"
            message="Administrator accounts review reports and do not schedule personal events."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Schedule an event</h2>

                <form class="mt-4 space-y-4" @submit.prevent="createEvent">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <BaseInput
                            v-model="createForm.title"
                            label="Title"
                            placeholder="e.g. Project sync or Dentist"
                            :error="fieldError('title')"
                            required
                        />
                        <BaseInput
                            v-model="createForm.scheduled_date"
                            label="Date"
                            type="date"
                            :error="fieldError('scheduled_date')"
                            required
                        />
                        <BaseInput
                            v-model="createForm.start_time"
                            label="Start time"
                            type="time"
                            :error="fieldError('start_time')"
                            required
                        />
                        <BaseInput
                            v-model="createForm.end_time"
                            label="End time"
                            type="time"
                            :error="fieldError('end_time')"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Notes (optional)
                        </label>
                        <textarea
                            v-model="createForm.notes"
                            rows="2"
                            placeholder="Location, agenda, or preparation notes…"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        />
                        <p v-if="fieldError('notes')" class="text-sm text-rose-600">
                            {{ fieldError('notes') }}
                        </p>
                    </div>

                    <div class="flex justify-end">
                        <BaseButton type="submit" :loading="creating">Schedule event</BaseButton>
                    </div>
                </form>
            </section>

            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update scheduled event"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading schedule"
                message="Fetching your scheduled events…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load schedule"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadEvents">Try again</BaseButton>
            </AppState>

            <AppState
                v-else-if="events.length === 0"
                variant="empty"
                title="No scheduled events"
                message="Add an upcoming event above or switch your date filter."
            />

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-200 pb-4 text-lg font-semibold text-slate-900">
                    Scheduled events ({{ events.length }})
                </h2>

                <ul class="mt-4 space-y-3">
                    <li
                        v-for="event in events"
                        :key="event.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 p-4"
                    >
                        <form
                            v-if="editingId === event.id"
                            class="space-y-4"
                            @submit.prevent="saveEdit(event.id)"
                        >
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <BaseInput
                                    v-model="editForm.title"
                                    label="Title"
                                    :error="fieldError('title')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.scheduled_date"
                                    label="Date"
                                    type="date"
                                    :error="fieldError('scheduled_date')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.start_time"
                                    label="Start time"
                                    type="time"
                                    :error="fieldError('start_time')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.end_time"
                                    label="End time"
                                    type="time"
                                    :error="fieldError('end_time')"
                                    required
                                />
                            </div>

                            <div class="grid gap-4 sm:grid-cols-[1fr_12rem]">
                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Notes
                                    </label>
                                    <textarea
                                        v-model="editForm.notes"
                                        rows="2"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Status
                                    </label>
                                    <select
                                        v-model="editForm.status"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                    >
                                        <option value="scheduled">Scheduled</option>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <BaseButton variant="secondary" @click="editingId = null">
                                    Cancel
                                </BaseButton>
                                <BaseButton type="submit" :loading="busyId === event.id">
                                    Save changes
                                </BaseButton>
                            </div>
                        </form>

                        <div v-else class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900">
                                        {{ event.title }}
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold capitalize"
                                        :class="statusBadge[event.status]"
                                    >
                                        {{ event.status }}
                                    </span>
                                </div>
                                <p class="text-xs font-medium text-slate-600">
                                    {{ formatCalendarDate(event.scheduled_date) }} ·
                                    {{ formatClockTime(event.start_time) }} –
                                    {{ formatClockTime(event.end_time) }}
                                </p>
                                <p v-if="event.notes" class="text-xs text-slate-500">
                                    {{ event.notes }}
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-if="event.status === 'scheduled'"
                                    type="button"
                                    :disabled="busyId === event.id"
                                    class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                    @click="updateStatus(event.id, 'completed')"
                                >
                                    Complete
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                    @click="startEdit(event)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :disabled="busyId === event.id"
                                    class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                    @click="deleteEvent(event.id)"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
