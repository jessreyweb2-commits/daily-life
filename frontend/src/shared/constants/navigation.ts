import type { RouteLocationRaw } from 'vue-router';
import type { UserRole } from '@/shared/types/api';

export interface NavItem {
    label: string;
    to: RouteLocationRaw;
    roles?: UserRole[];
}

export const mainNavItems: NavItem[] = [
    { label: 'Dashboard', to: { name: 'dashboard' } },
    { label: 'Daily Plan', to: { name: 'daily-plan' }, roles: ['user'] },
    { label: 'Tasks', to: { name: 'tasks' }, roles: ['user'] },
    { label: 'Deadlines', to: { name: 'deadlines' }, roles: ['user'] },
    { label: 'Time Tracker', to: { name: 'time-tracker' }, roles: ['user'] },
    { label: 'Time Tools', to: { name: 'time-tools' }, roles: ['user'] },
    { label: 'Motivation', to: { name: 'motivation' }, roles: ['user'] },
];
