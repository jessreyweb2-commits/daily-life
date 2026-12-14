<script setup lang="ts">
const tabs = [
    { label: 'B01 Alarm Clock', to: { name: 'time-tools-alarms' } },
    { label: 'B02 Pomodoro Timer', to: { name: 'time-tools-pomodoro' } },
    { label: 'B03 Scheduler', to: { name: 'time-tools-scheduler' } },
];
</script>

<template>
    <nav
        class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm"
        aria-label="Time tools sections"
    >
        <RouterLink
            v-for="tab in tabs"
            :key="tab.label"
            :to="tab.to"
            class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
            active-class="bg-indigo-600 text-white hover:bg-indigo-600 hover:text-white"
        >
            {{ tab.label }}
        </RouterLink>
    </nav>
</template>
