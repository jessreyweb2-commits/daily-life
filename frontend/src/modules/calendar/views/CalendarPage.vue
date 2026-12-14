<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import BaseModal from '@/shared/components/ui/BaseModal.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import type { Task } from '@/modules/planner/tasks/types';
import { formatClockTime, todayDateInTimezone } from '@/modules/planner/utils/dateFormat';
import { schedulerService } from '@/modules/time-tools/services/timeToolsService';
import type { ScheduledEvent } from '@/modules/time-tools/types';

interface CalendarDayCell {
    date: string;
    dayNumber: number;
    inCurrentMonth: boolean;
    isToday: boolean;
}

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const todayStr = todayDateInTimezone(auth.user?.timezone);
const [initialYear, initialMonth] = todayStr.split('-').map(Number);

const currentYear = ref(initialYear || 2026);
const currentMonth = ref((initialMonth || 12) - 1); // 0-indexed
const viewMode = ref<'month' | 'week' | 'agenda'>('month');
const showEvents = ref(true);
const showDeadlines = ref(true);
const showAddModal = ref(false);

const events = ref<ScheduledEvent[]>([]);
const deadlines = ref<Task[]>([]);
const loading = ref(true);
const saving = ref(false);

const eventForm = reactive({
    title: '',
    scheduled_date: todayStr,
    start_time: '09:00',
    end_time: '10:00',
    notes: '',
});

const monthLabel = computed(() =>
    new Intl.DateTimeFormat(undefined, {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(currentYear.value, currentMonth.value, 1))),
);

const monthRange = computed(() => {
    const firstDay = new Date(Date.UTC(currentYear.value, currentMonth.value, 1));
    const startOffset = firstDay.getUTCDay();
    const gridStart = new Date(Date.UTC(currentYear.value, currentMonth.value, 1 - startOffset));
    const gridEnd = new Date(Date.UTC(gridStart.getUTCFullYear(), gridStart.getUTCMonth(), gridStart.getUTCDate() + 41));

    const toYmd = (d: Date) =>
        `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}-${String(d.getUTCDate()).padStart(2, '0')}`;

    return {
        from: toYmd(gridStart),
        to: toYmd(gridEnd),
        gridStart,
    };
});

const calendarCells = computed<CalendarDayCell[]>(() => {
    const cells: CalendarDayCell[] = [];
    const start = monthRange.value.gridStart;

    for (let i = 0; i < 42; i++) {
        const d = new Date(
            Date.UTC(start.getUTCFullYear(), start.getUTCMonth(), start.getUTCDate() + i),
        );
        const ymd = `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}-${String(d.getUTCDate()).padStart(2, '0')}`;

        cells.push({
            date: ymd,
            dayNumber: d.getUTCDate(),
            inCurrentMonth: d.getUTCMonth() === currentMonth.value,
            isToday: ymd === todayStr,
        });
    }

    return cells;
});

const currentWeekCells = computed<CalendarDayCell[]>(() => {
    const todayIndex = calendarCells.value.findIndex((cell) => cell.isToday);
    if (todayIndex === -1) {
        return calendarCells.value.slice(0, 7);
    }

    const weekStart = Math.floor(todayIndex / 7) * 7;

    return calendarCells.value.slice(weekStart, weekStart + 7);
});

function deadlineDateInTimezone(iso: string | null): string | null {
    if (!iso) {
        return null;
    }

    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: auth.user?.timezone || undefined,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date(iso));

    const year = parts.find((p) => p.type === 'year')?.value;
    const month = parts.find((p) => p.type === 'month')?.value;
    const day = parts.find((p) => p.type === 'day')?.value;

    return year && month && day ? `${year}-${month}-${day}` : null;
}

const itemsByDate = computed(() => {
    const map = new Map<
        string,
        { id: string; time: string; title: string; kind: 'event' | 'deadline' }[]
    >();

    if (showEvents.value) {
        for (const ev of events.value) {
            const list = map.get(ev.scheduled_date) ?? [];
            list.push({
                id: `ev-${ev.id}`,
                time: formatClockTime(ev.start_time),
                title: ev.title,
                kind: 'event',
            });
            map.set(ev.scheduled_date, list);
        }
    }

    if (showDeadlines.value) {
        for (const task of deadlines.value) {
            const date = deadlineDateInTimezone(task.due_at);
            if (!date) {
                continue;
            }

            const list = map.get(date) ?? [];
            list.push({
                id: `dl-${task.id}`,
                time: 'Due',
                title: task.title,
                kind: 'deadline',
            });
            map.set(date, list);
        }
    }

    return map;
});

