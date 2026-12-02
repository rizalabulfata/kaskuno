<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import { tick, untrack } from 'svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import Keypad from '@/components/retro/Keypad.svelte';
    import { formatMoney, parseMoneyInput } from '@/lib/format';
    import {
        store as storeTransaction,
        update as updateTransaction,
    } from '@/routes/transactions';

    type QuickAccount = {
        id: number;
        name: string;
        balance: number;
    };

    type QuickCategory = {
        id: number;
        name: string;
        type: 'income' | 'expense';
        color: string;
    };

    export type TransactionFormValues = {
        type?: 'income' | 'expense' | 'transfer';
        amount?: number;
        account_id?: number;
        to_account_id?: number | null;
        category_id?: number | null;
        occurred_on?: string;
        note?: string | null;
    };

    let {
        mode = 'create',
        transactionId,
        initialValues = {},
        lockType = false,
        onsuccess,
    }: {
        mode?: 'create' | 'edit';
        transactionId?: number;
        initialValues?: TransactionFormValues;
        lockType?: boolean;
        onsuccess?: () => void;
    } = $props();

    const quickAdd = $derived(
        (
            page.props as {
                quickAdd?: {
                    accounts: QuickAccount[];
                    categories: QuickCategory[];
                };
            }
        )?.quickAdd ?? { accounts: [], categories: [] },
    );

    const todayIso = new Date().toISOString().slice(0, 10);
    const yesterdayIso = new Date(Date.now() - 86_400_000)
        .toISOString()
        .slice(0, 10);

    const seed = untrack(() => initialValues);
    const defaultAccountId = untrack(() => quickAdd.accounts[0]?.id ?? 0);
    const defaultToAccountId = untrack(() => quickAdd.accounts[1]?.id ?? 0);

    let type = $state<'income' | 'expense' | 'transfer'>(
        seed.type ?? 'expense',
    );
    let amount = $state<number>(seed.amount ?? 0);
    let accountId = $state<number>(seed.account_id ?? defaultAccountId);
    let toAccountId = $state<number>(
        seed.to_account_id ?? defaultToAccountId,
    );
    let categoryId = $state<number>(seed.category_id ?? 0);
    let occurredOn = $state<string>(seed.occurred_on ?? todayIso);
    let note = $state<string>(seed.note ?? '');
    let submitting = $state(false);
    let errors = $state<Record<string, string>>({});
    let isDesktopPointer = $state(false);
    let useKeypadOverride = $state(false);
    let amountText = $state(
        seed.amount && seed.amount > 0 ? formatMoney(seed.amount, false) : '',
    );
    let amountInputEl = $state<HTMLInputElement | null>(null);
    let keepOpenAfterSubmit = $state(false);

    function nextIdempotencyKey(): string {
        return typeof crypto !== 'undefined' && 'randomUUID' in crypto
            ? crypto.randomUUID()
            : `${Date.now()}-${Math.random()}`;
    }

    let idempotencyKey = $state(nextIdempotencyKey());

    $effect(() => {
        if (typeof window === 'undefined' || !window.matchMedia) {
            return;
        }
        const mq = window.matchMedia('(pointer: fine) and (min-width: 768px)');
        isDesktopPointer = mq.matches;
        const onChange = (e: MediaQueryListEvent): void => {
            isDesktopPointer = e.matches;
        };
        mq.addEventListener('change', onChange);

        if (mq.matches && !useKeypadOverride) {
            void tick().then(() => amountInputEl?.focus());
        }

        return () => mq.removeEventListener('change', onChange);
    });

    function handleAmountInput(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        const parsed = parseMoneyInput(input.value);
        amount = parsed ?? 0;
        amountText = parsed && parsed > 0 ? formatMoney(parsed, false) : '';
    }

    function handleFormKeydown(event: KeyboardEvent): void {
        if (
            mode === 'create' &&
            (event.ctrlKey || event.metaKey) &&
            event.key === 'Enter'
        ) {
            event.preventDefault();
            keepOpenAfterSubmit = true;
            submitForm();
        }
    }

    const filteredCategories = $derived(
        quickAdd.categories.filter((c) => c.type === type),
    );

    $effect(() => {
        if (quickAdd.accounts.length > 0 && accountId === 0) {
            accountId = quickAdd.accounts[0].id;
        }
        if (quickAdd.accounts.length > 1 && toAccountId === 0) {
            toAccountId =
                quickAdd.accounts.find((a) => a.id !== accountId)?.id ??
                quickAdd.accounts[1].id;
        }
    });

    $effect(() => {
        if (
            type !== 'transfer' &&
            filteredCategories.length > 0 &&
            !filteredCategories.some((c) => c.id === categoryId)
        ) {
            categoryId = filteredCategories[0].id;
        }
    });

    function submit(event: SubmitEvent): void {
        event.preventDefault();
        keepOpenAfterSubmit = false;
        submitForm();
    }

    function submitForm(): void {
        if (amount <= 0 || accountId === 0) {
            return;
        }

        submitting = true;
        errors = {};

        const basePayload = {
            type,
            amount,
            account_id: accountId,
            to_account_id: type === 'transfer' ? toAccountId : null,
            category_id: type === 'transfer' ? null : categoryId,
            occurred_on: occurredOn,
            note: note.trim() || null,
        };

        const options = {
            preserveScroll: true,
            onError: (err: Record<string, string>) => {
                errors = err;
            },
            onFinish: () => {
                submitting = false;
            },
            onSuccess: () => {
                if (keepOpenAfterSubmit && mode === 'create') {
                    keepOpenAfterSubmit = false;
                    amount = 0;
                    amountText = '';
                    note = '';
                    idempotencyKey = nextIdempotencyKey();
                    void tick().then(() => amountInputEl?.focus());
                    return;
                }
                onsuccess?.();
            },
        };

        if (mode === 'edit' && transactionId !== undefined) {
            router.put(
                updateTransaction(transactionId).url,
                basePayload,
                options,
            );
            return;
        }

        router.post(
            storeTransaction().url,
            {
                ...basePayload,
                idempotency_key: idempotencyKey,
            },
            options,
        );
    }
