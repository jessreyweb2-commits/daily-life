import type { DeadlineStatus, TaskPriority } from '@/modules/planner/tasks/types';

export const priorityOptions: { value: TaskPriority; label: string }[] = [
    { value: 'high', label: 'High priority' },
    { value: 'medium', label: 'Medium priority' },
    { value: 'low', label: 'Low priority' },
];

export const priorityStyles: Record<TaskPriority, { label: string; badge: string }> = {
    high: { label: 'High', badge: 'wnb-badge-error' },
    medium: { label: 'Medium', badge: 'wnb-badge-warning' },
    low: { label: 'Low', badge: 'wnb-badge-neutral' },
};

export const deadlineStyles: Record<
    DeadlineStatus,
    { label: string; badge: string; border: string }
> = {
    overdue: {
        label: 'Overdue',
        badge: 'wnb-badge-error',
        border: '',
    },
    due_today: {
        label: 'Due today',
        badge: 'wnb-badge-warning',
        border: '',
    },
    upcoming: {
        label: 'Upcoming',
        badge: 'wnb-badge-neutral',
        border: '',
    },
    completed: {
        label: 'Completed',
        badge: 'wnb-badge-success',
        border: '',
    },
    none: {
        label: 'No deadline',
        badge: 'wnb-badge-neutral',
        border: '',
    },
};
