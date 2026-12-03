<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import WorkspaceSwitcher from '@/components/domain/WorkspaceSwitcher.svelte';
    import CrtOverlay from '@/components/retro/CrtOverlay.svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import Toast from '@/components/retro/Toast.svelte';
    import SidebarNav from '@/layouts/app/SidebarNav.svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { t } from '@/lib/i18n';
    import {
        getPrimaryNavItems,
        getSecondaryNavItems,
        isNavItemActive,
    } from '@/lib/navigation';
    import {
        createShortcutHandler,
        type ShortcutRouteKey,
    } from '@/lib/shortcuts.svelte';
    import { can, getCurrentWorkspace } from '@/lib/workspace';
    import { dashboard, logout } from '@/routes';
    import { edit as editAppearance } from '@/routes/appearance';
    import { index as budgetsIndex } from '@/routes/budgets';
    import { index as debtsIndex } from '@/routes/debts';
    import { index as inboxIndex } from '@/routes/inbox';
    import { edit as editProfile } from '@/routes/profile';
    import { index as reportsIndex } from '@/routes/reports';
    import { index as savingsIndex } from '@/routes/savings';
    import { index as transactionsIndex } from '@/routes/transactions';

    let {
        title,
        headerActions,
        children,
    }: {
        title?: string;
        headerActions?: Snippet;
        children?: Snippet;
    } = $props();

    const url = currentUrlState();

    let moreOpen = $state(false);
    let quickAddOpen = $state(false);
    let shortcutsOpen = $state(false);

    const routeByShortcut: Record<ShortcutRouteKey, () => string> = {
        d: () => dashboard().url,
        t: () => transactionsIndex().url,
        b: () => budgetsIndex().url,
        h: () => debtsIndex().url,
        s: () => savingsIndex().url,
        r: () => reportsIndex().url,
        i: () => inboxIndex().url,
    };

    const handleGlobalKeydown = createShortcutHandler({
        onNewTransaction: () => {
            if (canCreateTx) {
                quickAddOpen = true;
            }
        },
        onFocusSearch: () => {
            if (typeof document === 'undefined') {
                return;
            }
            const input = document.querySelector<HTMLInputElement>(
                'input[type="search"]',
            );
            input?.focus();
        },
        onNavigate: (key) => {
            router.visit(routeByShortcut[key]());
        },
        onToggleHelp: () => {
            shortcutsOpen = !shortcutsOpen;
        },
    });

    const currentWorkspace = $derived(getCurrentWorkspace());
    const canCreateTx = $derived(can('create_transaction'));
    const authUser = $derived(
        (page.props as { auth?: { user?: { name?: string } } })?.auth?.user,
    );
    const pendingInboxCount = $derived(
        (page.props as { pendingInboxCount?: number })?.pendingInboxCount ?? 0,
    );

    const primaryItems = $derived(getPrimaryNavItems());
    const secondaryItems = $derived(getSecondaryNavItems(currentWorkspace?.id));
    const dashboardItem = $derived(primaryItems[0]);
    const transactionsItem = $derived(primaryItems[1]);
    const budgetsItem = $derived(primaryItems[2]);
</script>

<svelte:window onkeydown={handleGlobalKeydown} />

