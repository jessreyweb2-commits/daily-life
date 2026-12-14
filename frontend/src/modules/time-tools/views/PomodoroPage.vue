<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import type { Task } from '@/modules/planner/tasks/types';
import { todayDateInTimezone } from '@/modules/planner/utils/dateFormat';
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
const todayTasks = ref<Task[]>([]);
const summary = ref<PomodoroSummaryMeta>({
    completed_focus_sessions_today: 0,
    completed_focus_minutes_today: 0,
});
const loading = ref(true);
const starting = ref(false);
const acting = ref(false);
const busyTaskId = ref<number | null>(null);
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

const modeLabels: Record<
    PomodoroMode,
    { label: string; tone: 'primary' | 'success' | 'neutral' }
> = {
    focus: { label: 'Pomodoro (25m)', tone: 'primary' },
    short_break: { label: 'Short Break (5m)', tone: 'success' },
    long_break: { label: 'Long Break (15m)', tone: 'neutral' },
};

const activeSession = computed(
    () => sessions.value.find((s) => s.status === 'running' || s.status === 'paused') ?? null,
);

const totalDurationSeconds = computed(() => {
    const current = activeSession.value;
    if (!current) {
        return Math.max(1, Number(form.focus_minutes || 25) * 60);
    }

    return Math.max(
        1,
        (current.mode === 'focus' ? current.focus_minutes : current.break_minutes) * 60,
    );
});

const liveRemainingSeconds = computed(() => {
    const current = activeSession.value;

    if (!current) {
        return Math.max(0, Number(form.focus_minutes || 25) * 60);
    }

    if (current.status !== 'running') {
        return current.remaining_seconds;
    }

    const elapsed = Math.max(0, Math.floor((tickNow.value - loadedAt.value) / 1000));

    return Math.max(0, current.remaining_seconds - elapsed);
});

const ringProgress = computed(() => {
    const ratio = liveRemainingSeconds.value / totalDurationSeconds.value;

    return Math.min(1, Math.max(0, ratio));
});

const ringCircumference = 2 * Math.PI * 52;
const ringDashOffset = computed(() => ringCircumference * (1 - ringProgress.value));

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
        const [response, taskList] = await Promise.allSettled([
            pomodoroService.list(),
            taskService.list(todayDateInTimezone(auth.user?.timezone)),
        ]);

        if (response.status === 'fulfilled') {
            sessions.value = response.value.data;
            summary.value = response.value.meta;
            loadedAt.value = Date.now();
            tickNow.value = Date.now();
        } else {
            throw response.reason;
        }

        if (taskList.status === 'fulfilled') {
            todayTasks.value = taskList.value.slice(0, 5);
        }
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

