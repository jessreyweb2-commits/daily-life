<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { fetchHealth } from '@/modules/dashboard/services/healthService';
import AppState from '@/shared/components/ui/AppState.vue';
import { useAuthStore } from '@/modules/auth/stores/auth';

interface FeatureGroup {
    id: string;
    name: string;
    items: { id: string; label: string; implemented?: boolean }[];
}

const auth = useAuthStore();
const apiStatus = ref<'loading' | 'online' | 'offline'>('loading');
const apiDetail = ref('');

const featureGroups: FeatureGroup[] = [
    {
        id: 'A',
        name: 'Daily Planning',
        items: [
            { id: 'A01', label: 'Onboarding', implemented: true },
            { id: 'A02', label: 'Automatic Daily Planner', implemented: true },
            { id: 'A03', label: 'Personalized Schedule', implemented: true },
            { id: 'A04', label: 'Priority Task Manager', implemented: true },
            { id: 'A05', label: 'Task Notes', implemented: true },
            { id: 'A06', label: 'Deadline Tracker', implemented: true },
            { id: 'A07', label: 'Daily Time Tracker', implemented: true },
        ],
    },
    {
        id: 'B',
        name: 'Time Tools',
        items: [
            { id: 'B01', label: 'Alarm Clock', implemented: true },
            { id: 'B02', label: 'Pomodoro Timer', implemented: true },
            { id: 'B03', label: 'Scheduler', implemented: true },
        ],
    },
    {
        id: 'C',
        name: 'Motivation',
        items: [
            { id: 'C01', label: 'Daily Affirmations', implemented: true },
            { id: 'C02', label: 'Dynamic Affirmations', implemented: true },
            { id: 'C03', label: 'Daily Quotes', implemented: true },
        ],
    },
    {
        id: 'D',
        name: 'Finance',
        items: [
            { id: 'D01', label: 'Income Source Management' },
            { id: 'D02', label: 'Custom Income Details' },
            { id: 'D03', label: 'Automatic Income Projection' },
            { id: 'D04', label: 'Manual Expense Tracker' },
        ],
    },
    {
        id: 'E',
        name: 'Personal Well-being',
        items: [
            { id: 'E01', label: 'Daily Mood Tracker' },
            { id: 'E02', label: 'Mood Notes' },
            { id: 'E03', label: 'Adaptive Mood Questions' },
            { id: 'E04', label: 'Scheduled Check-ins' },
        ],
    },
];

const totalFeatureCount = featureGroups.reduce(
    (total, group) => total + group.items.length,
    0,
);
const availableFeatureCount = featureGroups.reduce(
    (total, group) => total + group.items.filter((item) => item.implemented).length,
    0,
);

onMounted(async () => {
    try {
        const health = await fetchHealth();
        apiStatus.value = 'online';
        apiDetail.value = `${health.app} · ${health.api} · ${new Date(health.time).toLocaleString()}`;
    } catch {
        apiStatus.value = 'offline';
        apiDetail.value = 'The frontend could not reach /api/v1/health.';
    }
});
</script>

<template>
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">Workspace ready</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                        Welcome, {{ auth.user?.name }}
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-slate-500">
                        Daily Planning (A01–A07), Time Tools (B01–B03), and Motivation (C01–C03) are available now. Finance and Well-being remain planned for later milestones.
                    </p>
                </div>

                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <span
                        class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 text-xs font-semibold"
                        :class="auth.isAdmin ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700'"
                    >
                        {{ auth.isAdmin ? 'Administrator · read-only reports' : 'User · personal workspace' }}
                    </span>

                    <div v-if="!auth.isAdmin" class="flex flex-wrap gap-2 sm:justify-end">
                        <RouterLink
                            :to="{ name: 'daily-plan' }"
                            class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                        >
                            Today's plan
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'tasks' }"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Tasks & notes
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'deadlines' }"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Deadlines
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'time-tracker' }"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Time tracker
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'time-tools' }"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Time tools
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'motivation' }"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Motivation
                        </RouterLink>
                    </div>
                </div>
            </div>
        </section>

        <AppState
            v-if="apiStatus === 'loading'"
            variant="loading"
            title="Checking API"
            message="Contacting the Laravel backend…"
        />
        <AppState
            v-else-if="apiStatus === 'online'"
            variant="success"
            title="API connected"
            :message="apiDetail"
        />
        <AppState
            v-else
            variant="error"
            title="API unavailable"
            :message="apiDetail"
        />

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Approved feature scope</h2>
                    <p class="text-sm text-slate-500">Daily Planning (A01–A07), Time Tools (B01–B03), and Motivation (C01–C03) are available now; D–E remain planned.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    {{ availableFeatureCount }} of {{ totalFeatureCount }} available
                </span>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="group in featureGroups"
                    :key="group.id"
                    class="rounded-xl border border-slate-200 p-4"
                >
                    <h3 class="text-sm font-semibold text-slate-900">{{ group.id }} — {{ group.name }}</h3>
                    <ul class="mt-3 space-y-1.5 text-sm text-slate-600">
                        <li v-for="item in group.items" :key="item.id" class="flex gap-2">
                            <span class="w-8 shrink-0 font-mono text-xs text-slate-400">{{ item.id }}</span>
                            <span class="flex-1">{{ item.label }}</span>
                            <span
                                v-if="item.implemented"
                                class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700"
                            >
                                Available
                            </span>
                        </li>
                    </ul>
                </article>
            </div>
        </section>
    </div>
</template>
