<template>
    <div class="flex min-h-[60vh] items-center justify-center px-4">
        <div class="wnb-card max-w-md p-8 text-center">
            <p class="text-xs font-semibold uppercase tracking-widest" style="color: var(--wnb-text-muted)">
                404
            </p>
            <h1 class="mt-2 text-2xl font-bold" style="color: var(--wnb-text)">Page not found</h1>
            <p class="mt-2 text-sm" style="color: var(--wnb-text-muted)">
                The page you are looking for does not exist.
            </p>
            <RouterLink
                :to="{ name: 'dashboard' }"
                class="mt-6 inline-flex rounded-lg px-4 py-2 text-sm font-semibold transition hover:opacity-90"
                style="background-color: var(--wnb-primary); color: var(--wnb-primary-fg)"
            >
                Back to dashboard
            </RouterLink>
        </div>
    </div>
</template>
