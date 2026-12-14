import type { DeadlineStatus, TaskPriority } from '@/modules/planner/tasks/types';

export const priorityOptions: { value: TaskPriority; label: string }[] = [
    { value: 'high', label: 'High priority' },
    { value: 'medium', label: 'Medium priority' },
    { value: 'low', label: 'Low priority' },
];

export const priorityStyles: Record<TaskPriority, { label: string; badge: string }> = {
    high: { label: 'High', badge: 'bg-rose-100 text-rose-700' },
    medium: { label: 'Medium', badge: 'bg-amber-100 text-amber-800' },
    low: { label: 'Low', badge: 'bg-slate-100 text-slate-700' },
};

export const deadlineStyles: Record<
    DeadlineStatus,
    { label: string; badge: string; border: string }
> = {
    overdue: {
        label: 'Overdue',
        badge: 'bg-rose-100 text-rose-700',
        border: 'border-l-rose-500',
    },
    due_today: {
        label: 'Due today',
        badge: 'bg-amber-100 text-amber-800',
        border: 'border-l-amber-500',
    },
    upcoming: {
        label: 'Upcoming',
        badge: 'bg-indigo-100 text-indigo-700',
        border: 'border-l-indigo-500',
    },
    completed: {
        label: 'Completed',
        badge: 'bg-emerald-100 text-emerald-700',
        border: 'border-l-emerald-500',
    },
    none: {
        label: 'No deadline',
        badge: 'bg-slate-100 text-slate-600',
        border: 'border-l-slate-300',
    },
};
