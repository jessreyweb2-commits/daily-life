import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    Expense,
    ExpenseCategory,
    ExpenseListResponse,
    ExpensePayload,
    IncomeDetailsPayload,
    IncomeProjectionResponse,
    IncomeSource,
    IncomeSourcePayload,
} from '@/modules/finance/types';

export const incomeSourceService = {
    async list(activeOnly?: boolean): Promise<IncomeSource[]> {
        const { data } = await http.get<ApiResource<IncomeSource[]>>('/finance/income-sources', {
            params: activeOnly === undefined ? undefined : { active: activeOnly ? 1 : 0 },
        });

        return data.data;
    },

    async create(payload: IncomeSourcePayload): Promise<IncomeSource> {
        const { data } = await http.post<ApiResource<IncomeSource>>(
            '/finance/income-sources',
            payload,
        );

        return data.data;
    },

    async update(id: number, payload: Partial<IncomeSourcePayload>): Promise<IncomeSource> {
        const { data } = await http.patch<ApiResource<IncomeSource>>(
            `/finance/income-sources/${id}`,
            payload,
        );

        return data.data;
    },

    async updateDetails(id: number, payload: IncomeDetailsPayload): Promise<IncomeSource> {
        const { data } = await http.patch<ApiResource<IncomeSource>>(
            `/finance/income-sources/${id}/details`,
            payload,
        );

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/finance/income-sources/${id}`);
    },
};

export const incomeProjectionService = {
    async get(params?: { months?: number; currency?: string }): Promise<IncomeProjectionResponse> {
        const { data } = await http.get<IncomeProjectionResponse>('/finance/income-projection', {
            params: {
                ...(params?.months ? { months: params.months } : {}),
                ...(params?.currency ? { currency: params.currency } : {}),
            },
        });

        return data;
    },
};

export const expenseService = {
    async list(params?: {
        date?: string;
        month?: string;
        category?: ExpenseCategory;
        all?: boolean;
    }): Promise<ExpenseListResponse> {
        const { data } = await http.get<ExpenseListResponse>('/finance/expenses', {
            params: {
                ...(params?.date ? { date: params.date } : {}),
                ...(params?.month ? { month: params.month } : {}),
                ...(params?.category ? { category: params.category } : {}),
                ...(params?.all ? { all: 1 } : {}),
            },
        });

        return data;
    },

    async create(payload: ExpensePayload): Promise<Expense> {
        const { data } = await http.post<ApiResource<Expense>>('/finance/expenses', payload);

        return data.data;
    },

    async update(id: number, payload: Partial<ExpensePayload>): Promise<Expense> {
        const { data } = await http.patch<ApiResource<Expense>>(`/finance/expenses/${id}`, payload);

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/finance/expenses/${id}`);
    },
};
