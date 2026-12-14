<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatCard from '@/shared/components/ui/StatCard.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { fetchHealth } from '@/modules/dashboard/services/healthService';
import { expenseService, incomeProjectionService } from '@/modules/finance/services/financeService';
import { formatMoney } from '@/modules/finance/utils/formatters';
import { dailyAffirmationService } from '@/modules/motivation/services/motivationService';
import type { DailyAffirmation } from '@/modules/motivation/types';
import { dailyPlanService } from '@/modules/planner/daily-plan/services/dailyPlanService';
import type { DailyPlan } from '@/modules/planner/daily-plan/types';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import type { Task } from '@/modules/planner/tasks/types';
import {
    formatCalendarDate,
    formatClockTime,
    todayDateInTimezone,
} from '@/modules/planner/utils/dateFormat';
import {
    alarmService,
    pomodoroService,
    schedulerService,
} from '@/modules/time-tools/services/timeToolsService';
import type { Alarm, PomodoroSummaryMeta, ScheduledEvent } from '@/modules/time-tools/types';
import { checkInService, moodEntryService } from '@/modules/wellbeing/services/wellBeingService';
import type { MoodValue, WellBeingCheckIn } from '@/modules/wellbeing/types';

const auth = useAuthStore();
const loading = ref(true);
const apiStatus = ref<'loading' | 'online' | 'offline'>('loading');
const apiDetail = ref('');

const todayPlan = ref<DailyPlan | null>(null);
const tasks = ref<Task[]>([]);
const deadlines = ref<Task[]>([]);
const events = ref<ScheduledEvent[]>([]);
const alarms = ref<Alarm[]>([]);
const checkIns = ref<WellBeingCheckIn[]>([]);
const affirmation = ref<DailyAffirmation | null>(null);
const pomodoroSummary = ref<PomodoroSummaryMeta>({
    completed_focus_sessions_today: 0,
    completed_focus_minutes_today: 0,
});
const activeFocusLabel = ref<string | null>(null);
const latestMood = ref<MoodValue | null>(null);
const monthlyExpenseSummary = ref<string>('No expenses logged');
const monthlyProjectionHint = ref<string>('No active sources');
const busyTaskId = ref<number | null>(null);

const todayStr = computed(() => todayDateInTimezone(auth.user?.timezone));

