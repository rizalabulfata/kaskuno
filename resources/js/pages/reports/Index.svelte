<script module lang="ts">
    import { index as reportsIndex } from '@/routes/reports';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Laporan',
                href: reportsIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney } from '@/lib/format';
    import { exportMethod as exportCsv } from '@/routes/reports';

    let {
        report,
    }: {
        report: {
            period: {
                start: string;
                end: string;
                income: number;
                expense: number;
                net: number;
                saving_rate: number;
            };
            previous_period: {
                income: number;
                expense: number;
                net: number;
            };
            net_worth: {
                accounts: number;
                savings: number;
                payable: number;
                receivable: number;
                total: number;
            };
            expense_by_category: Array<{
                category_id: number | null;
                name: string;
                color: string;
                total: number;
                percentage: number;
            }>;
        };
    } = $props();

    const maxBar = $derived(
        Math.max(
            1,
            report.period.income,
            report.period.expense,
            report.previous_period.income,
            report.previous_period.expense,
        ),
    );

    let activeBarInfo = $state<string | null>(null);

    const chartBars = $derived([
        {
            id: 'cur-in',
            label: 'Periode ini · Masuk',
            value: report.period.income,
            x: 20,
            fill: 'var(--teal)',
        },
        {
            id: 'cur-out',
            label: 'Periode ini · Keluar',
            value: report.period.expense,
            x: 75,
            fill: 'var(--brick)',
        },
        {
            id: 'prev-in',
            label: 'Periode lalu · Masuk',
            value: report.previous_period.income,
            x: 160,
            fill: 'var(--olive)',
        },
        {
            id: 'prev-out',
            label: 'Periode lalu · Keluar',
            value: report.previous_period.expense,
            x: 215,
            fill: 'var(--mustard)',
        },
    ]);
</script>

<AppHead title="Laporan" />

<div class="flex flex-col gap-4">
    <WindowCard title="Kekayaan Bersih (Net Worth)" tone="teal">
        <p class="money-nums font-pixel text-4xl leading-none">
            {formatMoney(report.net_worth.total)}
        </p>
        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
            <p>Dompet: <strong class="money-nums">{formatMoney(report.net_worth.accounts)}</strong></p>
            <p>Tabungan: <strong class="money-nums">{formatMoney(report.net_worth.savings)}</strong></p>
            <p class="text-teal">Piutang: <strong class="money-nums">{formatMoney(report.net_worth.receivable)}</strong></p>
            <p class="text-brick">Hutang: <strong class="money-nums">{formatMoney(report.net_worth.payable)}</strong></p>
        </div>
        <a href={exportCsv().url} class="mt-3 block">
            <BevelButton variant="accent" class="w-full">
                Ekspor CSV Periode Ini
            </BevelButton>
        </a>
    </WindowCard>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-start">
    <WindowCard
        title={`Arus Kas (${formatDate(report.period.start)}–${formatDate(report.period.end)})`}
        tone="mustard"
    >
        <div class="grid grid-cols-3 gap-2 text-xs">
            <div>
                <p class="text-ink-soft">Masuk</p>
                <p class="money-nums font-bold text-teal">
                    {formatMoney(report.period.income)}
                </p>
            </div>
            <div>
                <p class="text-ink-soft">Keluar</p>
                <p class="money-nums font-bold text-brick">
                    {formatMoney(report.period.expense)}
                </p>
            </div>
            <div>
                <p class="text-ink-soft">Rasio Tabung</p>
                <p class="money-nums font-bold">{report.period.saving_rate}%</p>
            </div>
        </div>

        <svg
            viewBox="0 0 280 90"
            class="mt-3 w-full border-2 border-ink bg-paper p-2"
            aria-label="Grafik perbandingan periode ini dan sebelumnya"
        >
            {#each chartBars as bar (bar.id)}
                {@const barHeight = Math.max(
                    2,
                    Math.round((bar.value / maxBar) * 65),
                )}
                {@const summary = `${bar.label}: ${formatMoney(bar.value)}`}
                <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
                <rect
                    x={bar.x}
                    y={80 - barHeight}
                    width="45"
                    height={barHeight}
                    fill={bar.fill}
                    stroke="var(--frame)"
                    stroke-width="2"
                    tabindex="0"
                    role="img"
                    aria-label={summary}
                    onfocus={() => (activeBarInfo = summary)}
                    onmouseenter={() => (activeBarInfo = summary)}
                    onblur={() => (activeBarInfo = null)}
                    onmouseleave={() => (activeBarInfo = null)}
                    class="cursor-pointer focus:outline-none"
                >
                    <title>{summary}</title>
                </rect>
            {/each}
        </svg>
        <p class="mt-1 text-[10px] text-ink-soft" aria-live="polite">
            {activeBarInfo ??
                'Kiri: Periode ini (Masuk/Keluar) · Kanan: Periode lalu'}
        </p>
    </WindowCard>

    <WindowCard title="Pengeluaran per Kategori" tone="ink">
        {#if report.expense_by_category.length === 0}
            <p class="text-sm text-ink-soft">Belum ada pengeluaran periode ini.</p>
        {:else}
            <div class="flex flex-col gap-2.5">
                {#each report.expense_by_category as item (item.name)}
                    <div>
                        <div class="flex justify-between text-xs font-bold">
                            <span>{item.name}</span>
                            <span class="money-nums">
                                {formatMoney(item.total)} ({item.percentage}%)
                            </span>
                        </div>
                        <div class="mt-1 h-3 border border-ink bg-paper">
                            <div
                                class="h-full"
                                style:width={`${Math.min(100, item.percentage)}%`}
                                style:background-color={item.color}
                            ></div>
                        </div>
                    </div>
                {/each}
            </div>
        {/if}
    </WindowCard>
    </div>
</div>
