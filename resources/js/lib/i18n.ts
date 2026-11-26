import { page } from '@inertiajs/svelte';

type TranslationTree = Record<string, unknown>;

const fallbackAppTranslations: TranslationTree = {
    name: 'KasKuno',
    tagline: 'Catat cepat, keuangan jelas.',
    nav: {
        dashboard: 'Beranda',
        transactions: 'Transaksi',
        quick_add: 'Catat',
        budgets: 'Anggaran',
        more: 'Lainnya',
    },
    more_menu: {
        debts: 'Hutang & Piutang',
        savings: 'Tabungan',
        accounts: 'Akun & Dompet',
        categories: 'Kategori',
        reports: 'Laporan',
        recurring: 'Transaksi Berulang',
        settings: 'Pengaturan',
    },
    actions: {
        save: 'Simpan',
        cancel: 'Batal',
        undo: 'Urungkan',
        close: 'Tutup',
        edit: 'Ubah',
        delete: 'Hapus',
        back: 'Kembali',
    },
    common: {
        today: 'Hari ini',
        yesterday: 'Kemarin',
        empty_default: 'Belum ada catatan. Yuk catat transaksi pertamamu!',
        loading: 'Memuat...',
    },
};

/**
 * Resolve a dot-notated translation key from Inertia shared `translations.app`.
 */
export function t(key: string, fallback?: string): string {
    const shared = (page.props as { translations?: { app?: TranslationTree } })
        ?.translations?.app;

    const resolved =
        lookup(shared, key) ?? lookup(fallbackAppTranslations, key);

    return typeof resolved === 'string' ? resolved : (fallback ?? key);
}

function lookup(tree: TranslationTree | undefined, key: string): unknown {
    if (!tree) {
        return undefined;
    }

    return key.split('.').reduce<unknown>((acc, segment) => {
        if (acc && typeof acc === 'object' && segment in acc) {
            return (acc as TranslationTree)[segment];
        }

        return undefined;
    }, tree);
}
