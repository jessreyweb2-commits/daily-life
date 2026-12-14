import { http } from '@/services/apiClient';
import type { HealthResponse } from '@/shared/types/api';

export async function fetchHealth(): Promise<HealthResponse> {
    const { data } = await http.get<HealthResponse>('/health');

    return data;
}
