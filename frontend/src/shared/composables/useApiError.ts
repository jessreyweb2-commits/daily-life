import { ref } from 'vue';
import { normalizeApiError, type NormalizedApiError } from '@/services/apiError';

export function useApiError() {
    const error = ref<NormalizedApiError | null>(null);

    function setError(cause: unknown): void {
        error.value = normalizeApiError(cause);
    }

    function clearError(): void {
        error.value = null;
    }

    function fieldError(field: string): string | undefined {
        return error.value?.errors[field]?.[0];
    }

    return { error, setError, clearError, fieldError };
}
