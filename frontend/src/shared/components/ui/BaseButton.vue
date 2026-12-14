<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: 'primary' | 'secondary' | 'danger';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        type: 'button',
        variant: 'primary',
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
        class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
        :class="[
            variant === 'primary' && 'bg-indigo-600 text-white hover:bg-indigo-500 focus-visible:ring-indigo-500',
            variant === 'secondary' &&
                'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-400',
            variant === 'danger' && 'bg-rose-600 text-white hover:bg-rose-500 focus-visible:ring-rose-500',
            block && 'w-full',
        ]"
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