const greeting = computed(() => {
    const hour = Number(
        new Intl.DateTimeFormat('en-US', {
            timeZone: auth.user?.timezone || undefined,
            hour: 'numeric',
            hour12: false,
        }).format(new Date()),
    );

    if (hour < 12) {
        return 'Good morning';
    }

    if (hour < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
});

const completedTaskCount = computed(() => tasks.value.filter((task) => task.completed).length);
const taskProgressPercent = computed(() =>
    tasks.value.length === 0 ? 0 : Math.round((completedTaskCount.value / tasks.value.length) * 100),
);

const dueCheckInsCount = computed(
    () => checkIns.value.filter((item) => item.is_due_today && !item.checked_in_today).length,
);

const enabledAlarmsCount = computed(() => alarms.value.filter((item) => item.enabled).length);

async function toggleTask(task: Task): Promise<void> {
    busyTaskId.value = task.id;

    try {
        const updated = await taskService.update(task.id, { completed: !task.completed });
        tasks.value = tasks.value.map((item) => (item.id === updated.id ? updated : item));
    } finally {
        busyTaskId.value = null;
    }
}

onMounted(async () => {
    try {
        const health = await fetchHealth();
        apiStatus.value = 'online';
        apiDetail.value = `${health.app} · ${health.api} · ${new Date(health.time).toLocaleTimeString()}`;
    } catch {
        apiStatus.value = 'offline';
        apiDetail.value = 'Could not reach /api/v1/health.';
    }

    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    const results = await Promise.allSettled([
        dailyPlanService.today(),
        taskService.list(todayStr.value),
        taskService.deadlines(),
        schedulerService.list(),
        pomodoroService.list(),
        alarmService.list(),
        dailyAffirmationService.today(),
        moodEntryService.list(),
        checkInService.list(),
        expenseService.list(),
        incomeProjectionService.get({ months: 1 }),
    ]);

    if (results[0].status === 'fulfilled') {
        todayPlan.value = results[0].value;
    }
    if (results[1].status === 'fulfilled') {
        tasks.value = results[1].value;
    }
    if (results[2].status === 'fulfilled') {
        deadlines.value = results[2].value.slice(0, 4);
    }
    if (results[3].status === 'fulfilled') {
        events.value = results[3].value.slice(0, 4);
    }
    if (results[4].status === 'fulfilled') {
        pomodoroSummary.value = results[4].value.meta;
        const active = results[4].value.data.find(
            (s) => s.status === 'running' || s.status === 'paused',
        );
        activeFocusLabel.value = active ? active.label : null;
    }
    if (results[5].status === 'fulfilled') {
        alarms.value = results[5].value;
    }
    if (results[6].status === 'fulfilled') {
        affirmation.value = results[6].value;
    }
    if (results[7].status === 'fulfilled') {
        latestMood.value = results[7].value.meta.latest_mood;
    }
    if (results[8].status === 'fulfilled') {
        checkIns.value = results[8].value.data;
    }
    if (results[9].status === 'fulfilled') {
        const totals = results[9].value.meta.totals_by_currency;
        if (totals.length > 0) {
            monthlyExpenseSummary.value = totals
                .map((item) => formatMoney(item.total, item.currency))
                .join(' · ');
        }
    }
    if (results[10].status === 'fulfilled') {
        const totals = results[10].value.data.totals_by_currency;
        if (totals.length > 0) {
            monthlyProjectionHint.value = `Projected net: ${totals
                .map((item) => formatMoney(item.monthly_net, item.currency))
                .join(' · ')}/mo`;
        }
    }

    loading.value = false;
});
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            :title="`${greeting}, ${auth.user?.name || 'Planner'}.`"
            :subtitle="`Today is ${formatCalendarDate(todayStr)}${auth.user?.timezone ? ` · ${auth.user.timezone}` : ''}`"
        >
            <template #actions>
                <RouterLink
                    v-if="!auth.isAdmin"
                    :to="{ name: 'tasks' }"
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold shadow-sm transition hover:opacity-90"
                    style="background-color: var(--wnb-primary); color: var(--wnb-primary-fg)"
                >
                    <NavIcon name="plus" size-class="h-4 w-4" />
                    <span>Add Task</span>
                </RouterLink>
                <RouterLink
                    v-if="!auth.isAdmin"
                    :to="{ name: 'calendar' }"
                    class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-semibold shadow-sm transition hover:opacity-85"
                    style="
                        background-color: var(--wnb-surface);
                        border-color: var(--wnb-border);
                        color: var(--wnb-text);
                    "
                >
                    <NavIcon name="calendar" size-class="h-4 w-4" />
                    <span>Calendar</span>
                </RouterLink>
            </template>
        </PageHeader>

        <AppState
            v-if="loading"
            variant="loading"
            title="Loading your daily overview"
            message="Gathering your plan, tasks, focus sessions, and reminders…"
        />

        <template v-else>
            <!-- Row 1: 4 Summary KPI Cards -->
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Daily Progress"
                    :value="`${taskProgressPercent}% Completed`"
                    :detail="`${completedTaskCount} of ${tasks.length} tasks done today`"
                    :progress="taskProgressPercent"
                >
                    <template #icon>
                        <NavIcon name="tasks" size-class="h-4 w-4" style="color: var(--wnb-text-muted)" />
                    </template>
                </StatCard>

                <StatCard
                    label="Focus Session"
                    :value="`${pomodoroSummary.completed_focus_minutes_today} min focused`"
                    :detail="`${pomodoroSummary.completed_focus_sessions_today} Pomodoro session${pomodoroSummary.completed_focus_sessions_today === 1 ? '' : 's'} today`"
                >
                    <template #icon>
                        <NavIcon name="focus" size-class="h-4 w-4" style="color: var(--wnb-text-muted)" />
                    </template>
                </StatCard>

                <StatCard
                    label="Well-being & Growth"
                    :value="latestMood ? `Mood: ${latestMood}` : 'No mood logged'"
                    :detail="
                        affirmation
                            ? `Daily affirmation: ${affirmation.theme}${affirmation.acknowledged ? ' (affirmed)' : ''}`
                            : 'Open Reflections or Personal Development'
                    "
                >
                    <template #icon>
                        <NavIcon name="development" size-class="h-4 w-4" style="color: var(--wnb-text-muted)" />
                    </template>
                </StatCard>

                <StatCard
                    label="Finance This Month"
                    :value="monthlyExpenseSummary"
                    :detail="monthlyProjectionHint"
                >
                    <template #icon>
                        <NavIcon name="finance" size-class="h-4 w-4" style="color: var(--wnb-text-muted)" />
                    </template>
                </StatCard>
            </section>

            <!-- Row 2: Today's Schedule & Tasks + Right Rail -->
            <section class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                <article class="wnb-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <NavIcon name="planner" size-class="h-4 w-4" style="color: var(--wnb-text)" />
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Today's Schedule & Tasks
                            </h2>
                        </div>
                        <RouterLink
                            :to="{ name: 'daily-plan' }"
                            class="text-xs font-semibold underline underline-offset-2"
                            style="color: var(--wnb-text-muted)"
                        >
                            Open planner
                        </RouterLink>
                    </div>

                    <div v-if="tasks.length === 0 && (!todayPlan || todayPlan.items.length === 0)" class="mt-4">
                        <AppState
                            variant="empty"
                            title="Nothing scheduled yet"
                            message="Add tasks or open My Planner to view your generated daily blocks."
                        />
                    </div>

                    <div v-else class="mt-4 space-y-5">
                        <div v-if="tasks.length > 0" class="space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--wnb-text-muted)">
                                Today's Priority Tasks
                            </p>
                            <ul class="divide-y" style="border-color: var(--wnb-border)">
                                <li
                                    v-for="task in tasks.slice(0, 5)"
                                    :key="task.id"
                                    class="flex items-center justify-between gap-3 py-2.5"
                                >
                                    <label class="flex min-w-0 cursor-pointer items-center gap-3">
                                        <input
                                            type="checkbox"
                                            :checked="task.completed"
                                            :disabled="busyTaskId === task.id"
                                            class="h-4 w-4 shrink-0 rounded border"
                                            style="accent-color: var(--wnb-primary)"
                                            @change="toggleTask(task)"
                                        >
                                        <span
                                            class="truncate text-sm font-medium"
                                            :class="task.completed && 'line-through opacity-55'"
                                            style="color: var(--wnb-text)"
                                        >
                                            {{ task.title }}
                                        </span>
                                    </label>
                                    <StatusBadge
                                        :tone="
                                            task.priority === 'high'
                                                ? 'error'
                                                : task.priority === 'medium'
                                                  ? 'warning'
                                                  : 'neutral'
                                        "
                                    >
                                        {{ task.priority }}
                                    </StatusBadge>
                                </li>
                            </ul>
                        </div>

                        <div v-if="todayPlan && todayPlan.items.length > 0" class="space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--wnb-text-muted)">
                                Planned Time Blocks
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="block in todayPlan.items.slice(0, 5)"
                                    :key="block.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5"
                                    style="border-color: var(--wnb-border); background-color: var(--wnb-bg)"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium" style="color: var(--wnb-text)">
                                            {{ block.title }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs" style="color: var(--wnb-text-muted)">
                                        <StatusBadge tone="neutral">{{ block.category }}</StatusBadge>
                                        <span class="font-mono">
                                            {{ formatClockTime(block.start_time) }} – {{ formatClockTime(block.end_time) }}
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </article>

                <div class="space-y-6">
                    <article class="wnb-card p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Upcoming Deadlines
                            </h2>
                            <RouterLink
                                :to="{ name: 'deadlines' }"
                                class="text-xs font-semibold underline underline-offset-2"
                                style="color: var(--wnb-text-muted)"
                            >
                                View all
                            </RouterLink>
                        </div>

                        <p v-if="deadlines.length === 0" class="mt-3 text-sm" style="color: var(--wnb-text-muted)">
                            No upcoming task deadlines.
                        </p>

                        <ul v-else class="mt-3 space-y-2.5">
                            <li
                                v-for="item in deadlines"
                                :key="item.id"
                                class="flex items-center justify-between gap-2 text-sm"
                            >
                                <span class="truncate font-medium" style="color: var(--wnb-text)">
                                    {{ item.title }}
                                </span>
                                <StatusBadge
                                    :tone="
                                        item.deadline_status === 'overdue'
                                            ? 'error'
                                            : item.deadline_status === 'due_today'
                                              ? 'warning'
                                              : 'neutral'
                                    "
                                >
                                    {{ item.deadline_status.replace('_', ' ') }}
                                </StatusBadge>
                            </li>
                        </ul>
                    </article>

                    <article class="wnb-card p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Calendar Preview
                            </h2>
                            <RouterLink
                                :to="{ name: 'calendar' }"
                                class="text-xs font-semibold underline underline-offset-2"
                                style="color: var(--wnb-text-muted)"
                            >
                                See all
                            </RouterLink>
                        </div>

                        <p v-if="events.length === 0" class="mt-3 text-sm" style="color: var(--wnb-text-muted)">
                            No upcoming scheduled events.
                        </p>

                        <ul v-else class="mt-3 space-y-2">
                            <li
                                v-for="ev in events"
                                :key="ev.id"
                                class="rounded-xl border px-3 py-2 text-sm"
                                style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                            >
                                <p class="font-medium" style="color: var(--wnb-text)">{{ ev.title }}</p>
                                <p class="text-xs" style="color: var(--wnb-text-muted)">
                                    {{ ev.scheduled_date }} · {{ formatClockTime(ev.start_time) }}
                                </p>
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <!-- Row 3: Focus Preview, Quick Actions, Reminders & Connection -->
            <section class="grid gap-6 md:grid-cols-3">
                <article class="wnb-card flex flex-col justify-between p-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--wnb-text-muted)">
                            Focus Session Preview
                        </p>
                        <h2 class="mt-2 text-lg font-bold" style="color: var(--wnb-text)">
                            {{ activeFocusLabel ?? 'Ready for deep work' }}
                        </h2>
                        <p class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
                            {{ activeFocusLabel ? 'Active Pomodoro session in progress' : '25m standard focus timer' }}
                        </p>
                    </div>
                    <RouterLink
                        :to="{ name: 'time-tools-pomodoro' }"
                        class="mt-4 inline-flex items-center justify-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition hover:opacity-85"
                        style="
                            background-color: var(--wnb-bg);
                            border-color: var(--wnb-border);
                            color: var(--wnb-text);
                        "
                    >
                        Open Focus Timer
                    </RouterLink>
                </article>

                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">Quick Actions</h2>
                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <RouterLink
                            :to="{ name: 'tasks' }"
                            class="rounded-xl border px-3 py-2.5 text-center text-xs font-semibold transition hover:opacity-80"
                            style="
                                background-color: var(--wnb-bg);
                                border-color: var(--wnb-border);
                                color: var(--wnb-text);
                            "
                        >
                            + Add Task
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'time-tools-pomodoro' }"
                            class="rounded-xl border px-3 py-2.5 text-center text-xs font-semibold transition hover:opacity-80"
                            style="
                                background-color: var(--wnb-bg);
                                border-color: var(--wnb-border);
                                color: var(--wnb-text);
                            "
                        >
                            Start Focus
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'finance-expenses' }"
                            class="rounded-xl border px-3 py-2.5 text-center text-xs font-semibold transition hover:opacity-80"
                            style="
                                background-color: var(--wnb-bg);
                                border-color: var(--wnb-border);
                                color: var(--wnb-text);
                            "
                        >
                            Log Expense
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'wellbeing-mood' }"
                            class="rounded-xl border px-3 py-2.5 text-center text-xs font-semibold transition hover:opacity-80"
                            style="
                                background-color: var(--wnb-bg);
                                border-color: var(--wnb-border);
                                color: var(--wnb-text);
                            "
                        >
                            New Reflection
                        </RouterLink>
                    </div>
                </article>

                <article class="wnb-card p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Reminders & Status
                        </h2>
                        <StatusBadge :tone="apiStatus === 'online' ? 'success' : 'error'">
                            {{ apiStatus === 'online' ? 'Connected' : 'Offline' }}
                        </StatusBadge>
                    </div>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li class="flex items-center justify-between" style="color: var(--wnb-text)">
                            <span>Check-ins due today</span>
                            <span class="font-semibold">{{ dueCheckInsCount }}</span>
                        </li>
                        <li class="flex items-center justify-between" style="color: var(--wnb-text)">
                            <span>Active alarms</span>
                            <span class="font-semibold">{{ enabledAlarmsCount }}</span>
                        </li>
                        <li class="text-xs" style="color: var(--wnb-text-muted)">
                            {{ apiDetail }}
                        </li>
                    </ul>
                </article>
            </section>
        </template>
    </div>
</template>
