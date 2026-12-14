<script setup lang="ts">
import { useId } from 'vue';

const props = withDefaults(
    defineProps<{
        id?: string;
        label: string;
        type?: string;
        error?: string;
        autocomplete?: string;
        placeholder?: string;
        list?: string;
        required?: boolean;
    }>(),
    {
        type: 'text',
        error: undefined,
        autocomplete: undefined,
        placeholder: undefined,
        list: undefined,
        required: false,
    },
);

const model = defineModel<string>({ default: '' });

const fallbackId = useId();
const inputId = props.id ?? fallbackId;
</script>

<template>
    <div class="space-y-1.5">
        <label :for="inputId" class="block text-sm font-medium" style="color: var(--wnb-text)">
            {{ label }}
        </label>

        <input
            :id="inputId"
            v-model="model"
            :type="type"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            :list="list"
            :required="required"
            :aria-invalid="error ? 'true' : undefined"
            class="wnb-input block w-full px-3 py-2 text-sm shadow-sm transition"
            :style="error ? { borderColor: 'var(--wnb-error-fg)' } : undefined"
        >

        <p v-if="error" class="text-sm" style="color: var(--wnb-error-fg)">{{ error }}</p>
    </div>
</template>
