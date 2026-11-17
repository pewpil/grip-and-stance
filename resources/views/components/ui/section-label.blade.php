@props([
    'as' => 'p',
    'size' => 'base',
    'tone' => 'ink',
    'weight' => 'normal',
])

@php
    $sizes = [
        'micro' => 'text-[9px] tracking-[0.04em]',
        'xs' => 'text-[8px] tracking-[0.1em]',
        'sm' => 'text-[10px] tracking-[0.04em]',
        'base' => 'text-[12px] tracking-[0.1em]',
        'md' => 'text-[13px] tracking-[0.02em]',
        'lg' => 'text-[14px] tracking-[0.1em]',
    ];

    $tones = [
        'ink' => 'text-ink',
        'paper' => 'text-white',
        'brand' => 'text-brand',
        'muted' => 'text-ink/65',
        'muted-paper' => 'text-white/65',
    ];

    $classes = [
        'font-mono uppercase',
        $sizes[$size] ?? $sizes['base'],
        $tones[$tone] ?? $tones['ink'],
    ];

    if ($weight === 'bold') {
        $classes[] = 'font-bold';
    }
@endphp

<{{ $as }} {{ $attributes->class($classes) }}>{{ $slot }}</{{ $as }}>
