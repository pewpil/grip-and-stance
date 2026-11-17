@props(['product'])

@php
    $href = route('shop.show', $product['slug']);
@endphp

<a
    href="{{ $href }}"
    class="flex h-[430px] w-[413px] max-w-full flex-col border-2 border-ink bg-white transition-opacity duration-200 hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
>
    <div class="h-[317px] shrink-0">
        <x-ui.media-placeholder class="h-full w-full" :icon="64" />
    </div>

    <div class="h-0.5 shrink-0 bg-ink"></div>

    <div class="flex-1 px-[14px] pt-[15px]">
        <p class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
            {{ $product['category'] }}
        </p>

        <h3 class="mt-[5px] font-display text-[24px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
            {{ $product['name'] }}
        </h3>

        <p class="mt-[20px] font-mono text-[14px] font-bold uppercase leading-[1.5] text-ink">
            {{ $product['price_formatted'] }}
        </p>
    </div>
</a>
