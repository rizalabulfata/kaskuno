<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import WorkspaceSwitcher from '@/components/domain/WorkspaceSwitcher.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { t } from '@/lib/i18n';
    import {
        getPrimaryNavItems,
        getSecondaryNavItems,
        isNavItemActive,
    } from '@/lib/navigation';
    import { themeState } from '@/lib/theme.svelte';
    import { can, getCurrentWorkspace } from '@/lib/workspace';
    import { dashboard, logout } from '@/routes';
    import { edit as editProfile } from '@/routes/profile';
    import { THEMES, type ThemeId } from '@/themes/registry';

    let {
        onQuickAdd,
    }: {
        onQuickAdd?: () => void;
    } = $props();

    const url = currentUrlState();
    const currentWorkspace = $derived(getCurrentWorkspace());
    const canCreateTx = $derived(can('create_transaction'));
    const pendingInboxCount = $derived(
        (page.props as { pendingInboxCount?: number })?.pendingInboxCount ?? 0,
    );
    const theme = themeState();

    let collapsed = $state(
        typeof window !== 'undefined' &&
            localStorage.getItem('kaskuno.sidebar_collapsed') === '1',
    );

    const primaryItems = $derived(getPrimaryNavItems());
    const secondaryItems = $derived(
        getSecondaryNavItems(currentWorkspace?.id).filter(
            (item) => item.id !== 'settings',
        ),
    );
    const navItems = $derived([...primaryItems, ...secondaryItems]);

    function toggleCollapsed(): void {
        collapsed = !collapsed;
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(
                'kaskuno.sidebar_collapsed',
                collapsed ? '1' : '0',
            );
        }
    }

    function handleThemeChange(event: Event): void {
        const select = event.currentTarget as HTMLSelectElement;
        theme.setTheme(select.value as ThemeId, { persist: true });
    }

    function cycleTheme(): void {
        const index = THEMES.findIndex((item) => item.id === theme.themeId.value);
        const next = THEMES[(index + 1) % THEMES.length];
        theme.setTheme(next.id, { persist: true });
    }
</script>

<div
    class="frame flex h-dvh sticky top-0 flex-col border-y-0 border-l-0 bg-paper-2 transition-[width] duration-150 w-16 {collapsed
        ? 'lg:w-16'
        : 'lg:w-60'}"
