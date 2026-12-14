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
        <label :for="inputId" class="block text-sm font-medium text-slate-700">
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
            class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:ring-2 focus:ring-indigo-500/30"
            :class="error ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-indigo-500'"
        >

        <p v-if="error" class="text-sm text-rose-600">{{ error }}</p>
    </div>
</template>
