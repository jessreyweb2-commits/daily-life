<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import {
    type DensityPreference,
    type ThemePreference,
    useThemeStore,
} from '@/shared/stores/theme';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatDateTimeInTimezone } from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const theme = useThemeStore();
const router = useRouter();
const signingOut = ref(false);

const sections = [
    { id: 'profile', label: 'User Profile' },
    { id: 'appearance', label: 'Appearance & Theme' },
    { id: 'security', label: 'Privacy & Security' },
] as const;

const activeSection = ref<(typeof sections)[number]['id']>('profile');

const themeOptions: { value: ThemePreference; title: string; detail: string; preview: string }[] = [
    {
        value: 'light',
        title: 'Light Theme',
        detail: '#FFFFFF, #F7F7F7',
        preview: 'bg-[#FFFFFF] text-[#171717] border-[#E5E5E5]',
    },
    {
        value: 'dark',
        title: 'Dark Theme',
        detail: '#111111, #1C1C1C',
        preview: 'bg-[#111111] text-[#F5F5F5] border-[#333333]',
    },
    {
        value: 'system',
        title: 'System Default',
        detail: 'Auto-sync with OS',
        preview: 'bg-[#EEEEEE] text-[#171717] border-[#D4D4D4]',
    },
];

const densityOptions: { value: DensityPreference; label: string }[] = [
    { value: 'comfortable', label: 'Comfortable' },
    { value: 'compact', label: 'Compact' },
];

const initials = computed(() => {
    const name = auth.user?.name?.trim() || 'W';

    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase() ?? '')
        .join('');
});

