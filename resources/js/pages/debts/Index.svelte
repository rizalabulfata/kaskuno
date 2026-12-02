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
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import MoneyInput from '@/components/retro/MoneyInput.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import { show as showDebt, store as storeDebt } from '@/routes/debts';

    type DebtItem = {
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
        due_days_diff: number | null;
        installment_count: number | null;
        installment_paid_count: number;
        installment_amount: number | null;
        installment_day: number | null;
        is_installment: boolean;
        status: 'active' | 'paid';
        status_label: string;
        note: string | null;
    };

    type DebtKindOption = {
        value: string;
        label: string;
        installment_default: boolean;
    };

    let {
        debts,
        summary,
        kinds = [],
        accounts,
    }: {
        debts: DebtItem[];
        summary: {
            payable: number;
            receivable: number;
            monthly_installment?: number;
        };
        kinds?: DebtKindOption[];
        accounts: Array<{ id: number; name: string }>;
    } = $props();

    const todayIso = new Date().toISOString().slice(0, 10);

    let filterTab = $state<'all' | 'payable' | 'receivable' | 'installment'>(
        'all',
    );
    let sheetOpen = $state(false);
    let direction = $state<'payable' | 'receivable'>('payable');
    let kind = $state('personal');
    let counterparty = $state('');
    let principalInput = $state('100000');
    let useInstallment = $state(false);
    let installmentCountInput = $state('6');
    let installmentAmountInput = $state('');
    let installmentAmountTouched = $state(false);
    let installmentDayInput = $state('');
    let startedOn = $state(todayIso);
    let dueOn = $state('');
    let accountId = $state<string>('');
    let note = $state('');
    let submitting = $state(false);

    const filteredDebts = $derived.by(() => {
        if (filterTab === 'payable') {
            return debts.filter((d) => d.direction === 'payable');
        }
        if (filterTab === 'receivable') {
            return debts.filter((d) => d.direction === 'receivable');
        }
        if (filterTab === 'installment') {
            return debts.filter((d) => d.is_installment);
        }
        return debts;
    });

    const parsedPrincipal = $derived(parseMoneyInput(principalInput) ?? 0);
    const parsedTenor = $derived(
        Math.max(0, Number.parseInt(installmentCountInput || '0', 10) || 0),
    );
    const autoInstallmentAmount = $derived(
        parsedPrincipal > 0 && parsedTenor > 0
            ? Math.ceil(parsedPrincipal / parsedTenor)
            : 0,
    );

    $effect(() => {
        if (useInstallment && !installmentAmountTouched) {
            installmentAmountInput =
                autoInstallmentAmount > 0 ? String(autoInstallmentAmount) : '';
        }
    });

    const parsedInstallmentAmount = $derived(
        parseMoneyInput(installmentAmountInput) ?? autoInstallmentAmount,
    );
    const previewTotalObligation = $derived(
        useInstallment && parsedTenor > 0 && parsedInstallmentAmount > 0
            ? Math.max(parsedPrincipal, parsedTenor * parsedInstallmentAmount)
            : parsedPrincipal,
    );
    const previewInterest = $derived(
        Math.max(0, previewTotalObligation - parsedPrincipal),
    );

    function handleKindChange(nextKind: string): void {
        kind = nextKind;
        const found = kinds.find((k) => k.value === nextKind);
        if (found?.installment_default) {
            direction = 'payable';
            useInstallment = true;
        }
    }

    function selectTenor(tenor: number): void {
        installmentCountInput = String(tenor);
        installmentAmountTouched = false;
    }

    function submit(event: SubmitEvent): void {
        event.preventDefault();
        const principal = parseMoneyInput(principalInput);
        if (!principal || principal <= 0) {
            return;
        }

        const count =
            useInstallment && parsedTenor > 0 ? parsedTenor : null;
        const perMonth =
            useInstallment && count !== null
                ? (parseMoneyInput(installmentAmountInput) ?? autoInstallmentAmount)
                : null;
        const dayVal = Number.parseInt(installmentDayInput || '0', 10);
        const day =
            useInstallment && dayVal >= 1 && dayVal <= 31 ? dayVal : null;

        submitting = true;
        router.post(
            storeDebt().url,
            {
                direction,
                kind,
                counterparty,
                principal,
                started_on: startedOn,
                due_on: dueOn || null,
                installment_count: count,
                installment_amount: perMonth && perMonth > 0 ? perMonth : null,
                installment_day: day,
                account_id: accountId === '' ? null : Number(accountId),
                note: note.trim() || null,
            },
            {
                onFinish: () => (submitting = false),
                onSuccess: () => {
                    sheetOpen = false;
                    counterparty = '';
                    note = '';
                    kind = 'personal';
                    useInstallment = false;
                    installmentAmountTouched = false;
                    installmentDayInput = '';
                },
            },
        );
    }

    function installmentPercent(debt: DebtItem): number {
        if (!debt.total_obligation || debt.total_obligation <= 0) {
            return 0;
        }
        const paid = debt.total_obligation - debt.remaining;
        return Math.min(100, Math.round((paid / debt.total_obligation) * 100));
    }
</script>

<AppHead title="Hutang & Piutang" />

