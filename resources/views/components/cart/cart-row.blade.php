@props(['item'])

@php
    $quantity = (int) $item['quantity'];
    $stock = (int) $item['stock'];
@endphp

<div class="relative h-[140px] border-b border-ink/20 last:border-b-0" role="row">
    <div class="absolute left-4 top-[10px] flex items-start gap-4" role="cell">
        <div class="h-[120px] w-[100px] bg-white">
            <x-ui.media-placeholder class="h-full w-full" :icon="64" />
        </div>

        <div class="pt-[30px]">
            <h3 class="font-display text-[20px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
                {{ $item['name'] }}
            </h3>
            <p class="mt-3 font-mono text-[9px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                {{ $item['category'] }}
            </p>
        </div>
    </div>

    <div class="absolute left-[440px] top-[50px] font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink" role="cell">
        {{ $item['price_formatted'] }}
    </div>

    <div class="absolute left-[570px] top-[50px]" role="cell">
        <div class="flex h-9 w-[90px] items-center justify-between border-2 border-ink bg-white px-[6px]">
            <form method="POST" action="{{ route('cart.update', $item['slug']) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="quantity" value="{{ max(1, $quantity - 1) }}">
                <button
                    type="submit"
                    @disabled($quantity <= 1)
                    aria-label="Decrease quantity of {{ $item['name'] }}"
                    class="grid size-6 place-items-center font-mono text-[14px] font-bold leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >−</button>
            </form>

            <span class="font-mono text-[12px] font-bold leading-none text-ink">{{ $quantity }}</span>

            <form method="POST" action="{{ route('cart.update', $item['slug']) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="quantity" value="{{ min($stock, $quantity + 1) }}">
                <button
                    type="submit"
                    @disabled($quantity >= $stock)
                    aria-label="Increase quantity of {{ $item['name'] }}"
                    class="grid size-6 place-items-center font-mono text-[14px] font-bold leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >+</button>
            </form>
        </div>
    </div>

    <div class="absolute left-[690px] top-[50px] font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink" role="cell">
        {{ $item['line_total_formatted'] }}
    </div>

    <div class="absolute left-[810px] top-[50px]" role="cell">
        <form method="POST" action="{{ route('cart.remove', $item['slug']) }}">
            @csrf
            @method('DELETE')
            <button
                type="submit"
                class="relative font-mono text-[8px] uppercase leading-[1.5] tracking-[0.02em] text-ink/65 underline underline-offset-2 transition-colors duration-200 before:absolute before:-inset-x-2 before:-inset-y-[6px] before:content-[''] hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >REMOVE</button>
        </form>
    </div>
</div>
