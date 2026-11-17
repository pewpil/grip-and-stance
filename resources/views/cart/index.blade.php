@php
    $paddedItemCount = str_pad((string) $itemCount, 2, '0', STR_PAD_LEFT);
    $paddedUnitCount = str_pad((string) $unitCount, 2, '0', STR_PAD_LEFT);
@endphp

<x-layouts.customer
    title="Your Cart — Grip & Stance"
    description="Review the pieces in your Grip & Stance cart before checkout. Prices in PHP, no shipping fee."
    header-offset="page"
    footer="inner"
    :cart-count="$itemCount"
    :mobile-header-size="10"
    :cart-count-padded="true"
>
    {{-- Desktop composition: 120–860 --}}
    <div class="hidden md:block" data-cart-desktop>
    {{-- Cart header: 120–250 --}}
    <section class="mt-[38px] pb-[15.4px] pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <h1 class="font-display text-[clamp(4rem,7.64vw,6.875rem)] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                    YOUR CART
                </h1>

                <p class="mt-[70px] font-mono text-[12px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                    {{ str_pad((string) $itemCount, 2, '0', STR_PAD_LEFT) }} ITEMS
                </p>
            </div>
        </div>
    </section>

    {{-- Cart content: 300–800 --}}
    <section class="mt-[50px] pb-5 pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <div class="flex flex-wrap items-start gap-10">
                @if ($items->isEmpty())
                    <div class="flex h-[460px] w-full max-w-[860px] flex-col items-center justify-center bg-white px-10 text-center shadow-[inset_0_0_0_2px_#000]">
                        <p class="font-mono text-[12px] font-bold uppercase tracking-[0.1em] text-ink">
                            YOUR CART IS EMPTY.
                        </p>
                        <a
                            href="{{ route('shop.index') }}"
                            class="mt-6 font-mono text-[10px] uppercase tracking-[0.04em] text-ink underline underline-offset-4 transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                        >CONTINUE SHOPPING →</a>
                    </div>
                @else
                    <h2 class="sr-only">Cart items</h2>

                    <div class="w-full min-w-0 max-w-[860px] overflow-x-auto">
                        <div class="relative w-[860px] bg-white shadow-[inset_0_0_0_2px_#000]" role="table" aria-label="Cart items">
                            <div class="relative h-10 bg-ink font-mono text-[9px] font-bold uppercase tracking-[0.04em] text-white" role="row">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2" role="columnheader">PRODUCT</span>
                                <span class="absolute left-[440px] top-1/2 -translate-y-1/2" role="columnheader">PRICE</span>
                                <span class="absolute left-[570px] top-1/2 -translate-y-1/2" role="columnheader">QTY</span>
                                <span class="absolute left-[690px] top-1/2 -translate-y-1/2" role="columnheader">TOTAL</span>
                                <span class="absolute left-[810px] top-1/2 -translate-y-1/2" role="columnheader">REMOVE</span>
                            </div>

                            <div role="rowgroup">
                                @foreach ($items as $item)
                                    <x-cart.cart-row :item="$item" />
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <x-cart.cart-summary :subtotal="$subtotal" :total="$total" />
                @endif
            </div>
        </div>
    </section>

    {{-- Cart actions: 800–860 --}}
    <section class="pb-[25px] pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <a
                href="{{ route('shop.index') }}"
                class="block w-fit font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/65 underline underline-offset-2 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
            >← CONTINUE SHOPPING</a>
        </div>
    </section>

    <div class="h-[140px]" aria-hidden="true"></div>
    </div>

    {{-- Mobile composition: 64–868, shared footer 868–968 --}}
    <div class="md:hidden" data-cart-mobile>
        {{-- Cart / Intro: 64–180 --}}
        <section aria-labelledby="mobile-cart-heading" class="relative h-[116px]">
            <h1
                id="mobile-cart-heading"
                class="absolute left-4 right-4 top-[26px] whitespace-nowrap font-display text-[min(56px,calc((100vw_-_2rem)/6.05))] uppercase leading-[61px] tracking-[-0.04em] text-ink"
            >YOUR CART</h1>

            <p class="absolute left-4 top-[94px] font-mono text-[8px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                {{ $paddedItemCount }} ITEMS / {{ $paddedUnitCount }} UNITS
            </p>
        </section>

        @if ($items->isEmpty())
            {{-- Empty cart: the summary is omitted until items exist. --}}
            <section aria-labelledby="mobile-cart-empty-heading" class="px-4 pb-8 pt-[10px]">
                <div class="flex h-[300px] w-full flex-col items-center justify-center bg-white px-6 text-center shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-cart-empty-heading" class="font-mono text-[11px] font-bold uppercase tracking-[0.1em] text-ink">
                        YOUR CART IS EMPTY.
                    </h2>

                    <a
                        href="{{ route('shop.index') }}"
                        class="mt-6 font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink underline underline-offset-4 transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >CONTINUE SHOPPING →</a>
                </div>
            </section>

            <div class="h-8" aria-hidden="true"></div>
        @else
            {{-- Cart / Items: 180–536 --}}
            <section aria-labelledby="mobile-cart-items-heading" class="min-h-[356px] px-4 pt-[10px]">
                <h2 id="mobile-cart-items-heading" class="sr-only">Cart items</h2>

                <ul class="space-y-[18px]">
                    @foreach ($items as $item)
                        <x-cart.mobile-row :item="$item" />
                    @endforeach
                </ul>
            </section>

            {{-- Cart / Summary: 544–836 --}}
            <x-cart.mobile-summary :subtotal="$subtotal" :total="$total" />

            {{-- 32px gap before the shared mobile footer. --}}
            <div class="h-8" aria-hidden="true"></div>
        @endif
    </div>
</x-layouts.customer>
