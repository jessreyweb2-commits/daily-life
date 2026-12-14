export type DynamicContext = 'focus' | 'calm' | 'energy' | 'confidence' | 'reset';
export type TimeOfDay = 'morning' | 'afternoon' | 'evening';

export interface DailyAffirmation {
    id: number;
    date: string;
    timezone: string;
    text: string;
    theme: string;
    acknowledged: boolean;
    acknowledged_at: string | null;
    is_favorite: boolean;
}

export interface DynamicAffirmation {
    id: number;
    context: DynamicContext;
    time_of_day: TimeOfDay;
    text: string;
    custom_cue: string | null;
    is_custom: boolean;
    is_favorite: boolean;
    created_at: string | null;
}

export interface DynamicAffirmationListResponse {
    data: DynamicAffirmation[];
    meta: {
        time_of_day: TimeOfDay;
    };
}

export interface DailyQuote {
    id: number;
    date: string;
    timezone: string;
    quote: string;
    author: string;
    category: string;
    is_favorite: boolean;
}
