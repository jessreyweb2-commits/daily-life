<script setup lang="ts">
defineProps<{
    title: string;
    subtitle?: string;
    eyebrow?: string;
}>();
</script>

<template>
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p
                v-if="eyebrow"
                class="text-xs font-semibold uppercase tracking-wider"
                style="color: var(--wnb-text-muted)"
            >
                {{ eyebrow }}
            </p>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl" style="color: var(--wnb-text)">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
                {{ subtitle }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 sm:justify-end">
            <slot name="actions" />
        </div>
    </header>
</template>
