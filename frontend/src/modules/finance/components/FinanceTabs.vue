<script setup lang="ts">
const tabs = [
    { label: 'D01 Income Sources', to: { name: 'finance-income' } },
    { label: 'D02 Custom Details', to: { name: 'finance-details' } },
    { label: 'D03 Income Projections', to: { name: 'finance-projections' } },
    { label: 'D04 Expense Tracker', to: { name: 'finance-expenses' } },
];
</script>

<template>
    <nav class="wnb-card flex flex-wrap gap-2 p-2" aria-label="Finance sections">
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
