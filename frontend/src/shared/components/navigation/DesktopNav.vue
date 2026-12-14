<script setup lang="ts">
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import WnbLogo from '@/shared/components/ui/WnbLogo.vue';
import { mainNavItems } from '@/shared/constants/navigation';
import { useThemeStore } from '@/shared/stores/theme';
import { useAuthStore } from '@/modules/auth/stores/auth';

const auth = useAuthStore();
const theme = useThemeStore();
const route = useRoute();
const router = useRouter();

const visibleNavItems = computed(() =>
    mainNavItems.filter(
        (item) => auth.user !== null && item.roles.includes(auth.user.role),
    ),
);

const userInitials = computed(() => {
    const name = auth.user?.name?.trim() || 'W';
    const parts = name.split(/\s+/);

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
});

function isItemActive(item: (typeof visibleNavItems.value)[number]): boolean {
    if (typeof item.to === 'object' && item.to !== null && 'name' in item.to) {
        const targetName = String(item.to.name);
        const currentName = String(route.name ?? '');

        if (targetName === currentName) {
            return true;
        }

        if (targetName === 'daily-plan' && (currentName === 'deadlines' || currentName === 'time-tracker')) {
            return true;
        }

        if (targetName === 'time-tools-pomodoro' && currentName.startsWith('time-tools')) {
            return true;
        }

        if (targetName === 'motivation' && currentName.startsWith('motivation')) {
            return true;
        }

        if (targetName === 'finance' && currentName.startsWith('finance')) {
            return true;
        }

        if (targetName === 'wellbeing' && currentName.startsWith('wellbeing')) {
            return true;
        }
    }

    return false;
}

async function handleLogout(): Promise<void> {
    await auth.logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <aside
        class="hidden w-64 shrink-0 border-r lg:flex lg:flex-col lg:justify-between"
        style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
    >
        <div class="flex flex-col gap-5 p-4">
            <RouterLink :to="{ name: auth.isAdmin ? 'admin-overview' : 'dashboard' }" class="px-1 pt-1">
                <WnbLogo :subtitle="auth.isAdmin ? 'Admin Portal' : undefined" />
            </RouterLink>

            <div
                class="flex items-center gap-3 rounded-xl border px-3 py-2.5"
                style="background-color: var(--wnb-bg); border-color: var(--wnb-border)"
            >
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                    style="background-color: var(--wnb-primary); color: var(--wnb-primary-fg)"
                >
                    {{ userInitials }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold" style="color: var(--wnb-text)">
                        {{ auth.user?.name }}
                    </p>
                    <p class="truncate text-xs" style="color: var(--wnb-text-muted)">
                        {{ auth.isAdmin ? 'System Administrator' : 'Personal Planner' }}
                    </p>
                </div>
            </div>

            <nav class="space-y-1" aria-label="Primary sidebar navigation">
                <RouterLink
                    v-for="item in visibleNavItems"
                    :key="item.label"
                    :to="item.to"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                    :style="
                        isItemActive(item)
                            ? {
                                  backgroundColor: 'var(--wnb-primary)',
                                  color: 'var(--wnb-primary-fg)',
                              }
                            : {
                                  color: 'var(--wnb-text)',
                              }
                    "
                >
                    <NavIcon :name="item.icon" size-class="h-4 w-4 shrink-0" />
                    <span class="truncate">{{ item.label }}</span>
                </RouterLink>
            </nav>
        </div>

        <div
            class="space-y-2 border-t p-4"
            style="border-color: var(--wnb-border)"
        >
            <button
                type="button"
                class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-xs font-semibold transition hover:opacity-85"
                style="
                    background-color: var(--wnb-bg);
                    border-color: var(--wnb-border);
                    color: var(--wnb-text);
                "
                @click="theme.toggleTheme()"
            >
                <span class="flex items-center gap-2">
                    <NavIcon :name="theme.isDark ? 'moon' : 'sun'" size-class="h-4 w-4" />
                    {{ theme.isDark ? 'Dark theme' : 'Light theme' }}
                </span>
                <span style="color: var(--wnb-text-muted)">Switch</span>
            </button>

            <button
                type="button"
                class="flex w-full items-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium transition hover:opacity-85"
                style="
                    background-color: var(--wnb-surface);
                    border-color: var(--wnb-border);
                    color: var(--wnb-text);
                "
                @click="handleLogout"
            >
                <NavIcon name="logout" size-class="h-4 w-4" />
                <span>Sign out</span>
            </button>
        </div>
    </aside>
</template>
