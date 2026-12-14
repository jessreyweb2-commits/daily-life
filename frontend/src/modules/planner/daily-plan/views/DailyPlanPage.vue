<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import PlannerTabs from '@/modules/planner/components/PlannerTabs.vue';
import { dailyPlanService } from '@/modules/planner/daily-plan/services/dailyPlanService';
import type {
    DailyPlan,
    DailyPlanCategory,
    DailyPlanItem,
    DailyPlanItemPayload,
} from '@/modules/planner/daily-plan/types';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import type { Task } from '@/modules/planner/tasks/types';
import {
    formatCalendarDate,
    formatClockTime,
    formatDateTimeInTimezone,
    todayDateInTimezone,
} from '@/modules/planner/utils/dateFormat';
import { schedulerService } from '@/modules/time-tools/services/timeToolsService';
import type { ScheduledEvent } from '@/modules/time-tools/types';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const plan = ref<DailyPlan | null>(null);
const todayTasks = ref<Task[]>([]);
const upcomingEvents = ref<ScheduledEvent[]>([]);
const loading = ref(true);
const showAddForm = ref(false);
const saving = ref(false);
const deletingId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const busyTaskId = ref<number | null>(null);

const categoryOptions: { value: DailyPlanCategory; label: string }[] = [
    { value: 'routine', label: 'Routine' },
    { value: 'focus', label: 'Focus' },
    { value: 'break', label: 'Break' },
    { value: 'meal', label: 'Meal' },
    { value: 'review', label: 'Review' },
];

const categoryTone: Record<DailyPlanCategory, 'neutral' | 'primary' | 'success' | 'warning'> = {
    routine: 'neutral',
    focus: 'primary',
    break: 'success',
    meal: 'warning',
    review: 'neutral',
};

const addForm = reactive({
    title: '',
    description: '',
    category: 'focus' as DailyPlanCategory,
    start_time: '17:00',
    end_time: '18:00',
});

