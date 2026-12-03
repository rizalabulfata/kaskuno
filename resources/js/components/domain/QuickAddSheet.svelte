<script lang="ts">
    import TransactionForm, {
        type TransactionFormValues,
    } from '@/components/domain/TransactionForm.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import { parse as parseTextRoute } from '@/routes/capture';
    import { show as showDraftRoute } from '@/routes/capture/drafts';
    import { store as storeReceiptRoute } from '@/routes/capture/receipts';

    let {
        open = $bindable(false),
        initialType = 'expense',
    }: {
        open: boolean;
        initialType?: 'income' | 'expense' | 'transfer';
    } = $props();

    type TabMode = 'manual' | 'paste' | 'scan';

    let activeTab = $state<TabMode>('manual');
    let prefill = $state<TransactionFormValues | null>(null);
    let formKey = $state(0);

    let pasteText = $state('');
    let pasteLoading = $state(false);
    let pasteError = $state<string | null>(null);

    let scanLoading = $state(false);
    let scanProgress = $state(0);
    let scanError = $state<string | null>(null);
    let scanAbort: AbortController | null = null;

    function xsrfToken(): string {
        if (typeof document === 'undefined') {
            return '';
        }
        const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[1]) : '';
    }

    function resetState(): void {
        scanAbort?.abort();
        scanAbort = null;
        activeTab = 'manual';
        prefill = null;
        pasteText = '';
        pasteError = null;
        scanError = null;
        scanLoading = false;
        scanProgress = 0;
    }

    async function handleParseText(event: SubmitEvent): Promise<void> {
        event.preventDefault();
        if (!pasteText.trim()) {
            return;
        }
        pasteLoading = true;
        pasteError = null;

        try {
            const response = await fetch(parseTextRoute().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify({ text: pasteText }),
            });

            if (!response.ok) {
                pasteError = 'Gagal menganalisis teks.';
                return;
            }

            const data = (await response.json()) as {
                transactions?: Array<{
                    type?: 'income' | 'expense' | 'transfer';
                    amount?: number | null;
                    occurred_on?: string;
                    account_id?: number | null;
                    to_account_id?: number | null;
                    category_id?: number | null;
                    note?: string | null;
                }>;
            };

            const first = data.transactions?.[0];
            if (!first || !first.amount) {
                pasteError =
                    'Nominal belum terbaca. Contoh: "kopi 20rb" atau "gaji 7jt".';
                return;
            }

            prefill = {
                type: first.type ?? 'expense',
                amount: first.amount ?? 0,
                occurred_on: first.occurred_on ?? undefined,
                account_id: first.account_id ?? undefined,
                to_account_id: first.to_account_id ?? undefined,
                category_id: first.category_id ?? undefined,
                note: first.note ?? undefined,
            };
            formKey += 1;
            activeTab = 'manual';
        } catch {
            pasteError = 'Koneksi terganggu. Coba lagi.';
        } finally {
            pasteLoading = false;
        }
    }

    async function handleFileSelect(event: Event): Promise<void> {
        const input = event.currentTarget as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) {
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            scanError = 'Ukuran gambar terlalu besar (maksimal 10 MB).';
            return;
        }

        scanAbort?.abort();
        scanAbort = new AbortController();
        const signal = scanAbort.signal;

        scanLoading = true;
        scanProgress = 25;
        scanError = null;

        try {
            const formData = new FormData();
            formData.append('image', file);

            const response = await fetch(storeReceiptRoute().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: formData,
                signal,
            });

            if (!response.ok) {
                scanError = 'Gagal mengunggah struk. Pastikan format JPG/PNG/WebP.';
                scanLoading = false;
                return;
            }

            const { draft_id: draftId } = (await response.json()) as {
                draft_id: number;
            };
            scanProgress = 55;

            for (let attempt = 0; attempt < 25; attempt++) {
                if (signal.aborted) {
                    return;
                }
                const delayMs = attempt < 2 ? 400 : attempt < 5 ? 600 : attempt < 12 ? 1000 : 1500;
                await new Promise((r) => setTimeout(r, delayMs));
                if (signal.aborted) {
                    return;
                }
                scanProgress = Math.min(95, 55 + attempt * 3);

                const poll = await fetch(showDraftRoute(draftId).url, {
                    headers: { Accept: 'application/json' },
                    signal,
                });
                if (!poll.ok) {
                    continue;
                }
                const draft = (await poll.json()) as {
                    status: string;
                    parsed: {
                        type?: 'income' | 'expense' | 'transfer';
                        amount?: number | null;
                        occurred_on?: string;
                        account_id?: number | null;
                        category_id?: number | null;
                        note?: string | null;
                    };
                };

                if (draft.status === 'failed') {
                    scanError = 'Struk tidak terbaca. Silakan isi manual.';
                    scanLoading = false;
                    return;
                }

                if (draft.parsed?.amount || attempt >= 2) {
                    prefill = {
                        type: draft.parsed.type ?? 'expense',
                        amount: draft.parsed.amount ?? 0,
                        occurred_on: draft.parsed.occurred_on ?? undefined,
                        account_id: draft.parsed.account_id ?? undefined,
                        category_id: draft.parsed.category_id ?? undefined,
                        note: draft.parsed.note ?? undefined,
                    };
                    formKey += 1;
                    scanProgress = 100;
                    scanLoading = false;
                    activeTab = 'manual';
                    return;
                }
            }

            scanError = 'Waktu proses habis. Cek Kotak Masuk sebentar lagi.';
        } catch {
            scanError = 'Gagal memproses gambar.';
        } finally {
            scanLoading = false;
        }
    }
