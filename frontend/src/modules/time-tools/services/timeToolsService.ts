import { http } from '@/services/apiClient';
import type { ApiResource } from '@/shared/types/api';
import type {
    Alarm,
    PomodoroAction,
    PomodoroListResponse,
    PomodoroSession,
    ScheduledEvent,
    StoreAlarmPayload,
    StorePomodoroPayload,
    StoreScheduledEventPayload,
    UpdateAlarmPayload,
    UpdateScheduledEventPayload,
} from '@/modules/time-tools/types';

export const alarmService = {
    async list(): Promise<Alarm[]> {
        const { data } = await http.get<ApiResource<Alarm[]>>('/time-tools/alarms');

        return data.data;
    },

    async create(payload: StoreAlarmPayload): Promise<Alarm> {
        const { data } = await http.post<ApiResource<Alarm>>('/time-tools/alarms', payload);

        return data.data;
    },

    async update(alarmId: number, payload: UpdateAlarmPayload): Promise<Alarm> {
        const { data } = await http.patch<ApiResource<Alarm>>(
            `/time-tools/alarms/${alarmId}`,
            payload,
        );

        return data.data;
    },

    async remove(alarmId: number): Promise<void> {
        await http.delete(`/time-tools/alarms/${alarmId}`);
    },
};

export const pomodoroService = {
    async list(): Promise<PomodoroListResponse> {
        const { data } = await http.get<PomodoroListResponse>('/time-tools/pomodoro/sessions');

        return data;
    },

    async start(payload: StorePomodoroPayload): Promise<PomodoroSession> {
        const { data } = await http.post<ApiResource<PomodoroSession>>(
            '/time-tools/pomodoro/sessions',
            payload,
        );

        return data.data;
    },

    async transition(sessionId: number, action: PomodoroAction): Promise<PomodoroSession> {
        const { data } = await http.patch<ApiResource<PomodoroSession>>(
            `/time-tools/pomodoro/sessions/${sessionId}`,
            { action },
        );

        return data.data;
    },

    async remove(sessionId: number): Promise<void> {
        await http.delete(`/time-tools/pomodoro/sessions/${sessionId}`);
    },
};

export const schedulerService = {
    async list(params?: { date?: string; from?: string; to?: string }): Promise<ScheduledEvent[]> {
        const { data } = await http.get<ApiResource<ScheduledEvent[]>>('/time-tools/scheduler', {
            params,
        });

        return data.data;
    },

    async create(payload: StoreScheduledEventPayload): Promise<ScheduledEvent> {
        const { data } = await http.post<ApiResource<ScheduledEvent>>(
            '/time-tools/scheduler',
            payload,
        );

        return data.data;
    },

    async update(eventId: number, payload: UpdateScheduledEventPayload): Promise<ScheduledEvent> {
        const { data } = await http.patch<ApiResource<ScheduledEvent>>(
            `/time-tools/scheduler/${eventId}`,
            payload,
        );

        return data.data;
    },

    async remove(eventId: number): Promise<void> {
        await http.delete(`/time-tools/scheduler/${eventId}`);
    },
};