async function signOut(): Promise<void> {
    signingOut.value = true;
    await auth.logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Account & Preferences"
            title="Settings"
            subtitle="Manage your WhtNBlck appearance, workspace preferences, and account details."
        >
            <template #actions>
                <BaseButton variant="secondary" :loading="signingOut" @click="signOut">
                    Sign out
                </BaseButton>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-[240px_1fr]">
            <aside class="wnb-card h-fit p-3">
                <nav class="space-y-1" aria-label="Settings sections">
                    <button
                        v-for="item in sections"
                        :key="item.id"
                        type="button"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm font-medium transition"
                        :style="
                            activeSection === item.id
                                ? {
                                      backgroundColor: 'var(--wnb-elevated)',
                                      color: 'var(--wnb-text)',
                                  }
                                : { color: 'var(--wnb-text-muted)' }
                        "
                        @click="activeSection = item.id"
                    >
                        <span>{{ item.label }}</span>
                    </button>
                </nav>
            </aside>

            <div class="space-y-6">
                <!-- User Profile -->
                <section v-if="activeSection === 'profile'" class="wnb-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-5" style="border-color: var(--wnb-border)">
                        <div class="flex items-center gap-4">
                            <span
                                class="flex h-14 w-14 items-center justify-center rounded-full text-base font-bold"
                                style="
                                    background-color: var(--wnb-primary);
                                    color: var(--wnb-primary-fg);
                                "
                            >
                                {{ initials }}
                            </span>
                            <div>
                                <h2 class="text-lg font-semibold" style="color: var(--wnb-text)">
                                    {{ auth.user?.name }}
                                </h2>
                                <p class="text-sm" style="color: var(--wnb-text-muted)">
                                    {{ auth.user?.email }}
                                </p>
                            </div>
                        </div>

                        <StatusBadge tone="success">Authenticated session</StatusBadge>
                    </div>

                    <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border p-4" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">Role</dt>
                            <dd class="mt-1 text-sm font-semibold capitalize" style="color: var(--wnb-text)">
                                {{ auth.user?.role }}
                            </dd>
                        </div>
                        <div class="rounded-xl border p-4" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">Stored IANA Timezone</dt>
                            <dd class="mt-1 text-sm font-semibold" style="color: var(--wnb-text)">
                                {{ auth.user?.timezone || 'UTC' }}
                            </dd>
                        </div>
                        <div class="rounded-xl border p-4" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">Onboarding Completed</dt>
                            <dd class="mt-1 text-sm font-semibold" style="color: var(--wnb-text)">
                                {{
                                    auth.user?.onboarding_completed_at
                                        ? formatDateTimeInTimezone(
                                              auth.user.onboarding_completed_at,
                                              auth.user.timezone,
                                          )
                                        : 'Bypassed / Pending'
                                }}
                            </dd>
                        </div>
                        <div class="rounded-xl border p-4" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <dt class="text-xs font-medium" style="color: var(--wnb-text-muted)">Member Since</dt>
                            <dd class="mt-1 text-sm font-semibold" style="color: var(--wnb-text)">
                                {{
                                    auth.user?.created_at
                                        ? formatDateTimeInTimezone(auth.user.created_at, auth.user.timezone)
                                        : '—'
                                }}
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-4 text-xs" style="color: var(--wnb-text-muted)">
                        Note: Profile name and timezone are configured during one-time onboarding (A01). Editing them post-onboarding requires an approved backend profile-settings endpoint.
                    </p>
                </section>

                <!-- Appearance & Theme -->
                <section v-if="activeSection === 'appearance'" class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Appearance & Theme
                    </h2>
                    <p class="mt-1 text-sm" style="color: var(--wnb-text-muted)">
                        Theme preferences apply immediately across all user and admin pages.
                    </p>

                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="option in themeOptions"
                            :key="option.value"
                            type="button"
                            class="rounded-xl border p-4 text-left transition"
                            :class="option.preview"
                            :style="
                                theme.preference === option.value
                                    ? { outline: '2px solid var(--wnb-primary)', outlineOffset: '2px' }
                                    : undefined
                            "
                            @click="theme.setTheme(option.value)"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold">{{ option.title }}</span>
                                <NavIcon
                                    :name="option.value === 'dark' ? 'moon' : 'sun'"
                                    size-class="h-4 w-4"
                                />
                            </div>
                            <p class="mt-1 text-xs opacity-75">{{ option.detail }}</p>
                        </button>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t pt-5" style="border-color: var(--wnb-border)">
                        <div>
                            <p class="text-sm font-medium" style="color: var(--wnb-text)">Interface Density</p>
                            <p class="text-xs" style="color: var(--wnb-text-muted)">
                                Choose spacing preference for cards and lists.
                            </p>
                        </div>
                        <div class="inline-flex rounded-lg border p-1" style="border-color: var(--wnb-border)">
                            <button
                                v-for="d in densityOptions"
                                :key="d.value"
                                type="button"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                                :style="
                                    theme.density === d.value
                                        ? {
                                              backgroundColor: 'var(--wnb-primary)',
                                              color: 'var(--wnb-primary-fg)',
                                          }
                                        : { color: 'var(--wnb-text-muted)' }
                                "
                                @click="theme.setDensity(d.value)"
                            >
                                {{ d.label }}
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Privacy & Security -->
                <section v-if="activeSection === 'security'" class="wnb-card p-6">
                    <div class="flex items-center gap-2">
                        <NavIcon name="lock" size-class="h-4 w-4" style="color: var(--wnb-text)" />
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Privacy & Security Architecture
                        </h2>
                    </div>

                    <ul class="mt-4 space-y-3 text-sm" style="color: var(--wnb-text)">
                        <li class="flex items-center justify-between rounded-xl border p-3.5" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <span>Authentication</span>
                            <StatusBadge tone="success">Sanctum SPA Cookie + CSRF</StatusBadge>
                        </li>
                        <li class="flex items-center justify-between rounded-xl border p-3.5" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <span>Personal Finance & Well-being Records</span>
                            <StatusBadge tone="success">Strictly Private (Owner Only)</StatusBadge>
                        </li>
                        <li class="flex items-center justify-between rounded-xl border p-3.5" style="background-color: var(--wnb-bg); border-color: var(--wnb-border)">
                            <span>Password Reset / 2FA / Data Export</span>
                            <StatusBadge tone="neutral">Pending Backend Approval</StatusBadge>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>
