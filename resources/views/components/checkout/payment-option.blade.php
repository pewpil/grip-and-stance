@props([
    'value',
    'label',
    'selected' => false,
])

<label class="group relative flex h-[72px] w-[232px] max-w-full cursor-pointer flex-col items-center justify-center gap-1 border-2 border-ink bg-white text-ink transition-colors duration-200 has-checked:bg-ink has-checked:text-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ink">
    <input
        type="radio"
        name="payment_method"
        value="{{ $value }}"
        @checked($selected)
        class="sr-only"
    >

    <span class="font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.04em]">{{ $label }}</span>
    <span class="font-mono text-[8px] uppercase leading-[1.5] tracking-[0.04em] opacity-60 group-has-checked:hidden">SELECT</span>
    <span class="hidden font-mono text-[8px] uppercase leading-[1.5] tracking-[0.04em] opacity-65 group-has-checked:inline">SELECTED</span>
</label>
