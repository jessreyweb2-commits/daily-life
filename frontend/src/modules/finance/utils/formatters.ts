import type {
    ExpenseCategory,
    IncomeFrequency,
    IncomeType,
    PaymentMethod,
} from '@/modules/finance/types';

export const incomeTypeOptions: { value: IncomeType; label: string }[] = [
    { value: 'salary', label: 'Salary' },
    { value: 'freelance', label: 'Freelance' },
    { value: 'business', label: 'Business' },
    { value: 'investment', label: 'Investment' },
    { value: 'passive', label: 'Passive' },
    { value: 'other', label: 'Other' },
];

export const frequencyOptions: { value: IncomeFrequency; label: string }[] = [
    { value: 'weekly', label: 'Weekly' },
    { value: 'biweekly', label: 'Biweekly' },
    { value: 'semimonthly', label: 'Semimonthly' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'quarterly', label: 'Quarterly' },
    { value: 'yearly', label: 'Yearly' },
    { value: 'one_time', label: 'One-time' },
];

export const paymentMethodOptions: { value: PaymentMethod; label: string }[] = [
    { value: 'direct_deposit', label: 'Direct deposit' },
    { value: 'bank_transfer', label: 'Bank transfer' },
    { value: 'cash', label: 'Cash' },
    { value: 'card', label: 'Card' },
    { value: 'ewallet', label: 'E-wallet' },
    { value: 'check', label: 'Check' },
    { value: 'other', label: 'Other' },
];

export const expenseCategoryOptions: { value: ExpenseCategory; label: string }[] = [
    { value: 'housing', label: 'Housing' },
    { value: 'food', label: 'Food & dining' },
    { value: 'transport', label: 'Transport' },
    { value: 'utilities', label: 'Utilities' },
    { value: 'health', label: 'Health' },
    { value: 'entertainment', label: 'Entertainment' },
    { value: 'shopping', label: 'Shopping' },
    { value: 'education', label: 'Education' },
    { value: 'savings', label: 'Savings' },
    { value: 'other', label: 'Other' },
];

export const commonCurrencies = ['USD', 'PHP', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'SGD'];

export function formatMoney(amount: number, currency = 'USD'): string {
    const code = (currency || 'USD').toUpperCase();

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: code,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(amount);
    } catch {
        return `${code} ${amount.toFixed(2)}`;
    }
}

export function labelFor<T extends string>(
    options: { value: T; label: string }[],
    value: T | null | undefined,
): string {
    if (!value) {
        return 'Not set';
    }

    return options.find((option) => option.value === value)?.label ?? value;
}

export function currentMonthInTimezone(timezone?: string | null): string {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: timezone || undefined,
        year: 'numeric',
        month: '2-digit',
    }).formatToParts(new Date());

    const year = parts.find((p) => p.type === 'year')?.value ?? '2026';
    const month = parts.find((p) => p.type === 'month')?.value ?? '01';

    return `${year}-${month}`;
}
