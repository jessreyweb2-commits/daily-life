<script setup lang="ts">
import { ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';

const range = ref<'7d' | '30d' | '90d'>('30d');
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Admin Portal · Aggregate Only"
            title="Activity Reports"
            subtitle="Platform-wide aggregate activity summaries without exposing private user content."
        >
            <template #actions>
                <div
                    class="inline-flex rounded-xl border p-1"
                    style="background-color: var(--wnb-surface); border-color: var(--wnb-border)"
                >
                    <button
                        v-for="opt in (['7d', '30d', '90d'] as const)"
                        :key="opt"
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold uppercase"
                        :style="
                            range === opt
                                ? {
                                      backgroundColor: 'var(--wnb-primary)',
                                      color: 'var(--wnb-primary-fg)',
                                  }
                                : { color: 'var(--wnb-text-muted)' }
                        "
                        @click="range = opt"
                    >
                        {{ opt }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <section class="wnb-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4" style="border-color: var(--wnb-border)">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Aggregate Platform Metrics ({{ range.toUpperCase() }})
                </h2>
                <StatusBadge tone="success">Private content masked</StatusBadge>
            </div>

            <AppState
                class="mt-5"
                variant="empty"
                title="Aggregate reporting API not yet implemented"
                message="The reserved Reports backend module (backend/app/Modules/Reports) does not yet expose /api/v1/admin/activity-reports. Personal task descriptions, journal entries, and financial transactions remain strictly isolated."
            />
        </section>
    </div>
</template>
