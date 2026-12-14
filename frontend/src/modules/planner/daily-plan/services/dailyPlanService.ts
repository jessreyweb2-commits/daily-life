import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type { DailyPlan, DailyPlanItemPayload } from '@/modules/planner/daily-plan/types';

export const dailyPlanService = {
    async today(): Promise<DailyPlan> {
        const { data } = await http.get<ApiResource<DailyPlan>>('/planner/daily-plan/today');

        return data.data;
    },

    async addItem(payload: DailyPlanItemPayload): Promise<DailyPlan> {
        const { data } = await http.post<ApiResource<DailyPlan>>(
            '/planner/daily-plan/today/items',
            payload,
        );

        return data.data;
    },

    async updateItem(itemId: number, payload: DailyPlanItemPayload): Promise<DailyPlan> {
        const { data } = await http.put<ApiResource<DailyPlan>>(
            `/planner/daily-plan/today/items/${itemId}`,
            payload,
        );

        return data.data;
    },

    async deleteItem(itemId: number): Promise<DailyPlan> {
        const { data } = await http.delete<ApiResource<DailyPlan>>(
            `/planner/daily-plan/today/items/${itemId}`,
        );

        return data.data;
    },
};
