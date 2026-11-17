@props([
    'href' => null,
    'tone' => 'ink',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center rounded-full border-2 font-mono font-bold uppercase leading-none transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-4';

    $sizes = [
        'sm' => 'h-10 px-6 text-[10px] tracking-[0.1em]',
        'md' => 'h-11 px-7 text-[11px] tracking-[0.1em]',
        'feature' => 'h-14 w-[240px] px-6 text-[10px] tracking-[0.04em]',
        'feature-sm' => 'h-12 w-[200px] px-5 text-[10px] tracking-[0.04em]',
        'feature-mobile' => 'h-12 w-[200px] px-5 text-[11px] tracking-[0.02em]',
        'lg' => 'h-[88px] w-full max-w-[380px] px-10 text-[13px] tracking-[0.02em]',
    ];

    $tones = [
        'ink' => 'border-ink bg-ink text-white hover:border-ink hover:bg-white hover:text-ink focus-visible:outline-ink',
        'paper' => 'border-ink bg-white text-ink hover:bg-ink hover:text-white focus-visible:outline-ink',
        'brand' => 'border-brand bg-brand text-ink hover:border-white hover:bg-white focus-visible:outline-white',
    ];

    $classes = [
        $base,
        $sizes[$size] ?? $sizes['md'],
        $tones[$tone] ?? $tones['ink'],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
