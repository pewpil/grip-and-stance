@props(['product'])

@php
    $href = route('shop.show', $product['slug']);
    $inStock = (bool) $product['in_stock'];
@endphp

<article class="relative flex h-[560px] w-full flex-col border-2 border-ink bg-white">
    <div class="relative h-[381px] shrink-0 overflow-hidden">
        <a href="{{ $href }}" aria-hidden="true" tabindex="-1" class="block h-full w-full">
            <x-ui.media-placeholder class="h-full w-full" :icon="64" />
        </a>

        @unless ($inStock)
            <span class="absolute left-[14px] top-[14px] inline-flex h-[26px] w-[120px] items-center justify-center rounded-full bg-ink font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-white">
                OUT OF STOCK
            </span>
        @endunless
    </div>

    <div class="h-0.5 shrink-0 bg-ink"></div>

    <div class="relative flex-1 px-[14px] pt-[15px]">
        <div class="flex items-start justify-between gap-4">
            <p class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                {{ $product['category'] }}
            </p>
            <p class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                {{ $product['stock_label'] }}
            </p>
        </div>

        <h3 class="mt-[3px] font-display text-[22px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
            <a
                href="{{ $href }}"
                class="transition-opacity duration-200 hover:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >{{ $product['name'] }}</a>
        </h3>

        <p class="mt-[14px] font-mono text-[14px] font-bold uppercase leading-[1.5] text-ink">
            {{ $product['price_formatted'] }}
        </p>

        <a
            href="{{ $href }}"
            class="relative mt-[7px] block w-fit font-mono text-[9px] uppercase leading-none tracking-[0.04em] text-ink/65 underline underline-offset-2 transition-opacity duration-200 before:absolute before:-inset-x-0 before:-inset-y-2 before:content-[''] hover:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >VIEW DETAILS ↗</a>

        @if ($inStock)
            <button
                type="button"
                class="absolute inset-x-[14px] bottom-4 flex h-[38px] items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[10px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >ADD TO CART</button>
        @else
            <button
                type="button"
                disabled
                class="absolute inset-x-[14px] bottom-4 flex h-[38px] cursor-not-allowed items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase tracking-[0.02em] text-ink"
            >OUT OF STOCK</button>
        @endif
    </div>
</article>
