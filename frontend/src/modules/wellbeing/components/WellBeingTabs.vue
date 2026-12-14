<script setup lang="ts">
const tabs = [
    { label: 'E01 Mood Tracker', to: { name: 'wellbeing-mood' } },
    { label: 'E02 Mood Notes', to: { name: 'wellbeing-notes' } },
    { label: 'E03 Adaptive Questions', to: { name: 'wellbeing-questions' } },
    { label: 'E04 Check-ins', to: { name: 'wellbeing-checkins' } },
];
</script>

<template>
    <nav class="wnb-card flex flex-wrap gap-2 p-2" aria-label="Reflections and well-being sections">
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