</script>

<BottomSheet bind:open title="Catat Cepat" onclose={resetState}>
    {#if open}
        <div class="mb-3 grid grid-cols-3 gap-1.5">
            <button
                type="button"
                onclick={() => (activeTab = 'manual')}
                class="min-h-9 cursor-pointer border-2 border-frame px-2 text-xs font-bold radius-theme {activeTab ===
                'manual'
                    ? 'bg-mustard text-ink'
                    : 'bg-paper text-ink-soft'}"
            >
                Manual
            </button>
            <button
                type="button"
                onclick={() => (activeTab = 'paste')}
                class="min-h-9 cursor-pointer border-2 border-frame px-2 text-xs font-bold radius-theme {activeTab ===
                'paste'
                    ? 'bg-mustard text-ink'
                    : 'bg-paper text-ink-soft'}"
            >
                Tempel Teks
            </button>
            <button
                type="button"
                onclick={() => (activeTab = 'scan')}
                class="min-h-9 cursor-pointer border-2 border-frame px-2 text-xs font-bold radius-theme {activeTab ===
                'scan'
                    ? 'bg-mustard text-ink'
                    : 'bg-paper text-ink-soft'}"
            >
                Scan Struk
            </button>
        </div>

        {#if activeTab === 'paste'}
            <form onsubmit={handleParseText} class="flex flex-col gap-3">
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Tempel catatan transaksi
                    <textarea
                        bind:value={pasteText}
                        rows={3}
                        placeholder="Contoh: kopi kenangan 25rb pakai gopay"
                        class="rounded-sm border-2 border-frame bg-paper p-2.5 text-sm font-normal"
                    ></textarea>
                </label>
                {#if pasteError}
                    <p class="text-xs font-bold text-brick">{pasteError}</p>
                {/if}
                <BevelButton
                    type="submit"
                    variant="primary"
                    loading={pasteLoading}
                    disabled={!pasteText.trim()}
                    class="w-full"
                >
                    Analisis Teks
                </BevelButton>
            </form>
        {:else if activeTab === 'scan'}
            <div class="flex flex-col gap-3">
                <label
                    class="flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 rounded-sm border-2 border-dashed border-frame bg-paper p-4 text-center"
                >
                    <span class="text-xs font-bold uppercase">
                        Pilih atau Ambil Foto Struk
                    </span>
                    <span class="text-[11px] text-ink-soft">
                        JPG, PNG, WebP (maks. 10 MB)
                    </span>
                    <input
                        type="file"
                        accept="image/*"
                        capture="environment"
                        onchange={handleFileSelect}
                        disabled={scanLoading}
                        class="sr-only"
                    />
                </label>

                {#if scanLoading}
                    <div class="flex flex-col gap-1.5">
                        <p class="text-xs font-bold text-ink-soft">
                            Membaca struk...
                        </p>
                        <ChunkyProgress
                            percentage={scanProgress}
                            status="safe"
                            segments={10}
                        />
                    </div>
                {/if}

                {#if scanError}
                    <p class="text-xs font-bold text-brick">{scanError}</p>
                {/if}
            </div>
        {:else}
            {#key formKey}
                <TransactionForm
                    mode="create"
                    initialValues={prefill ?? { type: initialType }}
                    onsuccess={() => {
                        resetState();
                        open = false;
                    }}
                />
            {/key}
        {/if}
    {/if}
</BottomSheet>
