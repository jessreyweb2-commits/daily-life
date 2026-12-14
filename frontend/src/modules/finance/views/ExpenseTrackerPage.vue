<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatCalendarDate, todayDateInTimezone } from '@/modules/planner/utils/dateFormat';
import FinanceTabs from '@/modules/finance/components/FinanceTabs.vue';
import { expenseService } from '@/modules/finance/services/financeService';
import type {
    Expense,
    ExpenseCategory,
    ExpenseListResponse,
    PaymentMethod,
} from '@/modules/finance/types';
import {
    commonCurrencies,
    currentMonthInTimezone,
    expenseCategoryOptions,
    formatMoney,
    labelFor,
    paymentMethodOptions,
} from '@/modules/finance/utils/formatters';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const response = ref<ExpenseListResponse | null>(null);
const filterMode = ref<'month' | 'date' | 'all'>('month');
const filterMonth = ref(currentMonthInTimezone(auth.user?.timezone));
const filterDate = ref(todayDateInTimezone(auth.user?.timezone));
const filterCategory = ref<ExpenseCategory | ''>('');
const loading = ref(true);
const creating = ref(false);
const busyId = ref<number | null>(null);
const editingId = ref<number | null>(null);

const createForm = reactive({
    title: '',
    category: 'food' as ExpenseCategory,
    amount: '',
    currency: 'USD',
    expense_date: todayDateInTimezone(auth.user?.timezone),
    payment_method: '' as PaymentMethod | '',
    notes: '',
});

const editForm = reactive({
    title: '',
    category: 'food' as ExpenseCategory,
    amount: '',
    currency: 'USD',
    expense_date: '',
    payment_method: '' as PaymentMethod | '',
    notes: '',
});

