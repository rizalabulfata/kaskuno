<script lang="ts">
    import type { ThemeDef } from '@/themes/registry';

    let {
        theme,
        dark = false,
        selected = false,
    }: {
        theme: ThemeDef;
        dark?: boolean;
        selected?: boolean;
    } = $props();
</script>

<div
    data-theme={theme.id}
    class:dark
    class="frame radius-theme overflow-hidden bg-paper text-ink transition-all"
    style={selected ? 'outline: 3px solid var(--mustard); outline-offset: 2px;' : undefined}
>
    <div
        class="flex items-center justify-between border-b-[length:var(--bw)] border-frame px-2.5 py-1.5 text-[11px] font-bold"
        style="background: var(--titlebar-bg); color: var(--titlebar-fg);"
    >
        <span class="font-display truncate">{theme.name}</span>
        <span
            class="border border-current px-1 py-0.5 text-[9px] uppercase"
            style="border-radius: var(--radius);"
        >
            {theme.tier === 'retro' ? 'Retro' : 'Profesional'}
        </span>
    </div>

    <div class="space-y-2 p-2.5">
        <div
            class="frame radius-theme bg-paper-2 p-2"
            style="box-shadow: var(--shadow-sm);"
        >
            <p class="text-[9px] font-bold text-ink-soft uppercase">
                Total Saldo
            </p>
            <p class="font-display text-lg leading-tight text-ink">
                Rp 4.500.000
            </p>
            <div class="mt-1.5 flex gap-1.5 text-[9px] font-bold">
                <span class="text-teal">+Rp 7,5jt</span>
                <span class="text-brick">-Rp 1,2jt</span>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <span
                class="frame inline-block px-2 py-0.5 text-[9px] font-bold"
                style="background: var(--teal); color: var(--primary-foreground); border-radius: var(--radius);"
            >
                Simpan
            </span>
            <span
                class="frame inline-block px-2 py-0.5 text-[9px] font-bold"
                style="background: var(--mustard); color: var(--accent-foreground); border-radius: var(--radius);"
            >
                {selected ? 'Aktif' : 'Pilih'}
            </span>
        </div>
    </div>
</div>
