import { router } from '@inertiajs/svelte';
import { update as updatePreferences } from '@/routes/preferences';
import {
    DEFAULT_THEME_ID,
    getThemeDef,
    isValidThemeId,
    type ThemeId,
} from '@/themes/registry';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance, ThemeId };

export type ThemeState = {
    appearance: {
        value: Appearance;
    };
    themeId: {
        value: ThemeId;
    };
    resolvedAppearance: () => ResolvedAppearance;
    updateAppearance: (value: Appearance) => void;
    setTheme: (id: ThemeId, options?: { persist?: boolean }) => void;
};

const appearance = $state<{ value: Appearance }>({ value: 'system' });
const themeId = $state<{ value: ThemeId }>({ value: DEFAULT_THEME_ID });

let themeChangeMediaQuery: MediaQueryList | null = null;
let persistTimer: ReturnType<typeof setTimeout> | null = null;

const prefersDark = (): boolean => {
    if (typeof window === 'undefined') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
};

const isDarkMode = (value: Appearance): boolean => {
    return value === 'dark' || (value === 'system' && prefersDark());
};

const getResolvedAppearance = (): ResolvedAppearance => {
    return isDarkMode(appearance.value) ? 'dark' : 'light';
};

const setCookie = (name: string, value: string, days = 365): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;
    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const updateMetaThemeColor = (id: ThemeId, mode: ResolvedAppearance): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const meta = document.querySelector('meta[name="theme-color"]');
    if (!meta) {
        return;
    }

    const def = getThemeDef(id);
    meta.setAttribute('content', def.metaColor[mode]);
};

const applyTheme = (value: Appearance): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const isDark = isDarkMode(value);
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    updateMetaThemeColor(themeId.value, isDark ? 'dark' : 'light');
};

const applyThemeId = (id: ThemeId): void => {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.dataset.theme = id;
    updateMetaThemeColor(id, getResolvedAppearance());
};

const getStoredAppearance = (): Appearance => {
    if (typeof window === 'undefined') {
        return 'system';
    }

    const stored = localStorage.getItem('appearance');

    return stored === 'light' || stored === 'dark' || stored === 'system'
        ? stored
        : 'system';
};

const getStoredThemeId = (): ThemeId => {
    if (typeof window === 'undefined') {
        return DEFAULT_THEME_ID;
    }

    const stored = localStorage.getItem('theme');

    return isValidThemeId(stored) ? stored : DEFAULT_THEME_ID;
};

const handleSystemThemeChange = (): void => {
    applyTheme(appearance.value);
};

const detachThemeChangeListener = (): void => {
    if (!themeChangeMediaQuery) {
        return;
    }

    themeChangeMediaQuery.removeEventListener(
        'change',
        handleSystemThemeChange,
    );
    themeChangeMediaQuery = null;
};

export function initializeTheme(serverTheme?: unknown): () => void {
    if (typeof window === 'undefined') {
        return () => {};
    }

    if (!localStorage.getItem('appearance')) {
        localStorage.setItem('appearance', 'system');
        setCookie('appearance', 'system');
    }

    appearance.value = getStoredAppearance();
    const initialTheme = isValidThemeId(serverTheme)
        ? serverTheme
        : getStoredThemeId();
    themeId.value = initialTheme;
    localStorage.setItem('theme', initialTheme);
    setCookie('theme', initialTheme);

    applyThemeId(initialTheme);
    applyTheme(appearance.value);

    detachThemeChangeListener();
    themeChangeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    themeChangeMediaQuery.addEventListener('change', handleSystemThemeChange);

    return detachThemeChangeListener;
}

export function updateAppearance(value: Appearance): void {
    appearance.value = value;

    if (typeof window !== 'undefined') {
        localStorage.setItem('appearance', value);
    }

    setCookie('appearance', value);
    applyTheme(value);
}

export function setTheme(
    id: ThemeId,
    options: { persist?: boolean } = {},
): void {
    themeId.value = id;

    if (typeof window !== 'undefined') {
        localStorage.setItem('theme', id);
    }

    setCookie('theme', id);
    applyThemeId(id);

    if (options.persist) {
        if (persistTimer) {
            clearTimeout(persistTimer);
        }
        persistTimer = setTimeout(() => {
            router.put(
                updatePreferences().url,
                { theme: id },
                { preserveScroll: true, preserveState: true },
            );
        }, 300);
    }
}

export function themeState(): ThemeState {
    return {
        appearance,
        themeId,
        resolvedAppearance: getResolvedAppearance,
        updateAppearance,
        setTheme,
    };
}
