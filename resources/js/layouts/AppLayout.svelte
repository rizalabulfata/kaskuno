<script lang="ts">
    import type { Snippet } from 'svelte';
    import AppMobileLayout from '@/layouts/app/AppMobileLayout.svelte';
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

<AppMobileLayout title={resolvedTitle}>
    {@render children?.()}
</AppMobileLayout>
