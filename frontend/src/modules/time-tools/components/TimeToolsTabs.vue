<script setup lang="ts">
const tabs = [
    { label: 'B02 Focus Timer', to: { name: 'time-tools-pomodoro' } },
    { label: 'B01 Alarm Clock', to: { name: 'time-tools-alarms' } },
    { label: 'B03 Scheduler', to: { name: 'time-tools-scheduler' } },
];
</script>

<template>
    <nav class="wnb-card flex flex-wrap gap-2 p-2" aria-label="Time tools sections">
        <RouterLink
            v-for="tab in tabs"
            :key="tab.label"
            :to="tab.to"
            class="rounded-xl px-3.5 py-2 text-sm font-semibold transition"
            style="color: var(--wnb-text-muted)"
            active-class="wnb-tab-active"
        >
            {{ tab.label }}
        </RouterLink>
    </nav>
</template>

<style scoped>
.wnb-tab-active {
    background-color: var(--wnb-primary);
    color: var(--wnb-primary-fg) !important;
}
</style>
