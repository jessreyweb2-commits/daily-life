import axios, { type AxiosError } from 'axios';
import type { ApiErrorResponse } from '@/shared/types/api';

export interface NormalizedApiError {
    status: number | null;
    message: string;
    errors: Record<string, string[]>;
}

export function normalizeApiError(error: unknown): NormalizedApiError {
    if (axios.isAxiosError(error)) {
        const response = (error as AxiosError<ApiErrorResponse>).response;
        const payload = response?.data;

        return {
            status: response?.status ?? null,
            message: payload?.message ?? error.message ?? 'Something went wrong.',
            errors: payload?.errors ?? {},
        };
    }

    return {
        status: null,
        message: error instanceof Error ? error.message : 'Something went wrong.',
        errors: {},
    };
}
