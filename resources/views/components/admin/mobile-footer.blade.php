@props([
    'label' => 'OVERVIEW / 2026',
])

{{-- Mobile admin end strip: 375×56 black, shared by every mobile admin page. --}}
<footer {{ $attributes->class(['flex h-14 items-center justify-between gap-4 bg-ink px-4 text-white md:hidden']) }}>
    <p class="whitespace-nowrap font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.04em]">
        GRIP &amp; STANCE<span aria-hidden="true">®</span> ADMIN
    </p>

    <p class="whitespace-nowrap font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-white/70">
        {{ $label }}
    </p>
</footer>
