<script setup lang="ts">
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import WnbLogo from '@/shared/components/ui/WnbLogo.vue';
import { mainNavItems } from '@/shared/constants/navigation';
import { useThemeStore } from '@/shared/stores/theme';
import { useAuthStore } from '@/modules/auth/stores/auth';

defineProps<{ open: boolean }>();
const emit = defineEmits<{ close: []; openMenu: [] }>();

const auth = useAuthStore();
const theme = useThemeStore();
const route = useRoute();
const router = useRouter();

const visibleNavItems = computed(() =>
    mainNavItems.filter(
        (item) => auth.user !== null && item.roles.includes(auth.user.role),
    ),
);

const bottomNavItems = computed(() =>
    visibleNavItems.value.filter((item) => item.mobilePrimary).slice(0, 4),
);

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
        <div v-if="open" class="fixed inset-0 z-50 lg:hidden">
            <div class="absolute inset-0 bg-black/50" @click="emit('close')" />

            <div
                class="absolute inset-y-0 left-0 flex w-72 max-w-full flex-col border-r p-4 shadow-xl"
                style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
            >
                <div class="flex items-center justify-between">
                    <WnbLogo size="sm" :subtitle="auth.isAdmin ? 'Admin Portal' : undefined" />
                    <button
                        type="button"
                        class="rounded-lg p-2 transition hover:opacity-75"
                        style="color: var(--wnb-text-muted)"
                        aria-label="Close navigation"
                        @click="emit('close')"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <nav class="mt-5 flex-1 space-y-1 overflow-y-auto" aria-label="Mobile drawer navigation">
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
                                : { color: 'var(--wnb-text)' }
                        "
                        @click="emit('close')"
                    >
                        <NavIcon :name="item.icon" size-class="h-4 w-4 shrink-0" />
                        <span class="truncate">{{ item.label }}</span>
                    </RouterLink>
                </nav>

                <div class="mt-4 space-y-2 border-t pt-4" style="border-color: var(--wnb-border)">
                    <div class="px-1">
                        <p class="text-sm font-semibold" style="color: var(--wnb-text)">
                            {{ auth.user?.name }}
                        </p>
                        <p class="text-xs uppercase tracking-wide" style="color: var(--wnb-text-muted)">
                            {{ auth.user?.role }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-xs font-semibold"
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
                        class="flex w-full items-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium"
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
            </div>
        </div>
    </Transition>

    <nav
        class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t md:hidden"
        style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
        aria-label="Mobile bottom navigation"
    >
        <RouterLink
            v-for="item in bottomNavItems"
            :key="item.label"
            :to="item.to"
            class="flex flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium"
            :style="{
                color: isItemActive(item) ? 'var(--wnb-primary)' : 'var(--wnb-text-muted)',
            }"
        >
            <NavIcon :name="item.icon" size-class="h-4 w-4" />
            <span class="truncate">{{ item.shortLabel ?? item.label }}</span>
        </RouterLink>

        <button
            type="button"
            class="flex flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium"
            style="color: var(--wnb-text-muted)"
            @click="emit('openMenu')"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
            </svg>
            <span>More</span>
        </button>
    </nav>
</template>
