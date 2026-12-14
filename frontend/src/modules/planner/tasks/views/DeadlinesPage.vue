<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import PlannerTabs from '@/modules/planner/components/PlannerTabs.vue';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import { deadlineStyles, priorityStyles } from '@/modules/planner/tasks/taskPresentation';
import type { Task } from '@/modules/planner/tasks/types';
import {
    formatDateTimeInTimezone,
    toDateTimeLocalValue,
} from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
} = useApiError();

const deadlines = ref<Task[]>([]);
const loading = ref(true);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const dueAtDraft = ref('');

const overdueCount = computed(
    () => deadlines.value.filter((task) => task.deadline_status === 'overdue').length,
);
const dueTodayCount = computed(
    () => deadlines.value.filter((task) => task.deadline_status === 'due_today').length,
);
const upcomingCount = computed(
    () => deadlines.value.filter((task) => task.deadline_status === 'upcoming').length,
);

async function loadDeadlines(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        deadlines.value = await taskService.deadlines();
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function markComplete(task: Task): Promise<void> {
    busyId.value = task.id;
    clearMutationError();

    try {
        await taskService.update(task.id, { completed: true });
        deadlines.value = deadlines.value.filter((item) => item.id !== task.id);
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

function startReschedule(task: Task): void {
    clearMutationError();
    editingId.value = task.id;
    dueAtDraft.value = toDateTimeLocalValue(task.due_at, auth.user?.timezone);
}

async function saveReschedule(taskId: number): Promise<void> {
    busyId.value = taskId;
    clearMutationError();

    try {
        await taskService.update(taskId, {
            due_at: dueAtDraft.value ? dueAtDraft.value : null,
        });
        editingId.value = null;
        await loadDeadlines();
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

    void loadDeadlines();
});
</script>

<template>
    <div class="space-y-6">
        <PlannerTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">A06 Deadline Tracker</p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                        Upcoming & overdue deadlines
                    </h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Stay ahead of due dates across your workspace in your local timezone.
                    </p>
                </div>

                <RouterLink
                    v-if="!auth.isAdmin"
                    :to="{ name: 'tasks' }"
                    class="self-start rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                >
                    Manage tasks
                </RouterLink>
            </div>

            <div v-if="!auth.isAdmin && !loading" class="mt-5 flex flex-wrap gap-2">
                <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
                    {{ overdueCount }} overdue
                </span>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    {{ dueTodayCount }} due today
                </span>
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                    {{ upcomingCount }} upcoming
                </span>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal deadlines are for user accounts"
            message="Administrator accounts review reports and do not track personal deadlines."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Loading deadlines"
            message="Checking your upcoming and overdue tasks…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load deadlines"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadDeadlines">
                Try again
            </BaseButton>
        </AppState>

        <template v-else>
            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update deadline"
                :message="mutationError.message"
            />

            <AppState
                v-if="deadlines.length === 0"
                variant="empty"
                title="No open deadlines"
                message="Tasks with a due date and time will appear here until completed."
            >
                <RouterLink
                    :to="{ name: 'tasks' }"
                    class="mt-3 inline-block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Add a task with a deadline
                </RouterLink>
            </AppState>

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <ul class="space-y-3">
                    <li
                        v-for="task in deadlines"
                        :key="task.id"
                        class="rounded-xl border border-slate-200 border-l-4 bg-slate-50/50 p-4"
                        :class="deadlineStyles[task.deadline_status].border"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-semibold text-slate-900">
                                        {{ task.title }}
                                    </h2>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                        :class="deadlineStyles[task.deadline_status].badge"
                                    >
                                        {{ deadlineStyles[task.deadline_status].label }}
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                        :class="priorityStyles[task.priority].badge"
                                    >
                                        {{ priorityStyles[task.priority].label }}
                                    </span>
                                </div>

                                <p class="text-xs font-medium text-slate-600">
                                    Due {{ formatDateTimeInTimezone(task.due_at, auth.user?.timezone) }}
                                </p>

                                <p v-if="task.notes" class="text-xs text-slate-500">
                                    {{ task.notes }}
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <BaseButton
                                    variant="secondary"
                                    :disabled="busyId === task.id"
                                    @click="startReschedule(task)"
                                >
                                    Reschedule
                                </BaseButton>
                                <BaseButton
                                    :loading="busyId === task.id"
                                    @click="markComplete(task)"
                                >
                                    Mark complete
                                </BaseButton>
                            </div>
                        </div>

                        <form
                            v-if="editingId === task.id"
                            class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-200 pt-3"
                            @submit.prevent="saveReschedule(task.id)"
                        >
                            <label class="text-xs font-medium text-slate-700">
                                New due date & time (leave empty to clear)
                                <input
                                    v-model="dueAtDraft"
                                    type="datetime-local"
                                    class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                >
                            </label>

                            <BaseButton variant="secondary" @click="editingId = null">
                                Cancel
                            </BaseButton>
                            <BaseButton type="submit" :loading="busyId === task.id">
                                Save deadline
                            </BaseButton>
                        </form>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
