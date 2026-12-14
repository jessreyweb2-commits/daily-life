<script setup lang="ts">
export type NavIconName =
    | 'home'
    | 'planner'
    | 'tasks'
    | 'calendar'
    | 'focus'
    | 'development'
    | 'finance'
    | 'reflections'
    | 'statistics'
    | 'settings'
    | 'overview'
    | 'users'
    | 'activity'
    | 'reports'
    | 'audit'
    | 'sun'
    | 'moon'
    | 'plus'
    | 'search'
    | 'lock'
    | 'logout';

withDefaults(
    defineProps<{
        name: NavIconName;
        sizeClass?: string;
    }>(),
    {
        sizeClass: 'h-4 w-4',
    },
);
</script>

<template>
    <svg
        :class="sizeClass"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <template v-if="name === 'home'">
            <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
        </template>
        <template v-else-if="name === 'planner'">
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M8 9h8M8 13h8M8 17h5" />
        </template>
        <template v-else-if="name === 'tasks'">
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M8 12l2.5 2.5L16 9" />
        </template>
        <template v-else-if="name === 'calendar'">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18" />
        </template>
        <template v-else-if="name === 'focus'">
            <circle cx="12" cy="12" r="9" />
            <circle cx="12" cy="12" r="4" />
            <circle cx="12" cy="12" r="1" fill="currentColor" />
        </template>
        <template v-else-if="name === 'development'">
            <path d="M4 19h16M6 15l4-4 3 3 5-6" />
            <path d="M15 8h3v3" />
        </template>
        <template v-else-if="name === 'finance'">
            <rect x="3" y="6" width="18" height="12" rx="2" />
            <path d="M3 10h18M7 14h4" />
        </template>
        <template v-else-if="name === 'reflections'">
            <path d="M6 4h11a2 2 0 0 1 2 2v14l-5-3-5 3-3-2V4z" />
        </template>
        <template v-else-if="name === 'statistics'">
            <path d="M5 20V14M10 20V8M15 20V11M20 20V4" />
        </template>
        <template v-else-if="name === 'settings'">
            <circle cx="12" cy="12" r="3" />
            <path
                d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3h.1a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8v.1a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1z"
            />
        </template>
        <template v-else-if="name === 'overview'">
            <rect x="3" y="3" width="8" height="8" rx="1.5" />
            <rect x="13" y="3" width="8" height="8" rx="1.5" />
            <rect x="3" y="13" width="8" height="8" rx="1.5" />
            <rect x="13" y="13" width="8" height="8" rx="1.5" />
        </template>
        <template v-else-if="name === 'users'">
            <circle cx="9" cy="8" r="3.5" />
            <path d="M3 20c0-3.2 2.7-5 6-5s6 1.8 6 5" />
            <circle cx="17" cy="9" r="2.5" />
            <path d="M16.5 15c2.2.3 4.5 1.7 4.5 5" />
        </template>
        <template v-else-if="name === 'activity'">
            <path d="M3 12h4l3-7 4 14 3-7h4" />
        </template>
        <template v-else-if="name === 'reports'">
            <path d="M4 5h16v11H7l-3 3V5z" />
        </template>
        <template v-else-if="name === 'audit'">
            <path d="M7 3h10l3 3v15H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />
            <path d="M9 10h7M9 14h7M9 18h4" />
        </template>
        <template v-else-if="name === 'sun'">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </template>
        <template v-else-if="name === 'moon'">
            <path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z" />
        </template>
        <template v-else-if="name === 'plus'">
            <path d="M12 5v14M5 12h14" />
        </template>
        <template v-else-if="name === 'search'">
            <circle cx="11" cy="11" r="7" />
            <path d="M20 20l-3.5-3.5" />
        </template>
        <template v-else-if="name === 'lock'">
            <rect x="5" y="11" width="14" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
        </template>
        <template v-else-if="name === 'logout'">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
        </template>
    </svg>
</template>
