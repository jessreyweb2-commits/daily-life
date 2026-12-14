<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatCard from '@/shared/components/ui/StatCard.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { expenseService, incomeProjectionService } from '@/modules/finance/services/financeService';
import { formatMoney } from '@/modules/finance/utils/formatters';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import type { Task } from '@/modules/planner/tasks/types';
import { timeEntryService } from '@/modules/planner/time-tracker/services/timeEntryService';
import { formatMinutesDuration, todayDateInTimezone } from '@/modules/planner/utils/dateFormat';
import { pomodoroService } from '@/modules/time-tools/services/timeToolsService';
import type { PomodoroSession, PomodoroSummaryMeta } from '@/modules/time-tools/types';
import { moodEntryService } from '@/modules/wellbeing/services/wellBeingService';
import type { MoodValue } from '@/modules/wellbeing/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();

const loading = ref(true);
const tasks = ref<Task[]>([]);
const deadlines = ref<Task[]>([]);
const timeMinutesToday = ref(0);
const pomodoroSessions = ref<PomodoroSession[]>([]);
const pomodoroSummary = ref<PomodoroSummaryMeta>({
    completed_focus_sessions_today: 0,
    completed_focus_minutes_today: 0,
});
const averageMoodScore = ref<number | null>(null);
const moodCounts = ref<Record<MoodValue, number>>({
    great: 0,
    good: 0,
    okay: 0,
    low: 0,
    stressed: 0,
});
const moodEntriesCount = ref(0);
const projectedMonthlyNet = ref<string>('No active sources');
const monthlyExpenses = ref<string>('No expenses');

const completedTasksCount = computed(() => tasks.value.filter((t) => t.completed).length);
const taskCompletionRate = computed(() =>
    tasks.value.length === 0 ? 0 : Math.round((completedTasksCount.value / tasks.value.length) * 100),
);

const priorityBreakdown = computed(() => {
    const priorities = (['high', 'medium', 'low'] as const).map((level) => {
        const list = tasks.value.filter((t) => t.priority === level);
        const done = list.filter((t) => t.completed).length;
        const pct = list.length === 0 ? 0 : Math.round((done / list.length) * 100);

        return {
            label: `${level.charAt(0).toUpperCase()}${level.slice(1)} priority`,
            done,
            total: list.length,
            pct,
        };
    });

    return priorities;
});

const focusSessionBars = computed(() =>
    pomodoroSessions.value
        .filter((s) => s.mode === 'focus')
        .slice(0, 7)
        .reverse()
        .map((s) => ({
            id: s.id,
            label: s.label.slice(0, 10),
            minutes: s.focus_minutes,
        })),
);

const maxFocusMinutes = computed(() =>
    Math.max(25, ...focusSessionBars.value.map((item) => item.minutes)),
);

