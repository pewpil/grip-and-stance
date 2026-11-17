@props([
    'id',
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'autocomplete' => null,
    'required' => false,
    'labelClass' => 'font-bold tracking-[0.04em]',
])

{{-- 375 checkout field: 299×65 at 375 (label 13, 6 gap, 46 input). --}}
<div {{ $attributes->class(['h-[65px] w-full']) }}>
    <label
        for="{{ $id }}"
        class="block font-mono text-[9px] uppercase leading-[13px] text-ink {{ $labelClass }}"
    >{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        class="mt-[6px] h-[46px] w-full border-2 border-ink bg-white px-3.5 font-sans text-[13px] leading-none text-ink placeholder:text-ink/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>
