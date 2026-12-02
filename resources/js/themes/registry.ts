export type ThemeId =
    | 'vintage'
    | 'ledger'
    | 'phosphor'
    | 'desktop95'
    | 'graphite'
    | 'synthwave'
    | 'riso'
    | 'midcentury';
export type ThemeTier = 'retro' | 'professional';

export type ThemeDef = {
    id: ThemeId;
    name: string;
    tagline: string;
    tier: ThemeTier;
    defaultMode: 'light' | 'dark' | 'system';
    fonts: string[];
    fx: 'none' | 'scanlines' | 'grid' | 'halftone' | 'noise';
    metaColor: {
        light: string;
        dark: string;
    };
};

export const DEFAULT_THEME_ID: ThemeId = 'vintage';

export const THEMES: ThemeDef[] = [
    {
        id: 'vintage',
        name: 'Kertas Krem / CRT Malam',
        tagline:
            'Kertas hangat, bingkai tinta 2px, bayangan tegas, dan nuansa piksel klasik.',
        tier: 'retro',
        defaultMode: 'system',
        fonts: ['VT323', 'IBM Plex Mono'],
        fx: 'scanlines',
        metaColor: {
            light: '#F4E9D0',
            dark: '#14110D',
        },
    },
    {
        id: 'ledger',
        name: 'Ledger',
        tagline:
            'Bersih, netral, garis tipis 1px, sudut halus, dan font sistem profesional.',
        tier: 'professional',
        defaultMode: 'light',
        fonts: ['system-ui'],
        fx: 'none',
        metaColor: {
            light: '#F6F7F9',
            dark: '#0B1220',
        },
    },
    {
        id: 'phosphor',
        name: 'Phosphor',
        tagline:
            'Terminal hijau monospasi dengan garis putus-putus dan efek scanlines.',
        tier: 'retro',
        defaultMode: 'dark',
        fonts: ['IBM Plex Mono'],
        fx: 'scanlines',
        metaColor: {
            light: '#EEF5E6',
            dark: '#050A06',
        },
    },
    {
        id: 'desktop95',
        name: 'Retro Desktop',
        tagline:
            'Antarmuka desktop 90-an dengan bevel timbul dan bilah judul biru tua.',
        tier: 'retro',
        defaultMode: 'light',
        fonts: ['system-ui'],
        fx: 'none',
        metaColor: {
            light: '#C0C0C0',
            dark: '#1E1E2A',
        },
    },
    {
        id: 'graphite',
        name: 'Graphite',
        tagline:
            'Minimalis gelap-pertama dengan aksen biru-abu dan keterbacaan tinggi.',
        tier: 'professional',
        defaultMode: 'dark',
        fonts: ['system-ui'],
        fx: 'none',
        metaColor: {
            light: '#F1F5F9',
            dark: '#0F172A',
        },
    },
    {
        id: 'synthwave',
        name: 'Synthwave',
        tagline:
            'Nuansa neon senja dengan aksen cyan dan magenta serta garis pindai halus.',
        tier: 'retro',
        defaultMode: 'dark',
        fonts: ['IBM Plex Mono'],
        fx: 'scanlines',
        metaColor: {
            light: '#FAF5FF',
            dark: '#160D28',
        },
    },
    {
        id: 'riso',
        name: 'Riso Print',
        tagline:
            'Cetak risograf hangat dengan tinta koral, kobalt, dan tekstur kertas.',
        tier: 'retro',
        defaultMode: 'light',
        fonts: ['VT323', 'IBM Plex Mono'],
        fx: 'halftone',
        metaColor: {
            light: '#FFF7ED',
            dark: '#1C1917',
        },
    },
    {
        id: 'midcentury',
        name: 'Midcentury',
        tagline:
            'Palet modern pertengahan abad: kertas hangat, zaitun, dan terakota.',
        tier: 'professional',
        defaultMode: 'light',
        fonts: ['system-ui'],
        fx: 'none',
        metaColor: {
            light: '#FBF8F1',
            dark: '#18181B',
        },
    },
];

export const REQUIRED_TOKENS = [
    '--paper',
    '--paper-2',
    '--ink',
    '--ink-soft',
    '--frame',
    '--teal',
    '--brick',
    '--mustard',
    '--olive',
    '--plum',
    '--primary-foreground',
    '--accent-foreground',
    '--bw',
    '--radius',
    '--shadow',
    '--shadow-sm',
    '--bevel',
    '--frame-style',
    '--font-display',
    '--font-body',
    '--font-mono',
    '--display-transform',
    '--display-tracking',
    '--display-weight',
    '--titlebar-bg',
    '--titlebar-fg',
    '--chrome-dots',
    '--marquee',
    '--progress-gap',
    '--progress-radius',
    '--icon-linecap',
    '--icon-stroke',
    '--fx-image',
    '--fx-opacity-full',
    '--fx-opacity-light',
    '--motion-fast',
    '--motion-ease',
    '--meta-theme-color',
] as const;

export function isValidThemeId(value: unknown): value is ThemeId {
    return (
        typeof value === 'string' && THEMES.some((theme) => theme.id === value)
    );
}

export function getThemeDef(id: unknown): ThemeDef {
    if (isValidThemeId(id)) {
        return THEMES.find((theme) => theme.id === id) ?? THEMES[0];
    }

    return THEMES[0];
}
