import { createInertiaApp, router } from '@inertiajs/svelte';
import AppLayout from '@/layouts/AppLayout.svelte';
import AuthLayout from '@/layouts/AuthLayout.svelte';
import SettingsLayout from '@/layouts/settings/Layout.svelte';
import { initializeFlashToast } from '@/lib/flash-toast';
import {
    initializeRetroEffects,
    resolveRetroEffects,
} from '@/lib/retro.svelte';
import { initializeTheme, setTheme } from '@/lib/theme.svelte';
import { isValidThemeId } from '@/themes/registry';

const appName = import.meta.env.VITE_APP_NAME || 'KasKuno';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name === 'workspaces/Join':
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

// Read initial user preferences from Inertia payload...
function readInitialUser(): {
    retro_effects?: unknown;
    theme?: unknown;
} {
    if (typeof document === 'undefined') {
        return {};
    }

    const rawPage = document.getElementById('app')?.dataset.page;
    if (!rawPage) {
        return {};
    }

    try {
        const parsed = JSON.parse(rawPage) as {
            props?: {
                auth?: {
                    user?: { retro_effects?: unknown; theme?: unknown };
                };
            };
        };
        return parsed.props?.auth?.user ?? {};
    } catch {
        return {};
    }
}

const initialUser = readInitialUser();
initializeTheme(initialUser.theme);
initializeRetroEffects(resolveRetroEffects(initialUser.retro_effects));

router.on('navigate', (event) => {
    const user = (
        event.detail.page.props as {
            auth?: { user?: { retro_effects?: unknown; theme?: unknown } };
        }
    ).auth?.user;
    initializeRetroEffects(resolveRetroEffects(user?.retro_effects));
    if (isValidThemeId(user?.theme)) {
        setTheme(user.theme, { persist: false });
    }
});

// This will listen for flash toast data from the server...
initializeFlashToast();
