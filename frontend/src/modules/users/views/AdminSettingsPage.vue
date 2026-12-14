<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { type ThemePreference, useThemeStore } from '@/shared/stores/theme';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { formatDateTimeInTimezone } from '@/modules/planner/utils/dateFormat';

const auth = useAuthStore();
const theme = useThemeStore();
const router = useRouter();
const signingOut = ref(false);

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

const initials = computed(() => {
    const name = auth.user?.name?.trim() || 'A';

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
            eyebrow="Admin Portal"
            title="Admin Settings"
            subtitle="Manage administrator profile, session security status, and WhtNBlck theme preferences."
        >
            <template #actions>
                <BaseButton variant="secondary" :loading="signingOut" @click="signOut">
                    Sign out
                </BaseButton>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="wnb-card p-6">
                <div class="flex items-center gap-4 border-b pb-5" style="border-color: var(--wnb-border)">
                    <span
                        class="flex h-12 w-12 items-center justify-center rounded-full text-sm font-bold"
                        style="background-color: var(--wnb-primary); color: var(--wnb-primary-fg)"
                    >
                        {{ initials }}
                    </span>
                    <div>
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            {{ auth.user?.name }}
                        </h2>
                        <p class="text-sm" style="color: var(--wnb-text-muted)">
                            {{ auth.user?.email }}
                        </p>
                    </div>
                </div>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt style="color: var(--wnb-text-muted)">Role</dt>
                        <dd><StatusBadge tone="primary">System Administrator</StatusBadge></dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt style="color: var(--wnb-text-muted)">Session Auth</dt>
                        <dd><StatusBadge tone="success">Sanctum Active</StatusBadge></dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt style="color: var(--wnb-text-muted)">Account Created</dt>
                        <dd style="color: var(--wnb-text)">
                            {{
                                auth.user?.created_at
                                    ? formatDateTimeInTimezone(auth.user.created_at, auth.user.timezone)
                                    : '—'
                            }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="wnb-card p-6">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Appearance & Theme Preferences
                </h2>
                <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                    Consistent across all Admin Portal and User interfaces.
                </p>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <button
                        v-for="option in themeOptions"
                        :key="option.value"
                        type="button"
                        class="rounded-xl border p-3.5 text-left transition"
                        :class="option.preview"
                        :style="
                            theme.preference === option.value
                                ? { outline: '2px solid var(--wnb-primary)', outlineOffset: '2px' }
                                : undefined
                        "
                        @click="theme.setTheme(option.value)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold">{{ option.title }}</span>
                            <NavIcon
                                :name="option.value === 'dark' ? 'moon' : 'sun'"
                                size-class="h-3.5 w-3.5"
                            />
                        </div>
                        <p class="mt-1 text-[11px] opacity-75">{{ option.detail }}</p>
                    </button>
                </div>

                <p class="mt-4 text-xs" style="color: var(--wnb-text-muted)">
                    Security controls such as password rotation, 2FA enrollment, and multi-session revocation require dedicated backend endpoints before activation.
                </p>
            </section>
        </div>
    </div>
</template>
