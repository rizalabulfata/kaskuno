<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import CrtOverlay from '@/components/retro/CrtOverlay.svelte';
    import Marquee from '@/components/retro/Marquee.svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login, logout, register } from '@/routes';

    const auth = $derived(
        (page.props as { auth?: { user?: { name?: string } | null } })?.auth,
    );
</script>

<AppHead title="KasKuno — Catat Cepat, Keuangan Jelas" />

<div class="min-h-dvh bg-paper text-ink">
    <CrtOverlay />

    <header class="sticky top-0 z-30 border-b-2 border-frame bg-paper-2 px-4 py-3 md:px-6">
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3">
            <Link href="/" class="flex items-center gap-2.5">
                <span
                    class="frame flex h-9 w-9 shrink-0 items-center justify-center bg-mustard font-display text-xl font-bold text-ink radius-theme"
                >
                    KK
                </span>
                <div>
                    <p class="font-display text-2xl leading-none font-bold uppercase">
                        KasKuno
                    </p>
                    <p class="hidden text-[10px] font-bold text-ink-soft sm:block">
                        Catat cepat, keuangan jelas.
                    </p>
                </div>
            </Link>

            <nav class="flex items-center gap-2" aria-label="Navigasi halaman utama">
                {#if auth?.user}
                    <Link href={toUrl(dashboard())}>
                        <BevelButton variant="primary" class="min-h-9 px-3 text-xs">
                            Buka Beranda
                        </BevelButton>
                    </Link>
                    <BevelButton
                        variant="danger"
                        class="min-h-9 px-3 text-xs"
                        onclick={() => router.post(logout().url)}
                    >
                        <PixelIcon name="logout" size={14} />
                        <span>Keluar</span>
                    </BevelButton>
                {:else}
                    <Link href={toUrl(login())}>
                        <BevelButton variant="ghost" class="min-h-9 px-3 text-xs">
                            Masuk
                        </BevelButton>
                    </Link>
                    <Link href={toUrl(register())}>
                        <BevelButton variant="accent" class="min-h-9 px-3 text-xs">
                            Daftar Gratis
                        </BevelButton>
                    </Link>
                {/if}
            </nav>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-6 md:px-6 md:py-10">
        <Marquee
            text="CATAT TRANSAKSI 3 DETIK · PAYLATER & CICILAN · WORKSPACE KELUARGA & KOMUNITAS · BOT TELEGRAM & WHATSAPP + SCAN STRUK OCR · 8 TEMA RETRO & PROFESIONAL"
        />

        <section class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-4 lg:col-span-7">
                <div class="flex flex-wrap items-center gap-2">
                    <Stamp label="RUPIAH INTEGER" tone="olive" />
                    <Stamp label="TANPA RIBET" tone="mustard" />
                </div>

                <h1 class="font-display text-4xl leading-tight font-bold uppercase md:text-5xl">
                    Catat Cepat, Keuangan Jelas — Sendiri atau Bareng Tim.
                </h1>

                <p class="max-w-xl text-sm leading-relaxed text-ink-soft md:text-base">
                    Kelola dompet, anggaran bulanan, tabungan, hingga cicilan
                    PayLater &amp; kredit dalam satu buku kas. Bisa catat lewat
                    web, atau cukup kirim chat <strong class="text-ink">“kopi 20rb”</strong>
                    dan foto struk di Telegram &amp; WhatsApp.
                </p>

                <div class="flex flex-wrap gap-3 pt-1">
                    {#if auth?.user}
                        <Link href={toUrl(dashboard())}>
                            <BevelButton variant="primary" class="px-5 py-2.5 text-sm">
                                Lanjut ke Beranda →
                            </BevelButton>
                        </Link>
                    {:else}
                        <Link href={toUrl(register())}>
                            <BevelButton variant="primary" class="px-5 py-2.5 text-sm">
                                Mulai Gratis Sekarang →
                            </BevelButton>
                        </Link>
                        <Link href={toUrl(login())}>
                            <BevelButton variant="ghost" class="px-5 py-2.5 text-sm">
                                Sudah Punya Akun? Masuk
                            </BevelButton>
                        </Link>
                    {/if}
                </div>

                <div class="flex flex-wrap gap-4 pt-2 text-xs font-bold text-ink-soft">
                    <span>✓ Gratis &amp; privat</span>
                    <span>✓ Multi-workspace</span>
                    <span>✓ Scan struk OCR</span>
                </div>
            </div>

            <div class="flex flex-col gap-4 lg:col-span-5">
                <WindowCard title="Pratinjau KasKuno" tone="teal">
                    {#snippet headerRight()}
                        <span class="border border-ink bg-paper-2 px-1.5 py-0.5 text-[10px] font-bold text-ink">
                            PRIBADI
                        </span>
                    {/snippet}

                    <p class="text-[11px] font-bold text-ink-soft uppercase">
                        Total Saldo Aktif
                    </p>
                    <p class="money-nums font-pixel text-4xl leading-none">
                        Rp 12.450.000
                    </p>

                    <div class="mt-3 grid grid-cols-3 gap-2 border-t-2 border-ink/20 pt-3 text-xs">
                        <div>
                            <p class="text-[10px] font-bold text-ink-soft uppercase">Masuk</p>
                            <p class="money-nums font-bold text-teal">Rp 8.500.000</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-ink-soft uppercase">Keluar</p>
                            <p class="money-nums font-bold text-brick">Rp 3.210.000</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-ink-soft uppercase">Selisih</p>
                            <p class="money-nums font-bold">Rp 5.290.000</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-1.5 border-t-2 border-ink/20 pt-3">
                        <div class="flex justify-between text-xs font-bold">
                            <span>Anggaran Makan &amp; Minum</span>
                            <span class="money-nums">64%</span>
                        </div>
                        <ChunkyProgress percentage={64} status="safe" segments={10} />
                    </div>
                </WindowCard>

                <WindowCard title="Bot Telegram &amp; WhatsApp" tone="mustard">
                    <div class="flex flex-col gap-2 text-xs">
                        <div class="self-end rounded-sm border-2 border-frame bg-paper px-3 py-1.5 font-bold">
                            kopi kenangan 25rb pakai gopay
                        </div>
                        <div class="rounded-sm border-2 border-frame bg-paper-2 p-2.5">
                            <p class="font-bold">🧾 Pengeluaran · Rp 25.000</p>
                            <p class="text-ink-soft">🏷 Makan &amp; Minum · 💳 GoPay</p>
                            <p class="mt-1 text-[11px] font-bold text-teal">
                                ✅ Tersimpan · ↩ Urungkan tersedia 10 menit
                            </p>
                        </div>
                    </div>
                </WindowCard>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <WindowCard title="Dompet &amp; Cicilan" tone="plum">
                <p class="text-xs leading-relaxed text-ink-soft">
                    Pantau tunai, bank, e-wallet, anggaran, target tabungan,
                    hingga cicilan PayLater, Kartu Kredit, dan KPR dengan jadwal
                    bulanan otomatis.
                </p>
            </WindowCard>

            <WindowCard title="Workspace Bersama" tone="teal">
                <p class="text-xs leading-relaxed text-ink-soft">
                    Pisahkan kas Pribadi, Keluarga, Komunitas, atau Acara. Undang
                    anggota lewat tautan, atur peran Pemilik/Admin/Anggota/Pengamat,
                    dan pantau log aktivitas.
                </p>
            </WindowCard>

            <WindowCard title="Chat Capture &amp; OCR" tone="mustard">
                <p class="text-xs leading-relaxed text-ink-soft">
                    Kirim teks atau foto struk lewat Telegram, WhatsApp, atau Web
                    Quick Add. Nominal, tanggal, akun, dan kategori ditebak otomatis.
                </p>
            </WindowCard>

            <WindowCard title="8 Tema Pilihan" tone="olive">
                <p class="text-xs leading-relaxed text-ink-soft">
                    Nikmati tampilan Kertas Krem klasik, Phosphor, Synthwave, Riso
                    Print, atau tema bersih Ledger, Graphite, dan Midcentury — mode
                    terang &amp; gelap tanpa kilatan.
                </p>
            </WindowCard>
        </section>

        <WindowCard title="Mulai dalam 3 Langkah" tone="ink">
            <div class="grid grid-cols-1 gap-4 text-xs md:grid-cols-3">
                <div class="rounded-sm border-2 border-frame/30 bg-paper p-3">
                    <p class="font-display text-lg font-bold uppercase">
                        1. Buat Akun Pertama
                    </p>
                    <p class="mt-1 text-ink-soft">
                        Daftar dan atur dompet awalmu dalam hitungan detik dengan
                        kategori Indonesia bawaan.
                    </p>
                </div>
                <div class="rounded-sm border-2 border-frame/30 bg-paper p-3">
                    <p class="font-display text-lg font-bold uppercase">
                        2. Catat dari Web atau Chat
                    </p>
                    <p class="mt-1 text-ink-soft">
                        Gunakan tombol [+] di web, tempel teks, scan struk, atau
                        hubungkan bot Telegram &amp; WhatsApp.
                    </p>
                </div>
                <div class="rounded-sm border-2 border-frame/30 bg-paper p-3">
                    <p class="font-display text-lg font-bold uppercase">
                        3. Pantau Arus Kas
                    </p>
                    <p class="mt-1 text-ink-soft">
                        Lihat laporan kekayaan bersih, sisa anggaran, dan cicilan
                        bulanan dengan jelas.
                    </p>
                </div>
            </div>
        </WindowCard>
    </main>

    <footer class="border-t-2 border-frame/20 px-4 py-6 text-center text-xs text-ink-soft">
        KasKuno — Buku kas &amp; pencatat keuangan harian berbahasa Indonesia.
    </footer>
</div>
