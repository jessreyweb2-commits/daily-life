import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    AdaptiveQuestionListResponse,
    CheckInListResponse,
    CheckInPayload,
    MoodEntry,
    MoodEntryListResponse,
    MoodEntryPayload,
    MoodReflection,
    MoodValue,
    WellBeingCheckIn,
} from '@/modules/wellbeing/types';

export const moodEntryService = {
    async list(params?: {
        date?: string;
        month?: string;
        mood?: MoodValue;
        with_notes?: boolean;
    }): Promise<MoodEntryListResponse> {
        const { data } = await http.get<MoodEntryListResponse>('/well-being/mood-entries', {
            params: {
                ...(params?.date ? { date: params.date } : {}),
                ...(params?.month ? { month: params.month } : {}),
                ...(params?.mood ? { mood: params.mood } : {}),
                ...(params?.with_notes ? { with_notes: 1 } : {}),
            },
        });

        return data;
    },

    async create(payload: MoodEntryPayload): Promise<MoodEntry> {
        const { data } = await http.post<ApiResource<MoodEntry>>(
            '/well-being/mood-entries',
            payload,
        );

        return data.data;
    },

    async update(id: number, payload: Partial<MoodEntryPayload>): Promise<MoodEntry> {
        const { data } = await http.patch<ApiResource<MoodEntry>>(
            `/well-being/mood-entries/${id}`,
            payload,
        );

        return data.data;
    },

    async updateNotes(id: number, notes: string | null): Promise<MoodEntry> {
        const { data } = await http.patch<ApiResource<MoodEntry>>(
            `/well-being/mood-entries/${id}/notes`,
            { notes },
        );

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/well-being/mood-entries/${id}`);
    },
};

export const adaptiveQuestionService = {
    async list(mood?: MoodValue): Promise<AdaptiveQuestionListResponse> {
        const { data } = await http.get<AdaptiveQuestionListResponse>(
            '/well-being/adaptive-questions',
            {
                params: mood ? { mood } : undefined,
            },
        );

        return data;
    },

    async prompt(payload?: { mood?: MoodValue; answer?: string | null }): Promise<MoodReflection> {
        const { data } = await http.post<ApiResource<MoodReflection>>(
            '/well-being/adaptive-questions/prompt',
            payload ?? {},
        );

        return data.data;
    },

    async updateAnswer(id: number, answer: string | null): Promise<MoodReflection> {
        const { data } = await http.patch<ApiResource<MoodReflection>>(
            `/well-being/adaptive-questions/${id}`,
            { answer },
        );

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/well-being/adaptive-questions/${id}`);
    },
};

export const checkInService = {
    async list(): Promise<CheckInListResponse> {
        const { data } = await http.get<CheckInListResponse>('/well-being/check-ins');

        return data;
    },

    async create(payload: CheckInPayload): Promise<WellBeingCheckIn> {
        const { data } = await http.post<ApiResource<WellBeingCheckIn>>(
            '/well-being/check-ins',
            payload,
        );

        return data.data;
    },

    async update(id: number, payload: Partial<CheckInPayload>): Promise<WellBeingCheckIn> {
        const { data } = await http.patch<ApiResource<WellBeingCheckIn>>(
            `/well-being/check-ins/${id}`,
            payload,
        );

        return data.data;
    },

    async remove(id: number): Promise<void> {
        await http.delete(`/well-being/check-ins/${id}`);
    },
};