<div class="flex flex-col gap-4">
    <WindowCard title="Ringkasan Hutang & Piutang" tone="plum">
        <div
            class="grid gap-3 {(summary.monthly_installment ?? 0) > 0
                ? 'grid-cols-3'
                : 'grid-cols-2'}"
        >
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
            {#if (summary.monthly_installment ?? 0) > 0}
                <div>
                    <p class="text-[11px] font-bold text-ink-soft uppercase">
                        Cicilan / Bln
                    </p>
                    <p class="money-nums font-pixel text-2xl text-ink">
                        {formatMoney(summary.monthly_installment ?? 0)}
                    </p>
                </div>
            {/if}
        </div>
        <BevelButton
            variant="accent"
            class="mt-3 w-full"
            onclick={() => (sheetOpen = true)}
        >
            + Catat Hutang / Cicilan
        </BevelButton>
    </WindowCard>

    <div class="flex flex-wrap gap-1.5">
        {#each [['all', 'Semua'], ['payable', 'Hutang'], ['receivable', 'Piutang'], ['installment', 'Cicilan']] as [val, label] (val)}
            <button
                type="button"
                onclick={() =>
                    (filterTab = val as
                        | 'all'
                        | 'payable'
                        | 'receivable'
                        | 'installment')}
                class="cursor-pointer border-2 border-frame px-3 py-1 text-xs font-bold radius-theme {filterTab ===
                val
                    ? 'bg-mustard text-ink'
                    : 'bg-paper-2 text-ink-soft'}"
            >
                {label}
            </button>
        {/each}
    </div>

    {#if filteredDebts.length === 0}
        <WindowCard title="Bersih!" tone="olive">
            <p class="text-sm text-ink-soft">
                Belum ada catatan hutang, piutang, atau cicilan pada filter ini.
            </p>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each filteredDebts as debt (debt.id)}
                <Link
                    href={showDebt(debt.id)}
                    class="retro-shadow-sm flex flex-col justify-between gap-2.5 rounded-sm border-2 border-ink bg-paper-2 p-3"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="border border-ink bg-paper px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                >
                                    {debt.direction_label}
                                </span>
                                {#if debt.kind !== 'personal'}
                                    <span
                                        class="border border-ink bg-mustard/40 px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                    >
                                        {debt.kind_label}
                                    </span>
                                {/if}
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
                                dari {formatMoney(debt.total_obligation)}
                            </p>
                        </div>
                    </div>

                    {#if debt.is_installment && debt.installment_count}
                        <div class="flex flex-col gap-1 border-t border-ink/15 pt-2">
                            <div class="flex justify-between text-[11px] font-bold">
                                <span>
                                    Cicilan {debt.installment_paid_count}/{debt.installment_count}
                                </span>
                                {#if debt.installment_amount}
                                    <span class="money-nums text-ink-soft">
                                        {formatMoney(debt.installment_amount)}/bln
                                    </span>
                                {/if}
                            </div>
                            <ChunkyProgress
                                percentage={installmentPercent(debt)}
                                status={debt.status === 'paid' ? 'safe' : 'warning'}
                                segments={10}
                            />
                        </div>
                    {/if}
                </Link>
            {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={sheetOpen} title="Catat Hutang / Cicilan">
    <form onsubmit={submit} class="flex flex-col gap-3">
        {#if kinds.length > 0}
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Jenis
                <select
                    value={kind}
                    onchange={(e) =>
                        handleKindChange(
                            (e.currentTarget as HTMLSelectElement).value,
                        )}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                >
                    {#each kinds as item (item.value)}
                        <option value={item.value}>{item.label}</option>
                    {/each}
                </select>
            </label>
        {/if}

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
            Nama Pihak / Layanan
            <input
                type="text"
                bind:value={counterparty}
                required
                maxlength={100}
                placeholder="mis. SPayLater / Kartu Kredit BCA / Budi"
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nominal Pokok (Rp)
            <MoneyInput bind:value={principalInput} required={true} />
        </label>

        <label class="flex cursor-pointer items-center gap-2 text-xs font-bold">
            <input
                type="checkbox"
                bind:checked={useInstallment}
                class="h-4 w-4 accent-teal"
            />
            <span>Gunakan Skema Cicilan (PayLater / Kredit)</span>
        </label>

        {#if useInstallment}
            <div
                class="flex flex-col gap-2.5 rounded-sm border-2 border-ink bg-paper p-3"
            >
                <div>
                    <p class="mb-1 text-[11px] font-bold uppercase">
                        Tenor (Bulan)
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        {#each [3, 6, 12, 24] as tenor (tenor)}
                            <button
                                type="button"
                                onclick={() => selectTenor(tenor)}
                                class="cursor-pointer border border-ink px-2.5 py-1 text-xs font-bold {parsedTenor ===
                                tenor
                                    ? 'bg-mustard text-ink'
                                    : 'bg-paper-2 text-ink'}"
                            >
                                {tenor}x
                            </button>
                        {/each}
                        <input
                            type="number"
                            min={1}
                            max={600}
                            bind:value={installmentCountInput}
                            oninput={() => (installmentAmountTouched = false)}
                            aria-label="Jumlah tenor bulan"
                            class="w-20 border border-ink bg-paper-2 px-2 py-1 text-xs font-bold"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <label
                        class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                    >
                        Cicilan / Bulan (Rp)
                        <MoneyInput
                            bind:value={installmentAmountInput}
                            oninput={() => (installmentAmountTouched = true)}
                            class="bg-paper-2"
                        />
                    </label>
                    <label
                        class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                    >
                        Tgl Tagihan (1–31)
                        <input
                            type="number"
                            min={1}
                            max={31}
                            placeholder="mis. 25"
                            bind:value={installmentDayInput}
                            class="min-h-10 rounded-sm border border-ink bg-paper-2 px-2 text-xs font-normal"
                        />
                    </label>
                </div>

                <div
                    class="flex justify-between border-t border-ink/20 pt-2 text-[11px]"
                >
                    <span>
                        Total:
                        <strong class="money-nums">
                            {formatMoney(previewTotalObligation)}
                        </strong>
                    </span>
                    <span class="text-ink-soft">
                        Bunga/Biaya:
                        <strong class="money-nums">
                            {formatMoney(previewInterest)}
                        </strong>
                    </span>
                </div>
            </div>
        {/if}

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
