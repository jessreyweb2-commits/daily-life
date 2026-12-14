<template>
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="max-w-md text-center">
            <p class="text-sm font-semibold text-indigo-600">404</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Page not found</h1>
            <p class="mt-2 text-sm text-slate-500">The page you are looking for does not exist.</p>
            <RouterLink
                :to="{ name: 'dashboard' }"
                class="mt-6 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
            >
                Back to dashboard
            </RouterLink>
        </div>
    </div>
</template>
