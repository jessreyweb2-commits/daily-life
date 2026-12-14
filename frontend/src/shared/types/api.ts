export type UserRole = 'admin' | 'user';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    timezone: string | null;
    onboarding_completed_at: string | null;
    email_verified_at: string | null;
    created_at: string | null;
}

export interface ApiResource<T> {
    data: T;
}

export interface ApiErrorResponse {
    message: string;
    errors?: Record<string, string[]>;
}

export interface HealthResponse {
    status: 'ok';
    app: string;
    api: string;
    time: string;
}

export interface LoginPayload {
    email: string;
    password: string;
    remember?: boolean;
}

export interface RegisterPayload {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export interface CompleteOnboardingPayload {
    name: string;
    timezone: string;
}
