<script setup lang="ts">
withDefaults(
    defineProps<{
        tone?: 'neutral' | 'primary' | 'success' | 'warning' | 'error';
    }>(),
    {
        tone: 'neutral',
    },
);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
        :class="{
            'wnb-badge-neutral': tone === 'neutral',
            'wnb-badge-primary': tone === 'primary',
            'wnb-badge-success': tone === 'success',
            'wnb-badge-warning': tone === 'warning',
            'wnb-badge-error': tone === 'error',
        }"
    >
        <slot />
    </span>
</template>
