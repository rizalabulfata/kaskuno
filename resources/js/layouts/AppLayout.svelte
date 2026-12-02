<script lang="ts">
    import type { Snippet } from 'svelte';
    import AppShell from '@/layouts/app/AppShell.svelte';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        title,
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        title?: string;
        children?: Snippet;
    } = $props();

    const resolvedTitle = $derived(
        title ?? breadcrumbs[breadcrumbs.length - 1]?.title,
    );
</script>

<AppShell title={resolvedTitle}>
    {@render children?.()}
</AppShell>