>
    <div class="flex items-center justify-between gap-2 border-b-2 border-frame/20 p-3">
        <Link
            href={dashboard()}
            class="flex min-w-0 items-center gap-2"
            aria-label={t('name')}
            title={t('name')}
        >
            <span
                class="frame flex h-8 w-8 shrink-0 items-center justify-center bg-mustard font-display text-lg font-bold text-ink radius-theme"
            >
                KK
            </span>
            <span
                class="truncate font-display text-xl leading-none font-bold uppercase hidden {collapsed
                    ? ''
                    : 'lg:inline'}"
            >
                {t('name')}
            </span>
        </Link>

        <button
            type="button"
            onclick={toggleCollapsed}
            aria-label={collapsed ? 'Perluas bilah samping' : 'Ciutkan bilah samping'}
            title={collapsed ? 'Perluas bilah samping' : 'Ciutkan bilah samping'}
            class="hidden lg:flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center border border-frame bg-paper text-xs font-bold text-ink radius-theme"
        >
            {collapsed ? '»' : '«'}
        </button>
    </div>

    <div class="flex flex-col gap-2 border-b-2 border-frame/20 p-3">
        <div class="hidden {collapsed ? '' : 'lg:block'}">
            <WorkspaceSwitcher />
        </div>

        {#if canCreateTx}
            <BevelButton
                variant="accent"
                onclick={() => onQuickAdd?.()}
                aria-label={t('nav.quick_add')}
                class="w-full min-h-10 px-2 text-xs"
            >
                <PixelIcon name="plus" size={18} />
                <span class="hidden {collapsed ? '' : 'lg:inline'}">
                    {t('nav.quick_add')}
                </span>
            </BevelButton>
        {:else}
            <button
                type="button"
                disabled
                title="Mode pengamat (hanya baca)"
                aria-label="Mode pengamat (hanya baca)"
                class="flex min-h-10 w-full cursor-not-allowed items-center justify-center gap-2 border-2 border-frame/40 bg-paper px-2 text-xs font-bold text-ink-soft opacity-60 radius-theme"
            >
                <PixelIcon name="plus" size={18} />
                <span class="hidden {collapsed ? '' : 'lg:inline'}">
                    Hanya baca
                </span>
            </button>
        {/if}
    </div>

    <nav
        aria-label="Navigasi desktop"
        class="flex-1 overflow-y-auto px-2 py-3 flex flex-col gap-1"
    >
        {#each navItems as item (item.id)}
            {@const active = isNavItemActive(item, url.currentUrl)}
            <Link
                href={item.href}
                prefetch
                title={item.label}
                aria-current={active ? 'page' : undefined}
                class="flex min-h-10 items-center gap-3 px-2.5 py-2 text-xs font-bold transition-colors radius-theme justify-center {collapsed
                    ? 'lg:justify-center'
                    : 'lg:justify-start'} {active
                    ? 'frame bg-mustard text-ink elevate-sm'
                    : 'text-ink-soft hover:bg-paper hover:text-ink'}"
            >
                <PixelIcon name={item.icon} size={18} class="shrink-0" />
                <span class="truncate hidden {collapsed ? '' : 'lg:inline'}">
                    {item.label}
                </span>
                {#if item.badge === 'inbox' && pendingInboxCount > 0}
                    <span
                        class="ml-auto hidden rounded-sm border border-ink bg-brick px-1.5 py-0.5 text-[10px] leading-none font-bold text-primary-foreground {collapsed
                            ? ''
                            : 'lg:inline'}"
                    >
                        {pendingInboxCount}
                    </span>
                {/if}
            </Link>
        {/each}
    </nav>

    <div class="flex flex-col gap-2 border-t-2 border-frame/20 p-2.5">
        <div class="hidden {collapsed ? '' : 'lg:block'}">
            <label class="flex flex-col gap-1 text-[10px] font-bold text-ink-soft uppercase">
                <span>Tema</span>
                <select
                    value={theme.themeId.value}
                    onchange={handleThemeChange}
                    aria-label="Pilih tema cepat"
                    class="min-h-8 w-full cursor-pointer border-2 border-frame bg-paper px-2 text-xs font-bold text-ink radius-theme"
                >
                    {#each THEMES as item (item.id)}
                        <option value={item.id}>{item.name}</option>
                    {/each}
                </select>
            </label>
        </div>

        <button
            type="button"
            onclick={cycleTheme}
            title="Ganti tema"
            aria-label="Ganti tema cepat"
            class="flex min-h-9 items-center justify-center border border-frame bg-paper px-2 text-[11px] font-bold text-ink radius-theme {collapsed
                ? 'lg:flex'
                : 'lg:hidden'}"
        >
            🎨
        </button>

        <Link
            href={editProfile()}
            title={t('more_menu.settings')}
            aria-current={url.currentUrl.startsWith('/settings')
                ? 'page'
                : undefined}
            class="flex min-h-10 items-center gap-3 px-2.5 py-2 text-xs font-bold radius-theme justify-center {collapsed
                ? 'lg:justify-center'
                : 'lg:justify-start'} {url.currentUrl.startsWith('/settings')
                ? 'frame bg-teal text-primary-foreground elevate-sm'
                : 'text-ink-soft hover:bg-paper hover:text-ink'}"
        >
            <PixelIcon name="settings" size={18} class="shrink-0" />
            <span class="truncate hidden {collapsed ? '' : 'lg:inline'}">
                {t('more_menu.settings')}
            </span>
        </Link>

        <button
            type="button"
            onclick={() => router.post(logout().url)}
            title="Keluar"
            aria-label="Keluar"
            class="flex min-h-10 cursor-pointer items-center gap-3 px-2.5 py-2 text-xs font-bold text-brick radius-theme hover:bg-brick/10 justify-center {collapsed
                ? 'lg:justify-center'
                : 'lg:justify-start'}"
        >
            <PixelIcon name="logout" size={18} class="shrink-0" />
            <span class="truncate hidden {collapsed ? '' : 'lg:inline'}">
                Keluar
            </span>
        </button>
    </div>
</div>
