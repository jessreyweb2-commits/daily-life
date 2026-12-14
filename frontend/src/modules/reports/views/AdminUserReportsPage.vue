<script setup lang="ts">
import { ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';

const search = ref('');
const category = ref('all');
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Admin Portal · Support"
            title="User Reports"
            subtitle="Inspect submitted bug reports, technical support requests, and user concerns."
        >
            <template #actions>
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search tickets or users..."
                    aria-label="Search reports"
                    class="wnb-input px-3 py-2 text-sm"
                >
                <select v-model="category" aria-label="Filter by category" class="wnb-input px-3 py-2 text-sm">
                    <option value="all">All Categories</option>
                    <option value="bug">Bug Report</option>
                    <option value="support">Tech Support</option>
                    <option value="security">Security / Privacy</option>
                </select>
            </template>
        </PageHeader>

        <section class="wnb-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4" style="border-color: var(--wnb-border)">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Support & Bug Queue
                </h2>
                <StatusBadge tone="neutral">Backend pending</StatusBadge>
            </div>

            <AppState
                class="mt-5"
                variant="empty"
                title="User support reports API not yet implemented"
                message="No support-ticket endpoint exists in the current backend scope. Once approved and implemented, submitted user reports will appear here."
            />
        </section>
    </div>
</template>
