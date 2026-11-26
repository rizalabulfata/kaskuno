<script lang="ts">
    type StampTone = 'olive' | 'brick' | 'mustard' | 'plum';

    let {
        label,
        tone = 'olive',
    }: {
        label: string;
        tone?: StampTone;
    } = $props();

    const toneClasses: Record<StampTone, string> = {
        olive: 'border-olive text-olive',
        brick: 'border-brick text-brick',
        mustard: 'border-ink bg-mustard text-ink',
        plum: 'border-plum text-plum',
    };
</script>

<span
    class="inline-block -rotate-2 border-2 px-1.5 py-0.5 font-pixel text-sm leading-none tracking-wider uppercase {toneClasses[
        tone
    ]}"
>
    {label}
</span>
