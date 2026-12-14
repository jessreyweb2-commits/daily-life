<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import TimeToolsTabs from '@/modules/time-tools/components/TimeToolsTabs.vue';
import { pomodoroService } from '@/modules/time-tools/services/timeToolsService';
import type {
    PomodoroAction,
    PomodoroMode,
    PomodoroSession,
    PomodoroSummaryMeta,
} from '@/modules/time-tools/types';
import { playChime } from '@/modules/time-tools/utils/chime';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const sessions = ref<PomodoroSession[]>([]);
const summary = ref<PomodoroSummaryMeta>({
    completed_focus_sessions_today: 0,
    completed_focus_minutes_today: 0,
});
const loading = ref(true);
const starting = ref(false);
const acting = ref(false);
const tickNow = ref(Date.now());
const loadedAt = ref(Date.now());
const autoCompleting = ref(false);

let timerHandle: number | undefined;

const form = reactive({
    label: 'Deep focus',
    mode: 'focus' as PomodoroMode,
    focus_minutes: '25',
    break_minutes: '5',
});

const modeLabels: Record<PomodoroMode, { label: string; badge: string }> = {
    focus: { label: 'Focus', badge: 'bg-indigo-100 text-indigo-700' },
    short_break: { label: 'Short break', badge: 'bg-emerald-100 text-emerald-700' },
    long_break: { label: 'Long break', badge: 'bg-sky-100 text-sky-700' },
};

const activeSession = computed(() =>
    sessions.value.find((s) => s.status === 'running' || s.status === 'paused') ?? null,
);

const liveRemainingSeconds = computed(() => {
    const current = activeSession.value;

    if (!current) {
        return 0;
    }

    if (current.status !== 'running') {
        return current.remaining_seconds;
    }

    const elapsed = Math.max(0, Math.floor((tickNow.value - loadedAt.value) / 1000));

    return Math.max(0, current.remaining_seconds - elapsed);
});

