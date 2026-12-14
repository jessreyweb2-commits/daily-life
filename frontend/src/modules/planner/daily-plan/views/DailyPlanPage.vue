<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { dailyPlanService } from '@/modules/planner/daily-plan/services/dailyPlanService';
import type {
    DailyPlan,
    DailyPlanCategory,
    DailyPlanItem,
    DailyPlanItemPayload,
} from '@/modules/planner/daily-plan/types';
import {
    formatCalendarDate,
    formatClockTime,
    formatDateTimeInTimezone,
} from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const plan = ref<DailyPlan | null>(null);
const loading = ref(true);
const showAddForm = ref(false);
const saving = ref(false);
const deletingId = ref<number | null>(null);
const editingId = ref<number | null>(null);

const categoryOptions: { value: DailyPlanCategory; label: string }[] = [
    { value: 'routine', label: 'Routine' },
    { value: 'focus', label: 'Focus' },
    { value: 'break', label: 'Break' },
    { value: 'meal', label: 'Meal' },
    { value: 'review', label: 'Review' },
];

const categoryStyles: Record<
    DailyPlanCategory,
    { label: string; badge: string; dot: string; border: string }
> = {
    routine: {
        label: 'Routine',
        badge: 'bg-sky-100 text-sky-700',
        dot: 'bg-sky-500',
        border: 'border-l-sky-400',
    },
    focus: {
        label: 'Focus',
        badge: 'bg-indigo-100 text-indigo-700',
        dot: 'bg-indigo-500',
        border: 'border-l-indigo-500',
    },
    break: {
        label: 'Break',
        badge: 'bg-emerald-100 text-emerald-700',
        dot: 'bg-emerald-500',
        border: 'border-l-emerald-400',
    },
    meal: {
        label: 'Meal',
        badge: 'bg-amber-100 text-amber-800',
        dot: 'bg-amber-500',
        border: 'border-l-amber-400',
    },
    review: {
        label: 'Review',
        badge: 'bg-violet-100 text-violet-700',
        dot: 'bg-violet-500',
        border: 'border-l-violet-400',
    },
};

const addForm = reactive({
    title: '',
    description: '',
    category: 'focus' as DailyPlanCategory,
    start_time: '17:00',
    end_time: '18:00',
});

const editForm = reactive({
    title: '',
    description: '',
    category: 'focus' as DailyPlanCategory,
    start_time: '09:00',
    end_time: '10:00',
});

const planDate = computed(() => (plan.value ? formatCalendarDate(plan.value.date) : ''));
const generatedAt = computed(() =>
    plan.value ? formatDateTimeInTimezone(plan.value.generated_at, plan.value.timezone) : '',
);
const personalizedAt = computed(() =>
    plan.value ? formatDateTimeInTimezone(plan.value.personalized_at, plan.value.timezone) : '',
);

function buildPayload(form: typeof addForm): DailyPlanItemPayload {
    const trimmedDescription = form.description.trim();

    return {
        title: form.title.trim(),
        description: trimmedDescription ? trimmedDescription : null,
        category: form.category,
        start_time: form.start_time,
        end_time: form.end_time,
    };
}

function resetAddForm(): void {
    addForm.title = '';
    addForm.description = '';
    addForm.category = 'focus';
    addForm.start_time = '17:00';
    addForm.end_time = '18:00';
}

function openAddForm(): void {
    clearMutationError();
    editingId.value = null;
    showAddForm.value = !showAddForm.value;
}

function startEdit(item: DailyPlanItem): void {
    clearMutationError();
    showAddForm.value = false;
    editingId.value = item.id;
    editForm.title = item.title;
    editForm.description = item.description ?? '';
    editForm.category = item.category;
    editForm.start_time = item.start_time;
    editForm.end_time = item.end_time;
}

function cancelEdit(): void {
    clearMutationError();
    editingId.value = null;
}

