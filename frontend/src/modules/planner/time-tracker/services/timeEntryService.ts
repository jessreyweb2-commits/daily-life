import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    StoreTimeEntryPayload,
    TimeEntry,
    TimeEntryListResponse,
    UpdateTimeEntryPayload,
} from '@/modules/planner/time-tracker/types';

export const timeEntryService = {
    async list(date?: string): Promise<TimeEntryListResponse> {
        const { data } = await http.get<TimeEntryListResponse>('/planner/time-entries', {
            params: date ? { date } : undefined,
        });

        return data;
    },

    async create(payload: StoreTimeEntryPayload): Promise<TimeEntry> {
        const { data } = await http.post<ApiResource<TimeEntry>>('/planner/time-entries', payload);

        return data.data;
    },

    async update(entryId: number, payload: UpdateTimeEntryPayload): Promise<TimeEntry> {
        const { data } = await http.patch<ApiResource<TimeEntry>>(
            `/planner/time-entries/${entryId}`,
            payload,
        );

        return data.data;
    },

    async remove(entryId: number): Promise<void> {
        await http.delete(`/planner/time-entries/${entryId}`);
    },
};
