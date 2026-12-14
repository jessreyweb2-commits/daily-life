import { http } from '@/services/apiClient';
import type { ApiResource, CompleteOnboardingPayload, User } from '@/shared/types/api';

export const onboardingService = {
    async complete(payload: CompleteOnboardingPayload): Promise<User> {
        const { data } = await http.post<ApiResource<User>>('/planner/onboarding/complete', payload);

        return data.data;
    },
};
