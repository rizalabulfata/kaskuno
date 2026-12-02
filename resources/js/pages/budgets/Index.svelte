<script module lang="ts">
    import { index as budgetsIndex } from '@/routes/budgets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Anggaran',
                href: budgetsIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import {
        destroy as destroyBudget,
        store as storeBudget,
    } from '@/routes/budgets';

    type BudgetItem = {
        id: number;
        category_id: number | null;
        category_name: string;
        category_color: string;
        amount: number;
        effective_limit: number;
        spent: number;
        remaining: number;
        daily_allowance: number;
        percentage: number;
        status: 'safe' | 'warning' | 'over';
        rollover: boolean;
    };

    type CategoryOption = {
        id: number;
        name: string;
        color: string;
    };

    let {
        budgets,
        period,
        expenseCategories,
    }: {
        budgets: BudgetItem[];
        period: { start: string; end: string; days_remaining: number };
        expenseCategories: CategoryOption[];
    } = $props();

    const warnings = $derived(budgets.filter((b) => b.percentage >= 80));

    let sheetOpen = $state(false);
    let categoryId = $state<string>('');
    let amountInput = $state('500000');
    let rollover = $state(false);
    let submitting = $state(false);

    function openCreate(existing?: BudgetItem): void {
        if (existing) {
            categoryId =
                existing.category_id === null
                    ? ''
                    : String(existing.category_id);
            amountInput = String(existing.amount);
            rollover = existing.rollover;
        } else {
            categoryId = '';
            amountInput = '500000';
            rollover = false;
        }
        sheetOpen = true;
    }

    function submit(event: SubmitEvent): void {
        event.preventDefault();
        const amount = parseMoneyInput(amountInput);
        if (!amount || amount <= 0) {
            return;
        }

        submitting = true;
        router.post(
            storeBudget().url,
            {
                category_id: categoryId === '' ? null : Number(categoryId),
                amount,
                rollover,
            },
            {
                onFinish: () => (submitting = false),
                onSuccess: () => (sheetOpen = false),
            },
        );
    }
</script>

<AppHead title="Anggaran" />

<div class="flex flex-col gap-4">
    <WindowCard title="Periode Anggaran" tone="teal">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-xs font-bold">
                    {formatDate(period.start)} – {formatDate(period.end)}
                </p>
                <p class="text-xs text-ink-soft">
                    Sisa {period.days_remaining} hari lagi
                </p>
            </div>
            <BevelButton variant="accent" onclick={() => openCreate()}>
                + Anggaran
            </BevelButton>
        </div>
    </WindowCard>

    {#if warnings.length > 0}
        <div
            role="alert"
            class="retro-shadow-sm rounded-sm border-2 border-ink bg-mustard p-3 text-xs font-bold text-ink"
        >
            Peringatan: {warnings.length} anggaran sudah mencapai ≥ 80%!
        </div>
    {/if}

    {#if budgets.length === 0}
        <WindowCard title="Belum Ada Anggaran" tone="mustard">
            <p class="text-sm text-ink-soft">
                Atur batas pengeluaran bulanan agar lebih terkontrol.
            </p>
            <BevelButton
                variant="primary"
                class="mt-3 w-full"
                onclick={() => openCreate()}
            >
                Buat Anggaran Pertama
            </BevelButton>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {#each budgets as budget (budget.id)}
            <WindowCard
                title={budget.category_name}
                tone={budget.status === 'over'
                    ? 'brick'
                    : budget.status === 'warning'
                      ? 'mustard'
                      : 'teal'}
            >
                <div class="flex flex-col gap-2">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="money-nums text-sm font-bold">
                            {formatMoney(budget.spent)} / {formatMoney(
                                budget.effective_limit,
                            )}
                        </span>
                        <span class="font-pixel text-xl">
                            {budget.percentage}%
                        </span>
                    </div>

                    <ChunkyProgress
                        percentage={budget.percentage}
                        status={budget.status}
                    />

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-soft"
                    >
                        <span class="money-nums">
                            {#if budget.remaining >= 0}
                                Sisa {formatMoney(budget.remaining)} ({formatMoney(
                                    budget.daily_allowance,
                                )}/hari)
                            {:else}
                                Lewat {formatMoney(Math.abs(budget.remaining))}
                            {/if}
                        </span>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                onclick={() => openCreate(budget)}
                                class="underline"
                            >
                                Ubah
                            </button>
                            <button
                                type="button"
                                onclick={() =>
                                    router.delete(destroyBudget(budget.id).url)}
                                class="text-brick underline"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </WindowCard>
        {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={sheetOpen} title="Atur Anggaran">
    <form onsubmit={submit} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Kategori
            <select
                bind:value={categoryId}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            >
                <option value="">Anggaran Total (Semua Pengeluaran)</option>
                {#each expenseCategories as cat (cat.id)}
                    <option value={String(cat.id)}>{cat.name}</option>
                {/each}
            </select>
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Batas Anggaran (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={amountInput}
                required
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex min-h-11 items-center gap-2 text-sm font-bold">
            <input
                type="checkbox"
                bind:checked={rollover}
                class="h-5 w-5 border-2 border-ink accent-teal"
            />
            Rollover sisa periode sebelumnya
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="w-full"
        >
            Simpan Anggaran
        </BevelButton>
    </form>
</BottomSheet>
