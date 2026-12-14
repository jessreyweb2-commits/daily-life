<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue';

const props = defineProps<{
    open: boolean;
    title: string;
    description?: string;
}>();

const emit = defineEmits<{ close: [] }>();

function onKeyDown(event: KeyboardEvent): void {
    if (props.open && event.key === 'Escape') {
        emit('close');
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeyDown);
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
        >
            <div class="absolute inset-0 bg-black/50 backdrop-blur-[1px]" @click="emit('close')" />
            <div class="wnb-card relative z-10 w-full max-w-md p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold" style="color: var(--wnb-text)">
                            {{ title }}
                        </h2>
                        <p
                            v-if="description"
                            class="mt-1 text-sm"
                            style="color: var(--wnb-text-muted)"
                        >
                            {{ description }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 transition hover:opacity-75"
                        style="color: var(--wnb-text-muted)"
                        aria-label="Close modal"
                        @click="emit('close')"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4">
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>