async function loadExpenses(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        response.value = await expenseService.list({
            ...(filterMode.value === 'month' ? { month: filterMonth.value } : {}),
            ...(filterMode.value === 'date' ? { date: filterDate.value } : {}),
            ...(filterMode.value === 'all' ? { all: true } : {}),
            ...(filterCategory.value ? { category: filterCategory.value } : {}),
        });
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function createExpense(): Promise<void> {
    creating.value = true;
    clearMutationError();

    try {
        await expenseService.create({
            title: createForm.title.trim(),
            category: createForm.category,
            amount: Number(createForm.amount),
            currency: createForm.currency.trim().toUpperCase() || 'USD',
            expense_date: createForm.expense_date || undefined,
            payment_method: createForm.payment_method || null,
            notes: createForm.notes.trim() || null,
        });

        createForm.title = '';
        createForm.amount = '';
        createForm.notes = '';
        await loadExpenses();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        creating.value = false;
    }
}

function startEdit(expense: Expense): void {
    clearMutationError();
    editingId.value = expense.id;
    editForm.title = expense.title;
    editForm.category = expense.category;
    editForm.amount = String(expense.amount);
    editForm.currency = expense.currency;
    editForm.expense_date = expense.expense_date;
    editForm.payment_method = expense.payment_method ?? '';
    editForm.notes = expense.notes ?? '';
}

async function saveEdit(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await expenseService.update(id, {
            title: editForm.title.trim(),
            category: editForm.category,
            amount: Number(editForm.amount),
            currency: editForm.currency.trim().toUpperCase() || 'USD',
            expense_date: editForm.expense_date,
            payment_method: editForm.payment_method || null,
            notes: editForm.notes.trim() || null,
        });

        editingId.value = null;
        await loadExpenses();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function deleteExpense(id: number): Promise<void> {
    busyId.value = id;
    clearMutationError();

    try {
        await expenseService.remove(id);
        await loadExpenses();
    } catch (cause) {
        setMutationError(cause);
    } finally {
        busyId.value = null;
    }
}

async function setFilterMode(mode: 'month' | 'date' | 'all'): Promise<void> {
    filterMode.value = mode;
    await loadExpenses();
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadExpenses();
});
</script>

<template>
    <div class="space-y-6">
        <FinanceTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">D04 Manual Expense Tracker</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Expense tracker</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Log daily expenses manually, filter by month, day, or category, and monitor
                category spending totals in your private workspace.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Expense records are private to user accounts"
            message="Administrator accounts cannot view or manage personal expenses."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Log expense</h2>

                <AppState
                    v-if="mutationError"
                    class="mt-4"
                    variant="error"
                    title="Could not save expense"
                    :message="mutationError.message"
                />

                <form
                    class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                    @submit.prevent="createExpense"
                >
                    <BaseInput
                        v-model="createForm.title"
                        label="Title"
                        placeholder="Groceries"
                        required
                        :error="fieldError('title')"
                    />

                    <div class="space-y-1.5">
                        <label
                            for="create-expense-category"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Category
                        </label>
                        <select
                            id="create-expense-category"
                            v-model="createForm.category"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option
                                v-for="option in expenseCategoryOptions"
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
                        v-model="createForm.amount"
                        label="Amount"
                        type="number"
                        placeholder="48.50"
                        required
                        :error="fieldError('amount')"
                    />

                    <BaseInput
                        v-model="createForm.currency"
                        label="Currency (ISO)"
                        placeholder="USD"
                        list="expense-currency-list"
                        required
                        :error="fieldError('currency')"
                    />
                    <datalist id="expense-currency-list">
                        <option v-for="code in commonCurrencies" :key="code" :value="code" />
                    </datalist>

                    <BaseInput
                        v-model="createForm.expense_date"
                        label="Date"
                        type="date"
                        required
                        :error="fieldError('expense_date')"
                    />

                    <div class="space-y-1.5">
                        <label
                            for="create-expense-method"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Payment method
                        </label>
                        <select
                            id="create-expense-method"
                            v-model="createForm.payment_method"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option value="">Not specified</option>
                            <option
                                v-for="option in paymentMethodOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <BaseInput
                            v-model="createForm.notes"
                            label="Notes (optional)"
                            placeholder="Weekly market run"
                            :error="fieldError('notes')"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <BaseButton type="submit" :loading="creating">Add expense</BaseButton>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <BaseButton
                            :variant="filterMode === 'month' ? 'primary' : 'secondary'"
                            @click="setFilterMode('month')"
                        >
                            By month
                        </BaseButton>
                        <BaseButton
                            :variant="filterMode === 'date' ? 'primary' : 'secondary'"
                            @click="setFilterMode('date')"
                        >
                            By date
                        </BaseButton>
                        <BaseButton
                            :variant="filterMode === 'all' ? 'primary' : 'secondary'"
                            @click="setFilterMode('all')"
                        >
                            All recent
                        </BaseButton>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div v-if="filterMode === 'month'" class="space-y-1">
                            <label
                                for="expense-filter-month"
                                class="block text-xs font-medium text-slate-600"
                            >
                                Month
                            </label>
                            <input
                                id="expense-filter-month"
                                v-model="filterMonth"
                                type="month"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                @change="loadExpenses"
                            >
                        </div>

                        <div v-if="filterMode === 'date'" class="space-y-1">
                            <label
                                for="expense-filter-date"
                                class="block text-xs font-medium text-slate-600"
                            >
                                Date
                            </label>
                            <input
                                id="expense-filter-date"
                                v-model="filterDate"
                                type="date"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                @change="loadExpenses"
                            >
                        </div>

                        <div class="space-y-1">
                            <label
                                for="expense-filter-category"
                                class="block text-xs font-medium text-slate-600"
                            >
                                Category
                            </label>
                            <select
                                id="expense-filter-category"
                                v-model="filterCategory"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                @change="loadExpenses"
                            >
                                <option value="">All categories</option>
                                <option
                                    v-for="option in expenseCategoryOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <AppState
                    v-if="loading"
                    class="mt-4"
                    variant="loading"
                    title="Loading expenses"
                    message="Calculating totals and category breakdown…"
                />

                <AppState
                    v-else-if="error"
                    class="mt-4"
                    variant="error"
                    title="Could not load expenses"
                    :message="error.message"
                >
                    <BaseButton class="mt-3" variant="secondary" @click="loadExpenses">
                        Try again
                    </BaseButton>
                </AppState>

                <template v-else-if="response">
                    <div
                        v-if="response.meta.totals_by_currency.length > 0"
                        class="mt-5 space-y-4"
                    >
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <article
                                v-for="item in response.meta.totals_by_currency"
                                :key="item.currency"
                                class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Total spent ({{ item.currency }})
                                </p>
                                <p class="mt-1 text-xl font-bold text-slate-900">
                                    {{ formatMoney(item.total, item.currency) }}
                                </p>
                            </article>

                            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Entries
                                </p>
                                <p class="mt-1 text-xl font-bold text-slate-900">
                                    {{ response.meta.count }}
                                </p>
                            </article>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="cat in response.meta.category_totals"
                                :key="`${cat.category}-${cat.currency}`"
                                class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700"
                            >
                                {{ labelFor(expenseCategoryOptions, cat.category) }}:
                                {{ formatMoney(cat.total, cat.currency) }} ({{ cat.count }})
                            </span>
                        </div>
                    </div>

                    <AppState
                        v-if="response.data.length === 0"
                        class="mt-5"
                        variant="empty"
                        title="No expenses for this filter"
                        message="Log an expense above or change the date/category filter."
                    />

                    <ul v-else class="mt-5 space-y-3">
                        <li
                            v-for="expense in response.data"
                            :key="expense.id"
                            class="rounded-xl border border-slate-200 p-4"
                        >
                            <form
                                v-if="editingId === expense.id"
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                                @submit.prevent="saveEdit(expense.id)"
                            >
                                <BaseInput v-model="editForm.title" label="Title" required />

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Category
                                    </label>
                                    <select
                                        v-model="editForm.category"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                    >
                                        <option
                                            v-for="option in expenseCategoryOptions"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>

                                <BaseInput
                                    v-model="editForm.amount"
                                    label="Amount"
                                    type="number"
                                    required
                                />
                                <BaseInput v-model="editForm.currency" label="Currency" required />
                                <BaseInput
                                    v-model="editForm.expense_date"
                                    label="Date"
                                    type="date"
                                    required
                                />

                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-slate-700">
                                        Payment method
                                    </label>
                                    <select
                                        v-model="editForm.payment_method"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                    >
                                        <option value="">Not specified</option>
                                        <option
                                            v-for="option in paymentMethodOptions"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>

                                <div class="sm:col-span-2">
                                    <BaseInput v-model="editForm.notes" label="Notes" />
                                </div>

                                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                                    <BaseButton type="submit" :loading="busyId === expense.id">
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
                                            {{ expense.title }}
                                        </h3>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                            {{ labelFor(expenseCategoryOptions, expense.category) }}
                                        </span>
                                        <span
                                            v-if="expense.payment_method"
                                            class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700"
                                        >
                                            {{ labelFor(paymentMethodOptions, expense.payment_method) }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-slate-600">
                                        {{ formatCalendarDate(expense.expense_date) }}
                                    </p>
                                    <p v-if="expense.notes" class="text-xs text-slate-500">
                                        {{ expense.notes }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-base font-bold text-slate-900">
                                        {{ formatMoney(expense.amount, expense.currency) }}
                                    </span>
                                    <BaseButton variant="secondary" @click="startEdit(expense)">
                                        Edit
                                    </BaseButton>
                                    <BaseButton
                                        variant="danger"
                                        :loading="busyId === expense.id"
                                        @click="deleteExpense(expense.id)"
                                    >
                                        Delete
                                    </BaseButton>
                                </div>
                            </div>
                        </li>
                    </ul>
                </template>
            </section>
        </template>
    </div>
</template>