</script>

{#if quickAdd.accounts.length === 0}
    <p class="text-sm text-ink-soft">
        Buat minimal satu akun terlebih dahulu sebelum mencatat transaksi.
    </p>
{:else}
    <form onsubmit={submit} class="flex flex-col gap-3">
        <div class="grid grid-cols-3 gap-1.5">
            <BevelButton
                variant={type === 'expense' ? 'danger' : 'ghost'}
                class="min-h-10 px-2 text-xs"
                disabled={lockType}
                onclick={() => (type = 'expense')}
            >
                Keluar
            </BevelButton>
            <BevelButton
                variant={type === 'income' ? 'primary' : 'ghost'}
                class="min-h-10 px-2 text-xs"
                disabled={lockType}
                onclick={() => (type = 'income')}
            >
                Masuk
            </BevelButton>
            <BevelButton
                variant={type === 'transfer' ? 'accent' : 'ghost'}
                class="min-h-10 px-2 text-xs"
                disabled={lockType}
                onclick={() => (type = 'transfer')}
            >
                Transfer
            </BevelButton>
        </div>
        {#if errors.type}
            <p class="text-xs font-bold text-brick">{errors.type}</p>
        {/if}

        {#if isDesktopPointer && !useKeypadOverride}
            <div class="flex flex-col gap-1">
                <div class="flex items-center justify-between">
                    <label
                        for="tx-amount-desktop"
                        class="text-xs font-bold uppercase"
                    >
                        Nominal (Rp)
                    </label>
                    <button
                        type="button"
                        onclick={() => (useKeypadOverride = true)}
                        class="cursor-pointer text-[11px] font-bold text-ink-soft underline"
                    >
                        Pakai Keypad
                    </button>
                </div>
                <div
                    class="flex items-center rounded-sm border-2 border-ink bg-paper px-3 py-2"
                >
                    <span class="mr-2 font-pixel text-2xl text-ink-soft">Rp</span>
                    <input
                        id="tx-amount-desktop"
                        bind:this={amountInputEl}
                        type="text"
                        inputmode="numeric"
                        value={amountText}
                        oninput={handleAmountInput}
                        onkeydown={handleFormKeydown}
                        placeholder="0"
                        class="money-nums w-full bg-transparent font-pixel text-3xl leading-none focus:outline-none"
                    />
                </div>
                {#if mode === 'create'}
                    <p class="text-[10px] text-ink-soft">
                        Enter: simpan · Ctrl/⌘+Enter: simpan &amp; catat lagi
                    </p>
                {/if}
            </div>
        {:else}
            {#if isDesktopPointer}
                <div class="flex justify-end">
                    <button
                        type="button"
                        onclick={() => (useKeypadOverride = false)}
                        class="cursor-pointer text-[11px] font-bold text-ink-soft underline"
                    >
                        Ketik langsung
                    </button>
                </div>
            {/if}
            <Keypad bind:value={amount} />
        {/if}
        {#if errors.amount}
            <p class="text-xs font-bold text-brick">{errors.amount}</p>
        {/if}

        {#if type !== 'transfer'}
            <div>
                <p class="mb-1 text-xs font-bold uppercase">Kategori</p>
                <div class="grid grid-cols-3 gap-1.5">
                    {#each filteredCategories as cat (cat.id)}
                        <button
                            type="button"
                            onclick={() => (categoryId = cat.id)}
                            class="min-h-10 truncate rounded-sm border-2 border-ink px-2 py-1 text-xs font-bold {categoryId ===
                            cat.id
                                ? 'bg-mustard text-ink'
                                : 'bg-paper text-ink'}"
                        >
                            {cat.name}
                        </button>
                    {/each}
                </div>
                {#if errors.category_id}
                    <p class="mt-1 text-xs font-bold text-brick">
                        {errors.category_id}
                    </p>
                {/if}
            </div>
        {/if}

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                {type === 'transfer' ? 'Dari Akun' : 'Akun'}
                <select
                    bind:value={accountId}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                >
                    {#each quickAdd.accounts as acc (acc.id)}
                        <option value={acc.id}>{acc.name}</option>
                    {/each}
                </select>
                {#if errors.account_id}
                    <span class="text-xs font-bold text-brick normal-case">
                        {errors.account_id}
                    </span>
                {/if}
            </label>

            {#if type === 'transfer'}
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Ke Akun
                    <select
                        bind:value={toAccountId}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                    >
                        {#each quickAdd.accounts as acc (acc.id)}
                            <option value={acc.id}>{acc.name}</option>
                        {/each}
                    </select>
                    {#if errors.to_account_id}
                        <span class="text-xs font-bold text-brick normal-case">
                            {errors.to_account_id}
                        </span>
                    {/if}
                </label>
            {:else}
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Tanggal
                    <input
                        type="date"
                        bind:value={occurredOn}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                    />
                    {#if errors.occurred_on}
                        <span class="text-xs font-bold text-brick normal-case">
                            {errors.occurred_on}
                        </span>
                    {/if}
                </label>
            {/if}
        </div>

        {#if type === 'transfer'}
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Tanggal
                <input
                    type="date"
                    bind:value={occurredOn}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                />
                {#if errors.occurred_on}
                    <span class="text-xs font-bold text-brick normal-case">
                        {errors.occurred_on}
                    </span>
                {/if}
            </label>
        {/if}

        <div class="flex gap-2">
            <button
                type="button"
                onclick={() => (occurredOn = todayIso)}
                class="border border-ink px-2 py-1 text-xs font-bold {occurredOn ===
                todayIso
                    ? 'bg-mustard'
                    : 'bg-paper'}"
            >
                Hari ini
            </button>
            <button
                type="button"
                onclick={() => (occurredOn = yesterdayIso)}
                class="border border-ink px-2 py-1 text-xs font-bold {occurredOn ===
                yesterdayIso
                    ? 'bg-mustard'
                    : 'bg-paper'}"
            >
                Kemarin
            </button>
        </div>

        <div>
            <input
                type="text"
                bind:value={note}
                onkeydown={handleFormKeydown}
                maxlength={255}
                placeholder="Catatan (opsional)"
                class="min-h-10 w-full rounded-sm border-2 border-ink bg-paper px-3 text-sm"
            />
            {#if errors.note}
                <p class="mt-1 text-xs font-bold text-brick">{errors.note}</p>
            {/if}
        </div>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            disabled={amount <= 0}
            class="w-full"
        >
            {mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Transaksi'}
        </BevelButton>
    </form>
{/if}
