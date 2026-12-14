<script setup lang="ts">
import { ref } from 'vue';
import { RouterView } from 'vue-router';
import DesktopNav from '@/shared/components/navigation/DesktopNav.vue';
import MobileNav from '@/shared/components/navigation/MobileNav.vue';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import WnbLogo from '@/shared/components/ui/WnbLogo.vue';
import { useThemeStore } from '@/shared/stores/theme';
import { useAuthStore } from '@/modules/auth/stores/auth';

const auth = useAuthStore();
const theme = useThemeStore();
const mobileOpen = ref(false);
</script>

<template>
    <div
        class="wnb-shell flex min-h-screen"
        style="background-color: var(--wnb-bg); color: var(--wnb-text)"
    >
        <DesktopNav />

        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="sticky top-0 z-30 flex items-center justify-between gap-4 border-b px-4 py-3 lg:hidden"
                style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
            >
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-lg border p-2 transition hover:opacity-80"
                        style="border-color: var(--wnb-border); color: var(--wnb-text)"
                        aria-label="Open navigation"
                        @click="mobileOpen = true"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                        </svg>
                    </button>

                    <RouterLink :to="{ name: auth.isAdmin ? 'admin-overview' : 'dashboard' }">
                        <WnbLogo size="sm" :subtitle="auth.isAdmin ? 'Admin Portal' : undefined" />
                    </RouterLink>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold"
                    style="
                        background-color: var(--wnb-bg);
                        border-color: var(--wnb-border);
                        color: var(--wnb-text);
                    "
                    aria-label="Toggle theme"
                    @click="theme.toggleTheme()"
                >
                    <NavIcon :name="theme.isDark ? 'moon' : 'sun'" size-class="h-4 w-4" />
                    <span class="hidden sm:inline">{{ theme.isDark ? 'Dark' : 'Light' }}</span>
                </button>
            </header>

            <MobileNav
                :open="mobileOpen"
                @close="mobileOpen = false"
                @open-menu="mobileOpen = true"
            />

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 pb-24 sm:px-6 md:pb-8 lg:px-8">
                <RouterView />
            </main>

            <footer
                class="hidden border-t md:block"
                style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
            >
                <div
                    class="mx-auto flex w-full max-w-6xl items-center justify-between px-4 py-3 text-xs sm:px-6 lg:px-8"
                    style="color: var(--wnb-text-muted)"
                >
                    <span>WhtNBlck · Daily Life Planner</span>
                    <span>Laravel API v1 · Vue 3</span>
                </div>
            </footer>
        </div>
    </div>
</template>
