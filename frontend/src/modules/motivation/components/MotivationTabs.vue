<script setup lang="ts">
const tabs = [
    { label: 'C01 Daily Affirmations', to: { name: 'motivation-affirmations' } },
    { label: 'C02 Dynamic Affirmations', to: { name: 'motivation-dynamic' } },
    { label: 'C03 Daily Quotes', to: { name: 'motivation-quotes' } },
    { label: 'A07 Time Tracker', to: { name: 'time-tracker' } },
];
</script>

<template>
    <nav class="wnb-card flex flex-wrap gap-2 p-2" aria-label="Personal development sections">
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
