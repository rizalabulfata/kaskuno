<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import Keypad from '@/components/retro/Keypad.svelte';
    import { store as storeTransaction } from '@/routes/transactions';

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

    let {
        open = $bindable(false),
        initialType = 'expense',
    }: {
        open: boolean;
        initialType?: 'income' | 'expense' | 'transfer';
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

    let type = $state<'income' | 'expense' | 'transfer'>('expense');
    let amount = $state(0);
    let accountId = $state<number>(0);
    let toAccountId = $state<number>(0);
    let categoryId = $state<number>(0);
    let occurredOn = $state(todayIso);
    let note = $state('');
    let submitting = $state(false);
    let idempotencyKey = $state('');

    $effect(() => {
        if (open) {
            type = initialType;
            amount = 0;
            occurredOn = todayIso;
            note = '';
            idempotencyKey =
                typeof crypto !== 'undefined' && 'randomUUID' in crypto
                    ? crypto.randomUUID()
                    : `${Date.now()}-${Math.random()}`;

            if (quickAdd.accounts.length > 0 && accountId === 0) {
                accountId = quickAdd.accounts[0].id;
            }
            if (quickAdd.accounts.length > 1 && toAccountId === 0) {
                toAccountId = quickAdd.accounts[1].id;
            }
        }
    });

    const filteredCategories = $derived(
        quickAdd.categories.filter((c) => c.type === type),
    );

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
        if (amount <= 0 || accountId === 0) {
            return;
        }

        submitting = true;
        router.post(
            storeTransaction().url,
            {
                type,
                amount,
                account_id: accountId,
                to_account_id: type === 'transfer' ? toAccountId : null,
                category_id: type === 'transfer' ? null : categoryId,
                occurred_on: occurredOn,
                note: note.trim() || null,
                idempotency_key: idempotencyKey,
            },
            {
                preserveScroll: true,
                onFinish: () => (submitting = false),
                onSuccess: () => {
                    open = false;
                },
            },
        );
    }
</script>

<BottomSheet bind:open title="Catat Cepat">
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
                    onclick={() => (type = 'expense')}
                >
                    Keluar
                </BevelButton>
                <BevelButton
                    variant={type === 'income' ? 'primary' : 'ghost'}
                    class="min-h-10 px-2 text-xs"
                    onclick={() => (type = 'income')}
                >
                    Masuk
                </BevelButton>
                <BevelButton
                    variant={type === 'transfer' ? 'accent' : 'ghost'}
                    class="min-h-10 px-2 text-xs"
                    onclick={() => (type = 'transfer')}
                >
                    Transfer
                </BevelButton>
            </div>

            <Keypad bind:value={amount} />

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
                </label>

                {#if type === 'transfer'}
                    <label
                        class="flex flex-col gap-1 text-xs font-bold uppercase"
                    >
                        Ke Akun
                        <select
                            bind:value={toAccountId}
                            class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                        >
                            {#each quickAdd.accounts as acc (acc.id)}
                                <option value={acc.id}>{acc.name}</option>
                            {/each}
                        </select>
                    </label>
                {:else}
                    <label
                        class="flex flex-col gap-1 text-xs font-bold uppercase"
                    >
                        Tanggal
                        <input
                            type="date"
                            bind:value={occurredOn}
                            class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                        />
                    </label>
                {/if}
            </div>

            {#if type !== 'transfer'}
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
            {/if}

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
                disabled={amount <= 0}
                class="w-full"
            >
                Simpan Transaksi
            </BevelButton>
        </form>
    {/if}
</BottomSheet>