const formattedCountdown = computed(() => {
    const total = liveRemainingSeconds.value;
    const mins = Math.floor(total / 60);
    const secs = total % 60;

    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

function selectMode(mode: PomodoroMode): void {
    form.mode = mode;

    if (mode === 'short_break') {
        form.break_minutes = '5';
        if (form.label === 'Deep focus' || form.label === 'Long break') {
            form.label = 'Short break';
        }
    } else if (mode === 'long_break') {
        form.break_minutes = '15';
        if (form.label === 'Deep focus' || form.label === 'Short break') {
            form.label = 'Long break';
        }
    } else if (form.label === 'Short break' || form.label === 'Long break') {
        form.label = 'Deep focus';
    }
}

async function loadSessions(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const response = await pomodoroService.list();
        sessions.value = response.data;
        summary.value = response.meta;
        loadedAt.value = Date.now();
        tickNow.value = Date.now();
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function startSession(): Promise<void> {
    starting.value = true;
    clearMutationError();

    try {
        await pomodoroService.start({
            label: form.label.trim(),
            mode: form.mode,
            focus_minutes: Number(form.focus_minutes),
            break_minutes: Number(form.break_minutes),
        });
        await loadSessions();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        starting.value = false;
    }
}

async function runAction(sessionId: number, action: PomodoroAction): Promise<void> {
    acting.value = true;
    clearMutationError();

    try {
        await pomodoroService.transition(sessionId, action);
        await loadSessions();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        acting.value = false;
    }
}

async function deleteSession(sessionId: number): Promise<void> {
    acting.value = true;
    clearMutationError();

    try {
        await pomodoroService.remove(sessionId);
        await loadSessions();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        acting.value = false;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadSessions();

    timerHandle = window.setInterval(() => {
        tickNow.value = Date.now();

        const current = activeSession.value;

        if (
            current &&
            current.status === 'running' &&
            liveRemainingSeconds.value === 0 &&
            !autoCompleting.value
        ) {
            autoCompleting.value = true;
            playChime();
            void runAction(current.id, 'complete').finally(() => {
                autoCompleting.value = false;
            });
        }
    }, 1000);
});

onUnmounted(() => {
    if (timerHandle !== undefined) {
        window.clearInterval(timerHandle);
    }
});
</script>

<template>
    <div class="space-y-6">
        <TimeToolsTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">B02 Pomodoro Timer</p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Focus & break cycles</h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Run structured focus sprints and recharge breaks with server-persisted timer
                        state.
                    </p>
                </div>

                <div
                    v-if="!auth.isAdmin"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left sm:text-right"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Completed today
                    </p>
                    <p class="mt-1 text-lg font-bold text-slate-900">
                        {{ summary.completed_focus_sessions_today }} sessions ·
                        {{ summary.completed_focus_minutes_today }} min
                    </p>
                </div>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Pomodoro sessions are for user accounts"
            message="Administrator accounts review reports and do not run personal timers."
        />

        <template v-else>
            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update timer"
                :message="mutationError.message"
            />

            <section
                v-if="activeSession"
                class="rounded-2xl border border-indigo-200 bg-white p-6 text-center shadow-sm sm:p-8"
            >
                <span
                    class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                    :class="modeLabels[activeSession.mode].badge"
                >
                    {{ modeLabels[activeSession.mode].label }} · {{ activeSession.status }}
                </span>

                <h2 class="mt-3 text-lg font-semibold text-slate-900">
                    {{ activeSession.label }}
                </h2>

                <p class="mt-4 font-mono text-5xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                    {{ formattedCountdown }}
                </p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <BaseButton
                        v-if="activeSession.status === 'running'"
                        variant="secondary"
                        :loading="acting"
                        @click="runAction(activeSession.id, 'pause')"
                    >
                        Pause
                    </BaseButton>
                    <BaseButton
                        v-else
                        :loading="acting"
                        @click="runAction(activeSession.id, 'resume')"
                    >
                        Resume
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        :loading="acting"
                        @click="runAction(activeSession.id, 'complete')"
                    >
                        Mark complete
                    </BaseButton>
                    <BaseButton
                        variant="danger"
                        :loading="acting"
                        @click="runAction(activeSession.id, 'cancel')"
                    >
                        Cancel
                    </BaseButton>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Start a new session</h2>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="mode in (['focus', 'short_break', 'long_break'] as const)"
                        :key="mode"
                        type="button"
                        class="rounded-full px-3 py-1 text-xs font-semibold transition"
                        :class="
                            form.mode === mode
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                        "
                        @click="selectMode(mode)"
                    >
                        {{ modeLabels[mode].label }}
                    </button>
                </div>

                <form
                    class="mt-4 grid gap-4 sm:grid-cols-[1fr_8rem_8rem_auto] sm:items-end"
                    @submit.prevent="startSession"
                >
                    <BaseInput
                        v-model="form.label"
                        label="Session label"
                        placeholder="What are you working on?"
                        :error="fieldError('label')"
                        required
                    />

                    <BaseInput
                        v-model="form.focus_minutes"
                        label="Focus (min)"
                        type="number"
                        :error="fieldError('focus_minutes')"
                        required
                    />

                    <BaseInput
                        v-model="form.break_minutes"
                        label="Break (min)"
                        type="number"
                        :error="fieldError('break_minutes')"
                        required
                    />

                    <BaseButton type="submit" :loading="starting">Start timer</BaseButton>
                </form>
            </section>

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading sessions"
                message="Fetching your Pomodoro timer state…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load Pomodoro sessions"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadSessions">
                    Try again
                </BaseButton>
            </AppState>

            <AppState
                v-else-if="sessions.length === 0"
                variant="empty"
                title="No Pomodoro sessions yet"
                message="Start a focus or break timer above to track your sessions."
            />

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-200 pb-4 text-lg font-semibold text-slate-900">
                    Recent sessions ({{ sessions.length }})
                </h2>

                <ul class="mt-4 space-y-2.5">
                    <li
                        v-for="session in sessions"
                        :key="session.id"
                        class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-900">
                                    {{ session.label }}
                                </span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                    :class="modeLabels[session.mode].badge"
                                >
                                    {{ modeLabels[session.mode].label }}
                                </span>
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold capitalize text-slate-700">
                                    {{ session.status }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Target:
                                {{
                                    session.mode === 'focus'
                                        ? `${session.focus_minutes} min`
                                        : `${session.break_minutes} min`
                                }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="acting"
                            class="self-start rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50 sm:self-auto"
                            @click="deleteSession(session.id)"
                        >
                            Delete
                        </button>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
