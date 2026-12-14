<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import FinanceTabs from '@/modules/finance/components/FinanceTabs.vue';
import { incomeSourceService } from '@/modules/finance/services/financeService';
import type { IncomeFrequency, IncomeSource, IncomeType } from '@/modules/finance/types';
import {
    commonCurrencies,
    formatMoney,
    frequencyOptions,
    incomeTypeOptions,
    labelFor,
} from '@/modules/finance/utils/formatters';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const sources = ref<IncomeSource[]>([]);
const filterMode = ref<'all' | 'active'>('all');
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);

const createForm = reactive({
    name: '',
    type: 'salary' as IncomeType,
    amount: '',
    currency: 'USD',
    frequency: 'monthly' as IncomeFrequency,
    is_active: true,
    start_date: '',
    end_date: '',
});

const editForm = reactive({
    name: '',
    type: 'salary' as IncomeType,
    amount: '',
    currency: 'USD',
    frequency: 'monthly' as IncomeFrequency,
    is_active: true,
    start_date: '',
    end_date: '',
});

const monthlySummaryByCurrency = computed(() => {
    const totals = new Map<string, { currency: string; gross: number; net: number }>();

    for (const source of sources.value) {
        if (!source.is_active) {
            continue;
        }

        const existing = totals.get(source.currency) ?? {
            currency: source.currency,
            gross: 0,
            net: 0,
        };
        existing.gross += source.monthly_equivalent;
        existing.net += source.net_monthly_equivalent;
        totals.set(source.currency, existing);
    }

    return Array.from(totals.values());
});

