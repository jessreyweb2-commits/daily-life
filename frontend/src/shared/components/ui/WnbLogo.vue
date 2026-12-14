<script setup lang="ts">
withDefaults(
    defineProps<{
        size?: 'sm' | 'md';
        subtitle?: string;
    }>(),
    {
        size: 'md',
        subtitle: undefined,
    },
);
</script>

<template>
    <div class="inline-flex items-center gap-2.5">
        <span
            class="flex shrink-0 items-center justify-center rounded-lg font-bold tracking-tight"
            :class="size === 'sm' ? 'h-8 w-8 text-xs' : 'h-9 w-9 text-sm'"
            style="background-color: var(--wnb-primary); color: var(--wnb-primary-fg)"
            aria-hidden="true"
        >
            <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
            >
                <rect x="4" y="4" width="16" height="16" rx="2" />
                <path d="M5 19L19 5" />
            </svg>
        </span>

        <div class="leading-tight">
            <span class="block text-base font-bold tracking-tight" style="color: var(--wnb-text)">
                WhtNBlck
            </span>
            <span
                v-if="subtitle"
                class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider"
                style="background-color: var(--wnb-elevated); color: var(--wnb-text-muted)"
            >
                {{ subtitle }}
            </span>
        </div>
    </div>
</template>
