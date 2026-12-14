import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    StoreTaskPayload,
    Task,
    UpdateTaskPayload,
} from '@/modules/planner/tasks/types';

export const taskService = {
    async list(date?: string): Promise<Task[]> {
        const { data } = await http.get<ApiResource<Task[]>>('/planner/tasks', {
            params: date ? { date } : undefined,
        });

        return data.data;
    },

    async create(payload: StoreTaskPayload): Promise<Task> {
        const { data } = await http.post<ApiResource<Task>>('/planner/tasks', payload);

        return data.data;
    },

    async update(taskId: number, payload: UpdateTaskPayload): Promise<Task> {
        const { data } = await http.patch<ApiResource<Task>>(`/planner/tasks/${taskId}`, payload);

        return data.data;
    },

    async updateNotes(taskId: number, notes: string | null): Promise<Task> {
        const { data } = await http.put<ApiResource<Task>>(`/planner/tasks/${taskId}/notes`, {
            notes,
        });

        return data.data;
    },

    async remove(taskId: number): Promise<void> {
        await http.delete(`/planner/tasks/${taskId}`);
    },

    async deadlines(): Promise<Task[]> {
        const { data } = await http.get<ApiResource<Task[]>>('/planner/deadlines');

        return data.data;
    },
};
