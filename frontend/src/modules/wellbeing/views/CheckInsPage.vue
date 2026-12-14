<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatClockTime, formatDateTimeInTimezone } from '@/modules/planner/utils/dateFormat';
import WellBeingTabs from '@/modules/wellbeing/components/WellBeingTabs.vue';
import { checkInService } from '@/modules/wellbeing/services/wellBeingService';
import type { CheckInListResponse, WeekdayKey, WellBeingCheckIn } from '@/modules/wellbeing/types';
import { weekdayOptions } from '@/modules/wellbeing/utils/moodOptions';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const response = ref<CheckInListResponse | null>(null);
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const nowTick = ref(Date.now());
let timerId: number | undefined;

const createForm = reactive({
    title: '',
    check_in_time: '13:00',
    days_of_week: [] as WeekdayKey[],
    prompt_note: '',
    enabled: true,
});

const editForm = reactive({
    title: '',
    check_in_time: '13:00',
    days_of_week: [] as WeekdayKey[],
    prompt_note: '',
    enabled: true,
});

const liveTimeDisplay = computed(() => {
    const timezone = auth.user?.timezone || undefined;

    return new Intl.DateTimeFormat(undefined, {
        timeZone: timezone,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(new Date(nowTick.value));
});

function toggleDay(list: WeekdayKey[], day: WeekdayKey): void {
    const index = list.indexOf(day);
    if (index === -1) {
        list.push(day);
    } else {
        list.splice(index, 1);
    }
}

async function loadCheckIns(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        response.value = await checkInService.list();
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createCheckIn(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await checkInService.create({
            title: createForm.title.trim(),
            check_in_time: createForm.check_in_time,
            days_of_week: [...createForm.days_of_week],
            prompt_note: createForm.prompt_note.trim() || null,
            enabled: createForm.enabled,
        });

        createForm.title = '';
        createForm.prompt_note = '';
        createForm.days_of_week = [];
        await loadCheckIns();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(item: WellBeingCheckIn): void {
    clearMutationError();
    editingId.value = item.id;
    editForm.title = item.title;
    editForm.check_in_time = item.check_in_time;
    editForm.days_of_week = [...item.days_of_week];
    editForm.prompt_note = item.prompt_note ?? '';
    editForm.enabled = item.enabled;
}

async function saveEdit(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await checkInService.update(id, {
            title: editForm.title.trim(),
            check_in_time: editForm.check_in_time,
            days_of_week: [...editForm.days_of_week],
            prompt_note: editForm.prompt_note.trim() || null,
            enabled: editForm.enabled,
        });

        editingId.value = null;
        await loadCheckIns();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function markCompleted(item: WellBeingCheckIn): Promise<void> {
    busyId.value = item.id;
    clearMutationError();

    try {
        await checkInService.update(item.id, { mark_completed: true });
        await loadCheckIns();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function toggleEnabled(item: WellBeingCheckIn): Promise<void> {
    busyId.value = item.id;
    clearMutationError();

    try {
        await checkInService.update(item.id, { enabled: !item.enabled });
        await loadCheckIns();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteCheckIn(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await checkInService.remove(id);
        await loadCheckIns();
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

    timerId = window.setInterval(() => {
        nowTick.value = Date.now();
    }, 1000);

    void loadCheckIns();
});

onUnmounted(() => {
    if (timerId !== undefined) {
        window.clearInterval(timerId);
    }
});
</script>

<template>
    <div class="space-y-6">
        <WellBeingTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">E04 Scheduled Check-ins</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                        Scheduled check-ins
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-slate-500">
                        Set recurring daily or weekday mental check-ins in your timezone and mark
                        them complete as you pause to reflect.
                    </p>
                </div>

                <div
                    v-if="!auth.isAdmin"
                    class="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-right"
                >
                    <p class="text-xs font-medium text-indigo-600">
                        {{ auth.user?.timezone || 'Local time' }}
                    </p>
                    <p class="mt-0.5 font-mono text-xl font-bold text-indigo-900">
                        {{ liveTimeDisplay }}
                    </p>
                </div>
            </div>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Scheduled check-ins are private to user accounts"
            message="Administrator accounts cannot view or configure personal well-being check-ins."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Add check-in</h2>

                <AppState
                    v-if="mutationError"
                    class="mt-4"
                    variant="error"
                    title="Could not save check-in"
                    :message="mutationError.message"
                />

                <form class="mt-4 space-y-4" @submit.prevent="createCheckIn">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <BaseInput
                            v-model="createForm.title"
                            label="Check-in title"
                            placeholder="Midday breath & mood pause"
                            required
                            :error="fieldError('title')"
                        />

                        <BaseInput
                            v-model="createForm.check_in_time"
                            label="Time"
                            type="time"
                            required
                            :error="fieldError('check_in_time')"
                        />

                        <BaseInput
                            v-model="createForm.prompt_note"
                            label="Prompt note (optional)"
                            placeholder="How is my energy holding up?"
                            :error="fieldError('prompt_note')"
                        />
                    </div>

                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-slate-700">
                            Repeat days (leave unselected for every day)
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="day in weekdayOptions"
                                :key="day.value"
                                type="button"
                                class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                                :class="
                                    createForm.days_of_week.includes(day.value)
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                                "
                                @click="toggleDay(createForm.days_of_week, day.value)"
                            >
                                {{ day.label }}
                            </button>
                        </div>
                    </div>

                    <BaseButton type="submit" :loading="creating">Schedule check-in</BaseButton>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Your check-ins</h2>

                <AppState
                    v-if="loading"
                    class="mt-4"
                    variant="loading"
                    title="Loading check-ins"
                    message="Fetching your scheduled check-ins…"
                />

                <AppState
                    v-else-if="error"
                    class="mt-4"
                    variant="error"
                    title="Could not load check-ins"
                    :message="error.message"
                >
                    <BaseButton class="mt-3" variant="secondary" @click="loadCheckIns">
                        Try again
                    </BaseButton>
                </AppState>

                <AppState
                    v-else-if="!response || response.data.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No check-ins scheduled yet"
                    message="Create a daily or weekday check-in above to build a consistent pause."
                />

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="item in response.data"
                        :key="item.id"
                        class="rounded-xl border border-slate-200 p-4"
                    >
                        <form
                            v-if="editingId === item.id"
                            class="space-y-3"
                            @submit.prevent="saveEdit(item.id)"
                        >
                            <div class="grid gap-3 sm:grid-cols-3">
                                <BaseInput v-model="editForm.title" label="Title" required />
                                <BaseInput
                                    v-model="editForm.check_in_time"
                                    label="Time"
                                    type="time"
                                    required
                                />
                                <BaseInput v-model="editForm.prompt_note" label="Prompt note" />
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="day in weekdayOptions"
                                    :key="day.value"
                                    type="button"
                                    class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        editForm.days_of_week.includes(day.value)
                                            ? 'border-indigo-600 bg-indigo-600 text-white'
                                            : 'border-slate-300 bg-white text-slate-700'
                                    "
                                    @click="toggleDay(editForm.days_of_week, day.value)"
                                >
                                    {{ day.label }}
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <BaseButton type="submit" :loading="busyId === item.id">
                                    Save changes
                                </BaseButton>
                                <BaseButton variant="secondary" @click="editingId = null">
                                    Cancel
                                </BaseButton>
                            </div>
                        </form>

                        <div
                            v-else
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-base font-bold text-slate-900">
                                        {{ formatClockTime(item.check_in_time) }}
                                    </span>
                                    <h3 class="text-base font-semibold text-slate-900">
                                        {{ item.title }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            item.enabled
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-slate-200 text-slate-600'
                                        "
                                    >
                                        {{ item.enabled ? 'Active' : 'Paused' }}
                                    </span>
                                    <span
                                        v-if="item.checked_in_today"
                                        class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-700"
                                    >
                                        Completed today
                                    </span>
                                    <span
                                        v-else-if="item.is_due_today"
                                        class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800"
                                    >
                                        Due today
                                    </span>
                                </div>

                                <p class="text-xs text-slate-500">
                                    {{
                                        item.days_of_week.length === 0
                                            ? 'Every day'
                                            : item.days_of_week.map((d) => d.toUpperCase()).join(', ')
                                    }}
                                    <span v-if="item.last_checked_in_at">
                                        · Last completed:
                                        {{
                                            formatDateTimeInTimezone(
                                                item.last_checked_in_at,
                                                auth.user?.timezone,
                                            )
                                        }}
                                    </span>
                                </p>

                                <p v-if="item.prompt_note" class="text-sm text-slate-600">
                                    {{ item.prompt_note }}
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <BaseButton
                                    v-if="!item.checked_in_today"
                                    :loading="busyId === item.id"
                                    @click="markCompleted(item)"
                                >
                                    Complete check-in
                                </BaseButton>
                                <BaseButton
                                    variant="secondary"
                                    :loading="busyId === item.id"
                                    @click="toggleEnabled(item)"
                                >
                                    {{ item.enabled ? 'Pause' : 'Enable' }}
                                </BaseButton>
                                <BaseButton variant="secondary" @click="startEdit(item)">
                                    Edit
                                </BaseButton>
                                <BaseButton
                                    variant="danger"
                                    :loading="busyId === item.id"
                                    @click="deleteCheckIn(item.id)"
                                >
                                    Delete
                                </BaseButton>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
