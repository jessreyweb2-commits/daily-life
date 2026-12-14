export type MoodValue = 'great' | 'good' | 'okay' | 'low' | 'stressed';
export type TimeOfDay = 'morning' | 'afternoon' | 'evening';
export type WeekdayKey = 'mon' | 'tue' | 'wed' | 'thu' | 'fri' | 'sat' | 'sun';

export interface MoodEntry {
    id: number;
    entry_date: string;
    mood: MoodValue;
    mood_score: number;
    energy_level: number | null;
    stress_level: number | null;
    tags: string[];
    notes: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface MoodEntryPayload {
    mood: MoodValue;
    entry_date?: string;
    energy_level?: number | null;
    stress_level?: number | null;
    tags?: string[];
    notes?: string | null;
}

export interface MoodEntryListResponse {
    data: MoodEntry[];
    meta: {
        timezone: string;
        today: string;
        date: string | null;
        month: string | null;
        count: number;
        average_score: number | null;
        mood_counts: Record<MoodValue, number>;
        latest_mood: MoodValue | null;
    };
}

export interface MoodReflection {
    id: number;
    mood: MoodValue;
    time_of_day: TimeOfDay;
    question: string;
    answer: string | null;
    answered_at: string | null;
    created_at: string | null;
}

export interface AdaptiveQuestionListResponse {
    data: MoodReflection[];
    meta: {
        time_of_day: TimeOfDay;
        recommended_mood: MoodValue;
    };
}

export interface WellBeingCheckIn {
    id: number;
    title: string;
    check_in_time: string;
    days_of_week: WeekdayKey[];
    prompt_note: string | null;
    enabled: boolean;
    is_due_today: boolean;
    checked_in_today: boolean;
    last_checked_in_at: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface CheckInPayload {
    title: string;
    check_in_time: string;
    days_of_week?: WeekdayKey[];
    prompt_note?: string | null;
    enabled?: boolean;
    mark_completed?: boolean;
}

export interface CheckInListResponse {
    data: WellBeingCheckIn[];
    meta: {
        timezone: string;
        today: string;
        today_weekday: WeekdayKey;
        current_time: string;
    };
}
