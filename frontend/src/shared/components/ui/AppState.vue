<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant: 'loading' | 'empty' | 'success' | 'error';
        title?: string;
        message?: string;
    }>(),
    {
        title: undefined,
        message: undefined,
    },
);

const heading = computed(
    () => props.title ?? props.variant.charAt(0).toUpperCase() + props.variant.slice(1),
);

const styleMap = computed(() => {
    if (props.variant === 'success') {
        return {
            backgroundColor: 'var(--wnb-success-bg)',
            color: 'var(--wnb-success-fg)',
            borderColor: 'var(--wnb-success-border)',
            borderStyle: 'solid',
        };
    }

    if (props.variant === 'error') {
        return {
            backgroundColor: 'var(--wnb-error-bg)',
            color: 'var(--wnb-error-fg)',
            borderColor: 'var(--wnb-error-border)',
            borderStyle: 'solid',
        };
    }

    if (props.variant === 'empty') {
        return {
            backgroundColor: 'var(--wnb-surface)',
            color: 'var(--wnb-text-muted)',
            borderColor: 'var(--wnb-border)',
            borderStyle: 'dashed',
        };
    }

    return {
        backgroundColor: 'var(--wnb-surface)',
        color: 'var(--wnb-text-muted)',
        borderColor: 'var(--wnb-border)',
        borderStyle: 'solid',
    };
});
</script>

<template>
    <div class="rounded-xl border p-5 text-sm" :style="styleMap" role="status">
        <div class="flex items-start gap-3">
            <svg
                v-if="variant === 'loading'"
                class="mt-0.5 h-5 w-5 shrink-0 animate-spin"
                style="color: var(--wnb-primary)"
                viewBox="0 0 24 24"
                fill="none"
                aria-hidden="true"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>

            <div class="min-w-0 space-y-1">
                <p
                    class="font-semibold"
                    :style="
                        variant === 'loading' || variant === 'empty'
                            ? { color: 'var(--wnb-text)' }
                            : undefined
                    "
                >
                    {{ heading }}
                </p>
                <p v-if="message" class="text-sm opacity-90">{{ message }}</p>
                <slot />
            </div>
        </div>
    </div>
</template>
