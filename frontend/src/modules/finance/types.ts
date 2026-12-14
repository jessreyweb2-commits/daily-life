export type IncomeType = 'salary' | 'freelance' | 'business' | 'investment' | 'passive' | 'other';

export type IncomeFrequency =
    | 'weekly'
    | 'biweekly'
    | 'semimonthly'
    | 'monthly'
    | 'quarterly'
    | 'yearly'
    | 'one_time';

export type PaymentMethod =
    | 'direct_deposit'
    | 'bank_transfer'
    | 'cash'
    | 'card'
    | 'ewallet'
    | 'check'
    | 'other';

export type ExpenseCategory =
    | 'housing'
    | 'food'
    | 'transport'
    | 'utilities'
    | 'health'
    | 'entertainment'
    | 'shopping'
    | 'education'
    | 'savings'
    | 'other';

export interface CustomIncomeField {
    label: string;
    value: string;
}

export interface IncomeSource {
    id: number;
    name: string;
    type: IncomeType;
    amount: number;
    currency: string;
    frequency: IncomeFrequency;
    is_active: boolean;
    start_date: string | null;
    end_date: string | null;
    payer_name: string | null;
    payment_method: PaymentMethod | null;
    pay_day: number | null;
    tax_rate: number | null;
    notes: string | null;
    custom_fields: CustomIncomeField[];
    monthly_equivalent: number;
    net_monthly_equivalent: number;
    created_at: string | null;
    updated_at: string | null;
}

export interface IncomeSourcePayload {
    name: string;
    type: IncomeType;
    amount: number;
    currency: string;
    frequency: IncomeFrequency;
    is_active?: boolean;
    start_date?: string | null;
    end_date?: string | null;
}

export interface IncomeDetailsPayload {
    payer_name: string | null;
    payment_method: PaymentMethod | null;
    pay_day: number | null;
    tax_rate: number | null;
    notes: string | null;
    custom_fields: CustomIncomeField[];
}

export interface IncomeProjectionCurrencyTotal {
    currency: string;
    monthly_gross: number;
    monthly_net: number;
    annual_gross: number;
    annual_net: number;
    horizon_gross: number;
    horizon_net: number;
}

export interface IncomeProjectionSourceBreakdown {
    id: number;
    name: string;
    type: IncomeType;
    currency: string;
    frequency: IncomeFrequency;
    amount: number;
    tax_rate: number | null;
    monthly_gross: number;
    monthly_net: number;
    annual_gross: number;
    annual_net: number;
    horizon_gross: number;
    horizon_net: number;
}

export interface IncomeProjectionMonthCurrency {
    currency: string;
    gross: number;
    net: number;
}

export interface IncomeProjectionMonth {
    month: string;
    label: string;
    totals_by_currency: IncomeProjectionMonthCurrency[];
}

export interface IncomeProjectionResponse {
    data: {
        totals_by_currency: IncomeProjectionCurrencyTotal[];
        sources: IncomeProjectionSourceBreakdown[];
        timeline: IncomeProjectionMonth[];
    };
    meta: {
        timezone: string;
        as_of_date: string;
        months: number;
        active_sources_count: number;
        currencies: string[];
    };
}

export interface Expense {
    id: number;
    title: string;
    category: ExpenseCategory;
    amount: number;
    currency: string;
    expense_date: string;
    payment_method: PaymentMethod | null;
    notes: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface ExpensePayload {
    title: string;
    category: ExpenseCategory;
    amount: number;
    currency: string;
    expense_date?: string;
    payment_method?: PaymentMethod | null;
    notes?: string | null;
}

export interface ExpenseCurrencyTotal {
    currency: string;
    total: number;
}

export interface ExpenseCategoryTotal {
    category: ExpenseCategory;
    currency: string;
    total: number;
    count: number;
}

export interface ExpenseListResponse {
    data: Expense[];
    meta: {
        timezone: string;
        date: string | null;
        month: string | null;
        category: ExpenseCategory | null;
        count: number;
        totals_by_currency: ExpenseCurrencyTotal[];
        category_totals: ExpenseCategoryTotal[];
    };
}
