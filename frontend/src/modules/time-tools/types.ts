export type WeekdayCode = 'mon' | 'tue' | 'wed' | 'thu' | 'fri' | 'sat' | 'sun';

export interface Alarm {
    id: number;
    label: string;
    alarm_time: string;
    days_of_week: WeekdayCode[];
    enabled: boolean;
    created_at: string | null;
}

export interface StoreAlarmPayload {
    label: string;
    alarm_time: string;
    days_of_week?: WeekdayCode[];
    enabled?: boolean;
}

export interface UpdateAlarmPayload {
    label?: string;
    alarm_time?: string;
    days_of_week?: WeekdayCode[];
    enabled?: boolean;
}

export type PomodoroMode = 'focus' | 'short_break' | 'long_break';
export type PomodoroStatus = 'running' | 'paused' | 'completed' | 'cancelled';
export type PomodoroAction = 'pause' | 'resume' | 'complete' | 'cancel';

export interface PomodoroSession {
    id: number;
    label: string;
    mode: PomodoroMode;
    focus_minutes: number;
    break_minutes: number;
    status: PomodoroStatus;
    remaining_seconds: number;
    started_at: string | null;
    completed_at: string | null;
    created_at: string | null;
}

export interface PomodoroSummaryMeta {
    completed_focus_sessions_today: number;
    completed_focus_minutes_today: number;
}

export interface PomodoroListResponse {
    data: PomodoroSession[];
    meta: PomodoroSummaryMeta;
}

export interface StorePomodoroPayload {
    label: string;
    mode?: PomodoroMode;
    focus_minutes?: number;
    break_minutes?: number;
}

export type ScheduledEventStatus = 'scheduled' | 'completed' | 'cancelled';

export interface ScheduledEvent {
    id: number;
    title: string;
    notes: string | null;
    scheduled_date: string;
    start_time: string;
    end_time: string;
    status: ScheduledEventStatus;
    created_at: string | null;
}

export interface StoreScheduledEventPayload {
    title: string;
    notes?: string | null;
    scheduled_date: string;
    start_time: string;
    end_time: string;
}

export interface UpdateScheduledEventPayload {
    title?: string;
    notes?: string | null;
    scheduled_date?: string;
    start_time?: string;
    end_time?: string;
    status?: ScheduledEventStatus;
}
