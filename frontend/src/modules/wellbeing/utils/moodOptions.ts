import type { MoodValue, WeekdayKey } from '@/modules/wellbeing/types';

export const moodOptions: {
    value: MoodValue;
    label: string;
    score: number;
    badgeClass: string;
}[] = [
    {
        value: 'great',
        label: 'Great',
        score: 5,
        badgeClass: 'wnb-badge-success',
    },
    {
        value: 'good',
        label: 'Good',
        score: 4,
        badgeClass: 'wnb-badge-success',
    },
    {
        value: 'okay',
        label: 'Okay',
        score: 3,
        badgeClass: 'wnb-badge-neutral',
    },
    {
        value: 'low',
        label: 'Low',
        score: 2,
        badgeClass: 'wnb-badge-warning',
    },
    {
        value: 'stressed',
        label: 'Stressed',
        score: 1,
        badgeClass: 'wnb-badge-error',
    },
];

export const weekdayOptions: { value: WeekdayKey; label: string }[] = [
    { value: 'mon', label: 'Mon' },
    { value: 'tue', label: 'Tue' },
    { value: 'wed', label: 'Wed' },
    { value: 'thu', label: 'Thu' },
    { value: 'fri', label: 'Fri' },
    { value: 'sat', label: 'Sat' },
    { value: 'sun', label: 'Sun' },
];

export function moodMeta(mood: MoodValue) {
    return moodOptions.find((option) => option.value === mood) ?? moodOptions[2];
}

export function parseTagsInput(raw: string): string[] {
    return raw
        .split(',')
        .map((item) => item.trim().toLowerCase())
        .filter((item, index, list) => item !== '' && list.indexOf(item) === index)
        .slice(0, 10);
}
