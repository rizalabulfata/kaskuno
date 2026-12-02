export type RetroToastItem = {
    id: number;
    message: string;
    variant: 'info' | 'success' | 'warning' | 'danger';
    undoLabel?: string;
    onUndo?: () => void;
};

const MAX_TOASTS = 3;

let nextId = 1;
let toasts = $state<RetroToastItem[]>([]);
const dismissTimers = new Map<number, ReturnType<typeof setTimeout>>();

export function getRetroToasts(): RetroToastItem[] {
    return toasts;
}

export function getRetroToast(): RetroToastItem | null {
    return toasts[toasts.length - 1] ?? null;
}

export function showRetroToast(
    message: string,
    options: {
        variant?: RetroToastItem['variant'];
        durationMs?: number;
        undoLabel?: string;
        onUndo?: () => void;
    } = {},
): number {
    const id = nextId++;
    const item: RetroToastItem = {
        id,
        message,
        variant: options.variant ?? 'info',
        undoLabel: options.undoLabel,
        onUndo: options.onUndo,
    };

    if (toasts.length >= MAX_TOASTS) {
        const oldest = toasts[0];
        if (oldest) {
            const oldTimer = dismissTimers.get(oldest.id);
            if (oldTimer) {
                clearTimeout(oldTimer);
                dismissTimers.delete(oldest.id);
            }
        }
        toasts = [...toasts.slice(toasts.length - (MAX_TOASTS - 1)), item];
    } else {
        toasts = [...toasts, item];
    }

    const duration = options.durationMs ?? (options.onUndo ? 5000 : 3500);
    const timer = setTimeout(() => {
        dismissRetroToast(id);
    }, duration);
    dismissTimers.set(id, timer);

    return id;
}

export function dismissRetroToast(id?: number): void {
    if (id === undefined) {
        const latest = toasts[toasts.length - 1];
        if (!latest) {
            return;
        }
        id = latest.id;
    }

    const timer = dismissTimers.get(id);
    if (timer) {
        clearTimeout(timer);
        dismissTimers.delete(id);
    }

    toasts = toasts.filter((item) => item.id !== id);
}

export function clearAllRetroToasts(): void {
    for (const timer of dismissTimers.values()) {
        clearTimeout(timer);
    }
    dismissTimers.clear();
    toasts = [];
}