async function loadPlan(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        plan.value = await dailyPlanService.today();
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function submitAdd(): Promise<void> {
    saving.value = true;
    clearMutationError();

    try {
        plan.value = await dailyPlanService.addItem(buildPayload(addForm));
        resetAddForm();
        showAddForm.value = false;
    } catch (cause) {
        setMutationError(cause);
    } finally {
        saving.value = false;
    }
}

async function submitEdit(itemId: number): Promise<void> {
    saving.value = true;
    clearMutationError();

    try {
        plan.value = await dailyPlanService.updateItem(itemId, buildPayload(editForm));
        editingId.value = null;
    } catch (cause) {
        setMutationError(cause);
    } finally {
        saving.value = false;
    }
}

async function removeItem(itemId: number): Promise<void> {
    deletingId.value = itemId;
    clearMutationError();

    try {
        plan.value = await dailyPlanService.deleteItem(itemId);

        if (editingId.value === itemId) {
            editingId.value = null;
        }
    } catch (cause) {
        setMutationError(cause);
    } finally {
        deletingId.value = null;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadPlan();
});
</script>

<template>
    <div class="space-y-6">
        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">
                        A02 Automatic Daily Planner · A03 Personalized Schedule
                    </p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Your plan for today</h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Each local day starts with a balanced template. Add, adjust, or remove time
                        blocks to personalize your schedule.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <span
                        v-if="plan"
                        class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
                    >
                        {{ plan.timezone }}
                    </span>

                    <BaseButton v-if="plan && !auth.isAdmin" @click="openAddForm">
                        {{ showAddForm ? 'Close form' : 'Add time block' }}
                    </BaseButton>
                </div>
            </div>

            <p v-if="plan" class="mt-4 text-sm font-semibold text-slate-700">{{ planDate }}</p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal planning is for user accounts"
            message="Administrator accounts review reports and do not generate personal planner records."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Preparing your plan"
            message="Building today's schedule from your automatic template…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="We could not load your plan"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadPlan">Try again</BaseButton>
        </AppState>

        <template v-else-if="plan">
            <AppState
                v-if="mutationError"
                variant="error"
                title="Schedule update failed"
                :message="mutationError.message"
            />

            <section
                v-if="showAddForm"
                class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm sm:p-6"
            >
                <h2 class="text-base font-semibold text-slate-900">Add a schedule block</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Blocks are automatically ordered by start time.
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="submitAdd">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <BaseInput
                            v-model="addForm.title"
                            label="Block title"
                            placeholder="e.g. Client call or Evening walk"
                            :error="fieldError('title')"
                            required
                        />

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">Category</label>
                            <select
                                v-model="addForm.category"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            >
                                <option
                                    v-for="option in categoryOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <p v-if="fieldError('category')" class="text-sm text-rose-600">
                                {{ fieldError('category') }}
                            </p>
                        </div>

                        <BaseInput
                            v-model="addForm.start_time"
                            label="Start time"
                            type="time"
                            :error="fieldError('start_time')"
                            required
                        />

                        <BaseInput
                            v-model="addForm.end_time"
                            label="End time"
                            type="time"
                            :error="fieldError('end_time')"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Description (optional)
                        </label>
                        <textarea
                            v-model="addForm.description"
                            rows="2"
                            placeholder="What do you want to focus on during this block?"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        />
                        <p v-if="fieldError('description')" class="text-sm text-rose-600">
                            {{ fieldError('description') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2">
                        <BaseButton variant="secondary" @click="showAddForm = false">
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="saving">Save block</BaseButton>
                    </div>
                </form>
            </section>

            <AppState
                v-if="plan.items.length === 0"
                variant="empty"
                title="No plan blocks left"
                message="Add a custom time block to rebuild today's schedule."
            >
                <BaseButton class="mt-3" @click="openAddForm">Add time block</BaseButton>
            </AppState>

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Today's timeline</h2>
                        <p class="text-sm text-slate-500">
                            {{ plan.items.length }} blocks ·
                            {{ plan.personalized_at ? 'personalized' : 'generated automatically' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span
                            v-if="personalizedAt"
                            class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-700"
                        >
                            Personalized {{ personalizedAt }}
                        </span>
                        <span v-else-if="generatedAt">Generated {{ generatedAt }}</span>
                    </div>
                </div>

                <ol class="mt-4 space-y-3">
                    <li
                        v-for="item in plan.items"
                        :key="item.id"
                        class="rounded-xl border border-slate-200 border-l-4 bg-slate-50/60 p-4"
                        :class="categoryStyles[item.category].border"
                    >
                        <form
                            v-if="editingId === item.id"
                            class="space-y-4"
                            @submit.prevent="submitEdit(item.id)"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <BaseInput
                                    v-model="editForm.title"
                                    label="Block title"
                                    :error="fieldError('title')"
                                    required
                                />

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Category
                                    </label>
                                    <select
                                        v-model="editForm.category"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                    >
                                        <option
                                            v-for="option in categoryOptions"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>

                                <BaseInput
                                    v-model="editForm.start_time"
                                    label="Start time"
                                    type="time"
                                    :error="fieldError('start_time')"
                                    required
                                />

                                <BaseInput
                                    v-model="editForm.end_time"
                                    label="End time"
                                    type="time"
                                    :error="fieldError('end_time')"
                                    required
                                />
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-slate-700">
                                    Description (optional)
                                </label>
                                <textarea
                                    v-model="editForm.description"
                                    rows="2"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                />
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <BaseButton variant="secondary" @click="cancelEdit">
                                    Cancel
                                </BaseButton>
                                <BaseButton type="submit" :loading="saving">Save changes</BaseButton>
                            </div>
                        </form>

                        <div v-else class="sm:grid sm:grid-cols-[9rem_1fr_auto] sm:items-start sm:gap-4">
                            <div class="flex items-center gap-2 sm:block">
                                <span
                                    class="h-2.5 w-2.5 rounded-full sm:hidden"
                                    :class="categoryStyles[item.category].dot"
                                />
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ formatClockTime(item.start_time) }} –
                                    {{ formatClockTime(item.end_time) }}
                                </p>
                            </div>

                            <div class="mt-2 sm:mt-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-slate-900">
                                        {{ item.title }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                        :class="categoryStyles[item.category].badge"
                                    >
                                        {{ categoryStyles[item.category].label }}
                                    </span>
                                </div>
                                <p v-if="item.description" class="mt-1 text-sm text-slate-600">
                                    {{ item.description }}
                                </p>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2 sm:mt-0">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                    @click="startEdit(item)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :disabled="deletingId === item.id"
                                    class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                    @click="removeItem(item.id)"
                                >
                                    {{ deletingId === item.id ? 'Removing…' : 'Delete' }}
                                </button>
                            </div>
                        </div>
                    </li>
                </ol>
            </section>
        </template>
    </div>
</template>
