<script module lang="ts">
    import { index as debtsIndex } from '@/routes/debts';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Hutang & Piutang',
                href: debtsIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import { show as showDebt, store as storeDebt } from '@/routes/debts';

    type DebtItem = {
        id: number;
        direction: 'payable' | 'receivable';
        direction_label: string;
        counterparty: string;
        principal: number;
        remaining: number;
        started_on: string;
        due_on: string | null;
        due_days_diff: number | null;
        status: 'active' | 'paid';
        status_label: string;
        note: string | null;
    };

    let {
        debts,
        summary,
        accounts,
    }: {
        debts: DebtItem[];
        summary: { payable: number; receivable: number };
        accounts: Array<{ id: number; name: string }>;
    } = $props();

    const todayIso = new Date().toISOString().slice(0, 10);

    let sheetOpen = $state(false);
    let direction = $state<'payable' | 'receivable'>('payable');
    let counterparty = $state('');
    let principalInput = $state('100000');
    let startedOn = $state(todayIso);
    let dueOn = $state('');
    let accountId = $state<string>('');
    let note = $state('');
    let submitting = $state(false);

    function submit(event: SubmitEvent): void {
        event.preventDefault();
        const principal = parseMoneyInput(principalInput);
        if (!principal || principal <= 0) {
            return;
        }

        submitting = true;
        router.post(
            storeDebt().url,
            {
                direction,
                counterparty,
                principal,
                started_on: startedOn,
                due_on: dueOn || null,
                account_id: accountId === '' ? null : Number(accountId),
                note: note.trim() || null,
            },
            {
                onFinish: () => (submitting = false),
                onSuccess: () => {
                    sheetOpen = false;
                    counterparty = '';
                    note = '';
                },
            },
        );
    }
</script>

<AppHead title="Hutang & Piutang" />

<div class="flex flex-col gap-4">
    <WindowCard title="Ringkasan Hutang & Piutang" tone="plum">
        <div class="grid grid-cols-2 gap-3">
            <div>
                <p class="text-[11px] font-bold text-ink-soft uppercase">
                    Hutang Saya
                </p>
                <p class="money-nums font-pixel text-2xl text-brick">
                    {formatMoney(summary.payable)}
                </p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-ink-soft uppercase">
                    Piutang
                </p>
                <p class="money-nums font-pixel text-2xl text-teal">
                    {formatMoney(summary.receivable)}
                </p>
            </div>
        </div>
        <BevelButton
            variant="accent"
            class="mt-3 w-full"
            onclick={() => (sheetOpen = true)}
        >
            + Catat Hutang / Piutang
        </BevelButton>
    </WindowCard>

    {#if debts.length === 0}
        <WindowCard title="Bersih!" tone="olive">
            <p class="text-sm text-ink-soft">
                Belum ada catatan hutang atau piutang.
            </p>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each debts as debt (debt.id)}
                <Link
                    href={showDebt(debt.id)}
                    class="retro-shadow-sm flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 p-3"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="border border-ink bg-paper px-1.5 py-0.5 text-[10px] font-bold uppercase"
                            >
                                {debt.direction_label}
                            </span>
                            {#if debt.status === 'paid'}
                                <Stamp label="LUNAS" tone="olive" />
                            {:else if debt.due_days_diff !== null && debt.due_days_diff < 0}
                                <Stamp
                                    label={`Lewat ${Math.abs(debt.due_days_diff)} hr`}
                                    tone="brick"
                                />
                            {:else if debt.due_days_diff !== null && debt.due_days_diff <= 3}
                                <Stamp
                                    label={`H-${debt.due_days_diff}`}
                                    tone="mustard"
                                />
                            {/if}
                        </div>
                        <p class="mt-1 truncate text-sm font-bold">
                            {debt.counterparty}
                        </p>
                        {#if debt.due_on}
                            <p class="text-xs text-ink-soft">
                                Jatuh tempo: {formatDate(debt.due_on)}
                            </p>
                        {/if}
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="money-nums font-pixel text-2xl leading-none">
                            {formatMoney(debt.remaining)}
                        </p>
                        <p class="money-nums text-[11px] text-ink-soft">
                            dari {formatMoney(debt.principal)}
                        </p>
                    </div>
                </Link>
            {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={sheetOpen} title="Catat Hutang / Piutang">
    <form onsubmit={submit} class="flex flex-col gap-3">
        <div class="grid grid-cols-2 gap-2">
            <BevelButton
                variant={direction === 'payable' ? 'danger' : 'ghost'}
                class="min-h-10 text-xs"
                onclick={() => (direction = 'payable')}
            >
                Saya Berhutang
            </BevelButton>
            <BevelButton
                variant={direction === 'receivable' ? 'primary' : 'ghost'}
                class="min-h-10 text-xs"
                onclick={() => (direction = 'receivable')}
            >
                Orang Berhutang
            </BevelButton>
        </div>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nama Pihak
            <input
                type="text"
                bind:value={counterparty}
                required
                maxlength={100}
                placeholder="mis. Budi / Klien A"
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nominal Pokok (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={principalInput}
                required
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Tanggal Mulai
                <input
                    type="date"
                    bind:value={startedOn}
                    required
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                />
            </label>
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Jatuh Tempo
                <input
                    type="date"
                    bind:value={dueOn}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                />
            </label>
        </div>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Catat ke Saldo Akun? (Opsional)
            <select
                bind:value={accountId}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-xs font-normal"
            >
                <option value="">Tidak (Catatan saja)</option>
                {#each accounts as acc (acc.id)}
                    <option value={String(acc.id)}>{acc.name}</option>
                {/each}
            </select>
        </label>

        <input
            type="text"
            bind:value={note}
            maxlength={255}
            placeholder="Catatan (opsional)"
            class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm"
        />

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="w-full"
        >
            Simpan
        </BevelButton>
    </form>
</BottomSheet>
