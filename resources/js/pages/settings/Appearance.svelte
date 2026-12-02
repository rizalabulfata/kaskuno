<script module lang="ts">
    import { edit as editAppearance } from '@/routes/appearance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Tampilan',
                href: editAppearance(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThemePreview from '@/components/domain/ThemePreview.svelte';
    import Heading from '@/components/Heading.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import {
        getRetroEffects,
        resolveRetroEffects,
        setRetroEffects,
    } from '@/lib/retro.svelte';
    import { themeState } from '@/lib/theme.svelte';
    import { showRetroToast } from '@/lib/toast.svelte';
    import { update as updatePreferences } from '@/routes/preferences';
    import { THEMES, type ThemeId } from '@/themes/registry';
    import type { Appearance, RetroEffects } from '@/types';

    const { appearance, themeId, resolvedAppearance, updateAppearance, setTheme } =
        themeState();

    const currentThemeDef = $derived(
        THEMES.find((t) => t.id === themeId.value) ?? THEMES[0],
    );
    const isProTheme = $derived(currentThemeDef.tier === 'professional');
    const retroMode = $derived(
        resolveRetroEffects(
            (page.props as { auth?: { user?: { retro_effects?: unknown } } })
                ?.auth?.user?.retro_effects ?? getRetroEffects(),
        ),
    );
    const isDarkPreview = $derived(resolvedAppearance() === 'dark');

    const appearanceModes: Array<{ value: Appearance; label: string }> = [
        { value: 'light', label: 'Terang' },
        { value: 'dark', label: 'Gelap' },
        { value: 'system', label: 'Sistem' },
    ];

    const effectModes: Array<{ value: RetroEffects; label: string }> = [
        { value: 'full', label: 'Penuh' },
        { value: 'light', label: 'Ringan' },
        { value: 'off', label: 'Mati' },
    ];

    function selectTheme(nextId: ThemeId): void {
        const previousId = themeId.value;
        if (previousId === nextId) {
            return;
        }

        const nextDef = THEMES.find((t) => t.id === nextId);
        setTheme(nextId, { persist: true });

        showRetroToast(`Tema diubah ke ${nextDef?.name ?? nextId}.`, {
            variant: 'success',
            undoLabel: 'Urungkan',
            onUndo: () => {
                setTheme(previousId, { persist: true });
            },
        });
    }

    function handleThemeKeydown(event: KeyboardEvent, index: number): void {
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowDown' && event.key !== 'ArrowLeft' && event.key !== 'ArrowUp') {
            return;
        }

        event.preventDefault();
        const delta = event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : -1;
        const nextIndex = (index + delta + THEMES.length) % THEMES.length;
        selectTheme(THEMES[nextIndex].id);
    }

    function selectRetroEffects(mode: RetroEffects): void {
        if (isProTheme) {
            return;
        }

        setRetroEffects(mode);
        router.put(
            updatePreferences().url,
            { retro_effects: mode },
            { preserveScroll: true, preserveState: true },
        );
    }
</script>

<AppHead title="Tampilan" />

<h1 class="sr-only">Pengaturan Tampilan</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title="Tampilan &amp; Tema"
        description="Sesuaikan mode warna, tema antarmuka, dan intensitas efek retro."
    />

    <WindowCard title="Mode Warna" tone="teal">
        <div
            role="radiogroup"
            aria-label="Mode warna"
            class="grid grid-cols-3 gap-2"
        >
            {#each appearanceModes as mode (mode.value)}
                <button
                    type="button"
                    role="radio"
                    aria-checked={appearance.value === mode.value}
                    onclick={() => updateAppearance(mode.value)}
                    class="frame radius-theme min-h-10 px-3 py-2 text-xs font-bold {appearance.value ===
                    mode.value
                        ? 'bg-mustard text-accent-foreground'
                        : 'bg-paper text-ink'}"
                >
                    {mode.label}
                </button>
            {/each}
        </div>
    </WindowCard>

    <WindowCard title="Galeri Tema" tone="mustard">
        <div
            role="radiogroup"
            aria-label="Pilih tema"
            class="grid gap-3 md:grid-cols-2"
        >
            {#each THEMES as theme, index (theme.id)}
                <button
                    type="button"
                    role="radio"
                    aria-checked={themeId.value === theme.id}
                    onclick={() => selectTheme(theme.id)}
                    onkeydown={(e) => handleThemeKeydown(e, index)}
                    class="flex flex-col gap-2 text-left"
                >
                    <ThemePreview
                        {theme}
                        dark={isDarkPreview}
                        selected={themeId.value === theme.id}
                    />
                    <p class="text-[11px] text-ink-soft">{theme.tagline}</p>
                </button>
            {/each}
        </div>
    </WindowCard>

    <WindowCard title="Efek Retro" tone="ink">
        <div class="flex flex-col gap-2">
            <div
                role="radiogroup"
                aria-label="Efek retro"
                class="grid grid-cols-3 gap-2"
            >
                {#each effectModes as item (item.value)}
                    <button
                        type="button"
                        role="radio"
                        disabled={isProTheme}
                        aria-checked={retroMode === item.value}
                        onclick={() => selectRetroEffects(item.value)}
                        class="frame radius-theme min-h-10 px-3 py-2 text-xs font-bold disabled:cursor-not-allowed disabled:opacity-50 {retroMode ===
                        item.value
                            ? 'bg-mustard text-accent-foreground'
                            : 'bg-paper text-ink'}"
                    >
                        {item.label}
                    </button>
                {/each}
            </div>
            {#if isProTheme}
                <p class="text-xs text-ink-soft">
                    Efek retro dinonaktifkan otomatis untuk tema profesional.
                </p>
            {/if}
        </div>
    </WindowCard>
</div>
