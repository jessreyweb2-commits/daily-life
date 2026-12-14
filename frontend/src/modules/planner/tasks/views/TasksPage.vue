<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { taskService } from '@/modules/planner/tasks/services/taskService';
import {
    deadlineStyles,
    priorityOptions,
    priorityStyles,
} from '@/modules/planner/tasks/taskPresentation';
import type { Task, TaskPriority } from '@/modules/planner/tasks/types';
import {
    formatCalendarDate,
    formatDateTimeInTimezone,
    toDateTimeLocalValue,
    todayDateInTimezone,
} from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const selectedDate = ref(todayDateInTimezone(auth.user?.timezone));
const searchQuery = ref('');
const priorityFilter = ref<'all' | TaskPriority>('all');
const statusFilter = ref<'all' | 'open' | 'completed'>('all');
const showCreateForm = ref(false);

const tasks = ref<Task[]>([]);
const selectedTaskId = ref<number | null>(null);
const loading = ref(true);
const creating = ref(false);
const savingId = ref<number | null>(null);
const savingNotes = ref(false);
const savedNotice = ref('');

const createForm = reactive({
    title: '',
    priority: 'medium' as TaskPriority,
    due_at: '',
});

const detailForm = reactive({
    title: '',
    priority: 'medium' as TaskPriority,
    task_date: '',
    due_at: '',
    notes: '',
});

const selectedTask = computed(
    () => tasks.value.find((task) => task.id === selectedTaskId.value) ?? null,
);

const filteredTasks = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return tasks.value.filter((task) => {
        if (priorityFilter.value !== 'all' && task.priority !== priorityFilter.value) {
            return false;
        }
        if (statusFilter.value === 'open' && task.completed) {
            return false;
        }
        if (statusFilter.value === 'completed' && !task.completed) {
            return false;
        }
        if (query && !task.title.toLowerCase().includes(query)) {
            return false;
        }

        return true;
    });
});

const openCount = computed(() => tasks.value.filter((task) => !task.completed).length);
const completedCount = computed(() => tasks.value.filter((task) => task.completed).length);
const completionPercent = computed(() =>
    tasks.value.length === 0 ? 0 : Math.round((completedCount.value / tasks.value.length) * 100),
);

function selectTask(task: Task): void {
    clearMutationError();
    savedNotice.value = '';
    selectedTaskId.value = task.id;
    detailForm.title = task.title;
    detailForm.priority = task.priority;
    detailForm.task_date = task.task_date;
    detailForm.due_at = toDateTimeLocalValue(task.due_at, auth.user?.timezone);
    detailForm.notes = task.notes ?? '';
}

