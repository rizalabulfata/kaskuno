<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Deferred, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import HitCounter from '@/components/retro/HitCounter.svelte';
    import Marquee from '@/components/retro/Marquee.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney } from '@/lib/format';
    import { index as budgetsIndex } from '@/routes/budgets';
    import { index as debtsIndex } from '@/routes/debts';
    import { show as onboardingShow } from '@/routes/onboarding';
    import { index as savingsIndex } from '@/routes/savings';
    import { index as transactionsIndex } from '@/routes/transactions';

    let {
        totalBalance,
        periodSummary,
        recentTransactions,
        streakDays,
        needsOnboarding,
        budgets,
        debtsSummary,
        topSavings,
    }: {
        totalBalance: number;
        periodSummary: {
            start: string;
            end: string;
            income: number;
            expense: number;
            net: number;
        };
        recentTransactions: Array<{
            id: number;
            type: 'income' | 'expense' | 'transfer';
            amount: number;
            occurred_on: string;
            note: string | null;
            account_name: string;
            to_account_name: string | null;
            category_name: string;
        }>;
        streakDays: number;
        needsOnboarding: boolean;
        budgets?: Array<{
            id: number;
            category_name: string;
            spent: number;
            effective_limit: number;
            percentage: number;
            status: 'safe' | 'warning' | 'over';
        }>;
        debtsSummary?: {
            payable: number;
            receivable: number;
            count: number;
        };
        topSavings?: Array<{
            id: number;
            name: string;
            target_amount: number;
            current_amount: number;
            percentage: number;
        }>;
    } = $props();

    let hideBalance = $state(false);

    $effect(() => {
        if (typeof localStorage !== 'undefined') {
            hideBalance = localStorage.getItem('kaskuno.hide_balance') === '1';
        }
    });

    function toggleHideBalance(): void {
        hideBalance = !hideBalance;
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(
                'kaskuno.hide_balance',
                hideBalance ? '1' : '0',
            );
        }
    }

    function displayMoney(amount: number): string {
        return hideBalance ? 'Rp ••••••' : formatMoney(amount);
    }
</script>

<AppHead title="Beranda" />

