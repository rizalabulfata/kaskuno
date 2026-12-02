<script lang="ts">
    import { formatMoneyInput, parseMoneyInput } from '@/lib/format';

    let {
        value = $bindable(''),
        id,
        placeholder = '0',
        required = false,
        allowZero = false,
        class: className = '',
        oninput,
    }: {
        value?: string;
        id?: string;
        placeholder?: string;
        required?: boolean;
        allowZero?: boolean;
        class?: string;
        oninput?: (amount: number | null) => void;
    } = $props();

    $effect(() => {
        const normalized = formatMoneyInput(value, { allowZero });
        if (value !== '' && normalized !== value) {
            value = normalized;
        }
    });

    function handleInput(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        const formatted = formatMoneyInput(input.value, { allowZero });
        input.value = formatted;
        value = formatted;
        oninput?.(parseMoneyInput(formatted));
    }
</script>

<div
    class="flex items-center rounded-sm border-2 border-ink bg-paper px-3 {className}"
>
    <span
        class="mr-2 select-none text-xs font-bold text-ink-soft"
        aria-hidden="true"
    >
        Rp
    </span>
    <input
        {id}
        type="text"
        inputmode="numeric"
        {value}
        {placeholder}
        {required}
        oninput={handleInput}
        class="money-nums min-h-10 w-full bg-transparent text-sm font-normal focus:outline-none"
    />
</div>
