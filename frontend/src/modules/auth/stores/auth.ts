import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { authService } from '@/modules/auth/services/authService';
import type { LoginPayload, RegisterPayload, User } from '@/shared/types/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const loading = ref(false);
    const initialized = ref(false);

    const isAuthenticated = computed(() => user.value !== null);
    const isAdmin = computed(() => user.value?.role === 'admin');
    const needsOnboarding = computed(
        () =>
            user.value !== null &&
            user.value.role === 'user' &&
            !user.value.onboarding_completed_at,
    );

    function setUser(nextUser: User): void {
        user.value = nextUser;
        initialized.value = true;
    }

    async function fetchUser(): Promise<void> {
        try {
            user.value = await authService.me();
        } catch {
            user.value = null;
        } finally {
            initialized.value = true;
        }
    }

    async function login(payload: LoginPayload): Promise<void> {
        loading.value = true;

        try {
            user.value = await authService.login(payload);
            initialized.value = true;
        } finally {
            loading.value = false;
        }
    }

    async function register(payload: RegisterPayload): Promise<void> {
        loading.value = true;

        try {
            user.value = await authService.register(payload);
            initialized.value = true;
        } finally {
            loading.value = false;
        }
    }

    async function logout(): Promise<void> {
        loading.value = true;

        try {
            await authService.logout();
        } finally {
            user.value = null;
            initialized.value = true;
            loading.value = false;
        }
    }

    return {
        user,
        loading,
        initialized,
        isAuthenticated,
        isAdmin,
        needsOnboarding,
        setUser,
        fetchUser,
        login,
        register,
        logout,
    };
});
