@props(['item'])

@php
    $quantity = (int) $item['quantity'];
    $stock = (int) $item['stock'];
@endphp

{{-- 343×96 line with a 12px rule below, matching the 375 cart frame. --}}
<li class="relative h-24" data-cart-mobile-row>
    <div class="absolute left-0 top-0 h-24 w-20 bg-white">
        <x-ui.media-placeholder class="h-full w-full" :icon="64" />
    </div>

    <h3 class="absolute left-24 right-[102px] top-0 overflow-hidden text-ellipsis whitespace-nowrap font-display text-[15px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
        {{ $item['name'] }}
    </h3>

    <p class="absolute left-24 top-6 w-[145px] font-mono text-[9px] font-bold uppercase leading-[1.5] text-ink">
        {{ $item['price_formatted'] }} EA
    </p>

    <p class="absolute right-0 top-0 w-24 text-right font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink">
        {{ $item['line_total_formatted'] }}
    </p>

    <div
        class="absolute left-24 top-11 z-10 flex h-11 w-[120px] items-center justify-between border-2 border-ink bg-white px-3"
        role="group"
        aria-label="Quantity for {{ $item['name'] }}"
    >
        <form method="POST" action="{{ route('cart.update', $item['slug']) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="quantity" value="{{ max(1, $quantity - 1) }}">
            <button
                type="submit"
                @disabled($quantity <= 1)
                aria-label="Decrease quantity of {{ $item['name'] }}"
                class="flex h-11 w-11 items-center justify-start font-mono text-[16px] leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-35 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
            >−</button>
        </form>

        <span class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 font-mono text-[11px] font-bold leading-none text-ink">{{ $quantity }}</span>

        <form method="POST" action="{{ route('cart.update', $item['slug']) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="quantity" value="{{ min($stock, $quantity + 1) }}">
            <button
                type="submit"
                @disabled($quantity >= $stock)
                aria-label="Increase quantity of {{ $item['name'] }}"
                class="flex h-11 w-11 items-center justify-end font-mono text-[16px] leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-35 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
            >+</button>
        </form>
    </div>

    <div class="absolute right-0 top-11 h-11 w-[119px]">
        <form method="POST" action="{{ route('cart.remove', $item['slug']) }}" class="h-full w-full">
            @csrf
            @method('DELETE')
            <button
                type="submit"
                aria-label="Remove {{ $item['name'] }} from cart"
                class="flex h-full w-full items-center justify-end font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.02em] text-ink underline underline-offset-2 transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
            >REMOVE</button>
        </form>
    </div>

    <div class="absolute inset-x-0 top-[108px] h-px bg-ink/20" aria-hidden="true"></div>
</li>
