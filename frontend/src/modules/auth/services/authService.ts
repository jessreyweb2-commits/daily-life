import { http } from '@/services/apiClient';
import type { ApiResource, LoginPayload, RegisterPayload, User } from '@/shared/types/api';

export const authService = {
    async login(payload: LoginPayload): Promise<User> {
        const { data } = await http.post<ApiResource<User>>('/auth/login', payload);

        return data.data;
    },

    async register(payload: RegisterPayload): Promise<User> {
        const { data } = await http.post<ApiResource<User>>('/auth/register', payload);

        return data.data;
    },

    async me(): Promise<User> {
        const { data } = await http.get<ApiResource<User>>('/auth/me');

        return data.data;
    },

    async logout(): Promise<void> {
        await http.post('/auth/logout');
    },
};
