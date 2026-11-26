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
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import { showRetroToast } from '@/lib/toast.svelte';
    import { pay as payDebt, settle as settleDebt } from '@/routes/debts';

    type DebtDetail = {
        id: number;
        direction: 'payable' | 'receivable';
        direction_label: string;
        counterparty: string;
        principal: number;
        remaining: number;
        started_on: string;
        due_on: string | null;
        status: 'active' | 'paid';
        status_label: string;
        note: string | null;
    };

    let {
        debt,
        payments,
        accounts,
    }: {
        debt: DebtDetail;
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

    $effect(() => {
        if (accounts.length > 0 && accountId === 0) {
            accountId = accounts[0].id;
        }
        amountInput = String(debt.remaining);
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
        const text = `Ringkasan ${debt.direction_label} (${debt.counterparty}):\nPokok: ${formatMoney(debt.principal)}\nSisa: ${formatMoney(debt.remaining)}\nStatus: ${debt.status_label}`;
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
    <WindowCard title={`${debt.direction_label} · ${debt.counterparty}`} tone="plum">
        <div class="flex items-start justify-between gap-2">
            <div>
                <p class="text-xs font-bold text-ink-soft uppercase">Sisa</p>
                <p class="money-nums font-pixel text-4xl leading-none">
                    {formatMoney(debt.remaining)}
                </p>
                <p class="money-nums mt-1 text-xs text-ink-soft">
                    Pokok: {formatMoney(debt.principal)}
                </p>
            </div>
            {#if debt.status === 'paid'}
                <Stamp label="LUNAS" tone="olive" />
            {/if}
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            {#if debt.status === 'active'}
                <BevelButton
                    variant="primary"
                    onclick={() => (payOpen = true)}
                >
                    Bayar / Terima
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

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nominal (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={amountInput}
                required
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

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