async function loadStatistics(): Promise<void> {
    loading.value = true;
    clearError();

    const today = todayDateInTimezone(auth.user?.timezone);

    try {
        const results = await Promise.allSettled([
            taskService.list(today),
            taskService.deadlines(),
            timeEntryService.list(today),
            pomodoroService.list(),
            moodEntryService.list(),
            incomeProjectionService.get({ months: 1 }),
            expenseService.list(),
        ]);

        if (results[0].status === 'fulfilled') {
            tasks.value = results[0].value;
        }
        if (results[1].status === 'fulfilled') {
            deadlines.value = results[1].value;
        }
        if (results[2].status === 'fulfilled') {
            timeMinutesToday.value = results[2].value.meta.total_minutes;
        }
        if (results[3].status === 'fulfilled') {
            pomodoroSessions.value = results[3].value.data;
            pomodoroSummary.value = results[3].value.meta;
        }
        if (results[4].status === 'fulfilled') {
            averageMoodScore.value = results[4].value.meta.average_score;
            moodCounts.value = results[4].value.meta.mood_counts;
            moodEntriesCount.value = results[4].value.meta.count;
        }
        if (results[5].status === 'fulfilled') {
            const totals = results[5].value.data.totals_by_currency;
            if (totals.length > 0) {
                projectedMonthlyNet.value = totals
                    .map((item) => formatMoney(item.monthly_net, item.currency))
                    .join(' · ');
            }
        }
        if (results[6].status === 'fulfilled') {
            const totals = results[6].value.meta.totals_by_currency;
            if (totals.length > 0) {
                monthlyExpenses.value = totals
                    .map((item) => formatMoney(item.total, item.currency))
                    .join(' · ');
            }
        }
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadStatistics();
});
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Personal Productivity Analytics"
            title="Statistics"
            subtitle="Live completion metrics, focus output, time tracked, and well-being trends across your workspace."
        >
            <template #actions>
                <BaseButton v-if="!auth.isAdmin" variant="secondary" @click="loadStatistics">
                    Refresh metrics
                </BaseButton>
            </template>
        </PageHeader>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal statistics are for user accounts"
            message="Administrator accounts monitor aggregate system metrics in Activity Reports."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Calculating statistics"
            message="Aggregating tasks, focus sessions, time entries, and well-being logs…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load statistics"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadStatistics">
                Try again
            </BaseButton>
        </AppState>

        <template v-else>
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Task Completion Today"
                    :value="`${taskCompletionRate}%`"
                    :detail="`${completedTasksCount} of ${tasks.length} tasks completed · ${deadlines.length} open deadlines`"
                    :progress="taskCompletionRate"
                />

                <StatCard
                    label="Focus Output Today"
                    :value="`${pomodoroSummary.completed_focus_minutes_today} min`"
                    :detail="`${pomodoroSummary.completed_focus_sessions_today} completed Pomodoro sessions`"
                />

                <StatCard
                    label="Time Tracked Today"
                    :value="formatMinutesDuration(timeMinutesToday)"
                    detail="Logged in A07 Daily Time Tracker"
                />

                <StatCard
                    label="Average Mood Score"
                    :value="averageMoodScore !== null ? `${averageMoodScore} / 5` : '—'"
                    :detail="`Across ${moodEntriesCount} recent mood entries`"
                />
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Task Completion by Priority
                    </h2>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Breakdown of today's tasks across priority levels.
                    </p>

                    <div class="mt-5 space-y-4">
                        <div v-for="row in priorityBreakdown" :key="row.label" class="space-y-1.5">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium" style="color: var(--wnb-text)">
                                    {{ row.label }}
                                </span>
                                <span class="text-xs" style="color: var(--wnb-text-muted)">
                                    {{ row.pct }}% ({{ row.done }}/{{ row.total }})
                                </span>
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full"
                                style="background-color: var(--wnb-elevated)"
                            >
                                <div
                                    class="h-full rounded-full transition-all"
                                    :style="{
                                        width: `${row.pct}%`,
                                        backgroundColor: 'var(--wnb-primary)',
                                    }"
                                />
                            </div>
                        </div>
                    </div>
                </article>

                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Recent Focus Sessions
                    </h2>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Duration (minutes) across your latest Pomodoro focus blocks.
                    </p>

                    <AppState
                        v-if="focusSessionBars.length === 0"
                        class="mt-4"
                        variant="empty"
                        title="No focus sessions recorded yet"
                        message="Start a focus session on the Focus page to populate this chart."
                    />

                    <div v-else class="mt-6 flex h-44 items-end gap-3">
                        <div
                            v-for="bar in focusSessionBars"
                            :key="bar.id"
                            class="flex flex-1 flex-col items-center gap-2"
                        >
                            <span class="text-[11px] font-semibold" style="color: var(--wnb-text-muted)">
                                {{ bar.minutes }}m
                            </span>
                            <div
                                class="w-full max-w-10 rounded-t-md transition-all"
                                :style="{
                                    height: `${Math.max(12, Math.round((bar.minutes / maxFocusMinutes) * 110))}px`,
                                    backgroundColor: 'var(--wnb-primary)',
                                }"
                            />
                            <span class="w-full truncate text-center text-[10px]" style="color: var(--wnb-text-muted)">
                                {{ bar.label }}
                            </span>
                        </div>
                    </div>
                </article>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Mood Distribution
                    </h2>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Recent mood counts from E01 Daily Mood Tracker.
                    </p>

                    <div class="mt-4 grid grid-cols-5 gap-2 text-center">
                        <div
                            v-for="(count, moodKey) in moodCounts"
                            :key="moodKey"
                            class="rounded-xl border p-3"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                        >
                            <p class="text-lg font-bold" style="color: var(--wnb-text)">{{ count }}</p>
                            <p class="mt-0.5 text-xs capitalize" style="color: var(--wnb-text-muted)">
                                {{ moodKey }}
                            </p>
                        </div>
                    </div>
                </article>

                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Financial Snapshot
                    </h2>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Private summary from D03 Income Projections and D04 Expense Tracker.
                    </p>

                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div
                            class="rounded-xl border p-4"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                        >
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">
                                Projected Monthly Net Income
                            </dt>
                            <dd class="mt-1 text-lg font-bold" style="color: var(--wnb-text)">
                                {{ projectedMonthlyNet }}
                            </dd>
                        </div>
                        <div
                            class="rounded-xl border p-4"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                        >
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">
                                Current Month Expenses
                            </dt>
                            <dd class="mt-1 text-lg font-bold" style="color: var(--wnb-text)">
                                {{ monthlyExpenses }}
                            </dd>
                        </div>
                    </dl>
                </article>
            </section>
        </template>
    </div>
</template>
