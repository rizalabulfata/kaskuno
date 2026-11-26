<script module lang="ts">
    import { show as onboardingShow } from '@/routes/onboarding';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Setup Awal',
                href: onboardingShow(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { parseMoneyInput } from '@/lib/format';
    import { store as storeOnboarding } from '@/routes/onboarding';

    let accountName = $state('Dompet Tunai');
    let accountType = $state('cash');
    let initialBalance = $state('0');
    let submitting = $state(false);

    function finish(skip = false): void {
        submitting = true;
        router.post(
            storeOnboarding().url,
            skip
                ? { skip: true }
                : {
                      account_name: accountName,
                      account_type: accountType,
                      initial_balance: parseMoneyInput(initialBalance) ?? 0,
                  },
            {
                onFinish: () => (submitting = false),
            },
        );
    }
</script>

<AppHead title="Setup Awal" />

<div class="flex flex-col gap-4">
    <WindowCard title="Selamat Datang di KasKuno!" tone="mustard">
        <p class="text-sm">
            ① Buat akun pertamamu, ② kami siapkan kategori pengeluaran &
            pemasukan otomatis, lalu ③ siap mencatat!
        </p>

        <form
            onsubmit={(e) => {
                e.preventDefault();
                finish(false);
            }}
            class="mt-4 flex flex-col gap-3"
        >
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Nama Akun Pertama
                <input
                    type="text"
                    bind:value={accountName}
                    required
                    maxlength={80}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                />
            </label>

            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Jenis
                <select
                    bind:value={accountType}
                    class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                >
                    <option value="cash">Tunai</option>
                    <option value="bank">Bank</option>
                    <option value="ewallet">E-Wallet</option>
                </select>
            </label>

            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Saldo Awal (Rp)
                <input
                    type="text"
                    inputmode="numeric"
                    bind:value={initialBalance}
                    class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                />
            </label>

            <BevelButton
                type="submit"
                variant="primary"
                loading={submitting}
                class="mt-2 w-full"
            >
                Selesai & Mulai Catat
            </BevelButton>

            <BevelButton
                variant="ghost"
                disabled={submitting}
                onclick={() => finish(true)}
                class="w-full"
            >
                Lewati Setup
            </BevelButton>
        </form>
    </WindowCard>
</div>
