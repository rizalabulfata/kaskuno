<script lang="ts">
    import type { Snippet } from 'svelte';
    import AppShell from '@/layouts/app/AppShell.svelte';

    let {
        title,
        headerActions,
        children,
    }: {
        title?: string;
        headerActions?: Snippet;
        children?: Snippet;
    } = $props();
</script>

<AppShell {title} {headerActions}>
    {@render children?.()}
</AppShell>
