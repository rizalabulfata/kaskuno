<script module lang="ts">
    import { index as debtsIndex } from '@/routes/debts';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Detail Hutang',
                href: debtsIndex(),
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
    import MoneyInput from '@/components/retro/MoneyInput.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import { showRetroToast } from '@/lib/toast.svelte';
    import { pay as payDebt, settle as settleDebt } from '@/routes/debts';

    type DebtDetail = {
        id: number;
        direction: 'payable' | 'receivable';
        direction_label: string;
        kind: string;
        kind_label: string;
        counterparty: string;
        principal: number;
        interest_amount: number;
        total_obligation: number;
        remaining: number;
        started_on: string;
        due_on: string | null;
        installment_count: number | null;
        installment_paid_count: number;
        installment_amount: number | null;
        installment_day: number | null;
        is_installment: boolean;
        status: 'active' | 'paid';
        status_label: string;
        note: string | null;
    };

    type ScheduleItem = {
        number: number;
        due_on: string | null;
        amount: number;
    };

    let {
        debt,
        upcoming_schedule = [],
        payments,
        accounts,
    }: {
        debt: DebtDetail;
        upcoming_schedule?: ScheduleItem[];
        payments: Array<{
            id: number;
            amount: number;
            occurred_on: string;
            account_name: string;
            note: string | null;
        }>;
        accounts: Array<{ id: number; name: string }>;
    } = $props();

    const todayIso = new Date().toISOString().slice(0, 10);

    let payOpen = $state(false);
    let accountId = $state(0);
    let amountInput = $state('0');
    let occurredOn = $state(todayIso);
    let submitting = $state(false);

    const defaultPayAmount = $derived(
        debt.is_installment && debt.installment_amount
            ? Math.min(debt.installment_amount, debt.remaining)
            : debt.remaining,
    );

    const progressPercent = $derived.by(() => {
        if (!debt.total_obligation || debt.total_obligation <= 0) {
            return 0;
        }
        const paid = debt.total_obligation - debt.remaining;
        return Math.min(100, Math.round((paid / debt.total_obligation) * 100));
    });

    $effect(() => {
        if (accounts.length > 0 && accountId === 0) {
            accountId = accounts[0].id;
        }
        amountInput = String(defaultPayAmount);
    });

    function submitPayment(event: SubmitEvent): void {
        event.preventDefault();
        const amount = parseMoneyInput(amountInput);
        if (!amount || amount <= 0 || accountId === 0) {
            return;
        }

        submitting = true;
        router.post(
            payDebt(debt.id).url,
            {
                account_id: accountId,
                amount,
                occurred_on: occurredOn,
            },
            {
                onFinish: () => (submitting = false),
                onSuccess: () => (payOpen = false),
            },
        );
    }

    async function copyWhatsAppSummary(): Promise<void> {
        const installmentNote =
            debt.is_installment && debt.installment_count
                ? `\nCicilan: ${debt.installment_paid_count}/${debt.installment_count} (${formatMoney(debt.installment_amount ?? 0)}/bln)`
                : '';
        const text = `Ringkasan ${debt.direction_label} (${debt.counterparty}):\nPokok: ${formatMoney(debt.principal)}\nSisa: ${formatMoney(debt.remaining)}${installmentNote}\nStatus: ${debt.status_label}`;
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            await navigator.clipboard.writeText(text);
            showRetroToast('Ringkasan disalin untuk WhatsApp.', {
                variant: 'success',
            });
        }
    }
</script>

<AppHead title={debt.counterparty} />

