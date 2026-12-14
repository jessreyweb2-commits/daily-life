<script setup lang="ts">
import { ref } from 'vue';
import AppState from '@/shared/components/ui/AppState.vue';
import PageHeader from '@/shared/components/ui/PageHeader.vue';
import StatusBadge from '@/shared/components/ui/StatusBadge.vue';

const search = ref('');
const statusFilter = ref<'all' | 'active' | 'inactive'>('all');
</script>

<template>
    <div class="space-y-6">
        <PageHeader
            eyebrow="Admin Portal · Read-Only"
            title="User Accounts"
            subtitle="Oversight and verification of registered accounts. Personal planner records remain private."
        >
            <template #actions>
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search users by name or email..."
                    aria-label="Search users"
                    class="wnb-input px-3 py-2 text-sm"
                >
                <select v-model="statusFilter" aria-label="Filter by status" class="wnb-input px-3 py-2 text-sm">
                    <option value="all">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </template>
        </PageHeader>

        <section class="wnb-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4" style="border-color: var(--wnb-border)">
                <h2 class="text-base font-semibold" style="color: var(--wnb-text)">
                    Registered Account Directory
                </h2>
                <StatusBadge tone="neutral">Read-only access · No personal content</StatusBadge>
            </div>

            <AppState
                class="mt-5"
                variant="empty"
                title="Admin user-listing API not yet implemented"
                message="The reserved Users backend module (backend/app/Modules/Users) does not yet expose an approved /api/v1/admin/users endpoint. No mock user records are shown."
            />
        </section>
    </div>
</template>
