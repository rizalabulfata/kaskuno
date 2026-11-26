<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import QuickAddSheet from '@/components/domain/QuickAddSheet.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import CrtOverlay from '@/components/retro/CrtOverlay.svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import Toast from '@/components/retro/Toast.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { t } from '@/lib/i18n';
    import { showRetroToast } from '@/lib/toast.svelte';
    import { dashboard } from '@/routes';
    import { index as accountsIndex } from '@/routes/accounts';
    import { index as budgetsIndex } from '@/routes/budgets';
    import { index as categoriesIndex } from '@/routes/categories';
    import { index as debtsIndex } from '@/routes/debts';
    import { edit as editProfile } from '@/routes/profile';
    import { index as recurringIndex } from '@/routes/recurring';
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

    const { currentUrl, isCurrentUrl } = currentUrlState();

    let moreOpen = $state(false);
    let quickAddOpen = $state(false);

    function notifyComingSoon(feature: string): void {
        showRetroToast(`${feature} akan tersedia di Fase 1.`, {
            variant: 'info',
        });
    }
</script>

<div class="min-h-dvh bg-paper text-ink">
    <CrtOverlay />

    <div class="mx-auto flex min-h-dvh w-full max-w-[540px] flex-col">
        <header
            class="sticky top-0 z-30 flex items-center justify-between gap-2 border-b-2 border-ink bg-paper-2 px-4 py-3"
        >
            <div class="flex min-w-0 items-center gap-2">
                <Link
                    href={dashboard()}
                    class="flex h-8 w-8 shrink-0 items-center justify-center border-2 border-ink bg-mustard font-pixel text-lg font-bold text-ink"
                    aria-label={t('name')}
                >
                    KK
                </Link>
                <h1 class="truncate font-pixel text-2xl leading-none uppercase">
                    {title ?? t('name')}
                </h1>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                {@render headerActions?.()}
            </div>
        </header>

        <main class="flex-1 px-4 pt-4 pb-24">
            {@render children?.()}
        </main>

        <nav
            aria-label="Navigasi utama"
            class="fixed inset-x-0 bottom-0 z-30 border-t-2 border-ink bg-paper-2 pb-[env(safe-area-inset-bottom)]"
        >
            <div
                class="mx-auto grid h-16 max-w-[540px] grid-cols-5 items-center px-1"
            >
                <Link
                    href={dashboard()}
                    prefetch
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isCurrentUrl(
                        dashboard(),
                        currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name="home" size={20} />
                    <span>{t('nav.dashboard')}</span>
                </Link>

                <Link
                    href={transactionsIndex()}
                    prefetch
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isCurrentUrl(
                        transactionsIndex(),
                        currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name="list" size={20} />
                    <span>{t('nav.transactions')}</span>
                </Link>

                <div class="flex items-center justify-center">
                    <button
                        type="button"
                        onclick={() => (quickAddOpen = true)}
                        aria-label={t('nav.quick_add')}
                        class="retro-bevel -mt-5 flex h-13 w-13 items-center justify-center rounded-sm border-2 border-ink bg-mustard text-ink"
                    >
                        <PixelIcon name="plus" size={26} />
                    </button>
                </div>

                <Link
                    href={budgetsIndex()}
                    prefetch
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs font-bold {isCurrentUrl(
                        budgetsIndex(),
                        currentUrl,
                    )
                        ? 'text-teal'
                        : 'text-ink-soft'}"
                >
                    <PixelIcon name="budget" size={20} />
                    <span>{t('nav.budgets')}</span>
                </Link>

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
    </div>

    <BottomSheet bind:open={moreOpen} title={t('nav.more')}>
        <div class="grid grid-cols-2 gap-2.5">
            <Link
                href={accountsIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="wallet" size={18} />
                <span>{t('more_menu.accounts')}</span>
            </Link>
            <Link
                href={categoriesIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="tag" size={18} />
                <span>{t('more_menu.categories')}</span>
            </Link>
            <Link
                href={debtsIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="debt" size={18} />
                <span>{t('more_menu.debts')}</span>
            </Link>
            <Link
                href={savingsIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="saving" size={18} />
                <span>{t('more_menu.savings')}</span>
            </Link>
            <Link
                href={reportsIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="chart" size={18} />
                <span>{t('more_menu.reports')}</span>
            </Link>
            <Link
                href={recurringIndex()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-paper p-3 text-left text-xs font-bold"
            >
                <PixelIcon name="repeat" size={18} />
                <span>{t('more_menu.recurring')}</span>
            </Link>
            <Link
                href={editProfile()}
                onclick={() => (moreOpen = false)}
                class="retro-shadow-sm col-span-2 flex min-h-11 items-center gap-2 rounded-sm border-2 border-ink bg-teal p-3 text-xs font-bold text-primary-foreground"
            >
                <PixelIcon name="settings" size={18} />
                <span>{t('more_menu.settings')}</span>
            </Link>
        </div>
    </BottomSheet>

    <QuickAddSheet bind:open={quickAddOpen} />

    <Toast />
    <Toaster />
</div>