<div class="flex flex-col gap-4">
    <WindowCard
        title={`${debt.direction_label} · ${debt.counterparty}`}
        tone="plum"
    >
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="mb-1 flex flex-wrap items-center gap-1.5">
                    {#if debt.kind !== 'personal'}
                        <span
                            class="border border-ink bg-mustard/40 px-1.5 py-0.5 text-[10px] font-bold uppercase"
                        >
                            {debt.kind_label}
                        </span>
                    {/if}
                    {#if debt.due_on && debt.status === 'active'}
                        <span class="text-xs text-ink-soft">
                            Jatuh tempo: {formatDate(debt.due_on)}
                        </span>
                    {/if}
                </div>
                <p class="text-xs font-bold text-ink-soft uppercase">Sisa</p>
                <p class="money-nums font-pixel text-4xl leading-none">
                    {formatMoney(debt.remaining)}
                </p>
                <p class="money-nums mt-1 text-xs text-ink-soft">
                    Pokok: {formatMoney(debt.principal)}
                    {#if debt.interest_amount > 0}
                        · Bunga/Biaya: {formatMoney(debt.interest_amount)}
                    {/if}
                </p>
            </div>
            {#if debt.status === 'paid'}
                <Stamp label="LUNAS" tone="olive" />
            {/if}
        </div>

        {#if debt.is_installment && debt.installment_count}
            <div class="mt-3 flex flex-col gap-1 border-t border-ink/15 pt-3">
                <div class="flex justify-between text-xs font-bold">
                    <span>
                        Progres Cicilan: {debt.installment_paid_count}/{debt.installment_count}
                    </span>
                    {#if debt.installment_amount}
                        <span class="money-nums">
                            {formatMoney(debt.installment_amount)}/bln
                        </span>
                    {/if}
                </div>
                <ChunkyProgress
                    percentage={progressPercent}
                    status={debt.status === 'paid' ? 'safe' : 'warning'}
                    segments={12}
                />
            </div>
        {/if}

        <div class="mt-4 flex flex-wrap gap-2">
            {#if debt.status === 'active'}
                <BevelButton
                    variant="primary"
                    onclick={() => (payOpen = true)}
                >
                    {debt.is_installment ? 'Bayar Cicilan' : 'Bayar / Terima'}
                </BevelButton>
                <BevelButton
                    variant="accent"
                    onclick={() => router.post(settleDebt(debt.id).url)}
                >
                    Tandai Lunas
                </BevelButton>
            {/if}
            <BevelButton variant="ghost" onclick={copyWhatsAppSummary}>
                Salin Ringkasan
            </BevelButton>
        </div>
    </WindowCard>

    {#if debt.is_installment && upcoming_schedule.length > 0}
        <WindowCard title="Jadwal Cicilan Mendatang" tone="mustard">
            <div class="flex max-h-60 flex-col gap-2 overflow-y-auto">
                {#each upcoming_schedule as item (item.number)}
                    <div
                        class="flex items-center justify-between border-b border-ink/15 pb-1.5 text-xs last:border-b-0 last:pb-0"
                    >
                        <div>
                            <span class="font-bold">Cicilan ke-{item.number}</span>
                            {#if item.due_on}
                                <span class="ml-2 text-ink-soft">
                                    {formatDate(item.due_on)}
                                </span>
                            {/if}
                        </div>
                        <span class="money-nums font-bold">
                            {formatMoney(item.amount)}
                        </span>
                    </div>
                {/each}
            </div>
        </WindowCard>
    {/if}

    <WindowCard title="Riwayat Pembayaran" tone="teal">
        {#if payments.length === 0}
            <p class="text-sm text-ink-soft">Belum ada pembayaran tercatat.</p>
        {:else}
            <div class="flex flex-col gap-2">
                {#each payments as p (p.id)}
                    <div
                        class="flex items-center justify-between border-b border-ink/20 pb-2 last:border-b-0 last:pb-0"
                    >
                        <div>
                            <p class="text-sm font-bold">{p.account_name}</p>
                            <p class="text-xs text-ink-soft">
                                {formatDate(p.occurred_on)}
                                {#if p.note}
                                    · {p.note}
                                {/if}
                            </p>
                        </div>
                        <p class="money-nums font-pixel text-xl">
                            {formatMoney(p.amount)}
                        </p>
                    </div>
                {/each}
            </div>
        {/if}
    </WindowCard>
</div>

<BottomSheet bind:open={payOpen} title="Catat Pembayaran">
    <form onsubmit={submitPayment} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Akun
            <select
                bind:value={accountId}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            >
                {#each accounts as acc (acc.id)}
                    <option value={acc.id}>{acc.name}</option>
                {/each}
            </select>
        </label>

        <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between">
                <label
                    for="debt-pay-amount"
                    class="text-xs font-bold uppercase"
                >
                    Nominal (Rp)
                </label>
                {#if debt.is_installment && debt.installment_amount}
                    <div class="flex gap-1.5">
                        <button
                            type="button"
                            onclick={() =>
                                (amountInput = String(
                                    Math.min(
                                        debt.installment_amount ?? debt.remaining,
                                        debt.remaining,
                                    ),
                                ))}
                            class="cursor-pointer border border-ink bg-paper px-2 py-0.5 text-[10px] font-bold"
                        >
                            1 Cicilan
                        </button>
                        <button
                            type="button"
                            onclick={() =>
                                (amountInput = String(debt.remaining))}
                            class="cursor-pointer border border-ink bg-paper px-2 py-0.5 text-[10px] font-bold"
                        >
                            Lunasi Semua
                        </button>
                    </div>
                {/if}
            </div>
            <MoneyInput
                id="debt-pay-amount"
                bind:value={amountInput}
                required={true}
            />
        </div>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Tanggal
            <input
                type="date"
                bind:value={occurredOn}
                required
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="w-full"
        >
            Simpan Pembayaran
        </BevelButton>
    </form>
</BottomSheet>
