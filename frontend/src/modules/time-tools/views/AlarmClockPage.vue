<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatClockTime } from '@/modules/planner/utils/dateFormat';
import TimeToolsTabs from '@/modules/time-tools/components/TimeToolsTabs.vue';
import { alarmService } from '@/modules/time-tools/services/timeToolsService';
import type { Alarm, WeekdayCode } from '@/modules/time-tools/types';
import { playChime } from '@/modules/time-tools/utils/chime';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const weekdays: { code: WeekdayCode; label: string }[] = [
    { code: 'mon', label: 'Mon' },
    { code: 'tue', label: 'Tue' },
    { code: 'wed', label: 'Wed' },
    { code: 'thu', label: 'Thu' },
    { code: 'fri', label: 'Fri' },
    { code: 'sat', label: 'Sat' },
    { code: 'sun', label: 'Sun' },
];

const alarms = ref<Alarm[]>([]);
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const now = ref(new Date());
const ringingAlarm = ref<Alarm | null>(null);
const triggeredKeys = ref<Set<string>>(new Set());

let clockTimer: number | undefined;

const createForm = reactive({
    label: '',
    alarm_time: '07:00',
    days_of_week: [] as WeekdayCode[],
});

const editForm = reactive({
    label: '',
    alarm_time: '07:00',
    days_of_week: [] as WeekdayCode[],
});

const liveClock = computed(() =>
    now.value.toLocaleTimeString(undefined, {
        timeZone: auth.user?.timezone || undefined,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }),
);

const liveDate = computed(() =>
    now.value.toLocaleDateString(undefined, {
        timeZone: auth.user?.timezone || undefined,
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    }),
);

