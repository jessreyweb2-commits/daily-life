<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import { useApiError } from '@/shared/composables/useApiError';
import { useAuthStore } from '@/modules/auth/stores/auth';
import FinanceTabs from '@/modules/finance/components/FinanceTabs.vue';
import { incomeSourceService } from '@/modules/finance/services/financeService';
import type { CustomIncomeField, IncomeSource, PaymentMethod } from '@/modules/finance/types';
import {
    formatMoney,
    frequencyOptions,
    labelFor,
    paymentMethodOptions,
} from '@/modules/finance/utils/formatters';

const route = useRoute();
const auth = useAuthStore();
const { error, setError, clearError } = useApiError();
const {
    error: mutationError,
    setError: setMutationError,
    clearError: clearMutationError,
    fieldError,
} = useApiError();

const sources = ref<IncomeSource[]>([]);
const selectedId = ref<number | null>(null);
const loading = ref(true);
const saving = ref(false);
const savedBanner = ref(false);

const detailsForm = reactive({
    payer_name: '',
    payment_method: '' as PaymentMethod | '',
    pay_day: '',
    tax_rate: '',
    notes: '',
    custom_fields: [] as CustomIncomeField[],
});

const selectedSource = computed(
    () => sources.value.find((item) => item.id === selectedId.value) ?? null,
);

const previewNetMonthly = computed(() => {
    if (!selectedSource.value) {
        return 0;
    }

    const rate = detailsForm.tax_rate === '' ? 0 : Math.min(100, Math.max(0, Number(detailsForm.tax_rate)));
    if (Number.isNaN(rate)) {
        return selectedSource.value.monthly_equivalent;
    }

    return Math.round(selectedSource.value.monthly_equivalent * (1 - rate / 100) * 100) / 100;
});

function populateForm(source: IncomeSource | null): void {
    clearMutationError();
    savedBanner.value = false;

    if (!source) {
        detailsForm.payer_name = '';
        detailsForm.payment_method = '';
        detailsForm.pay_day = '';
        detailsForm.tax_rate = '';
        detailsForm.notes = '';
        detailsForm.custom_fields = [];

        return;
    }

    detailsForm.payer_name = source.payer_name ?? '';
    detailsForm.payment_method = source.payment_method ?? '';
    detailsForm.pay_day = source.pay_day !== null ? String(source.pay_day) : '';
    detailsForm.tax_rate = source.tax_rate !== null ? String(source.tax_rate) : '';
    detailsForm.notes = source.notes ?? '';
    detailsForm.custom_fields = source.custom_fields.map((field) => ({ ...field }));
}

watch(selectedId, () => {
    populateForm(selectedSource.value);
});

async function loadSources(): Promise<void> {
    loading.value = true;
    clearError();

    try {
        sources.value = await incomeSourceService.list();

        const queryId = Number(route.query.source);
        if (queryId && sources.value.some((item) => item.id === queryId)) {
            selectedId.value = queryId;
        } else if (selectedId.value && sources.value.some((item) => item.id === selectedId.value)) {
            populateForm(selectedSource.value);
        } else {
            selectedId.value = sources.value[0]?.id ?? null;
        }
    } catch (cause) {
        setError(cause);
    } finally {
        loading.value = false;
    }
}

function addCustomField(): void {
    if (detailsForm.custom_fields.length >= 20) {
        return;
    }

    detailsForm.custom_fields.push({ label: '', value: '' });
}

function removeCustomField(index: number): void {
    detailsForm.custom_fields.splice(index, 1);
}

