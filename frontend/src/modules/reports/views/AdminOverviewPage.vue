<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import NavIcon from '@/shared/components/ui/NavIcon.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatCard from '@/shared/components/ui/StatCard.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';
import { useAuthStore } from '@/modules/auth/stores/auth';
import { fetchHealth } from '@/modules/dashboard/services/healthService';

const auth = useAuthStore();
const loading = ref(true);
const apiStatus = ref<'online' | 'offline'>('offline');
const latencyMs = ref<number | null>(null);
const healthTime = ref<string>('—');
const apiVersion = ref<string>('v1');

const privacyBoundaries = [
    { area: 'Planner & Tasks (A01–A07)', policy: 'Admin read-only policy · role:user routes' },
    { area: 'Time Tools (B01–B03)', policy: 'Owner-only · role:user routes' },
    { area: 'Motivation (C01–C03)', policy: 'Owner-only · role:user routes' },
    { area: 'Finance (D01–D04)', policy: 'Strictly private · admin read & write denied' },
    { area: 'Personal Well-being (E01–E04)', policy: 'Strictly private · admin read & write denied' },
];

async function checkHealth(): Promise<void> {
    loading.value = true;
    const started = performance.now();

    try {
        const health = await fetchHealth();
        latencyMs.value = Math.round(performance.now() - started);
        apiStatus.value = 'online';
        apiVersion.value = health.api;
        healthTime.value = new Date(health.time).toLocaleString();
    } catch {
        apiStatus.value = 'offline';
        latencyMs.value = null;
        healthTime.value = 'Unavailable';
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    void checkHealth();
});
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Admin Portal"
            title="Admin Overview"
            subtitle="System health, operational status, and role privacy boundaries."
        >
            <template #actions>
                <StatusBadge :tone="apiStatus === 'online' ? 'success' : 'error'">
                    {{ apiStatus === 'online' ? 'API Operational' : 'API Offline' }}
                </StatusBadge>
                <BaseButton variant="secondary" @click="checkHealth">Refresh Metrics</BaseButton>
            </template>
        </PageHeader>

        <AppState
            v-if="loading"
            variant="loading"
            title="Checking platform health"
            message="Contacting /api/v1/health…"
        />

        <template v-else>
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="API Health Status"
                    :value="apiStatus === 'online' ? 'Operational' : 'Offline'"
                    :detail="`Endpoint: /api/${apiVersion}/health`"
                    :tone="apiStatus === 'online' ? 'success' : 'error'"
                />

                <StatCard
                    label="API Response Latency"
                    :value="latencyMs !== null ? `${latencyMs} ms` : '—'"
                    :detail="`Last checked: ${healthTime}`"
                />

                <StatCard
                    label="Authenticated Admin"
                    :value="auth.user?.name || 'Administrator'"
                    :detail="auth.user?.email || 'Active Sanctum session'"
                />

                <StatCard
                    label="Approved Scope"
                    value="21 / 21 Features"
                    detail="Groups A–E active; Admin reporting endpoints pending"
                />
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <article class="wnb-card p-6">
                    <div class="flex items-center gap-2">
                        <NavIcon name="lock" size-class="h-4 w-4" style="color: var(--wnb-text)" />
                        <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                            Privacy & Access Boundaries
                        </h2>
                    </div>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Administrators monitor operations without unrestricted access to personal user records.
                    </p>

                    <ul class="mt-4 divide-y text-sm" style="border-color: var(--wnb-border)">
                        <li
                            v-for="item in privacyBoundaries"
                            :key="item.area"
                            class="flex flex-wrap items-center justify-between gap-2 py-3"
                        >
                            <span class="font-medium" style="color: var(--wnb-text)">{{ item.area }}</span>
                            <StatusBadge tone="neutral">{{ item.policy }}</StatusBadge>
                        </li>
                    </ul>
                </article>

                <article class="wnb-card p-6">
                    <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                        Administrative Modules Status
                    </h2>
                    <p class="mt-1 text-xs" style="color: var(--wnb-text-muted)">
                        Backend endpoints for user directory, aggregate reports, support tickets, and audit logs remain in reserved backend scaffolds.
                    </p>

                    <div class="mt-4 space-y-2.5 text-sm">
                        <RouterLink
                            :to="{ name: 'admin-users' }"
                            class="flex items-center justify-between rounded-xl border p-3 transition hover:opacity-80"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border); color: var(--wnb-text)"
                        >
                            <span class="font-medium">User Accounts (Read-only)</span>
                            <StatusBadge tone="neutral">Backend pending</StatusBadge>
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'admin-activity-reports' }"
                            class="flex items-center justify-between rounded-xl border p-3 transition hover:opacity-80"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border); color: var(--wnb-text)"
                        >
                            <span class="font-medium">Aggregate Activity Reports</span>
                            <StatusBadge tone="neutral">Backend pending</StatusBadge>
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'admin-user-reports' }"
                            class="flex items-center justify-between rounded-xl border p-3 transition hover:opacity-80"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border); color: var(--wnb-text)"
                        >
                            <span class="font-medium">User Support Reports</span>
                            <StatusBadge tone="neutral">Backend pending</StatusBadge>
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'admin-audit-logs' }"
                            class="flex items-center justify-between rounded-xl border p-3 transition hover:opacity-80"
                            style="background-color: var(--wnb-bg); border-color: var(--wnb-border); color: var(--wnb-text)"
                        >
                            <span class="font-medium">Audit Logs</span>
                            <StatusBadge tone="neutral">Backend pending</StatusBadge>
                        </RouterLink>
                    </div>
                </article>
            </section>
        </template>
    </div>
</template>
