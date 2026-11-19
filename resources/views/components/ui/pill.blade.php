@props([
    'href' => null,
    'tone' => 'ink',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'pill--sm',
        'md' => 'pill--md',
        'feature' => 'pill--feature',
        'feature-sm' => 'pill--feature-sm',
        'feature-mobile' => 'pill--feature-mobile',
        'lg' => 'pill--lg',
    ];

    $tones = [
        'ink' => 'pill--ink',
        'paper' => 'pill--paper',
        'brand' => 'pill--brand',
    ];

    $classes = [
        'pill',
        $sizes[$size] ?? $sizes['md'],
        $tones[$tone] ?? $tones['ink'],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
