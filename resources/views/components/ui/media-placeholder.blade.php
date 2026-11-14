@props([
    'dashed' => false,
    'icon' => 64,
])

@php
    $classes = ['flex items-center justify-center bg-paper'];

    if ($dashed) {
        $classes[] = 'relative';
    }
@endphp

<div {{ $attributes->class($classes) }} aria-hidden="true">
    <svg
        width="{{ $icon }}"
        height="{{ $icon }}"
        viewBox="0 0 64 64"
        fill="none"
        class="shrink-0 text-ink"
        aria-hidden="true"
        focusable="false"
    >
        <rect x="2" y="2" width="60" height="60" stroke="currentColor" stroke-width="4" />
        <circle cx="20" cy="22" r="5" fill="currentColor" />
        <path d="M8 52 24.5 31.5 34.5 43 42.5 35 56 52Z" fill="currentColor" />
    </svg>

    @if ($dashed)
        <span class="dashed-edge pointer-events-none absolute inset-0 text-ink"></span>
    @endif
</div>
