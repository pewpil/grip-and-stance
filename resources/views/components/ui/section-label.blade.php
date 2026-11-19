@props([
    'as' => 'p',
    'size' => 'base',
    'tone' => 'ink',
    'weight' => 'normal',
])

@php
    $sizes = [
        'micro' => 'section-label--micro',
        'xs' => 'section-label--xs',
        'sm' => 'section-label--sm',
        'base' => 'section-label--base',
        'md' => 'section-label--md',
        'lg' => 'section-label--lg',
    ];

    $tones = [
        'ink' => 'section-label--ink',
        'paper' => 'section-label--paper',
        'brand' => 'section-label--brand',
        'muted' => 'section-label--muted',
        'muted-paper' => 'section-label--muted-paper',
    ];

    $classes = [
        'section-label',
        $sizes[$size] ?? $sizes['base'],
        $tones[$tone] ?? $tones['ink'],
    ];

    if ($weight === 'bold') {
        $classes[] = 'section-label--bold';
    }
@endphp

<{{ $as }} {{ $attributes->class($classes) }}>{{ $slot }}</{{ $as }}>
