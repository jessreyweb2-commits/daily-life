<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { mainNavItems } from '@/shared/constants/navigation';
import { useAuthStore } from '@/modules/auth/stores/auth';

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
    await router.push({ name: 'login' });
}
</script>

<template>
    <nav class="hidden items-center gap-1 md:flex">
        <RouterLink
            v-for="item in visibleNavItems"
            :key="item.label"
            :to="item.to"
            class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
            active-class="bg-slate-100 text-slate-900"
        >
            {{ item.label }}
        </RouterLink>
    </nav>

    <div class="hidden items-center gap-3 md:flex">
        <div class="text-right">
            <p class="text-sm font-medium text-slate-900">{{ auth.user?.name }}</p>
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ auth.user?.role }}</p>
        </div>

        <button
            type="button"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            @click="handleLogout"
        >
            Sign out
        </button>
    </div>
</template>
