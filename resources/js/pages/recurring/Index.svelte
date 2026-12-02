<script module lang="ts">
    import { index as recurringIndex } from '@/routes/recurring';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Transaksi Berulang',
                href: recurringIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import {
        destroy as destroyRecurring,
        store as storeRecurring,
    } from '@/routes/recurring';

    let {
        rules,
        accounts,
        categories,
    }: {
        rules: Array<{
            id: number;
            type: 'income' | 'expense';
            type_label: string;
            amount: number;
            note: string | null;
            frequency_label: string;
            interval: number;
            next_run_on: string;
            auto_post: boolean;
            is_active: boolean;
            account_name: string;
            category_name: string | null;
        }>;
        accounts: Array<{ id: number; name: string }>;
        categories: Array<{ id: number; name: string; type: 'income' | 'expense' }>;
    } = $props();

    const todayIso = new Date().toISOString().slice(0, 10);

    let sheetOpen = $state(false);
    let type = $state<'income' | 'expense'>('expense');
    let accountId = $state(0);
    let categoryId = $state(0);
    let amountInput = $state('100000');
    let frequency = $state('monthly');
    let startsOn = $state(todayIso);
    let note = $state('');
    let submitting = $state(false);

    const filteredCategories = $derived(
        categories.filter((c) => c.type === type),
    );

    $effect(() => {
        if (accounts.length > 0 && accountId === 0) {
            accountId = accounts[0].id;
        }
        if (
            filteredCategories.length > 0 &&
            !filteredCategories.some((c) => c.id === categoryId)
        ) {
            categoryId = filteredCategories[0].id;
        }
    });

    function submit(event: SubmitEvent): void {
        event.preventDefault();
        const amount = parseMoneyInput(amountInput);
        if (!amount || amount <= 0 || accountId === 0 || categoryId === 0) {
            return;
        }

        submitting = true;
        router.post(
            storeRecurring().url,
            {
                type,
                account_id: accountId,
                category_id: categoryId,
                amount,
                frequency,
                interval: 1,
                starts_on: startsOn,
                note: note.trim() || null,
                auto_post: true,
            },
            {
                onFinish: () => (submitting = false),
                onSuccess: () => {
                    sheetOpen = false;
                    note = '';
                },
            },
        );
    }
</script>

<AppHead title="Transaksi Berulang" />

<div class="flex flex-col gap-4">
    <WindowCard title="Jadwal Otomatis" tone="plum">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs text-ink-soft">
                Catat tagihan rutin atau gaji secara otomatis.
            </p>
            <BevelButton variant="accent" onclick={() => (sheetOpen = true)}>
                + Jadwal
            </BevelButton>
        </div>
    </WindowCard>

    {#if rules.length === 0}
        <WindowCard title="Belum Ada Jadwal" tone="mustard">
            <p class="text-sm text-ink-soft">
                Tambahkan transaksi berulang seperti sewa kos, internet, atau
                gaji bulanan.
            </p>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {#each rules as rule (rule.id)}
            <div
                class="retro-shadow-sm flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 p-3"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold">
                        {rule.category_name ?? rule.type_label} · {rule.frequency_label}
                    </p>
                    <p class="text-xs text-ink-soft">
                        {rule.account_name} · Berikutnya: {formatDate(
                            rule.next_run_on,
                        )}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span class="money-nums font-pixel text-xl">
                        {formatMoney(rule.amount)}
                    </span>
                    <button
                        type="button"
                        onclick={() =>
                            router.delete(destroyRecurring(rule.id).url)}
                        class="text-xs font-bold text-brick underline"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={sheetOpen} title="Tambah Transaksi Berulang">
    <form onsubmit={submit} class="flex flex-col gap-3">
        <div class="grid grid-cols-2 gap-2">
            <BevelButton
                variant={type === 'expense' ? 'danger' : 'ghost'}
                class="min-h-10 text-xs"
                onclick={() => (type = 'expense')}
            >
                Pengeluaran
            </BevelButton>
            <BevelButton
                variant={type === 'income' ? 'primary' : 'ghost'}
                class="min-h-10 text-xs"
                onclick={() => (type = 'income')}
            >
                Pemasukan
            </BevelButton>
        </div>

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

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Akun
                <select
                    bind:value={accountId}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                >
                    {#each accounts as acc (acc.id)}
                        <option value={acc.id}>{acc.name}</option>
                    {/each}
                </select>
            </label>
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Kategori
                <select
                    bind:value={categoryId}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                >
                    {#each filteredCategories as cat (cat.id)}
                        <option value={cat.id}>{cat.name}</option>
                    {/each}
                </select>
            </label>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Frekuensi
                <select
                    bind:value={frequency}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                >
                    <option value="daily">Harian</option>
                    <option value="weekly">Mingguan</option>
                    <option value="monthly">Bulanan</option>
                    <option value="yearly">Tahunan</option>
                </select>
            </label>
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Mulai
                <input
                    type="date"
                    bind:value={startsOn}
                    required
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                />
            </label>
        </div>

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
            Simpan Jadwal
        </BevelButton>
    </form>
</BottomSheet>