async function saveDetails(): Promise<void> {
    if (!selectedSource.value) {
        return;
    }

    saving.value = true;
    clearMutationError();
    savedBanner.value = false;

    try {
        const cleanedFields = detailsForm.custom_fields
            .map((field) => ({
                label: field.label.trim(),
                value: field.value.trim(),
            }))
            .filter((field) => field.label !== '' || field.value !== '');

        const updated = await incomeSourceService.updateDetails(selectedSource.value.id, {
            payer_name: detailsForm.payer_name.trim() || null,
            payment_method: detailsForm.payment_method || null,
            pay_day: detailsForm.pay_day === '' ? null : Number(detailsForm.pay_day),
            tax_rate: detailsForm.tax_rate === '' ? null : Number(detailsForm.tax_rate),
            notes: detailsForm.notes.trim() || null,
            custom_fields: cleanedFields,
        });

        sources.value = sources.value.map((item) => (item.id === updated.id ? updated : item));
        populateForm(updated);
        savedBanner.value = true;
    } catch (cause) {
        setMutationError(cause);
    } finally {
        saving.value = false;
    }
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
            <p class="text-sm font-medium text-indigo-600">D02 Custom Income Details</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">
                Custom income details
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Record payer info, payout method, pay day, estimated withholding tax, notes, and
                custom key-value metadata for any income source.
            </p>
        </header>

        <AppState
            v-if="auth.isAdmin"
            variant="empty"
            title="Finance details are private to user accounts"
            message="Administrator accounts cannot inspect or edit personal income details."
        />

        <AppState
            v-else-if="loading"
            variant="loading"
            title="Loading income sources"
            message="Preparing custom details editor…"
        />

        <AppState
            v-else-if="error"
            variant="error"
            title="Could not load income sources"
            :message="error.message"
        >
            <BaseButton class="mt-3" variant="secondary" @click="loadSources">Try again</BaseButton>
        </AppState>

        <AppState
            v-else-if="sources.length === 0"
            variant="empty"
            title="No income sources available"
            message="Create an income source in D01 first before adding custom details."
        >
            <RouterLink
                :to="{ name: 'finance-income' }"
                class="mt-3 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
            >
                Go to D01 Income Sources
            </RouterLink>
        </AppState>

        <section v-else class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full max-w-md space-y-1.5">
                    <label for="details-source-select" class="block text-sm font-medium text-slate-700">
                        Select income source
                    </label>
                    <select
                        id="details-source-select"
                        v-model="selectedId"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                    >
                        <option v-for="source in sources" :key="source.id" :value="source.id">
                            {{ source.name }} ({{ formatMoney(source.amount, source.currency) }} ·
                            {{ labelFor(frequencyOptions, source.frequency) }})
                        </option>
                    </select>
                </div>

                <div v-if="selectedSource" class="rounded-xl bg-slate-50 px-4 py-3 text-sm">
                    <p class="text-xs font-medium text-slate-500">Monthly projection preview</p>
                    <p class="mt-0.5 font-semibold text-slate-900">
                        Gross: {{ formatMoney(selectedSource.monthly_equivalent, selectedSource.currency) }}
                        · Net: {{ formatMoney(previewNetMonthly, selectedSource.currency) }}
                    </p>
                </div>
            </div>

            <AppState
                v-if="mutationError"
                class="mt-4"
                variant="error"
                title="Could not save custom details"
                :message="mutationError.message"
            />

            <AppState
                v-else-if="savedBanner"
                class="mt-4"
                variant="success"
                title="Custom details saved"
                message="Updated income metadata and net projection rate."
            />

            <form class="mt-5 space-y-5" @submit.prevent="saveDetails">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <BaseInput
                        v-model="detailsForm.payer_name"
                        label="Payer / Client"
                        placeholder="Acme Corp"
                        :error="fieldError('payer_name')"
                    />

                    <div class="space-y-1.5">
                        <label
                            for="details-payment-method"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Payment method
                        </label>
                        <select
                            id="details-payment-method"
                            v-model="detailsForm.payment_method"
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
                        <p v-if="fieldError('payment_method')" class="text-sm text-rose-600">
                            {{ fieldError('payment_method') }}
                        </p>
                    </div>

                    <BaseInput
                        v-model="detailsForm.pay_day"
                        label="Expected pay day (1–31)"
                        type="number"
                        placeholder="15"
                        :error="fieldError('pay_day')"
                    />

                    <BaseInput
                        v-model="detailsForm.tax_rate"
                        label="Estimated tax rate (%)"
                        type="number"
                        placeholder="15"
                        :error="fieldError('tax_rate')"
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="details-notes" class="block text-sm font-medium text-slate-700">
                        Notes
                    </label>
                    <textarea
                        id="details-notes"
                        v-model="detailsForm.notes"
                        rows="3"
                        placeholder="Contract terms, invoice schedule, account reference…"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                    />
                    <p v-if="fieldError('notes')" class="text-sm text-rose-600">
                        {{ fieldError('notes') }}
                    </p>
                </div>

                <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Custom fields</h2>
                            <p class="text-xs text-slate-500">
                                Add any extra attributes such as contract ID, invoice day, or bonus
                                tier.
                            </p>
                        </div>

                        <BaseButton
                            variant="secondary"
                            :disabled="detailsForm.custom_fields.length >= 20"
                            @click="addCustomField"
                        >
                            Add field
                        </BaseButton>
                    </div>

                    <p
                        v-if="detailsForm.custom_fields.length === 0"
                        class="text-xs text-slate-500"
                    >
                        No custom fields added yet.
                    </p>

                    <div
                        v-for="(field, index) in detailsForm.custom_fields"
                        :key="index"
                        class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                    >
                        <BaseInput
                            v-model="field.label"
                            label="Label"
                            placeholder="Contract ID"
                            :error="fieldError(`custom_fields.${index}.label`)"
                        />
                        <BaseInput
                            v-model="field.value"
                            label="Value"
                            placeholder="RET-2026-04"
                            :error="fieldError(`custom_fields.${index}.value`)"
                        />
                        <BaseButton variant="danger" @click="removeCustomField(index)">
                            Remove
                        </BaseButton>
                    </div>
                </div>

                <BaseButton type="submit" :loading="saving">Save custom details</BaseButton>
            </form>
        </section>
    </div>
</template>