<div class="flex flex-col gap-4">
    <Marquee
        text={`Periode ${formatDate(periodSummary.start)}–${formatDate(periodSummary.end)} · Pemasukan ${formatMoney(periodSummary.income)} · Pengeluaran ${formatMoney(periodSummary.expense)}`}
    />

    {#if needsOnboarding}
        <WindowCard title="Mulai Cepat" tone="mustard">
            <p class="text-sm">
                Belum punya dompet? Atur akun pertama dan kategori default dalam
                1 menit.
            </p>
            <Link href={onboardingShow()} class="mt-3 block">
                <BevelButton variant="primary" class="w-full">
                    Mulai Setup Awal
                </BevelButton>
            </Link>
        </WindowCard>
    {/if}

    <WindowCard title="Total Saldo" tone="teal">
        {#snippet headerRight()}
            <button
                type="button"
                onclick={toggleHideBalance}
                class="border border-ink bg-paper-2 px-2 py-0.5 text-[10px] font-bold text-ink uppercase"
            >
                {hideBalance ? 'Tampil' : 'Sembunyi'}
            </button>
        {/snippet}

        <p class="money-nums font-pixel text-4xl leading-none">
            {displayMoney(totalBalance)}
        </p>

        <div class="mt-3 grid grid-cols-3 gap-2 border-t-2 border-ink/20 pt-3">
            <div>
                <p class="text-[10px] font-bold text-ink-soft uppercase">
                    Masuk
                </p>
                <p class="money-nums text-xs font-bold text-teal">
                    {displayMoney(periodSummary.income)}
                </p>
            </div>
            <div>
                <p class="text-[10px] font-bold text-ink-soft uppercase">
                    Keluar
                </p>
                <p class="money-nums text-xs font-bold text-brick">
                    {displayMoney(periodSummary.expense)}
                </p>
            </div>
            <div>
                <p class="text-[10px] font-bold text-ink-soft uppercase">
                    Selisih
                </p>
                <p class="money-nums text-xs font-bold">
                    {displayMoney(periodSummary.net)}
                </p>
            </div>
        </div>
    </WindowCard>

    <Deferred data="budgets">
        {#snippet fallback()}
            <WindowCard title="Anggaran" tone="mustard">
                <p class="text-xs text-ink-soft">Memuat ringkasan anggaran...</p>
            </WindowCard>
        {/snippet}

        {#if budgets && budgets.length > 0}
            <WindowCard title="Anggaran Teratas" tone="mustard">
                {#snippet headerRight()}
                    <Link
                        href={budgetsIndex()}
                        class="text-[11px] font-bold underline"
                    >
                        Semua
                    </Link>
                {/snippet}
                <div class="flex flex-col gap-3">
                    {#each budgets as b (b.id)}
                        <div class="flex flex-col gap-1">
                            <div
                                class="flex justify-between text-xs font-bold"
                            >
                                <span>{b.category_name}</span>
                                <span class="money-nums">{b.percentage}%</span>
                            </div>
                            <ChunkyProgress
                                percentage={b.percentage}
                                status={b.status}
                                segments={10}
                            />
                        </div>
                    {/each}
                </div>
            </WindowCard>
        {/if}
    </Deferred>

    <Deferred data={['debtsSummary', 'topSavings']}>
        {#snippet fallback()}
            <div class="h-16 animate-pulse border-2 border-ink bg-paper-2"></div>
        {/snippet}

        <div class="grid grid-cols-2 gap-3">
            <Link
                href={debtsIndex()}
                class="retro-shadow-sm rounded-sm border-2 border-ink bg-paper-2 p-3"
            >
                <p class="text-[10px] font-bold text-ink-soft uppercase">
                    Hutang / Piutang
                </p>
                <p class="money-nums mt-1 text-xs font-bold text-brick">
                    H: {displayMoney(debtsSummary?.payable ?? 0)}
                </p>
                <p class="money-nums text-xs font-bold text-teal">
                    P: {displayMoney(debtsSummary?.receivable ?? 0)}
                </p>
            </Link>

            <Link
                href={savingsIndex()}
                class="retro-shadow-sm rounded-sm border-2 border-ink bg-paper-2 p-3"
            >
                <p class="text-[10px] font-bold text-ink-soft uppercase">
                    Tabungan
                </p>
                {#if topSavings && topSavings.length > 0}
                    <p class="mt-1 truncate text-xs font-bold">
                        {topSavings[0].name}
                    </p>
                    <p class="money-nums text-xs font-bold text-olive">
                        {topSavings[0].percentage}% tercapai
                    </p>
                {:else}
                    <p class="mt-1 text-xs text-ink-soft">Belum ada target</p>
                {/if}
            </Link>
        </div>
    </Deferred>

    <WindowCard title="Transaksi Terbaru" tone="ink">
        {#snippet headerRight()}
            <Link
                href={transactionsIndex()}
                class="text-[11px] font-bold text-paper-2 underline"
            >
                Lihat semua
            </Link>
        {/snippet}

        {#if recentTransactions.length === 0}
            <p class="text-sm text-ink-soft">
                Belum ada catatan. Ketuk [+] di bawah untuk mulai mencatat!
            </p>
        {:else}
            <div class="flex flex-col gap-2">
                {#each recentTransactions as tx (tx.id)}
                    <div
                        class="flex items-center justify-between gap-2 border-b border-ink/15 pb-2 last:border-b-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold">
                                {tx.type === 'transfer'
                                    ? `${tx.account_name} → ${tx.to_account_name}`
                                    : tx.category_name}
                            </p>
                            <p class="truncate text-[11px] text-ink-soft">
                                {formatDate(tx.occurred_on)} · {tx.account_name}
                            </p>
                        </div>
                        <p
                            class="money-nums shrink-0 font-pixel text-xl leading-none {tx.type ===
                            'income'
                                ? 'text-teal'
                                : tx.type === 'expense'
                                  ? 'text-brick'
                                  : 'text-ink'}"
                        >
                            {tx.type === 'income'
                                ? '+'
                                : tx.type === 'expense'
                                  ? '-'
                                  : ''}{displayMoney(tx.amount)}
                        </p>
                    </div>
                {/each}
            </div>
        {/if}
    </WindowCard>

    <HitCounter days={streakDays} />
</div>
