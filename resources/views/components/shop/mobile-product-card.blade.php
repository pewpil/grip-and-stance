@props([
    'product',
    'compact' => false,
])

@php
    $href = route('shop.show', $product['slug']);
    $inStock = (bool) $product['in_stock'];
    $price = $product['price_formatted'] ?? $product['price'];

    // The 148px related-carousel card keeps the design's fixed x90 stock box;
    // the wider home/listing card right-aligns its 70px label with the 8px insets.
    $stockClasses = $compact
        ? 'absolute left-[90px] top-[192px] w-[58px] text-right font-mono text-[7.5px] font-bold uppercase leading-[1.5] tracking-normal text-ink'
        : 'absolute right-2 top-[192px] w-[70px] text-right font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.02em] text-ink';
@endphp

<article class="relative h-[352px] w-full bg-white">
    <a href="{{ $href }}" tabindex="-1" aria-hidden="true" class="absolute inset-x-0 top-0 block h-[190px]">
        <x-ui.media-placeholder class="h-full w-full" :icon="64" />
    </a>

    <span class="pointer-events-none absolute inset-0 border-2 border-ink" aria-hidden="true"></span>

    <p class="absolute left-2 top-[192px] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
        {{ $product['category'] }}
    </p>

    <p class="{{ $stockClasses }}">
        {{ $product['stock_label'] }}
    </p>

    <h3 class="absolute left-2 right-2 top-[208px] font-display text-[13px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
        <a
            href="{{ $href }}"
            class="transition-opacity duration-200 hover:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >{{ $product['name'] }}</a>
    </h3>

    <p class="absolute left-2 top-[230px] font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink">
        {{ $price }}
    </p>

    <a
        href="{{ $href }}"
        class="absolute left-2 right-2 top-[249px] flex h-11 items-center font-mono text-[10px] uppercase leading-[1.5] tracking-[0.02em] text-ink/65 underline underline-offset-2 transition-opacity duration-200 hover:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >VIEW DETAILS <span aria-hidden="true">↗</span><span class="sr-only"> — {{ $product['name'] }}</span></a>

    @if ($inStock)
        <button
            type="button"
            class="absolute left-2 right-2 top-[296px] flex h-11 items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[10px] font-bold uppercase leading-none tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >ADD TO CART<span class="sr-only"> — {{ $product['name'] }}</span></button>
    @else
        <button
            type="button"
            disabled
            class="absolute left-2 right-2 top-[296px] flex h-11 cursor-not-allowed items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase leading-none tracking-[0.02em] text-ink"
        >OUT OF STOCK<span class="sr-only"> — {{ $product['name'] }}</span></button>
    @endif
</article>
