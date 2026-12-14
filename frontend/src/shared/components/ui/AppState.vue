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

const title = computed(() => props.title ?? props.variant.charAt(0).toUpperCase() + props.variant.slice(1));

const tone = computed(
    () =>
        ({
            loading: 'border-slate-200 bg-white text-slate-600',
            empty: 'border-dashed border-slate-300 bg-white text-slate-500',
            success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            error: 'border-rose-200 bg-rose-50 text-rose-800',
        })[props.variant],
);
</script>

<template>
    <div class="rounded-xl border p-5 text-sm" :class="tone" role="status">
        <div class="flex items-start gap-3">
            <svg
                v-if="variant === 'loading'"
                class="mt-0.5 h-5 w-5 animate-spin text-indigo-500"
                viewBox="0 0 24 24"
                fill="none"
                aria-hidden="true"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>

            <div class="space-y-1">
                <p class="font-semibold">{{ title }}</p>
                <p v-if="message" class="text-sm opacity-80">{{ message }}</p>
                <slot />
            </div>
        </div>
    </div>
</template>
