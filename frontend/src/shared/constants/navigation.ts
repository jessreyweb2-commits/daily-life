import type { RouteLocationRaw } from 'vue-router';
import type { NavIconName } from '@/shared/components/ui/NavIcon.vue';
import type { UserRole } from '@/shared/types/api';

export interface NavItem {
    label: string;
    shortLabel?: string;
    icon: NavIconName;
    to: RouteLocationRaw;
    roles: UserRole[];
    mobilePrimary?: boolean;
}

export const mainNavItems: NavItem[] = [
    // User workspace (10 pages matching WhtNBlck design)
    {
        label: 'Home Dashboard',
        shortLabel: 'Home',
        icon: 'home',
        to: { name: 'dashboard' },
        roles: ['user'],
        mobilePrimary: true,
    },
    {
        label: 'My Planner',
        shortLabel: 'Planner',
        icon: 'planner',
        to: { name: 'daily-plan' },
        roles: ['user'],
        mobilePrimary: true,
    },
    {
        label: 'Task Management',
        shortLabel: 'Tasks',
        icon: 'tasks',
        to: { name: 'tasks' },
        roles: ['user'],
        mobilePrimary: true,
    },
    {
        label: 'Calendar',
        shortLabel: 'Calendar',
        icon: 'calendar',
        to: { name: 'calendar' },
        roles: ['user'],
    },
    {
        label: 'Focus',
        shortLabel: 'Focus',
        icon: 'focus',
        to: { name: 'time-tools-pomodoro' },
        roles: ['user'],
        mobilePrimary: true,
    },
    {
        label: 'Personal Development',
        shortLabel: 'Growth',
        icon: 'development',
        to: { name: 'motivation' },
        roles: ['user'],
    },
    {
        label: 'Finance',
        shortLabel: 'Finance',
        icon: 'finance',
        to: { name: 'finance' },
        roles: ['user'],
    },
    {
        label: 'Reflections',
        shortLabel: 'Reflect',
        icon: 'reflections',
        to: { name: 'wellbeing' },
        roles: ['user'],
    },
    {
        label: 'Statistics',
        shortLabel: 'Stats',
        icon: 'statistics',
        to: { name: 'statistics' },
        roles: ['user'],
    },
    {
        label: 'Settings',
        shortLabel: 'Settings',
        icon: 'settings',
        to: { name: 'settings' },
        roles: ['user'],
    },

    // Admin portal (6 pages matching WhtNBlck design)
    {
        label: 'Admin Overview',
        shortLabel: 'Overview',
        icon: 'overview',
        to: { name: 'admin-overview' },
        roles: ['admin'],
        mobilePrimary: true,
    },
    {
        label: 'User Accounts',
        shortLabel: 'Users',
        icon: 'users',
        to: { name: 'admin-users' },
        roles: ['admin'],
        mobilePrimary: true,
    },
    {
        label: 'Activity Reports',
        shortLabel: 'Activity',
        icon: 'activity',
        to: { name: 'admin-activity-reports' },
        roles: ['admin'],
        mobilePrimary: true,
    },
    {
        label: 'User Reports',
        shortLabel: 'Reports',
        icon: 'reports',
        to: { name: 'admin-user-reports' },
        roles: ['admin'],
    },
    {
        label: 'Audit Logs',
        shortLabel: 'Audit',
        icon: 'audit',
        to: { name: 'admin-audit-logs' },
        roles: ['admin'],
        mobilePrimary: true,
    },
    {
        label: 'Admin Settings',
        shortLabel: 'Settings',
        icon: 'settings',
        to: { name: 'admin-settings' },
        roles: ['admin'],
    },
];
