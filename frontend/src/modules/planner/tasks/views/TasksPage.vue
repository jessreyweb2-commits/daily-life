<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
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
const priorityFilter = ref<'all' | TaskPriority>('all');
const tasks = ref<Task[]>([]);
const loading = ref(true);
const creating = ref(false);
const savingId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const notesTaskId = ref<number | null>(null);
const notesDraft = ref('');
const savingNotes = ref(false);

const createForm = reactive({
    title: '',
    priority: 'medium' as TaskPriority,
    due_at: '',
});

const editForm = reactive({
    title: '',
    priority: 'medium' as TaskPriority,
    task_date: '',
    due_at: '',
});

const filteredTasks = computed(() => {
    if (priorityFilter.value === 'all') {
        return tasks.value;
    }

    return tasks.value.filter((task) => task.priority === priorityFilter.value);
});

const openCount = computed(() => tasks.value.filter((task) => !task.completed).length);
const completedCount = computed(() => tasks.value.filter((task) => task.completed).length);

async function loadTasks(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        tasks.value = await taskService.list(selectedDate.value);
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
        await taskService.create({
            title: createForm.title.trim(),
            priority: createForm.priority,
            task_date: selectedDate.value,
            due_at: createForm.due_at ? createForm.due_at : null,
        });

        createForm.title = '';
        createForm.priority = 'medium';
        createForm.due_at = '';

        await loadTasks();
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

function startEdit(task: Task): void {
    clearMutationError();
    notesTaskId.value = null;
    editingId.value = task.id;
    editForm.title = task.title;
    editForm.priority = task.priority;
    editForm.task_date = task.task_date;
    editForm.due_at = toDateTimeLocalValue(task.due_at, auth.user?.timezone);
}

function cancelEdit(): void {
    clearMutationError();
    editingId.value = null;
}

async function saveEdit(taskId: number): Promise<void> {
    savingId.value = taskId;
    clearMutationError();

    try {
        await taskService.update(taskId, {
            title: editForm.title.trim(),
            priority: editForm.priority,
            task_date: editForm.task_date,
            due_at: editForm.due_at ? editForm.due_at : null,
        });

        editingId.value = null;
        await loadTasks();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        savingId.value = null;
    }
}

function toggleNotes(task: Task): void {
    clearMutationError();
    editingId.value = null;

    if (notesTaskId.value === task.id) {
        notesTaskId.value = null;

        return;
    }

    notesTaskId.value = task.id;
    notesDraft.value = task.notes ?? '';
}

async function saveNotes(taskId: number, value: string | null): Promise<void> {
    savingNotes.value = true;
    clearMutationError();

    try {
        const updated = await taskService.updateNotes(taskId, value);
        tasks.value = tasks.value.map((item) => (item.id === taskId ? updated : item));
        notesTaskId.value = null;
    } catch (cause) {
        setMutationError(cause);
    } finally {
        savingNotes.value = false;
    }
}

async function deleteTask(taskId: number): Promise<void> {
    savingId.value = taskId;
    clearMutationError();

    try {
        await taskService.remove(taskId);
        tasks.value = tasks.value.filter((item) => item.id !== taskId);

        if (editingId.value === taskId) {
            editingId.value = null;
        }
        if (notesTaskId.value === taskId) {
            notesTaskId.value = null;
        }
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
        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-indigo-600">
                        A04 Priority Task Manager · A05 Task Notes
                    </p>
                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Daily tasks & notes</h1>
                    <p class="max-w-2xl text-sm text-slate-500">
                        Organize tasks by priority, attach context notes, and assign optional
                        deadlines.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Date
                        <input
                            v-model="selectedDate"
                            type="date"
                            class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                            @change="loadTasks"
                        >
                    </label>

                    <RouterLink
                        v-if="!auth.isAdmin"
                        :to="{ name: 'deadlines' }"
                        class="self-end rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Deadline tracker
                    </RouterLink>
                </div>
            </div>

            <p v-if="!auth.isAdmin" class="mt-4 text-sm font-semibold text-slate-700">
                {{ formatCalendarDate(selectedDate) }} · {{ openCount }} open · {{ completedCount }}
                completed
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Personal tasks are for user accounts"
            message="Administrator accounts review reports and do not manage personal tasks."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Add task</h2>

                <form class="mt-4 grid gap-4 sm:grid-cols-[1fr_11rem_14rem_auto] sm:items-end" @submit.prevent="createTask">
                    <BaseInput
                        v-model="createForm.title"
                        label="Task title"
                        placeholder="What needs to get done?"
                        :error="fieldError('title')"
                        required
                    />

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Priority</label>
                        <select
                            v-model="createForm.priority"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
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
                        label="Due date & time (optional)"
                        type="datetime-local"
                        :error="fieldError('due_at')"
                    />

                    <BaseButton type="submit" :loading="creating">Add task</BaseButton>
                </form>
            </section>

            <AppState
                v-if="mutationError"
                variant="error"
                title="Could not update task"
                :message="mutationError.message"
            />

            <AppState
                v-if="loading"
                variant="loading"
                title="Loading tasks"
                message="Fetching tasks for the selected day…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load tasks"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadTasks">Try again</BaseButton>
            </AppState>

            <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Tasks</h2>

                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="option in (['all', 'high', 'medium', 'low'] as const)"
                            :key="option"
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-semibold capitalize transition"
                            :class="
                                priorityFilter === option
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            "
                            @click="priorityFilter = option"
                        >
                            {{ option }}
                        </button>
                    </div>
                </div>

                <AppState
                    v-if="filteredTasks.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No tasks for this view"
                    message="Add a task above or switch the date/priority filter."
                />

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="task in filteredTasks"
                        :key="task.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                    >
                        <form
                            v-if="editingId === task.id"
                            class="space-y-4"
                            @submit.prevent="saveEdit(task.id)"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <BaseInput
                                    v-model="editForm.title"
                                    label="Task title"
                                    :error="fieldError('title')"
                                    required
                                />

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Priority
                                    </label>
                                    <select
                                        v-model="editForm.priority"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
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
                                    v-model="editForm.task_date"
                                    label="Task date"
                                    type="date"
                                    :error="fieldError('task_date')"
                                    required
                                />

                                <BaseInput
                                    v-model="editForm.due_at"
                                    label="Due date & time"
                                    type="datetime-local"
                                    :error="fieldError('due_at')"
                                />
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <BaseButton variant="secondary" @click="cancelEdit">
                                    Cancel
                                </BaseButton>
                                <BaseButton type="submit" :loading="savingId === task.id">
                                    Save task
                                </BaseButton>
                            </div>
                        </form>

                        <div v-else class="space-y-3">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        :checked="task.completed"
                                        :disabled="savingId === task.id"
                                        class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        :aria-label="`Mark ${task.title} complete`"
                                        @change="toggleComplete(task)"
                                    >

                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span
                                                class="text-sm font-semibold"
                                                :class="
                                                    task.completed
                                                        ? 'text-slate-400 line-through'
                                                        : 'text-slate-900'
                                                "
                                            >
                                                {{ task.title }}
                                            </span>

                                            <span
                                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                :class="priorityStyles[task.priority].badge"
                                            >
                                                {{ priorityStyles[task.priority].label }}
                                            </span>

                                            <span
                                                v-if="task.due_at"
                                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                :class="deadlineStyles[task.deadline_status].badge"
                                            >
                                                {{ deadlineStyles[task.deadline_status].label }} ·
                                                {{
                                                    formatDateTimeInTimezone(
                                                        task.due_at,
                                                        auth.user?.timezone,
                                                    )
                                                }}
                                            </span>
                                        </div>

                                        <p
                                            v-if="task.notes && notesTaskId !== task.id"
                                            class="whitespace-pre-line text-xs text-slate-600"
                                        >
                                            {{ task.notes }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                        @click="toggleNotes(task)"
                                    >
                                        {{
                                            notesTaskId === task.id
                                                ? 'Close notes'
                                                : task.notes
                                                  ? 'Edit notes'
                                                  : 'Add notes'
                                        }}
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                        @click="startEdit(task)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="savingId === task.id"
                                        class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                        @click="deleteTask(task.id)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>

                            <form
                                v-if="notesTaskId === task.id"
                                class="space-y-3 rounded-lg border border-slate-200 bg-white p-3"
                                @submit.prevent="saveNotes(task.id, notesDraft.trim() || null)"
                            >
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Task notes (A05)
                                </label>
                                <textarea
                                    v-model="notesDraft"
                                    rows="3"
                                    placeholder="Write context, checklists, or follow-up details…"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                />
                                <p v-if="fieldError('notes')" class="text-sm text-rose-600">
                                    {{ fieldError('notes') }}
                                </p>

                                <div class="flex flex-wrap justify-end gap-2">
                                    <BaseButton
                                        v-if="task.notes"
                                        variant="secondary"
                                        :disabled="savingNotes"
                                        @click="saveNotes(task.id, null)"
                                    >
                                        Clear notes
                                    </BaseButton>
                                    <BaseButton variant="secondary" @click="notesTaskId = null">
                                        Cancel
                                    </BaseButton>
                                    <BaseButton type="submit" :loading="savingNotes">
                                        Save notes
                                    </BaseButton>
                                </div>
                            </form>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
