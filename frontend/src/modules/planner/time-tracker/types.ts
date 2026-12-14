export interface TimeEntry {
    id: number;
    title: string;
    entry_date: string;
    minutes: number;
    created_at: string | null;
}

export interface TimeEntryListResponse {
    data: TimeEntry[];
    meta: {
        date: string;
        total_minutes: number;
    };
}

export interface StoreTimeEntryPayload {
    title: string;
    entry_date?: string | null;
    minutes: number;
}

export interface UpdateTimeEntryPayload {
    title?: string;
    entry_date?: string;
    minutes?: number;
}
