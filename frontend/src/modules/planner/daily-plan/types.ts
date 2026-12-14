export type DailyPlanCategory =
    | 'routine'
    | 'focus'
    | 'break'
    | 'meal'
    | 'review';

export interface DailyPlanItem {
    id: number;
    title: string;
    description: string | null;
    category: DailyPlanCategory;
    start_time: string;
    end_time: string;
    position: number;
}

export interface DailyPlanItemPayload {
    title: string;
    description: string | null;
    category: DailyPlanCategory;
    start_time: string;
    end_time: string;
}

export interface DailyPlan {
    id: number;
    date: string;
    timezone: string;
    generated_at: string | null;
    personalized_at: string | null;
    items: DailyPlanItem[];
}