const quickForm = reactive({
    title: '',
    description: '',
    category: 'routine' as DailyPlanCategory,
    start_time: '18:00',
    end_time: '18:30',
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
        const [planData, taskResult, eventResult] = await Promise.allSettled([
            dailyPlanService.today(),
            taskService.list(todayDateInTimezone(auth.user?.timezone)),
            schedulerService.list(),
        ]);

        if (planData.status === 'fulfilled') {
            plan.value = planData.value;
        } else {
            throw planData.reason;
        }

        if (taskResult.status === 'fulfilled') {
            todayTasks.value = taskResult.value;
        }

        if (eventResult.status === 'fulfilled') {
            upcomingEvents.value = eventResult.value.slice(0, 4);
        }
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

async function submitQuickAdd(): Promise<void> {
    saving.value = true;
    clearMutationError();

    try {
        plan.value = await dailyPlanService.addItem(buildPayload(quickForm));
        quickForm.title = '';
        quickForm.description = '';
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

async function toggleTask(task: Task): Promise<void> {
    busyTaskId.value = task.id;

    try {
        const updated = await taskService.update(task.id, { completed: !task.completed });
        todayTasks.value = todayTasks.value.map((item) =>
            item.id === updated.id ? updated : item,
        );
    } finally {
        busyTaskId.value = null;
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
        <PlannerTabs v-if="!auth.isAdmin" />

        <PageHeader
            eyebrow="A02 Automatic Daily Planner · A03 Personalized Schedule"
            title="My Planner"
            :subtitle="plan ? `${planDate} · ${plan.timezone}` : 'Daily schedule and priority blocks'"
        >
            <template #actions>
                <RouterLink
                    v-if="!auth.isAdmin"
                    :to="{ name: 'calendar' }"
                    class="inline-flex items-center rounded-lg border px-3.5 py-2 text-sm font-semibold shadow-sm transition hover:opacity-85"
                    style="
                        background-color: var(--wnb-surface);
                        border-color: var(--wnb-border);
                        color: var(--wnb-text);
                    "
                >
                    Month & Week Calendar
                </RouterLink>
                <BaseButton v-if="plan && !auth.isAdmin" @click="openAddForm">
                    {{ showAddForm ? 'Close form' : '+ Add Activity' }}
                </BaseButton>
            </template>
        </PageHeader>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal planning is for user accounts"
            message="Administrator accounts do not generate or edit personal planner records."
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

            <section v-if="showAddForm" class="wnb-card p-5 sm:p-6">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Add a schedule block
                </h2>
                <p class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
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
                            <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                Category
                            </label>
                            <select
                                v-model="addForm.category"
                                class="wnb-input block w-full px-3 py-2 text-sm shadow-sm"
                            >
                                <option
                                    v-for="option in categoryOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <p v-if="fieldError('category')" class="text-sm" style="color: var(--wnb-error-fg)">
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
                        <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                            Description (optional)
                        </label>
                        <textarea
                            v-model="addForm.description"
                            rows="2"
                            placeholder="What do you want to focus on during this block?"
                            class="wnb-input block w-full px-3 py-2 text-sm shadow-sm"
                        />
                    </div>

                    <div class="flex flex-wrap justify-end gap-2">
                        <BaseButton variant="secondary" @click="showAddForm = false">
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="saving">Save block</BaseButton>
                    </div>
                </form>
            </section>

            <div class="grid gap-6 lg:grid-cols-[1.55fr_1fr]">
                <!-- Left: Daily Schedule Timeline -->
                <section class="wnb-card p-5 sm:p-6">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b pb-4"
                        style="border-color: var(--wnb-border)"
                    >
                        <div>
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Daily Schedule
                            </h2>
                            <p class="text-xs" style="color: var(--wnb-text-muted)">
                                {{ plan.items.length }} blocks ·
                                {{
                                    personalizedAt
                                        ? `Personalized ${personalizedAt}`
                                        : `Generated ${generatedAt}`
                                }}
                            </p>
                        </div>
                    </div>

                    <AppState
                        v-if="plan.items.length === 0"
                        class="mt-4"
                        variant="empty"
                        title="No plan blocks left"
                        message="Add a custom time block to rebuild today's schedule."
                    />

                    <ol v-else class="mt-4 space-y-3">
                        <li
                            v-for="item in plan.items"
                            :key="item.id"
                            class="rounded-xl border p-4"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
                        >
                            <form
                                v-if="editingId === item.id"
                                class="space-y-4"
                                @submit.prevent="submitEdit(item.id)"
                            >
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <BaseInput
                                        v-model="editForm.title"
                                        label="Block title"
                                        :error="fieldError('title')"
                                        required
                                    />

                                    <div class="space-y-1.5">
                                        <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                            Category
                                        </label>
                                        <select
                                            v-model="editForm.category"
                                            class="wnb-input block w-full px-3 py-2 text-sm"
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
                                        required
                                    />

                                    <BaseInput
                                        v-model="editForm.end_time"
                                        label="End time"
                                        type="time"
                                        required
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                        Description (optional)
                                    </label>
                                    <textarea
                                        v-model="editForm.description"
                                        rows="2"
                                        class="wnb-input block w-full px-3 py-2 text-sm"
                                    />
                                </div>

                                <div class="flex flex-wrap justify-end gap-2">
                                    <BaseButton variant="secondary" @click="cancelEdit">
                                        Cancel
                                    </BaseButton>
                                    <BaseButton type="submit" :loading="saving">
                                        Save changes
                                    </BaseButton>
                                </div>
                            </form>

                            <div
                                v-else
                                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold" style="color: var(--wnb-text-muted)">
                                            {{ formatClockTime(item.start_time) }} –
                                            {{ formatClockTime(item.end_time) }}
                                        </span>
                                        <StatusBadge :tone="categoryTone[item.category]">
                                            {{ item.category }}
                                        </StatusBadge>
                                    </div>
                                    <h3 class="text-sm font-semibold" style="color: var(--wnb-text)">
                                        {{ item.title }}
                                    </h3>
                                    <p
                                        v-if="item.description"
                                        class="text-xs"
                                        style="color: var(--wnb-text-muted)"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 gap-2">
                                    <BaseButton size="sm" variant="secondary" @click="startEdit(item)">
                                        Edit
                                    </BaseButton>
                                    <BaseButton
                                        size="sm"
                                        variant="danger"
                                        :loading="deletingId === item.id"
                                        @click="removeItem(item.id)"
                                    >
                                        Delete
                                    </BaseButton>
                                </div>
                            </div>
                        </li>
                    </ol>
                </section>

                <!-- Right Column: Priority Tasks, Upcoming Events, Quick-Add -->
                <div class="space-y-6">
                    <article class="wnb-card p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Priority Tasks for Today
                            </h2>
                            <RouterLink
                                :to="{ name: 'tasks' }"
                                class="text-xs font-semibold underline underline-offset-2"
                                style="color: var(--wnb-text-muted)"
                            >
                                Manage
                            </RouterLink>
                        </div>

                        <p v-if="todayTasks.length === 0" class="mt-3 text-sm" style="color: var(--wnb-text-muted)">
                            No tasks scheduled for today.
                        </p>

                        <ul v-else class="mt-3 space-y-2.5">
                            <li
                                v-for="task in todayTasks.slice(0, 5)"
                                :key="task.id"
                                class="flex items-center justify-between gap-2 text-sm"
                            >
                                <label class="flex min-w-0 cursor-pointer items-center gap-2.5">
                                    <input
                                        type="checkbox"
                                        :checked="task.completed"
                                        :disabled="busyTaskId === task.id"
                                        class="h-4 w-4 shrink-0 rounded border"
                                        style="accent-color: var(--wnb-primary)"
                                        @change="toggleTask(task)"
                                    >
                                    <span
                                        class="truncate"
                                        :class="task.completed && 'line-through opacity-55'"
                                        style="color: var(--wnb-text)"
                                    >
                                        {{ task.title }}
                                    </span>
                                </label>
                                <StatusBadge
                                    :tone="
                                        task.priority === 'high'
                                            ? 'error'
                                            : task.priority === 'medium'
                                              ? 'warning'
                                              : 'neutral'
                                    "
                                >
                                    {{ task.priority }}
                                </StatusBadge>
                            </li>
                        </ul>
                    </article>

                    <article class="wnb-card p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                                Upcoming Events
                            </h2>
                            <RouterLink
                                :to="{ name: 'time-tools-scheduler' }"
                                class="text-xs font-semibold underline underline-offset-2"
                                style="color: var(--wnb-text-muted)"
                            >
                                Scheduler
                            </RouterLink>
                        </div>

                        <p v-if="upcomingEvents.length === 0" class="mt-3 text-sm" style="color: var(--wnb-text-muted)">
                            No upcoming events scheduled.
                        </p>

                        <ul v-else class="mt-3 space-y-2">
                            <li
                                v-for="ev in upcomingEvents"
                                :key="ev.id"
                                class="text-sm"
                                style="color: var(--wnb-text)"
                            >
                                <span class="font-mono text-xs" style="color: var(--wnb-text-muted)">
                                    {{ ev.scheduled_date }} · {{ formatClockTime(ev.start_time) }}
                                </span>
                                <p class="font-medium">{{ ev.title }}</p>
                            </li>
                        </ul>
                    </article>

                    <article class="wnb-card p-5">
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Quick-Add Planner Entry
                        </h2>
                        <form class="mt-3 space-y-3" @submit.prevent="submitQuickAdd">
                            <BaseInput
                                v-model="quickForm.title"
                                label="Activity"
                                placeholder="What's on your schedule today?"
                                required
                            />
                            <div class="grid grid-cols-2 gap-2">
                                <BaseInput
                                    v-model="quickForm.start_time"
                                    label="Start"
                                    type="time"
                                    required
                                />
                                <BaseInput
                                    v-model="quickForm.end_time"
                                    label="End"
                                    type="time"
                                    required
                                />
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                    Category
                                </label>
                                <select
                                    v-model="quickForm.category"
                                    class="wnb-input block w-full px-3 py-2 text-sm"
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
                            <BaseButton type="submit" block :loading="saving">Schedule</BaseButton>
                        </form>
                    </article>
                </div>
            </div>
        </template>
    </div>
</template>