async function toggleTask(task: Task): Promise<void> {
    busyTaskId.value = task.id;

    try {
        const updated = await taskService.update(task.id, { completed: !task.completed });
        todayTasks.value = todayTasks.value.map((item) =>
            item.id === updated.id ? updated : item,
        );
    } finally {
        busyTaskId.value = null;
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

        <PageHeader
            eyebrow="B02 Pomodoro Timer"
            title="Focus"
            subtitle="Calm, distraction-free productivity and deep work tracking."
        >
            <template #actions>
                <div
                    v-if="!auth.isAdmin"
                    class="inline-flex flex-wrap rounded-xl border p-1"
                    style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
                >
                    <button
                        v-for="mode in (['focus', 'short_break', 'long_break'] as const)"
                        :key="mode"
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :style="
                            form.mode === mode
                                ? {
                                      backgroundColor: 'var(--wnb-primary)',
                                      color: 'var(--wnb-primary-fg)',
                                  }
                                : { color: 'var(--wnb-text-muted)' }
                        "
                        @click="selectMode(mode)"
                    >
                        {{ modeLabels[mode].label }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Pomodoro sessions are for user accounts"
            message="Administrator accounts do not run personal focus timers."
        />

        <template v-else>
            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update timer"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading focus workspace"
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

            <div v-else class="grid gap-6 lg:grid-cols-[1.15fr_1fr]">
                <!-- Left: Calm Focus Timer + Start Form -->
                <div class="space-y-6">
                    <section class="wnb-card flex flex-col items-center p-6 text-center sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-widest" style="color: var(--wnb-text-muted)">
                            {{ activeSession ? 'Current Session' : 'Ready to Focus' }}
                        </p>
                        <h2 class="mt-1 text-lg font-semibold" style="color: var(--wnb-text)">
                            {{ activeSession ? activeSession.label : form.label }}
                        </h2>

                        <p
                            class="mt-4 font-mono text-5xl font-bold tracking-tight sm:text-6xl"
                            style="color: var(--wnb-text)"
                        >
                            {{ formattedCountdown }}
                        </p>

                        <div class="relative mt-5 flex h-32 w-32 items-center justify-center">
                            <svg class="h-32 w-32 -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                                <circle
                                    cx="60"
                                    cy="60"
                                    r="52"
                                    fill="none"
                                    stroke-width="8"
                                    style="stroke: var(--wnb-elevated)"
                                />
                                <circle
                                    cx="60"
                                    cy="60"
                                    r="52"
                                    fill="none"
                                    stroke-width="8"
                                    stroke-linecap="round"
                                    :stroke-dasharray="ringCircumference"
                                    :stroke-dashoffset="ringDashOffset"
                                    style="stroke: var(--wnb-primary); transition: stroke-dashoffset 0.5s ease"
                                />
                            </svg>
                            <span class="absolute font-mono text-sm font-semibold" style="color: var(--wnb-text)">
                                {{ formattedCountdown }}
                            </span>
                        </div>

                        <div v-if="activeSession" class="mt-6 flex flex-wrap justify-center gap-2.5">
                            <BaseButton
                                v-if="activeSession.status === 'running'"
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
                                Complete
                            </BaseButton>
                            <BaseButton
                                variant="danger"
                                :loading="acting"
                                @click="runAction(activeSession.id, 'cancel')"
                            >
                                Cancel
                            </BaseButton>
                        </div>

                        <form
                            class="mt-6 w-full space-y-4 border-t pt-5 text-left"
                            style="border-color: var(--wnb-border)"
                            @submit.prevent="startSession"
                        >
                            <BaseInput
                                v-model="form.label"
                                label="Focus activity"
                                placeholder="What are you working on?"
                                :error="fieldError('label')"
                                required
                            />
                            <div class="grid grid-cols-2 gap-3">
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
                            </div>
                            <BaseButton type="submit" block :loading="starting">
                                {{ activeSession ? 'Start New Session' : 'Start Focus Timer' }}
                            </BaseButton>
                        </form>
                    </section>
                </div>

                <!-- Right: Summary, Task Checklist, Recent Focus History -->
                <div class="space-y-6">
                    <article class="wnb-card p-6">
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Today's Focus Summary
                        </h2>
                        <div class="mt-4 grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">Focused time</p>
                                <p class="mt-1 text-2xl font-bold" style="color: var(--wnb-text)">
                                    {{ summary.completed_focus_minutes_today }} min
                                </p>
                            </div>
                            <div>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">
                                    Completed sessions
                                </p>
                                <p class="mt-1 text-2xl font-bold" style="color: var(--wnb-text)">
                                    {{ summary.completed_focus_sessions_today }}
                                </p>
                            </div>
                        </div>
                    </article>

                    <article class="wnb-card p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Focus Activity Checklist
                            </h2>
                            <RouterLink
                                :to="{ name: 'tasks' }"
                                class="text-xs font-semibold underline underline-offset-2"
                                style="color: var(--wnb-text-muted)"
                            >
                                All tasks
                            </RouterLink>
                        </div>

                        <p v-if="todayTasks.length === 0" class="mt-3 text-sm" style="color: var(--wnb-text-muted)">
                            No tasks queued for today.
                        </p>

                        <ul v-else class="mt-3 space-y-2">
                            <li
                                v-for="task in todayTasks"
                                :key="task.id"
                                class="flex items-center justify-between gap-2 text-sm"
                            >
                                <label class="flex min-w-0 cursor-pointer items-center gap-2.5">
                                    <input
                                        type="checkbox"
                                        :checked="task.completed"
                                        :disabled="busyTaskId === task.id"
                                        class="h-4 w-4 shrink-0 rounded"
                                        style="accent-color: var(--wnb-primary)"
                                        @change="toggleTask(task)"
                                    >
                                    <span
                                        class="truncate"
                                        :class="task.completed && 'line-through opacity-55'"
                                        style="color: var(--wnb-text)"
                                    >
                                        {{ task.title }}
                                    </span>
                                </label>
                                <button
                                    type="button"
                                    class="shrink-0 text-xs font-semibold underline"
                                    style="color: var(--wnb-text-muted)"
                                    @click="form.label = task.title"
                                >
                                    Focus
                                </button>
                            </li>
                        </ul>
                    </article>

                    <article class="wnb-card p-6">
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Recent Focus History ({{ sessions.length }})
                        </h2>

                        <AppState
                            v-if="sessions.length === 0"
                            class="mt-3"
                            variant="empty"
                            title="No Pomodoro sessions yet"
                            message="Start a focus or break timer to track your sessions."
                        />

                        <ul v-else class="mt-4 space-y-2.5">
                            <li
                                v-for="session in sessions.slice(0, 6)"
                                :key="session.id"
                                class="flex items-center justify-between gap-2 rounded-xl border p-3"
                                style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="truncate text-sm font-semibold" style="color: var(--wnb-text)">
                                            {{ session.label }}
                                        </span>
                                        <StatusBadge :tone="modeLabels[session.mode].tone">
                                            {{ session.status }}
                                        </StatusBadge>
                                    </div>
                                    <p class="mt-0.5 text-xs" style="color: var(--wnb-text-muted)">
                                        {{
                                            session.mode === 'focus'
                                                ? `${session.focus_minutes} min focus`
                                                : `${session.break_minutes} min break`
                                        }}
                                    </p>
                                </div>

                                <BaseButton
                                    size="sm"
                                    variant="danger"
                                    :loading="acting"
                                    @click="deleteSession(session.id)"
                                >
                                    Delete
                                </BaseButton>
                            </li>
                        </ul>
                    </article>
                </div>
            </div>
        </template>
    </div>
</template>
