<script lang="ts">
    import { formatMoney, MAX_AMOUNT } from '@/lib/format';

    let {
        value = $bindable(0),
    }: {
        value: number;
    } = $props();

    let pendingLeft = $state<number | null>(null);
    let pendingOp = $state<'+' | '-' | '×' | '÷' | null>(null);
    let resetOnNextDigit = $state(false);

    function appendDigits(digits: string): void {
        const base = resetOnNextDigit ? 0 : value;
        resetOnNextDigit = false;
        const next = Number.parseInt(`${base}${digits}`, 10);
        if (Number.isSafeInteger(next) && next <= MAX_AMOUNT) {
            value = next;
        }
    }

    function backspace(): void {
        if (resetOnNextDigit) {
            value = 0;
            resetOnNextDigit = false;
            return;
        }
        value = Math.trunc(value / 10);
    }

    function clearAll(): void {
        value = 0;
        pendingLeft = null;
        pendingOp = null;
        resetOnNextDigit = false;
    }

    function applyOp(op: '+' | '-' | '×' | '÷'): void {
        if (pendingOp !== null && pendingLeft !== null && !resetOnNextDigit) {
            evaluate();
        }
        pendingLeft = value;
        pendingOp = op;
        resetOnNextDigit = true;
    }

    function evaluate(): void {
        if (pendingOp === null || pendingLeft === null) {
            return;
        }

        let result = value;
        if (pendingOp === '+') {
            result = pendingLeft + value;
        } else if (pendingOp === '-') {
            result = Math.max(0, pendingLeft - value);
        } else if (pendingOp === '×') {
            result = pendingLeft * value;
        } else if (pendingOp === '÷') {
            result = value === 0 ? pendingLeft : Math.trunc(pendingLeft / value);
        }

        value = Math.min(MAX_AMOUNT, Math.max(0, Math.trunc(result)));
        pendingLeft = null;
        pendingOp = null;
        resetOnNextDigit = true;
    }

    const keys = [
        '7',
        '8',
        '9',
        '÷',
        '4',
        '5',
        '6',
        '×',
        '1',
        '2',
        '3',
        '-',
        '0',
        '000',
        '⌫',
        '+',
    ] as const;

    function press(key: (typeof keys)[number]): void {
        if (key === '⌫') {
            backspace();
        } else if (key === '+' || key === '-' || key === '×' || key === '÷') {
            applyOp(key);
        } else {
            appendDigits(key);
        }
    }
</script>

<div class="flex flex-col gap-2">
    <div
        class="flex items-center justify-between rounded-sm border-2 border-ink bg-paper px-3 py-2"
    >
        <div class="min-w-0">
            {#if pendingOp !== null && pendingLeft !== null}
                <p class="money-nums text-[11px] text-ink-soft">
                    {formatMoney(pendingLeft)} {pendingOp}
                </p>
            {/if}
            <p class="money-nums font-pixel text-3xl leading-none">
                {formatMoney(value)}
            </p>
        </div>
        <div class="flex gap-1.5">
            {#if pendingOp !== null}
                <button
                    type="button"
                    onclick={evaluate}
                    class="min-h-9 border-2 border-ink bg-teal px-2.5 text-xs font-bold text-primary-foreground"
                >
                    =
                </button>
            {/if}
            <button
                type="button"
                onclick={clearAll}
                class="min-h-9 border-2 border-ink bg-paper-2 px-2.5 text-xs font-bold"
            >
                C
            </button>
        </div>
    </div>

    <div class="grid grid-cols-4 gap-1.5">
        {#each keys as key (key)}
            <button
                type="button"
                onclick={() => press(key)}
                class="retro-shadow-sm min-h-11 rounded-sm border-2 border-ink text-sm font-bold active:translate-y-0.5 {key ===
                    '+' ||
                key === '-' ||
                key === '×' ||
                key === '÷'
                    ? 'bg-secondary'
                    : 'bg-paper-2'}"
            >
                {key}
            </button>
        {/each}
    </div>
</div>
