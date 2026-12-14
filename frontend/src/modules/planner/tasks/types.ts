export type TaskPriority = 'low' | 'medium' | 'high';

export type DeadlineStatus = 'none' | 'completed' | 'overdue' | 'due_today' | 'upcoming';

export interface Task {
    id: number;
    title: string;
    notes: string | null;
    priority: TaskPriority;
    task_date: string;
    due_at: string | null;
    completed: boolean;
    completed_at: string | null;
    deadline_status: DeadlineStatus;
    created_at: string | null;
}

export interface StoreTaskPayload {
    title: string;
    priority?: TaskPriority;
    task_date?: string | null;
    due_at?: string | null;
}

export interface UpdateTaskPayload {
    title?: string;
    priority?: TaskPriority;
    task_date?: string;
    due_at?: string | null;
    completed?: boolean;
}