function currentTimeAndWeekday(): { hhmm: string; weekday: WeekdayCode; minuteKey: string } {
    const timezone = auth.user?.timezone || undefined;
    const parts = new Intl.DateTimeFormat('en-US', {
        timeZone: timezone,
        weekday: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).formatToParts(now.value);

    const get = (type: string) => parts.find((p) => p.type === type)?.value ?? '';
    const rawHour = get('hour') === '24' ? '00' : get('hour');
    const hhmm = `${rawHour}:${get('minute')}`;
    const weekday = get('weekday').toLowerCase().slice(0, 3) as WeekdayCode;
    const minuteKey = `${now.value.getUTCFullYear()}-${now.value.getUTCMonth()}-${now.value.getUTCDate()}-${hhmm}`;

    return { hhmm, weekday, minuteKey };
}

function checkAlarms(): void {
    now.value = new Date();
    const { hhmm, weekday, minuteKey } = currentTimeAndWeekday();

    for (const alarm of alarms.value) {
        if (!alarm.enabled || alarm.alarm_time !== hhmm) {
            continue;
        }

        const matchesDay =
            alarm.days_of_week.length === 0 || alarm.days_of_week.includes(weekday);
        const key = `${alarm.id}:${minuteKey}`;

        if (matchesDay && !triggeredKeys.value.has(key)) {
            triggeredKeys.value.add(key);
            ringingAlarm.value = alarm;
            playChime();
        }
    }
}

function toggleDay(list: WeekdayCode[], day: WeekdayCode): void {
    const index = list.indexOf(day);

    if (index >= 0) {
        list.splice(index, 1);
    } else {
        list.push(day);
    }
}

function formatDays(days: WeekdayCode[]): string {
    if (days.length === 0 || days.length === 7) {
        return 'Every day';
    }

    return weekdays
        .filter((d) => days.includes(d.code))
        .map((d) => d.label)
        .join(' · ');
}

async function loadAlarms(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        alarms.value = await alarmService.list();
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createAlarm(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await alarmService.create({
            label: createForm.label.trim(),
            alarm_time: createForm.alarm_time,
            days_of_week: [...createForm.days_of_week],
        });

        createForm.label = '';
        createForm.alarm_time = '07:00';
        createForm.days_of_week = [];
        await loadAlarms();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

async function toggleEnabled(alarm: Alarm): Promise<void> {
    busyId.value = alarm.id;
    clearMutationError();

    try {
        const updated = await alarmService.update(alarm.id, { enabled: !alarm.enabled });
        alarms.value = alarms.value.map((item) => (item.id === alarm.id ? updated : item));
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

function startEdit(alarm: Alarm): void {
    clearMutationError();
    editingId.value = alarm.id;
    editForm.label = alarm.label;
    editForm.alarm_time = alarm.alarm_time;
    editForm.days_of_week = [...alarm.days_of_week];
}

async function saveEdit(alarmId: number): Promise<void> {
    busyId.value = alarmId;
    clearMutationError();

    try {
        await alarmService.update(alarmId, {
            label: editForm.label.trim(),
            alarm_time: editForm.alarm_time,
            days_of_week: [...editForm.days_of_week],
        });

        editingId.value = null;
        await loadAlarms();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteAlarm(alarmId: number): Promise<void> {
    busyId.value = alarmId;
    clearMutationError();

    try {
        await alarmService.remove(alarmId);
        alarms.value = alarms.value.filter((item) => item.id !== alarmId);

        if (ringingAlarm.value?.id === alarmId) {
            ringingAlarm.value = null;
        }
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

    void loadAlarms();
    clockTimer = window.setInterval(checkAlarms, 1000);
});

onUnmounted(() => {
    if (clockTimer !== undefined) {
        window.clearInterval(clockTimer);
    }
});
</script>

<template>
    <div class="space-y-6">
        <TimeToolsTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">B01 Alarm Clock</p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Alarms</h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Set personal alarms aligned with your stored timezone. Active alarms chime
                        while this workspace is open.
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-5 py-3 text-left sm:text-right">
                    <p class="font-mono text-2xl font-bold tracking-tight text-slate-900">
                        {{ liveClock }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ liveDate }} · {{ auth.user?.timezone ?? 'Local time' }}
                    </p>
                </div>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal alarms are for user accounts"
            message="Administrator accounts review reports and do not manage personal time tools."
        />

        <template v-else>
            <div
                v-if="ringingAlarm"
                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-amber-50 p-5 shadow-sm"
                role="alert"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">
                        Alarm ringing
                    </p>
                    <p class="mt-1 text-lg font-bold text-slate-900">
                        {{ ringingAlarm.label }} · {{ formatClockTime(ringingAlarm.alarm_time) }}
                    </p>
                </div>
                <BaseButton @click="ringingAlarm = null">Dismiss alarm</BaseButton>
            </div>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Create alarm</h2>

                <form class="mt-4 space-y-4" @submit.prevent="createAlarm">
                    <div class="grid gap-4 sm:grid-cols-[1fr_11rem_auto] sm:items-end">
                        <BaseInput
                            v-model="createForm.label"
                            label="Label"
                            placeholder="e.g. Morning standup or Wind-down"
                            :error="fieldError('label')"
                            required
                        />

                        <BaseInput
                            v-model="createForm.alarm_time"
                            label="Time"
                            type="time"
                            :error="fieldError('alarm_time')"
                            required
                        />

                        <BaseButton type="submit" :loading="creating">Add alarm</BaseButton>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-slate-500">
                            Repeat days (leave empty for every day):
                        </span>
                        <button
                            v-for="day in weekdays"
                            :key="day.code"
                            type="button"
                            class="rounded-full px-2.5 py-1 text-xs font-semibold transition"
                            :class="
                                createForm.days_of_week.includes(day.code)
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="toggleDay(createForm.days_of_week, day.code)"
                        >
                            {{ day.label }}
                        </button>
                    </div>
                </form>
            </section>

            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update alarm"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading alarms"
                message="Fetching your configured alarms…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load alarms"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadAlarms">Try again</BaseButton>
            </AppState>

            <AppState
                v-else-if="alarms.length === 0"
                variant="empty"
                title="No alarms yet"
                message="Add an alarm above to start tracking daily reminders."
            />

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-200 pb-4 text-lg font-semibold text-slate-900">
                    Your alarms ({{ alarms.length }})
                </h2>

                <ul class="mt-4 space-y-3">
                    <li
                        v-for="alarm in alarms"
                        :key="alarm.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 p-4"
                    >
                        <form
                            v-if="editingId === alarm.id"
                            class="space-y-4"
                            @submit.prevent="saveEdit(alarm.id)"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <BaseInput
                                    v-model="editForm.label"
                                    label="Label"
                                    :error="fieldError('label')"
                                    required
                                />
                                <BaseInput
                                    v-model="editForm.alarm_time"
                                    label="Time"
                                    type="time"
                                    :error="fieldError('alarm_time')"
                                    required
                                />
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-for="day in weekdays"
                                    :key="day.code"
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold transition"
                                    :class="
                                        editForm.days_of_week.includes(day.code)
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                    "
                                    @click="toggleDay(editForm.days_of_week, day.code)"
                                >
                                    {{ day.label }}
                                </button>
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <BaseButton variant="secondary" @click="editingId = null">
                                    Cancel
                                </BaseButton>
                                <BaseButton type="submit" :loading="busyId === alarm.id">
                                    Save alarm
                                </BaseButton>
                            </div>
                        </form>

                        <div v-else class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="font-mono text-xl font-bold"
                                        :class="alarm.enabled ? 'text-slate-900' : 'text-slate-400'"
                                    >
                                        {{ formatClockTime(alarm.alarm_time) }}
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                        :class="
                                            alarm.enabled
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-slate-200 text-slate-600'
                                        "
                                    >
                                        {{ alarm.enabled ? 'Active' : 'Paused' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-semibold text-slate-800">{{ alarm.label }}</p>
                                <p class="text-xs text-slate-500">{{ formatDays(alarm.days_of_week) }}</p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    :disabled="busyId === alarm.id"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                    @click="toggleEnabled(alarm)"
                                >
                                    {{ alarm.enabled ? 'Disable' : 'Enable' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                    @click="startEdit(alarm)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :disabled="busyId === alarm.id"
                                    class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                    @click="deleteAlarm(alarm.id)"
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
