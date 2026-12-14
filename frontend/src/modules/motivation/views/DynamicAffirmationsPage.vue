<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import MotivationTabs from '@/modules/motivation/components/MotivationTabs.vue';
import { dynamicAffirmationService } from '@/modules/motivation/services/motivationService';
import type {
    DynamicAffirmation,
    DynamicContext,
    TimeOfDay,
} from '@/modules/motivation/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const contexts: { value: DynamicContext; label: string }[] = [
    { value: 'focus', label: 'Focus' },
    { value: 'calm', label: 'Calm' },
    { value: 'energy', label: 'Energy' },
    { value: 'confidence', label: 'Confidence' },
    { value: 'reset', label: 'Reset' },
];

const items = ref<DynamicAffirmation[]>([]);
const timeOfDay = ref<TimeOfDay>('morning');
const filterContext = ref<'all' | DynamicContext>('all');
const favoritesOnly = ref(false);
const loading = ref(true);
const generating = ref(false);
const creating = ref(false);
const busyId = ref<number | null>(null);
const showCustomForm = ref(false);

const generateForm = reactive({
    context: 'focus' as DynamicContext,
    custom_cue: '',
});

const customForm = reactive({
    context: 'focus' as DynamicContext,
    text: '',
    custom_cue: '',
});

async function loadItems(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        const response = await dynamicAffirmationService.list({
            context: filterContext.value === 'all' ? undefined : filterContext.value,
            favorites: favoritesOnly.value,
        });
        items.value = response.data;
        timeOfDay.value = response.meta.time_of_day;
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function generateAffirmation(): Promise<void> {
    generating.value = true;
    clearMutationError();

    try {
        await dynamicAffirmationService.generate({
            context: generateForm.context,
            custom_cue: generateForm.custom_cue.trim() || null,
        });
        generateForm.custom_cue = '';
        await loadItems();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        generating.value = false;
    }
}

async function createCustom(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await dynamicAffirmationService.create({
            context: customForm.context,
            text: customForm.text.trim(),
            custom_cue: customForm.custom_cue.trim() || null,
        });
        customForm.text = '';
        customForm.custom_cue = '';
        showCustomForm.value = false;
        await loadItems();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

async function toggleFavorite(item: DynamicAffirmation): Promise<void> {
    busyId.value = item.id;
    clearMutationError();

    try {
        await dynamicAffirmationService.update(item.id, { is_favorite: !item.is_favorite });
        await loadItems();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteItem(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await dynamicAffirmationService.remove(id);
        items.value = items.value.filter((item) => item.id !== id);
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadItems();
});
</script>

<template>
    <div class="space-y-6">
        <MotivationTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">C02 Dynamic Affirmations</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                        Context-adaptive affirmations
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-slate-500">
                        Generate affirmations tailored to your current time of day and mindset, or
                        write your own custom statements.
                    </p>
                </div>

                <span
                    v-if="!auth.isAdmin"
                    class="inline-flex self-start rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold capitalize text-indigo-700"
                >
                    Local period: {{ timeOfDay }}
                </span>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Dynamic affirmations are for user accounts"
            message="Administrator accounts review reports and do not generate personal affirmations."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">
                        Generate adaptive affirmation
                    </h2>
                    <BaseButton variant="secondary" @click="showCustomForm = !showCustomForm">
                        {{ showCustomForm ? 'Hide custom form' : 'Write custom' }}
                    </BaseButton>
                </div>

                <form class="mt-4 space-y-4" @submit.prevent="generateAffirmation">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="ctx in contexts"
                            :key="ctx.value"
                            type="button"
                            class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                            :class="
                                generateForm.context === ctx.value
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="generateForm.context = ctx.value"
                        >
                            {{ ctx.label }}
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                        <BaseInput
                            v-model="generateForm.custom_cue"
                            label="Optional personal anchor"
                            placeholder="e.g. Ship the milestone calmly"
                            :error="fieldError('custom_cue')"
                        />
                        <BaseButton type="submit" :loading="generating">
                            Generate for {{ generateForm.context }}
                        </BaseButton>
                    </div>
                </form>

                <form
                    v-if="showCustomForm"
                    class="mt-6 space-y-4 border-t border-slate-200 pt-5"
                    @submit.prevent="createCustom"
                >
                    <h3 class="text-sm font-semibold text-slate-900">Write custom affirmation</h3>

                    <div class="grid gap-4 sm:grid-cols-[12rem_1fr]">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">Context</label>
                            <select
                                v-model="customForm.context"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            >
                                <option
                                    v-for="ctx in contexts"
                                    :key="ctx.value"
                                    :value="ctx.value"
                                >
                                    {{ ctx.label }}
                                </option>
                            </select>
                        </div>

                        <BaseInput
                            v-model="customForm.text"
                            label="Affirmation statement"
                            placeholder="Write an affirmation in your own words"
                            :error="fieldError('text')"
                            required
                        />
                    </div>

                    <div class="flex justify-end">
                        <BaseButton type="submit" :loading="creating">Save custom affirmation</BaseButton>
                    </div>
                </form>
            </section>

            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update dynamic affirmation"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading dynamic affirmations"
                message="Fetching your adaptive and custom affirmations…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load dynamic affirmations"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadItems">Try again</BaseButton>
            </AppState>

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition"
                            :class="
                                filterContext === 'all'
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="filterContext = 'all'; loadItems()"
                        >
                            All contexts
                        </button>
                        <button
                            v-for="ctx in contexts"
                            :key="ctx.value"
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition"
                            :class="
                                filterContext === ctx.value
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="filterContext = ctx.value; loadItems()"
                        >
                            {{ ctx.label }}
                        </button>
                    </div>

                    <button
                        type="button"
                        class="rounded-full px-3 py-1 text-xs font-semibold transition"
                        :class="
                            favoritesOnly
                                ? 'bg-amber-100 text-amber-800'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                        "
                        @click="favoritesOnly = !favoritesOnly; loadItems()"
                    >
                        {{ favoritesOnly ? 'Favorites only' : 'Show favorites' }}
                    </button>
                </div>

                <AppState
                    v-if="items.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No dynamic affirmations yet"
                    message="Generate an affirmation for your current mindset above."
                />

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="item in items"
                        :key="item.id"
                        class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-indigo-700">
                                    {{ item.context }}
                                </span>
                                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold capitalize text-slate-700">
                                    {{ item.time_of_day }}
                                </span>
                                <span
                                    v-if="item.is_custom"
                                    class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                >
                                    Custom
                                </span>
                            </div>

                            <p class="text-sm font-medium text-slate-900">{{ item.text }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                :disabled="busyId === item.id"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                @click="toggleFavorite(item)"
                            >
                                {{ item.is_favorite ? 'Favorited' : 'Favorite' }}
                            </button>
                            <button
                                type="button"
                                :disabled="busyId === item.id"
                                class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                @click="deleteItem(item.id)"
                            >
                                Delete
                            </button>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
