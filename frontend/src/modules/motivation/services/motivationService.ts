import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    DailyAffirmation,
    DailyQuote,
    DynamicAffirmation,
    DynamicAffirmationListResponse,
    DynamicContext,
} from '@/modules/motivation/types';

export const dailyAffirmationService = {
    async today(): Promise<DailyAffirmation> {
        const { data } = await http.get<ApiResource<DailyAffirmation>>(
            '/motivation/affirmations/today',
        );

        return data.data;
    },

    async list(favoritesOnly = false): Promise<DailyAffirmation[]> {
        const { data } = await http.get<ApiResource<DailyAffirmation[]>>(
            '/motivation/affirmations',
            { params: favoritesOnly ? { favorites: 1 } : undefined },
        );

        return data.data;
    },

    async update(
        id: number,
        payload: { acknowledged?: boolean; is_favorite?: boolean },
    ): Promise<DailyAffirmation> {
        const { data } = await http.patch<ApiResource<DailyAffirmation>>(
            `/motivation/affirmations/${id}`,
            payload,
        );

        return data.data;
    },
};

export const dynamicAffirmationService = {
    async list(params?: {
        context?: DynamicContext;
        favorites?: boolean;
    }): Promise<DynamicAffirmationListResponse> {
        const { data } = await http.get<DynamicAffirmationListResponse>(
            '/motivation/dynamic-affirmations',
            {
                params: {
                    ...(params?.context ? { context: params.context } : {}),
                    ...(params?.favorites ? { favorites: 1 } : {}),
                },
            },
        );

        return data;
    },

    async generate(payload: {
        context: DynamicContext;
        custom_cue?: string | null;
    }): Promise<DynamicAffirmation> {
        const { data } = await http.post<ApiResource<DynamicAffirmation>>(
            '/motivation/dynamic-affirmations/generate',
            payload,
        );

        return data.data;
    },

    async create(payload: {
        context: DynamicContext;
        text: string;
        custom_cue?: string | null;
    }): Promise<DynamicAffirmation> {
        const { data } = await http.post<ApiResource<DynamicAffirmation>>(
            '/motivation/dynamic-affirmations',
            payload,
        );

        return data.data;
    },

    async update(
        id: number,
        payload: {
            context?: DynamicContext;
            text?: string;
            custom_cue?: string | null;
            is_favorite?: boolean;
        },
    ): Promise<DynamicAffirmation> {
        const { data } = await http.patch<ApiResource<DynamicAffirmation>>(
            `/motivation/dynamic-affirmations/${id}`,
            payload,
        );

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/motivation/dynamic-affirmations/${id}`);
    },
};

export const dailyQuoteService = {
    async today(): Promise<DailyQuote> {
        const { data } = await http.get<ApiResource<DailyQuote>>('/motivation/quotes/today');

        return data.data;
    },

    async list(favoritesOnly = false): Promise<DailyQuote[]> {
        const { data } = await http.get<ApiResource<DailyQuote[]>>('/motivation/quotes', {
            params: favoritesOnly ? { favorites: 1 } : undefined,
        });

        return data.data;
    },

    async update(id: number, payload: { is_favorite: boolean }): Promise<DailyQuote> {
        const { data } = await http.patch<ApiResource<DailyQuote>>(
            `/motivation/quotes/${id}`,
            payload,
        );

        return data.data;
    },
};
