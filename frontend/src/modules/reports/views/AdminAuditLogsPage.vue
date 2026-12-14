<script setup lang="ts">
import { ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';

const search = ref('');
const eventCategory = ref<'all' | 'auth' | 'system' | 'reports'>('all');
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Admin Portal · Read-Only Compliance"
            title="Audit Logs"
            subtitle="Immutable administrative activity trail, login history, and report-viewing records."
        >
            <template #actions>
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search logs, actors, actions..."
                    aria-label="Search audit logs"
                    class="wnb-input px-3 py-2 text-sm"
                >
                <select v-model="eventCategory" aria-label="Event category" class="wnb-input px-3 py-2 text-sm">
                    <option value="all">All Security & Auth</option>
                    <option value="auth">Authentication</option>
                    <option value="system">System Operations</option>
                    <option value="reports">Report Resolutions</option>
                </select>
            </template>
        </PageHeader>

        <section class="wnb-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4" style="border-color: var(--wnb-border)">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Administrative Audit Trail
                </h2>
                <StatusBadge tone="neutral">Read-only monitor</StatusBadge>
            </div>

            <AppState
                class="mt-5"
                variant="empty"
                title="Audit log API not yet implemented"
                message="The backend does not yet provide an administrative audit log feed. This read-only monitor will display recorded admin events once approved."
            />
        </section>
    </div>
</template>