async function loadSources(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        sources.value = await incomeSourceService.list(
            filterMode.value === 'active' ? true : undefined,
        );
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createSource(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await incomeSourceService.create({
            name: createForm.name.trim(),
            type: createForm.type,
            amount: Number(createForm.amount),
            currency: createForm.currency.trim().toUpperCase() || 'USD',
            frequency: createForm.frequency,
            is_active: createForm.is_active,
            start_date: createForm.start_date || null,
            end_date: createForm.end_date || null,
        });

        createForm.name = '';
        createForm.amount = '';
        createForm.start_date = '';
        createForm.end_date = '';
        await loadSources();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(source: IncomeSource): void {
    clearMutationError();
    editingId.value = source.id;
    editForm.name = source.name;
    editForm.type = source.type;
    editForm.amount = String(source.amount);
    editForm.currency = source.currency;
    editForm.frequency = source.frequency;
    editForm.is_active = source.is_active;
    editForm.start_date = source.start_date ?? '';
    editForm.end_date = source.end_date ?? '';
}

async function saveEdit(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await incomeSourceService.update(id, {
            name: editForm.name.trim(),
            type: editForm.type,
            amount: Number(editForm.amount),
            currency: editForm.currency.trim().toUpperCase() || 'USD',
            frequency: editForm.frequency,
            is_active: editForm.is_active,
            start_date: editForm.start_date || null,
            end_date: editForm.end_date || null,
        });

        editingId.value = null;
        await loadSources();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function toggleActive(source: IncomeSource): Promise<void> {
    busyId.value = source.id;
    clearMutationError();

    try {
        await incomeSourceService.update(source.id, { is_active: !source.is_active });
        await loadSources();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteSource(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await incomeSourceService.remove(id);
        await loadSources();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function changeFilter(next: 'all' | 'active'): Promise<void> {
    filterMode.value = next;
    await loadSources();
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadSources();
});
</script>

<template>
    <div class="space-y-6">
        <FinanceTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">D01 Income Source Management</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Income sources</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Keep track of salaries, freelance retainers, business payouts, and one-time income
                in your private finance workspace.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Finance records are private to user accounts"
            message="Administrator accounts cannot view or manage personal income sources."
        />

        <template v-else>
            <section
                v-if="!loading && !error && monthlySummaryByCurrency.length > 0"
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <article
                    v-for="summary in monthlySummaryByCurrency"
                    :key="summary.currency"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Active recurring monthly ({{ summary.currency }})
                    </p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        {{ formatMoney(summary.gross, summary.currency) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Estimated net after tax: {{ formatMoney(summary.net, summary.currency) }}
                    </p>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Add income source</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Define the payout amount and cadence. You can attach custom details and tax
                    rates in D02.
                </p>

                <AppState
                    v-if="mutationError"
                    class="mt-4"
                    variant="error"
                    title="Could not save income source"
                    :message="mutationError.message"
                />

                <form
                    class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                    @submit.prevent="createSource"
                >
                    <BaseInput
                        v-model="createForm.name"
                        label="Source name"
                        placeholder="Primary salary"
                        required
                        :error="fieldError('name')"
                    />

                    <div class="space-y-1.5">
                        <label for="create-income-type" class="block text-sm font-medium text-slate-700">
                            Type
                        </label>
                        <select
                            id="create-income-type"
                            v-model="createForm.type"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option v-for="option in incomeTypeOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <p v-if="fieldError('type')" class="text-sm text-rose-600">
                            {{ fieldError('type') }}
                        </p>
                    </div>

                    <BaseInput
                        v-model="createForm.amount"
                        label="Amount per payout"
                        type="number"
                        placeholder="2500.00"
                        required
                        :error="fieldError('amount')"
                    />

                    <BaseInput
                        v-model="createForm.currency"
                        label="Currency (ISO)"
                        placeholder="USD"
                        list="finance-currency-list"
                        required
                        :error="fieldError('currency')"
                    />
                    <datalist id="finance-currency-list">
                        <option v-for="code in commonCurrencies" :key="code" :value="code" />
                    </datalist>

                    <div class="space-y-1.5">
                        <label
                            for="create-income-frequency"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Frequency
                        </label>
                        <select
                            id="create-income-frequency"
                            v-model="createForm.frequency"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option v-for="option in frequencyOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <p v-if="fieldError('frequency')" class="text-sm text-rose-600">
                            {{ fieldError('frequency') }}
                        </p>
                    </div>

                    <BaseInput
                        v-model="createForm.start_date"
                        label="Start date (optional)"
                        type="date"
                        :error="fieldError('start_date')"
                    />

                    <BaseInput
                        v-model="createForm.end_date"
                        label="End date (optional)"
                        type="date"
                        :error="fieldError('end_date')"
                    />

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input
                                v-model="createForm.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            Include in projections
                        </label>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <BaseButton type="submit" :loading="creating">Add income source</BaseButton>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Your income sources</h2>
                        <p class="text-sm text-slate-500">
                            Manage amounts, active status, or open custom income details.
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <BaseButton
                            :variant="filterMode === 'all' ? 'primary' : 'secondary'"
                            @click="changeFilter('all')"
                        >
                            All
                        </BaseButton>
                        <BaseButton
                            :variant="filterMode === 'active' ? 'primary' : 'secondary'"
                            @click="changeFilter('active')"
                        >
                            Active only
                        </BaseButton>
                    </div>
                </div>

                <AppState
                    v-if="loading"
                    class="mt-4"
                    variant="loading"
                    title="Loading income sources"
                    message="Fetching your private income records…"
                />

                <AppState
                    v-else-if="error"
                    class="mt-4"
                    variant="error"
                    title="Could not load income sources"
                    :message="error.message"
                >
                    <BaseButton class="mt-3" variant="secondary" @click="loadSources">
                        Try again
                    </BaseButton>
                </AppState>

                <AppState
                    v-else-if="sources.length === 0"
                    class="mt-4"
                    variant="empty"
                    title="No income sources yet"
                    message="Add your first income source above to begin tracking and projecting income."
                />

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="source in sources"
                        :key="source.id"
                        class="rounded-xl border border-slate-200 p-4"
                    >
                        <form
                            v-if="editingId === source.id"
                            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                            @submit.prevent="saveEdit(source.id)"
                        >
                            <BaseInput v-model="editForm.name" label="Name" required />

                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-slate-700">Type</label>
                                <select
                                    v-model="editForm.type"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    <option
                                        v-for="option in incomeTypeOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <BaseInput v-model="editForm.amount" label="Amount" type="number" required />
                            <BaseInput v-model="editForm.currency" label="Currency" required />

                            <div class="space-y-1.5">
                                <label class="block text-sm font-medium text-slate-700">Frequency</label>
                                <select
                                    v-model="editForm.frequency"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    <option
                                        v-for="option in frequencyOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <BaseInput v-model="editForm.start_date" label="Start date" type="date" />
                            <BaseInput v-model="editForm.end_date" label="End date" type="date" />

                            <div class="flex items-end pb-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                                    <input
                                        v-model="editForm.is_active"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                                    >
                                    Active
                                </label>
                            </div>

                            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                                <BaseButton type="submit" :loading="busyId === source.id">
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
                                    <h3 class="text-base font-semibold text-slate-900">
                                        {{ source.name }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            source.is_active
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-slate-200 text-slate-600'
                                        "
                                    >
                                        {{ source.is_active ? 'Active' : 'Paused' }}
                                    </span>
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                        {{ labelFor(incomeTypeOptions, source.type) }}
                                    </span>
                                </div>

                                <p class="text-sm text-slate-700">
                                    <span class="font-semibold">{{ formatMoney(source.amount, source.currency) }}</span>
                                    · {{ labelFor(frequencyOptions, source.frequency) }}
                                    <span v-if="source.frequency !== 'one_time'" class="text-slate-500">
                                        ({{ formatMoney(source.monthly_equivalent, source.currency) }}/mo gross)
                                    </span>
                                </p>

                                <p v-if="source.payer_name || source.tax_rate !== null || source.custom_fields.length" class="text-xs text-slate-500">
                                    <span v-if="source.payer_name">Payer: {{ source.payer_name }}</span>
                                    <span v-if="source.payer_name && source.tax_rate !== null"> · </span>
                                    <span v-if="source.tax_rate !== null">Tax: {{ source.tax_rate }}%</span>
                                    <span v-if="source.custom_fields.length">
                                        · {{ source.custom_fields.length }} custom field{{ source.custom_fields.length === 1 ? '' : 's' }}
                                    </span>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <RouterLink
                                    :to="{ name: 'finance-details', query: { source: String(source.id) } }"
                                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                                >
                                    Details
                                </RouterLink>
                                <BaseButton
                                    variant="secondary"
                                    :loading="busyId === source.id"
                                    @click="toggleActive(source)"
                                >
                                    {{ source.is_active ? 'Pause' : 'Activate' }}
                                </BaseButton>
                                <BaseButton variant="secondary" @click="startEdit(source)">
                                    Edit
                                </BaseButton>
                                <BaseButton
                                    variant="danger"
                                    :loading="busyId === source.id"
                                    @click="deleteSource(source.id)"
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
