<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
        size?: 'sm' | 'md';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        type: 'button',
        variant: 'primary',
        size: 'md',
        loading: false,
        disabled: false,
        block: false,
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-55"
        :class="[
            size === 'sm' ? 'px-3 py-1.5 text-xs' : 'px-4 py-2 text-sm',
            block && 'w-full',
            variant === 'primary' && 'shadow-sm hover:opacity-90',
            variant === 'secondary' && 'border shadow-sm hover:opacity-85',
            variant === 'danger' && 'border shadow-sm hover:opacity-90',
            variant === 'ghost' && 'hover:opacity-75',
        ]"
        :style="
            variant === 'primary'
                ? {
                      backgroundColor: 'var(--wnb-primary)',
                      color: 'var(--wnb-primary-fg)',
                  }
                : variant === 'secondary'
                  ? {
                        backgroundColor: 'var(--wnb-surface)',
                        color: 'var(--wnb-text)',
                        borderColor: 'var(--wnb-border)',
                    }
                  : variant === 'danger'
                    ? {
                          backgroundColor: 'var(--wnb-error-bg)',
                          color: 'var(--wnb-error-fg)',
                          borderColor: 'var(--wnb-error-border)',
                      }
                    : {
                          backgroundColor: 'transparent',
                          color: 'var(--wnb-text-muted)',
                      }
        "
    >
        <svg
            v-if="loading"
            class="h-4 w-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
        </svg>

        <slot />
    </button>
</template>