<div class="min-h-dvh bg-paper text-ink">
    <CrtOverlay />

    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:border-2 focus:border-ink focus:bg-mustard focus:px-3 focus:py-2 focus:text-xs focus:font-bold focus:text-ink"
    >
        Lewati ke konten
    </a>

    <div class="flex min-h-dvh w-full">
        <aside aria-label="Navigasi samping" class="hidden md:block shrink-0">
            <SidebarNav onQuickAdd={() => (quickAddOpen = true)} />
        </aside>

        <div class="flex min-h-dvh min-w-0 flex-1 flex-col">
            <header
                class="sticky top-0 z-30 border-b-2 border-frame bg-paper-2 px-4 py-3 md:px-6"
            >
                <div
                    class="mx-auto flex w-full max-w-[540px] items-center justify-between gap-2 md:max-w-6xl"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <Link
                            href={dashboard()}
                            class="flex h-8 w-8 shrink-0 items-center justify-center border-2 border-ink bg-mustard font-pixel text-lg font-bold text-ink md:hidden"
                            aria-label={t('name')}
                        >
                            KK
                        </Link>
                        <h1
                            class="truncate font-display text-2xl leading-none uppercase"
                        >
                            {title ?? t('name')}
                        </h1>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <div class="md:hidden">
                            <WorkspaceSwitcher />
                        </div>
                        <div class="hidden md:flex md:items-center md:gap-2">
                            <div class="lg:hidden">
                                <WorkspaceSwitcher />
                            </div>
                            {#if canCreateTx}
                                <button
                                    type="button"
                                    onclick={() => (quickAddOpen = true)}
                                    class="retro-bevel flex min-h-8 cursor-pointer items-center gap-1.5 border-2 border-frame bg-mustard px-2.5 py-1 text-xs font-bold text-ink radius-theme"
                                >
                                    <PixelIcon name="plus" size={14} />
                                    <span>{t('nav.quick_add')}</span>
                                </button>
                            {/if}
                            <Link
                                href={editAppearance()}
                                title="Tampilan & Tema"
                                class="flex min-h-8 items-center border-2 border-frame bg-paper px-2.5 py-1 text-xs font-bold text-ink radius-theme hover:bg-mustard/40"
                            >
                                Tema
                            </Link>
                            {#if authUser?.name}
                                <Link
                                    href={editProfile()}
                                    class="hidden xl:flex min-h-8 max-w-[160px] items-center truncate border-2 border-frame bg-paper px-2.5 py-1 text-xs font-bold text-ink radius-theme hover:bg-mustard/40"
                                >
                                    {authUser.name}
                                </Link>
                            {/if}
                            <button
                                type="button"
                                onclick={() => router.post(logout().url)}
                                title="Keluar"
                                aria-label="Keluar"
                                class="flex min-h-8 cursor-pointer items-center gap-1 border-2 border-frame bg-paper px-2.5 py-1 text-xs font-bold text-brick radius-theme hover:bg-brick/10"
                            >
                                <PixelIcon name="logout" size={14} />
                                <span>Keluar</span>
                            </button>
                        </div>
                        {@render headerActions?.()}
                    </div>
                </div>
            </header>

            <main
                id="main-content"
                tabindex="-1"
                class="mx-auto w-full max-w-[540px] flex-1 px-4 pt-4 pb-24 focus:outline-none md:max-w-6xl md:px-6 md:pb-8"
            >
                {@render children?.()}
            </main>
        </div>
    </div>

    <nav
        aria-label="Navigasi utama"
        class="fixed inset-x-0 bottom-0 z-30 border-t-2 border-frame bg-paper-2 pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <div
            class="mx-auto grid h-16 max-w-[540px] grid-cols-5 items-center px-1"
        >
            {#if dashboardItem}
                <Link
                    href={dashboardItem.href}
                    prefetch
                    aria-current={isNavItemActive(dashboardItem, url.currentUrl)
                        ? 'page'
                        : undefined}
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isNavItemActive(
                        dashboardItem,
                        url.currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name={dashboardItem.icon} size={20} />
                    <span>{dashboardItem.label}</span>
                </Link>
            {/if}

            {#if transactionsItem}
                <Link
                    href={transactionsItem.href}
                    prefetch
                    aria-current={isNavItemActive(
                        transactionsItem,
                        url.currentUrl,
                    )
                        ? 'page'
                        : undefined}
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isNavItemActive(
                        transactionsItem,
                        url.currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name={transactionsItem.icon} size={20} />
                    <span>{transactionsItem.label}</span>
                </Link>
            {/if}

            <div class="flex items-center justify-center">
                {#if canCreateTx}
                    <button
                        type="button"
                        onclick={() => (quickAddOpen = true)}
                        aria-label={t('nav.quick_add')}
                        class="retro-bevel -mt-5 flex h-13 w-13 items-center justify-center rounded-sm border-2 border-ink bg-mustard text-ink"
                    >
                        <PixelIcon name="plus" size={26} />
                    </button>
                {:else}
                    <button
                        type="button"
                        disabled
                        title="Mode pengamat (hanya baca)"
                        aria-label="Mode pengamat (hanya baca)"
                        class="-mt-5 flex h-13 w-13 cursor-not-allowed items-center justify-center rounded-sm border-2 border-ink/40 bg-paper text-ink-soft opacity-60"
                    >
                        <PixelIcon name="plus" size={26} />
                    </button>
                {/if}
            </div>

            {#if budgetsItem}
                <Link
                    href={budgetsItem.href}
                    prefetch
                    aria-current={isNavItemActive(budgetsItem, url.currentUrl)
                        ? 'page'
                        : undefined}
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isNavItemActive(
                        budgetsItem,
                        url.currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name={budgetsItem.icon} size={20} />
                    <span>{budgetsItem.label}</span>
                </Link>
            {/if}

            <button
                type="button"
                onclick={() => (moreOpen = true)}
                class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold text-ink-soft"
            >
                <PixelIcon name="more" size={20} />
                <span>{t('nav.more')}</span>
            </button>
        </div>
    </nav>

    {#if moreOpen}
        {#await import('@/components/retro/BottomSheet.svelte') then { default: BottomSheet }}
            <BottomSheet bind:open={moreOpen} title={t('nav.more')}>
                <div class="grid grid-cols-2 gap-2.5">
                    {#each secondaryItems as item (item.id)}
                        {@const active = isNavItemActive(item, url.currentUrl)}
                        <Link
                            href={item.href}
                            aria-current={active ? 'page' : undefined}
                            onclick={() => (moreOpen = false)}
                            class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink p-3 text-left text-xs font-bold {item.spanFullOnMobile
                                ? 'col-span-2'
                                : ''} {item.section === 'settings'
                                ? 'bg-teal text-primary-foreground'
                                : active
                                  ? 'bg-mustard text-ink'
                                  : 'bg-paper'}"
                        >
                            <PixelIcon name={item.icon} size={18} />
                            <span>{item.label}</span>
                            {#if item.badge === 'inbox' && pendingInboxCount > 0}
                                <span
                                    class="ml-auto rounded-sm border border-ink bg-brick px-1.5 py-0.5 text-[10px] leading-none font-bold text-primary-foreground"
                                >
                                    {pendingInboxCount}
                                </span>
                            {/if}
                        </Link>
                    {/each}
                    <button
                        type="button"
                        onclick={() => {
                            moreOpen = false;
                            router.post(logout().url);
                        }}
                        class="retro-shadow-sm col-span-2 flex min-h-11 cursor-pointer items-center gap-2 rounded-sm border-2 border-ink bg-brick p-3 text-left text-xs font-bold text-primary-foreground"
                    >
                        <PixelIcon name="logout" size={18} />
                        <span>Keluar</span>
                    </button>
                </div>
            </BottomSheet>
        {/await}
    {/if}

    {#if quickAddOpen}
        {#await import('@/components/domain/QuickAddSheet.svelte') then { default: QuickAddSheet }}
            <QuickAddSheet bind:open={quickAddOpen} />
        {/await}
    {/if}

    {#if shortcutsOpen}
        {#await import('@/components/retro/BottomSheet.svelte') then { default: BottomSheet }}
            <BottomSheet bind:open={shortcutsOpen} title="Pintasan Keyboard">
                <div class="flex flex-col gap-2 text-xs">
                    <div class="flex justify-between border-b border-frame/20 pb-1.5">
                        <span class="font-bold">Catat transaksi baru</span>
                        <kbd class="border border-frame bg-paper px-1.5 py-0.5 font-mono">n</kbd>
                    </div>
                    <div class="flex justify-between border-b border-frame/20 pb-1.5">
                        <span class="font-bold">Fokus pencarian</span>
                        <kbd class="border border-frame bg-paper px-1.5 py-0.5 font-mono">/</kbd>
                    </div>
                    <div class="flex justify-between border-b border-frame/20 pb-1.5">
                        <span class="font-bold">Ke Beranda / Transaksi / Anggaran</span>
                        <kbd class="border border-frame bg-paper px-1.5 py-0.5 font-mono">g d / t / b</kbd>
                    </div>
                    <div class="flex justify-between border-b border-frame/20 pb-1.5">
                        <span class="font-bold">Ke Hutang / Tabungan / Laporan / Kotak Masuk</span>
                        <kbd class="border border-frame bg-paper px-1.5 py-0.5 font-mono">g h / s / r / i</kbd>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-bold">Buka bantuan pintasan</span>
                        <kbd class="border border-frame bg-paper px-1.5 py-0.5 font-mono">?</kbd>
                    </div>
                </div>
            </BottomSheet>
        {/await}
    {/if}

    <Toast />
</div>
