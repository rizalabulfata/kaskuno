<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import HitCounter from '@/components/retro/HitCounter.svelte';
    import Marquee from '@/components/retro/Marquee.svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { themeState } from '@/lib/theme.svelte';
    import { THEMES } from '@/themes/registry';

    const { themeId, setTheme, appearance, updateAppearance } = themeState();
</script>

<AppHead title="Theme Lab (Dev)" />

<div class="mx-auto flex max-w-2xl flex-col gap-4 p-4">
    <WindowCard title="Theme Lab" tone="teal">
        <div class="flex flex-wrap gap-2">
            {#each THEMES as theme (theme.id)}
                <BevelButton
                    variant={themeId.value === theme.id ? 'accent' : 'ghost'}
                    onclick={() => setTheme(theme.id)}
                >
                    {theme.name}
                </BevelButton>
            {/each}
            <BevelButton
                variant="primary"
                onclick={() =>
                    updateAppearance(
                        appearance.value === 'dark' ? 'light' : 'dark',
                    )}
            >
                Toggle Dark
            </BevelButton>
        </div>
    </WindowCard>

    <Marquee text="KasKuno Theme Lab · Memeriksa seluruh token dan komponen" />

    <WindowCard title="Komponen &amp; Token" tone="mustard">
        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <BevelButton variant="primary">Primary</BevelButton>
                <BevelButton variant="accent">Accent</BevelButton>
                <BevelButton variant="danger">Danger</BevelButton>
                <BevelButton variant="ghost">Ghost</BevelButton>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Stamp label="Lunas" tone="olive" />
                <Stamp label="Jatuh Tempo" tone="brick" />
                <Stamp label="Admin" tone="plum" />
                <Stamp label="Anggota" tone="mustard" />
            </div>
            <ChunkyProgress percentage={68} status="safe" segments={10} />
            <ChunkyProgress percentage={88} status="warning" segments={10} />
            <ChunkyProgress percentage={100} status="over" segments={10} />
            <div class="flex items-center gap-3">
                <PixelIcon name="home" />
                <PixelIcon name="wallet" />
                <PixelIcon name="users" />
                <PixelIcon name="activity" />
                <PixelIcon name="chart" />
            </div>
            <HitCounter days={12} />
        </div>
    </WindowCard>
</div>