async function loadTasks(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        tasks.value = await taskService.list(selectedDate.value);
        const current = tasks.value.find((t) => t.id === selectedTaskId.value) ?? tasks.value[0];
        if (current) {
            selectTask(current);
        } else {
            selectedTaskId.value = null;
        }
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createTask(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        const created = await taskService.create({
            title: createForm.title.trim(),
            priority: createForm.priority,
            task_date: selectedDate.value,
            due_at: createForm.due_at ? createForm.due_at : null,
        });

        createForm.title = '';
        createForm.priority = 'medium';
        createForm.due_at = '';
        showCreateForm.value = false;

        await loadTasks();
        selectedTaskId.value = created.id;
        selectTask(created);
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

async function toggleComplete(task: Task): Promise<void> {
    savingId.value = task.id;
    clearMutationError();

    try {
        await taskService.update(task.id, { completed: !task.completed });
        await loadTasks();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        savingId.value = null;
    }
}

async function saveDetailChanges(): Promise<void> {
    if (!selectedTask.value) {
        return;
    }

    savingId.value = selectedTask.value.id;
    savingNotes.value = true;
    clearMutationError();
    savedNotice.value = '';

    try {
        await taskService.update(selectedTask.value.id, {
            title: detailForm.title.trim(),
            priority: detailForm.priority,
            task_date: detailForm.task_date,
            due_at: detailForm.due_at ? detailForm.due_at : null,
        });

        await taskService.updateNotes(
            selectedTask.value.id,
            detailForm.notes.trim() ? detailForm.notes.trim() : null,
        );

        await loadTasks();
        savedNotice.value = 'Task and notes updated.';
    } catch (cause) {
        setMutationError(cause);
    } finally {
        savingId.value = null;
        savingNotes.value = false;
    }
}

async function deleteTask(taskId: number): Promise<void> {
    savingId.value = taskId;
    clearMutationError();

    try {
        await taskService.remove(taskId);
        await loadTasks();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        savingId.value = null;
    }
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadTasks();
});
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="A04 Priority Task Manager · A05 Task Notes"
            title="Task Management"
            subtitle="Manage, organize, and track your daily priorities and task notes."
        >
            <template #actions>
                <input
                    v-if="!auth.isAdmin"
                    v-model="searchQuery"
                    type="search"
                    placeholder="Search tasks..."
                    aria-label="Search tasks"
                    class="wnb-input px-3 py-2 text-sm"
                >
                <input
                    v-if="!auth.isAdmin"
                    v-model="selectedDate"
                    type="date"
                    aria-label="Filter by date"
                    class="wnb-input px-3 py-2 text-sm"
                    @change="loadTasks"
                >
                <RouterLink
                    v-if="!auth.isAdmin"
                    :to="{ name: 'deadlines' }"
                    class="inline-flex items-center rounded-lg border px-3 py-2 text-sm font-semibold shadow-sm transition hover:opacity-85"
                    style="
                        background-color: var(--wnb-surface);
                        border-color: var(--wnb-border);
                        color: var(--wnb-text);
                    "
                >
                    Deadlines
                </RouterLink>
                <BaseButton v-if="!auth.isAdmin" @click="showCreateForm = !showCreateForm">
                    {{ showCreateForm ? 'Close' : '+ Create Task' }}
                </BaseButton>
            </template>
        </PageHeader>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal tasks are for user accounts"
            message="Administrator accounts do not manage personal tasks or task notes."
        />

        <template v-else>
            <AppState
                v-if="mutationError"
                variant="error"
                title="Task update failed"
                :message="mutationError.message"
            />

            <section v-if="showCreateForm" class="wnb-card p-6">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Create task for {{ formatCalendarDate(selectedDate) }}
                </h2>
                <form class="mt-4 grid gap-4 sm:grid-cols-3" @submit.prevent="createTask">
                    <BaseInput
                        v-model="createForm.title"
                        label="Task title"
                        placeholder="Finalize project roadmap"
                        :error="fieldError('title')"
                        required
                    />
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                            Priority
                        </label>
                        <select
                            v-model="createForm.priority"
                            class="wnb-input block w-full px-3 py-2 text-sm"
                        >
                            <option
                                v-for="option in priorityOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <BaseInput
                        v-model="createForm.due_at"
                        label="Due at (optional)"
                        type="datetime-local"
                        :error="fieldError('due_at')"
                    />
                    <div class="sm:col-span-3 flex justify-end gap-2">
                        <BaseButton variant="secondary" @click="showCreateForm = false">
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="creating">Save task</BaseButton>
                    </div>
                </form>
            </section>

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading tasks"
                message="Fetching tasks for your selected date…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load tasks"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadTasks">Try again</BaseButton>
            </AppState>

            <div v-else class="grid gap-6 lg:grid-cols-[1.45fr_1fr]">
                <!-- Left: Task Table / List -->
                <section class="wnb-card flex flex-col justify-between p-5 sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="tab in ([
                                        { id: 'all', label: `All (${tasks.length})` },
                                        { id: 'open', label: `Open (${openCount})` },
                                        { id: 'completed', label: `Completed (${completedCount})` },
                                    ] as const)"
                                    :key="tab.id"
                                    type="button"
                                    class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                                    :style="
                                        statusFilter === tab.id
                                            ? {
                                                  backgroundColor: 'var(--wnb-primary)',
                                                  color: 'var(--wnb-primary-fg)',
                                                  borderColor: 'var(--wnb-primary)',
                                              }
                                            : {
                                                  backgroundColor: 'var(--wnb-surface)',
                                                  color: 'var(--wnb-text-muted)',
                                                  borderColor: 'var(--wnb-border)',
                                              }
                                    "
                                    @click="statusFilter = tab.id"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="p in (['all', 'high', 'medium', 'low'] as const)"
                                    :key="p"
                                    type="button"
                                    class="rounded-full border px-2.5 py-1 text-xs font-medium capitalize transition"
                                    :style="
                                        priorityFilter === p
                                            ? {
                                                  backgroundColor: 'var(--wnb-elevated)',
                                                  color: 'var(--wnb-text)',
                                                  borderColor: 'var(--wnb-primary)',
                                              }
                                            : {
                                                  backgroundColor: 'transparent',
                                                  color: 'var(--wnb-text-muted)',
                                                  borderColor: 'var(--wnb-border)',
                                              }
                                    "
                                    @click="priorityFilter = p"
                                >
                                    {{ p }}
                                </button>
                            </div>
                        </div>

                        <AppState
                            v-if="filteredTasks.length === 0"
                            class="mt-5"
                            variant="empty"
                            title="No matching tasks"
                            message="Create a task or adjust your search, date, or status filters."
                        />

                        <div v-else class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y text-left text-sm" style="border-color: var(--wnb-border)">
                                <thead>
                                    <tr class="text-xs font-semibold uppercase tracking-wide" style="color: var(--wnb-text-muted)">
                                        <th class="py-2.5 pr-3">Task</th>
                                        <th class="py-2.5 pr-3">Status</th>
                                        <th class="py-2.5 pr-3">Priority</th>
                                        <th class="py-2.5">Due</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--wnb-border)">
                                    <tr
                                        v-for="task in filteredTasks"
                                        :key="task.id"
                                        class="cursor-pointer transition"
                                        :style="
                                            selectedTaskId === task.id
                                                ? { backgroundColor: 'var(--wnb-elevated)' }
                                                : undefined
                                        "
                                        @click="selectTask(task)"
                                    >
                                        <td class="py-3 pr-3">
                                            <div class="flex items-center gap-2.5">
                                                <input
                                                    type="checkbox"
                                                    :checked="task.completed"
                                                    :disabled="savingId === task.id"
                                                    class="h-4 w-4 shrink-0 rounded border"
                                                    style="accent-color: var(--wnb-primary)"
                                                    @click.stop
                                                    @change="toggleComplete(task)"
                                                >
                                                <span
                                                    class="font-medium"
                                                    :class="task.completed && 'line-through opacity-55'"
                                                    style="color: var(--wnb-text)"
                                                >
                                                    {{ task.title }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="py-3 pr-3">
                                            <span
                                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                :class="task.completed ? 'wnb-badge-success' : 'wnb-badge-neutral'"
                                            >
                                                {{ task.completed ? 'Completed' : 'Open' }}
                                            </span>
                                        </td>
                                        <td class="py-3 pr-3">
                                            <span
                                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                :class="priorityStyles[task.priority].badge"
                                            >
                                                {{ priorityStyles[task.priority].label }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-xs" style="color: var(--wnb-text-muted)">
                                            <span
                                                v-if="task.due_at"
                                                class="rounded-full px-2 py-0.5 font-semibold"
                                                :class="deadlineStyles[task.deadline_status].badge"
                                            >
                                                {{ formatDateTimeInTimezone(task.due_at, auth.user?.timezone) }}
                                            </span>
                                            <span v-else>—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div
                        class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-xs"
                        style="border-color: var(--wnb-border); color: var(--wnb-text-muted)"
                    >
                        <span>Showing {{ filteredTasks.length }} of {{ tasks.length }} tasks</span>
                        <div class="flex items-center gap-3">
                            <span>Task Completion: {{ completionPercent }}% ({{ completedCount }}/{{ tasks.length }})</span>
                            <div
                                class="h-1.5 w-28 overflow-hidden rounded-full"
                                style="background-color: var(--wnb-elevated)"
                            >
                                <div
                                    class="h-full rounded-full"
                                    :style="{
                                        width: `${completionPercent}%`,
                                        backgroundColor: 'var(--wnb-primary)',
                                    }"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Right: Task Details & Notes Panel -->
                <aside class="wnb-card p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-2 border-b pb-3" style="border-color: var(--wnb-border)">
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Task Details
                        </h2>
                        <BaseButton
                            v-if="selectedTask"
                            size="sm"
                            variant="danger"
                            :loading="savingId === selectedTask.id"
                            @click="deleteTask(selectedTask.id)"
                        >
                            Delete
                        </BaseButton>
                    </div>

                    <AppState
                        v-if="!selectedTask"
                        class="mt-4"
                        variant="empty"
                        title="No task selected"
                        message="Select a task from the list to view or edit its details and notes."
                    />

                    <form v-else class="mt-4 space-y-4" @submit.prevent="saveDetailChanges">
                        <AppState
                            v-if="savedNotice"
                            variant="success"
                            title="Saved"
                            :message="savedNotice"
                        />

                        <BaseInput v-model="detailForm.title" label="Title" required />

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                    Priority
                                </label>
                                <select
                                    v-model="detailForm.priority"
                                    class="wnb-input block w-full px-3 py-2 text-sm"
                                >
                                    <option
                                        v-for="option in priorityOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <BaseInput
                                v-model="detailForm.task_date"
                                label="Task date"
                                type="date"
                                required
                            />
                        </div>

                        <BaseInput
                            v-model="detailForm.due_at"
                            label="Deadline"
                            type="datetime-local"
                        />

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium" style="color: var(--wnb-text)">
                                Notes (A05)
                            </label>
                            <textarea
                                v-model="detailForm.notes"
                                rows="5"
                                placeholder="Capture subtasks, context, or links…"
                                class="wnb-input block w-full px-3 py-2 text-sm"
                            />
                        </div>

                        <div class="flex flex-wrap gap-2 pt-2">
                            <BaseButton
                                type="submit"
                                :loading="savingId === selectedTask.id || savingNotes"
                            >
                                Save Changes
                            </BaseButton>
                            <BaseButton
                                variant="secondary"
                                :loading="savingId === selectedTask.id"
                                @click="toggleComplete(selectedTask)"
                            >
                                {{ selectedTask.completed ? 'Reopen Task' : 'Mark as Complete' }}
                            </BaseButton>
                        </div>
                    </form>
                </aside>
            </div>
        </template>
    </div>
</template>
