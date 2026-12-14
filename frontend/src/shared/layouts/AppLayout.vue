<script setup lang="ts">
import { ref } from 'vue';
import { RouterView } from 'vue-router';
import DesktopNav from '@/shared/components/navigation/DesktopNav.vue';
import MobileNav from '@/shared/components/navigation/MobileNav.vue';

const mobileOpen = ref(false);
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <RouterLink :to="{ name: 'dashboard' }" class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">
                        DP
                    </span>
                    <span class="text-base font-semibold text-slate-900">Daily Planner</span>
                </RouterLink>

                <DesktopNav />

                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden"
                    aria-label="Open navigation"
                    @click="mobileOpen = true"
                >
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                    </svg>
                </button>
            </div>
        </header>

        <MobileNav :open="mobileOpen" @close="mobileOpen = false" />

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <RouterView />
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto w-full max-w-6xl px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
                Daily Life Companion · Laravel API v1 · Vue 3
            </div>
        </footer>
    </div>
</template>
