<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { mainNavItems } from '@/shared/constants/navigation';
import { useAuthStore } from '@/modules/auth/stores/auth';

defineProps<{ open: boolean }>();
const emit = defineEmits<{ close: [] }>();

const auth = useAuthStore();
const router = useRouter();

const visibleNavItems = computed(() =>
    mainNavItems.filter(
        (item) =>
            !item.roles ||
            (auth.user !== null && item.roles.includes(auth.user.role)),
    ),
);

async function handleLogout(): Promise<void> {
    await auth.logout();
    emit('close');
    await router.push({ name: 'login' });
}
</script>

<template>
    <Transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-100 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="open" class="fixed inset-0 z-40 md:hidden">
            <div class="absolute inset-0 bg-slate-900/40" @click="emit('close')" />

            <div class="absolute inset-y-0 right-0 flex w-72 max-w-full flex-col bg-white p-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold uppercase tracking-wide text-slate-500">Menu</span>
                    <button
                        type="button"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                        aria-label="Close navigation"
                        @click="emit('close')"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <nav class="mt-6 space-y-1">
                    <RouterLink
                        v-for="item in visibleNavItems"
                        :key="item.label"
                        :to="item.to"
                        class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        active-class="bg-slate-100 text-slate-900"
                        @click="emit('close')"
                    >
                        {{ item.label }}
                    </RouterLink>
                </nav>

                <div class="mt-auto space-y-3 border-t border-slate-200 pt-4">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ auth.user?.name }}</p>
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ auth.user?.role }}</p>
                    </div>

                    <button
                        type="button"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        @click="handleLogout"
                    >
                        Sign out
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
