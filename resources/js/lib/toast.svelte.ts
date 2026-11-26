export type RetroToastItem = {
    id: number;
    message: string;
    variant: 'info' | 'success' | 'warning' | 'danger';
    undoLabel?: string;
    onUndo?: () => void;
};

let nextId = 1;
let activeToast = $state<RetroToastItem | null>(null);
let dismissTimer: ReturnType<typeof setTimeout> | null = null;

export function getRetroToast(): RetroToastItem | null {
    return activeToast;
}

export function showRetroToast(
    message: string,
    options: {
        variant?: RetroToastItem['variant'];
        durationMs?: number;
        undoLabel?: string;
        onUndo?: () => void;
    } = {},
): void {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }

    const item: RetroToastItem = {
        id: nextId++,
        message,
        variant: options.variant ?? 'info',
        undoLabel: options.undoLabel,
        onUndo: options.onUndo,
    };

    activeToast = item;

    const duration = options.durationMs ?? (options.onUndo ? 5000 : 3500);
    dismissTimer = setTimeout(() => {
        if (activeToast?.id === item.id) {
            activeToast = null;
        }
    }, duration);
}

export function dismissRetroToast(): void {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }

    activeToast = null;
}
