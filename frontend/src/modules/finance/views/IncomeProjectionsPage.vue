<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import FinanceTabs from '@/modules/finance/components/FinanceTabs.vue';
import { incomeProjectionService } from '@/modules/finance/services/financeService';
import type { IncomeProjectionResponse } from '@/modules/finance/types';
import {
    formatMoney,
    frequencyOptions,
    incomeTypeOptions,
    labelFor,
} from '@/modules/finance/utils/formatters';

const auth = useAuthStore();
const { error, setError, clearError } = useApiError();

const projection = ref<IncomeProjectionResponse | null>(null);
const months = ref<3 | 6 | 12>(6);
const selectedCurrency = ref('');
const loading = ref(true);

async function loadProjection(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        projection.value = await incomeProjectionService.get({
            months: months.value,
            currency: selectedCurrency.value || undefined,
        });
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

async function selectHorizon(nextMonths: 3 | 6 | 12): Promise<void> {
    months.value = nextMonths;
    await loadProjection();
}

onMounted(() => {
    if (auth.isAdmin) {
        loading.value = false;

        return;
    }

    void loadProjection();
});
</script>

<template>
    <div class="space-y-6">
        <FinanceTabs v-if="!auth.isAdmin" />

        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-medium text-indigo-600">D03 Automatic Income Projection</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Income projections</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Server-calculated recurring run-rate, annualized totals, and month-by-month
                projections from your active income sources and withholding tax rates.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Income projections are private to user accounts"
            message="Administrator accounts cannot inspect personal finance projections."
        />

        <template v-else>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-medium text-slate-700">Horizon:</span>
                        <BaseButton
                            v-for="option in ([3, 6, 12] as const)"
                            :key="option"
                            :variant="months === option ? 'primary' : 'secondary'"
                            @click="selectHorizon(option)"
                        >
                            {{ option }} months
                        </BaseButton>
                    </div>

                    <div
                        v-if="projection && projection.meta.currencies.length > 1"
                        class="flex items-center gap-2"
                    >
                        <label
                            for="projection-currency-filter"
                            class="text-sm font-medium text-slate-700"
                        >
                            Currency:
                        </label>
                        <select
                            id="projection-currency-filter"
                            v-model="selectedCurrency"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            @change="loadProjection"
                        >
                            <option value="">All currencies</option>
                            <option
                                v-for="code in projection.meta.currencies"
                                :key="code"
                                :value="code"
                            >
                                {{ code }}
                            </option>
                        </select>
                    </div>
                </div>
            </section>

            <AppState
                v-if="loading"
                variant="loading"
                title="Calculating projections"
                message="Aggregating active income sources in your timezone…"
            />

            <AppState
                v-else-if="error"
                variant="error"
                title="Could not load income projections"
                :message="error.message"
            >
                <BaseButton class="mt-3" variant="secondary" @click="loadProjection">
                    Try again
                </BaseButton>
            </AppState>

            <AppState
                v-else-if="!projection || projection.meta.active_sources_count === 0"
                variant="empty"
                title="No active income sources"
                message="Add or activate an income source in D01 to generate automatic projections."
            >
                <RouterLink
                    :to="{ name: 'finance-income' }"
                    class="mt-3 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                >
                    Manage income sources
                </RouterLink>
            </AppState>

            <template v-else>
                <section class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="total in projection.data.totals_by_currency"
                        :key="total.currency"
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-slate-900">
                                {{ total.currency }} Projection Summary
                            </h2>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                {{ projection.meta.months }}M horizon
                            </span>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-slate-500">Monthly gross run-rate</dt>
                                <dd class="mt-1 text-lg font-bold text-slate-900">
                                    {{ formatMoney(total.monthly_gross, total.currency) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Monthly net run-rate</dt>
                                <dd class="mt-1 text-lg font-bold text-emerald-700">
                                    {{ formatMoney(total.monthly_net, total.currency) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Annualized gross</dt>
                                <dd class="mt-1 font-semibold text-slate-800">
                                    {{ formatMoney(total.annual_gross, total.currency) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Annualized net</dt>
                                <dd class="mt-1 font-semibold text-slate-800">
                                    {{ formatMoney(total.annual_net, total.currency) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">{{ projection.meta.months }}-month gross</dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ formatMoney(total.horizon_gross, total.currency) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">{{ projection.meta.months }}-month net</dt>
                                <dd class="mt-1 font-semibold text-emerald-700">
                                    {{ formatMoney(total.horizon_net, total.currency) }}
                                </dd>
                            </div>
                        </dl>
                    </article>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">Month-by-month timeline</h2>
                    <p class="text-sm text-slate-500">
                        As of {{ projection.meta.as_of_date }} ({{ projection.meta.timezone }}).
                        Respects start/end dates and scheduled one-time payouts.
                    </p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="month in projection.data.timeline"
                            :key="month.month"
                            class="rounded-xl border border-slate-200 p-4"
                        >
                            <h3 class="text-sm font-semibold text-slate-900">{{ month.label }}</h3>
                            <p
                                v-if="month.totals_by_currency.length === 0"
                                class="mt-2 text-xs text-slate-500"
                            >
                                No projected payouts in this month.
                            </p>
                            <ul v-else class="mt-2 space-y-1 text-sm">
                                <li
                                    v-for="item in month.totals_by_currency"
                                    :key="item.currency"
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span class="font-medium text-slate-700">
                                        {{ formatMoney(item.net, item.currency) }} net
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        {{ formatMoney(item.gross, item.currency) }} gross
                                    </span>
                                </li>
                            </ul>
                        </article>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">Breakdown by active source</h2>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="py-2 pr-4">Source</th>
                                    <th class="py-2 pr-4">Frequency</th>
                                    <th class="py-2 pr-4">Tax</th>
                                    <th class="py-2 pr-4">Monthly net</th>
                                    <th class="py-2 pr-4">{{ projection.meta.months }}M gross</th>
                                    <th class="py-2">{{ projection.meta.months }}M net</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                <tr v-for="source in projection.data.sources" :key="source.id">
                                    <td class="py-3 pr-4">
                                        <p class="font-semibold text-slate-900">{{ source.name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ labelFor(incomeTypeOptions, source.type) }}
                                        </p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        {{ labelFor(frequencyOptions, source.frequency) }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        {{ source.tax_rate !== null ? `${source.tax_rate}%` : '0%' }}
                                    </td>
                                    <td class="py-3 pr-4 font-medium">
                                        {{ formatMoney(source.monthly_net, source.currency) }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        {{ formatMoney(source.horizon_gross, source.currency) }}
                                    </td>
                                    <td class="py-3 font-semibold text-emerald-700">
                                        {{ formatMoney(source.horizon_net, source.currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </template>
    </div>
</template>