async function loadCalendar(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const [evList, dlList] = await Promise.all([
            schedulerService.list({
                from: monthRange.value.from,
                to: monthRange.value.to,
            }),
            taskService.deadlines(),
        ]);
        events.value = evList;
        deadlines.value = dlList;
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function shiftMonth(delta: number): Promise<void> {
    const next = new Date(Date.UTC(currentYear.value, currentMonth.value + delta, 1));
    currentYear.value = next.getUTCFullYear();
    currentMonth.value = next.getUTCMonth();
    await loadCalendar();
}

function openCreateForDate(date?: string): void {
    clearMutationError();
    eventForm.scheduled_date = date || todayStr;
    showAddModal.value = true;
}

async function createEvent(): Promise<void> {
    saving.value = true;
    clearMutationError();

    try {
        await schedulerService.create({
            title: eventForm.title.trim(),
            scheduled_date: eventForm.scheduled_date,
            start_time: eventForm.start_time,
            end_time: eventForm.end_time,
            notes: eventForm.notes.trim() || null,
        });

        eventForm.title = '';
        eventForm.notes = '';
        showAddModal.value = false;
        await loadCalendar();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        saving.value = false;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadCalendar();
});
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="B03 Scheduler · A06 Deadlines"
            title="Calendar"
            :subtitle="monthLabel"
        >
            <template #actions>
                <div v-if="!auth.isAdmin" class="flex flex-wrap items-center gap-2">
                    <div
                        class="inline-flex rounded-lg border p-0.5"
                        style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
                    >
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold"
                            style="color: var(--wnb-text)"
                            @click="shiftMonth(-1)"
                        >
                            &lt;
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold"
                            style="color: var(--wnb-text)"
                            @click="shiftMonth(1)"
                        >
                            &gt;
                        </button>
                    </div>

                    <div
                        class="inline-flex rounded-lg border p-0.5"
                        style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
                    >
                        <button
                            v-for="mode in (['month', 'week', 'agenda'] as const)"
                            :key="mode"
                            type="button"
                            class="rounded-md px-3 py-1 text-xs font-semibold capitalize transition"
                            :style="
                                viewMode === mode
                                    ? {
                                          backgroundColor: 'var(--wnb-primary)',
                                          color: 'var(--wnb-primary-fg)',
                                      }
                                    : { color: 'var(--wnb-text-muted)' }
                            "
                            @click="viewMode = mode"
                        >
                            {{ mode }}
                        </button>
                    </div>

                    <BaseButton @click="openCreateForDate()">+ Add Event</BaseButton>
                </div>
            </template>
        </PageHeader>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal calendar is for user accounts"
            message="Administrator accounts do not view or manage personal events."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Loading calendar"
            message="Fetching your scheduled events and task deadlines…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load calendar"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadCalendar">Try again</BaseButton>
        </AppState>

        <div v-else class="grid gap-6 xl:grid-cols-[1.7fr_1fr]">
            <!-- Main Calendar Surface -->
            <section class="wnb-card overflow-hidden p-4 sm:p-5">
                <div v-if="viewMode === 'month' || viewMode === 'week'">
                    <div class="grid grid-cols-7 border-b pb-2 text-center text-xs font-semibold" style="border-color: var(--wnb-border); color: var(--wnb-text-muted)">
                        <span v-for="day in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="day">
                            {{ day }}
                        </span>
                    </div>

                    <div class="grid grid-cols-7 divide-x divide-y border-b border-l border-r" style="border-color: var(--wnb-border)">
                        <button
                            v-for="cell in viewMode === 'month' ? calendarCells : currentWeekCells"
                            :key="cell.date"
                            type="button"
                            class="flex min-h-24 flex-col items-stretch p-2 text-left transition hover:opacity-85 sm:min-h-28"
                            :style="
                                cell.isToday
                                    ? {
                                          backgroundColor: 'var(--wnb-elevated)',
                                          outline: '2px solid var(--wnb-primary)',
                                          outlineOffset: '-2px',
                                      }
                                    : {
                                          backgroundColor: cell.inCurrentMonth
                                              ? 'var(--wnb-surface)'
                                              : 'var(--wnb-bg)',
                                      }
                            "
                            @click="openCreateForDate(cell.date)"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    v-if="cell.isToday"
                                    class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                                    style="
                                        background-color: var(--wnb-primary);
                                        color: var(--wnb-primary-fg);
                                    "
                                >
                                    Today · {{ cell.dayNumber }}
                                </span>
                                <span
                                    v-else
                                    class="text-xs font-semibold"
                                    :style="{
                                        color: cell.inCurrentMonth
                                            ? 'var(--wnb-text)'
                                            : 'var(--wnb-text-muted)',
                                    }"
                                >
                                    {{ cell.dayNumber }}
                                </span>
                            </div>

                            <div class="mt-1.5 space-y-1 overflow-hidden">
                                <div
                                    v-for="item in (itemsByDate.get(cell.date) ?? []).slice(0, 3)"
                                    :key="item.id"
                                    class="truncate rounded px-1.5 py-0.5 text-[11px] font-medium"
                                    :style="
                                        item.kind === 'deadline'
                                            ? {
                                                  backgroundColor: 'var(--wnb-warning-bg)',
                                                  color: 'var(--wnb-warning-fg)',
                                              }
                                            : {
                                                  backgroundColor: 'var(--wnb-elevated)',
                                                  color: 'var(--wnb-text)',
                                              }
                                    "
                                >
                                    {{ item.time }} {{ item.title }}
                                </div>
                                <p
                                    v-if="(itemsByDate.get(cell.date)?.length ?? 0) > 3"
                                    class="text-[10px] font-semibold"
                                    style="color: var(--wnb-text-muted)"
                                >
                                    +{{ (itemsByDate.get(cell.date)?.length ?? 0) - 3 }} more
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Agenda View -->
                <div v-else class="space-y-3">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Agenda for {{ monthLabel }}
                    </h2>
                    <AppState
                        v-if="events.length === 0 && deadlines.length === 0"
                        variant="empty"
                        title="No events or deadlines"
                        message="Click + Add Event to schedule something on your calendar."
                    />
                    <ul v-else class="space-y-2">
                        <li
                            v-for="ev in events"
                            :key="`ag-ev-${ev.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border p-3"
                            style="border-color: var(--wnb-border); background-color: var(--wnb-bg)"
                        >
                            <div>
                                <p class="text-sm font-semibold" style="color: var(--wnb-text)">
                                    {{ ev.title }}
                                </p>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">
                                    {{ ev.scheduled_date }} · {{ formatClockTime(ev.start_time) }} –
                                    {{ formatClockTime(ev.end_time) }}
                                </p>
                            </div>
                            <StatusBadge tone="neutral">{{ ev.status }}</StatusBadge>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Right Rail: Mini Calendar, Upcoming, Filters -->
            <aside class="space-y-6">
                <article class="wnb-card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold" style="color: var(--wnb-text)">
                            {{ monthLabel }}
                        </h2>
                        <div class="flex gap-1 text-xs">
                            <button
                                type="button"
                                class="rounded px-2 py-1 hover:opacity-75"
                                style="color: var(--wnb-text-muted)"
                                @click="shiftMonth(-1)"
                            >
                                &lt;
                            </button>
                            <button
                                type="button"
                                class="rounded px-2 py-1 hover:opacity-75"
                                style="color: var(--wnb-text-muted)"
                                @click="shiftMonth(1)"
                            >
                                &gt;
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[11px]" style="color: var(--wnb-text-muted)">
                        <span v-for="d in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="d">{{ d }}</span>
                        <span
                            v-for="cell in calendarCells"
                            :key="`mini-${cell.date}`"
                            class="rounded-md py-1 font-medium"
                            :style="
                                cell.isToday
                                    ? {
                                          backgroundColor: 'var(--wnb-primary)',
                                          color: 'var(--wnb-primary-fg)',
                                      }
                                    : {
                                          color: cell.inCurrentMonth
                                              ? 'var(--wnb-text)'
                                              : 'var(--wnb-text-muted)',
                                          opacity: cell.inCurrentMonth ? '1' : '0.45',
                                      }
                            "
                        >
                            {{ cell.dayNumber }}
                        </span>
                    </div>
                </article>

                <article class="wnb-card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold" style="color: var(--wnb-text)">
                            Upcoming Events & Deadlines
                        </h2>
                        <RouterLink
                            :to="{ name: 'time-tools-scheduler' }"
                            class="text-xs font-semibold underline underline-offset-2"
                            style="color: var(--wnb-text-muted)"
                        >
                            Full list
                        </RouterLink>
                    </div>

                    <p
                        v-if="events.length === 0 && deadlines.length === 0"
                        class="mt-3 text-xs"
                        style="color: var(--wnb-text-muted)"
                    >
                        No upcoming events or deadlines in this range.
                    </p>

                    <ul v-else class="mt-3 space-y-2.5 text-sm">
                        <li
                            v-for="ev in events.slice(0, 4)"
                            :key="`side-ev-${ev.id}`"
                            class="flex items-start justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium" style="color: var(--wnb-text)">
                                    {{ ev.title }}
                                </p>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">
                                    {{ ev.scheduled_date }} · {{ formatClockTime(ev.start_time) }}
                                </p>
                            </div>
                            <StatusBadge tone="neutral">Event</StatusBadge>
                        </li>
                        <li
                            v-for="dl in deadlines.slice(0, 3)"
                            :key="`side-dl-${dl.id}`"
                            class="flex items-start justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium" style="color: var(--wnb-text)">
                                    {{ dl.title }}
                                </p>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">
                                    {{ deadlineDateInTimezone(dl.due_at) }}
                                </p>
                            </div>
                            <StatusBadge tone="warning">Deadline</StatusBadge>
                        </li>
                    </ul>
                </article>

                <article class="wnb-card p-5">
                    <h2 class="text-sm font-semibold" style="color: var(--wnb-text)">
                        Visible Sources
                    </h2>
                    <div class="mt-3 space-y-2 text-sm">
                        <label class="flex items-center gap-2.5" style="color: var(--wnb-text)">
                            <input
                                v-model="showEvents"
                                type="checkbox"
                                class="h-4 w-4 rounded"
                                style="accent-color: var(--wnb-primary)"
                            >
                            <span>Scheduled Events (B03)</span>
                        </label>
                        <label class="flex items-center gap-2.5" style="color: var(--wnb-text)">
                            <input
                                v-model="showDeadlines"
                                type="checkbox"
                                class="h-4 w-4 rounded"
                                style="accent-color: var(--wnb-primary)"
                            >
                            <span>Task Deadlines (A06)</span>
                        </label>
                    </div>
                </article>
            </aside>
        </div>

        <BaseModal
            :open="showAddModal"
            title="Schedule event"
            description="Creates a personal scheduled event in your calendar."
            @close="showAddModal = false"
        >
            <AppState
                v-if="mutationError"
                class="mb-4"
                variant="error"
                title="Could not schedule event"
                :message="mutationError.message"
            />

            <form class="space-y-4" @submit.prevent="createEvent">
                <BaseInput
                    v-model="eventForm.title"
                    label="Title"
                    placeholder="Mentor call"
                    required
                    :error="fieldError('title')"
                />
                <BaseInput
                    v-model="eventForm.scheduled_date"
                    label="Date"
                    type="date"
                    required
                    :error="fieldError('scheduled_date')"
                />
                <div class="grid grid-cols-2 gap-3">
                    <BaseInput
                        v-model="eventForm.start_time"
                        label="Start time"
                        type="time"
                        required
                        :error="fieldError('start_time')"
                    />
                    <BaseInput
                        v-model="eventForm.end_time"
                        label="End time"
                        type="time"
                        required
                        :error="fieldError('end_time')"
                    />
                </div>
                <BaseInput
                    v-model="eventForm.notes"
                    label="Notes (optional)"
                    placeholder="Agenda or link"
                />
                <div class="flex justify-end gap-2 pt-2">
                    <BaseButton variant="secondary" @click="showAddModal = false">Cancel</BaseButton>
                    <BaseButton type="submit" :loading="saving">Save Event</BaseButton>
                </div>
            </form>
        </BaseModal>
    </div>
</template>
