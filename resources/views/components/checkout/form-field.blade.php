@props([
    'id',
    'label',
    'name',
    'type' => 'text',
    'placeholder' => '',
    'autocomplete' => null,
    'required' => false,
])

<div {{ $attributes->class(['w-full']) }}>
    <label
        for="{{ $id }}"
        class="block font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink"
    >{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        placeholder="{{ $placeholder }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        class="mt-[6.5px] h-[52px] w-full border-2 border-ink bg-white px-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>
