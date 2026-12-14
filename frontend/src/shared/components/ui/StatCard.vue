<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        detail?: string;
        progress?: number | null;
        tone?: 'default' | 'success' | 'warning' | 'error';
    }>(),
    {
        detail: undefined,
        progress: null,
        tone: 'default',
    },
);
</script>

<template>
    <article class="wnb-card p-5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-medium" style="color: var(--wnb-text-muted)">
                {{ label }}
            </p>
            <slot name="icon" />
        </div>

        <p class="mt-2 text-2xl font-bold tracking-tight" style="color: var(--wnb-text)">
            {{ value }}
        </p>

        <div
            v-if="progress !== null"
            class="mt-3 h-1.5 w-full overflow-hidden rounded-full"
            style="background-color: var(--wnb-elevated)"
        >
            <div
                class="h-full rounded-full transition-all"
                :style="{
                    width: `${Math.min(100, Math.max(0, progress))}%`,
                    backgroundColor: 'var(--wnb-primary)',
                }"
            />
        </div>

        <p
            v-if="detail"
            class="mt-1.5 text-xs"
            :style="{
                color:
                    tone === 'success'
                        ? 'var(--wnb-success-fg)'
                        : tone === 'warning'
                          ? 'var(--wnb-warning-fg)'
                          : tone === 'error'
                            ? 'var(--wnb-error-fg)'
                            : 'var(--wnb-text-muted)',
            }"
        >
            {{ detail }}
        </p>
    </article>
</template>
