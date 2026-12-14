import { computed, ref } from 'vue';
import { defineStore } from 'pinia';

export type ThemePreference = 'light' | 'dark' | 'system';
export type DensityPreference = 'comfortable' | 'compact';

const THEME_STORAGE_KEY = 'wnb-theme';
const DENSITY_STORAGE_KEY = 'wnb-density';

function readStoredTheme(): ThemePreference {
    const raw = window.localStorage.getItem(THEME_STORAGE_KEY);
    if (raw === 'light' || raw === 'dark' || raw === 'system') {
        return raw;
    }

    return 'light';
}

function readStoredDensity(): DensityPreference {
    const raw = window.localStorage.getItem(DENSITY_STORAGE_KEY);
    if (raw === 'comfortable' || raw === 'compact') {
        return raw;
    }

    return 'comfortable';
}

export const useThemeStore = defineStore('theme', () => {
    const preference = ref<ThemePreference>('light');
    const density = ref<DensityPreference>('comfortable');
    const systemDark = ref(false);
    let initialized = false;

    const resolvedTheme = computed<'light' | 'dark'>(() => {
        if (preference.value === 'system') {
            return systemDark.value ? 'dark' : 'light';
        }

        return preference.value;
    });

    const isDark = computed(() => resolvedTheme.value === 'dark');

    function applyDomClasses(): void {
        const root = document.documentElement;
        root.classList.toggle('dark', resolvedTheme.value === 'dark');
        root.dataset.density = density.value;
    }

    function init(): void {
        if (initialized || typeof window === 'undefined') {
            return;
        }

        initialized = true;
        preference.value = readStoredTheme();
        density.value = readStoredDensity();

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        systemDark.value = media.matches;
        media.addEventListener('change', (event) => {
            systemDark.value = event.matches;
            applyDomClasses();
        });

        applyDomClasses();
    }

    function setTheme(next: ThemePreference): void {
        preference.value = next;
        window.localStorage.setItem(THEME_STORAGE_KEY, next);
        applyDomClasses();
    }

    function toggleTheme(): void {
        setTheme(isDark.value ? 'light' : 'dark');
    }

    function setDensity(next: DensityPreference): void {
        density.value = next;
        window.localStorage.setItem(DENSITY_STORAGE_KEY, next);
        applyDomClasses();
    }

    return {
        preference,
        density,
        resolvedTheme,
        isDark,
        init,
        setTheme,
        toggleTheme,
        setDensity,
    };
});
