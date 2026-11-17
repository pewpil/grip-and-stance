@php
    $descriptionParagraphs = array_values(array_filter(
        preg_split('/\n{2,}/', trim($product['description'])) ?: [],
        fn (string $paragraph): bool => trim($paragraph) !== '',
    ));

    $firstParagraph = $descriptionParagraphs[0] ?? '';
    $plainDescription = preg_replace('/\s+/', ' ', $firstParagraph) ?? '';

    if (mb_strlen($plainDescription) > 160) {
        $plainDescription = rtrim(mb_substr($plainDescription, 0, 160));
        $lastSpace = mb_strrpos($plainDescription, ' ');

        if ($lastSpace !== false) {
            $plainDescription = rtrim(mb_substr($plainDescription, 0, $lastSpace));
        }
    }

    $mobileStockLabel = sprintf(
        '%s / %d',
        $product['in_stock'] ? 'IN STOCK' : 'OUT OF STOCK',
        $product['stock_quantity'],
    );
@endphp

<x-layouts.customer
    :title="$product['name'].' — Grip & Stance'"
    :description="$plainDescription"
    header-offset="page"
    footer="inner"
    :mobile-header-size="10"
>
    {{-- Desktop composition: 112–992 and related 1080–1660 --}}
    <div class="hidden md:block">
        {{-- Product detail: 112–992 --}}
        <section class="mt-[30px] pb-8 pt-4">
            <div class="mx-auto max-w-[1440px] px-10">
                <nav aria-label="Breadcrumb" class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                    <a
                        href="{{ route('shop.index') }}"
                        class="transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >SHOP</a>
                    <span aria-hidden="true">&nbsp;/&nbsp;</span>
                    <a
                        href="{{ route('shop.index', ['category' => $product['category']]) }}"
                        class="transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >{{ strtoupper($product['category']) }}</a>
                    <span aria-hidden="true">&nbsp;/&nbsp;</span>
                    <span aria-current="page">{{ $product['name'] }}</span>
                </nav>

                <div class="mt-[17px] grid grid-cols-1 gap-10 min-[1024px]:grid-cols-2 min-[1024px]:gap-[60px] min-[1440px]:grid-cols-[680px_620px]">
                    <div class="aspect-[680/800] w-full border-2 border-ink bg-white min-[1440px]:aspect-auto min-[1440px]:h-[800px]">
                        <x-ui.media-placeholder class="h-full w-full" :icon="64" />
                    </div>

                    <div class="min-w-0" data-quantity-region>
                        <div class="flex items-start justify-between gap-6 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                            <p>{{ strtoupper($product['category']) }}</p>

                            @if ($product['in_stock'])
                                <p>{{ $product['stock_detail_label'] }}</p>
                            @else
                                <p class="font-bold text-ink">{{ $product['stock_detail_label'] }} / {{ $product['stock_quantity'] }}</p>
                            @endif
                        </div>

                        <h1 class="mt-[15px] font-display text-[clamp(2.5rem,4.44vw,4rem)] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                            {{ $product['name'] }}
                        </h1>

                        <p class="mt-[55px] font-mono text-[clamp(1.25rem,1.67vw,1.5rem)] font-bold leading-[1.5] text-ink">
                            {{ $product['price_formatted'] }}
                        </p>

                        {{-- Paragraphs are split on the blank line so the spec line keeps the
                             source's two empty line-heights (48px) while the block stays 160px. --}}
                        <div class="mt-6 min-h-[160px] font-sans text-[16px] leading-[24px] text-ink">
                            @foreach ($descriptionParagraphs as $paragraph)
                                <p @class(['mt-[48px]' => ! $loop->first])>{{ $paragraph }}</p>
                            @endforeach
                        </div>

                        @if ($product['in_stock'])
                            <p id="product-quantity-label" class="font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                                QUANTITY
                            </p>

                            <div class="mt-[9px] flex items-center gap-5">
                                <div
                                    class="flex h-12 w-40 shrink-0 items-center justify-between border-2 border-ink bg-white px-4"
                                    data-quantity-stepper
                                    data-max="{{ $product['stock_quantity'] }}"
                                    role="group"
                                    aria-labelledby="product-quantity-label"
                                >
                                    <button
                                        type="button"
                                        data-quantity-decrease
                                        aria-label="Decrease quantity"
                                        class="grid size-6 place-items-center text-[18px] leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >−</button>

                                    <output data-quantity-value class="font-mono text-[14px] leading-none text-ink" aria-live="polite">1</output>

                                    <button
                                        type="button"
                                        data-quantity-increase
                                        aria-label="Increase quantity"
                                        class="grid size-6 place-items-center text-[18px] leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >+</button>
                                </div>

                                <button
                                    type="button"
                                    class="flex h-12 flex-1 items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >ADD TO CART →</button>
                            </div>

                            <p
                                data-quantity-max-note
                                hidden
                                aria-live="polite"
                                class="mt-2 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60"
                            ></p>
                        @else
                            <p class="font-mono text-[11px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
                                THIS PRODUCT IS CURRENTLY OUT OF STOCK.
                            </p>

                            <div class="mt-[9px] flex flex-wrap items-center gap-4">
                                <button
                                    type="button"
                                    disabled
                                    class="flex h-12 w-[320px] max-w-full cursor-not-allowed items-center justify-center rounded-full bg-ink/60 font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white"
                                >ADD TO CART →</button>

                                <a
                                    href="{{ route('shop.index', ['category' => $product['category']]) }}"
                                    class="flex h-12 w-[200px] max-w-full items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >VIEW SIMILAR →</a>
                            </div>
                        @endif

                        <p class="mt-7 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                            NATIONWIDE DELIVERY INCLUDED&nbsp;&nbsp;/&nbsp;&nbsp;30-DAY RETURNS
                        </p>
                        <p class="mt-[7px] font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                            SKU {{ $product['sku'] }}&nbsp;&nbsp;/&nbsp;&nbsp;MANILA, PHILIPPINES
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Related: 1080–1660 --}}
        @if ($related->isNotEmpty())
            <section class="mt-[88px] pb-10">
                <div class="mx-auto max-w-[1440px] px-10 pt-10">
                    <h2 class="font-display text-[clamp(2rem,3.33vw,3rem)] uppercase leading-none tracking-[-0.04em] text-ink">
                        YOU MAY ALSO LIKE
                    </h2>

                    <div class="mt-[22px] flex flex-wrap gap-5">
                        @foreach ($related as $relatedProduct)
                            <x-shop.related-product-card :product="$relatedProduct" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <div class="h-[140px]" aria-hidden="true"></div>
    </div>

    {{-- Mobile composition: 64–1432, footer 1432–1532 --}}
    <div class="pb-6 md:hidden">
        {{-- Details / Media: 64–504 --}}
        <div class="relative h-[440px]">
            <div class="absolute inset-x-4 top-6 h-[400px] border-2 border-ink bg-white">
                <x-ui.media-placeholder class="h-full w-full" :icon="64" />
            </div>
        </div>

        {{-- Details / Product Info: 504–932 --}}
        <section aria-labelledby="mobile-product-heading" class="relative min-h-[428px]" data-quantity-region>
            <div class="absolute inset-x-4 top-1.5 flex items-start justify-between gap-4 font-mono text-[8px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                <p>{{ strtoupper($product['category']) }}</p>

                <p @class([
                    'w-[109px] shrink-0 text-right tracking-normal',
                    'font-bold text-ink' => ! $product['in_stock'],
                ])>{{ $mobileStockLabel }}</p>
            </div>

            {{-- The 375 frame fixes the name measure at 343px. The variable Archivo run
                 lands a hair under that width, so the 4px end padding preserves the
                 designed "GRIP RUNNER" / "01" two-line break. --}}
            <h1
                id="mobile-product-heading"
                class="absolute inset-x-4 top-[26px] pr-1 font-display text-[40px] uppercase leading-[0.86] tracking-[-0.04em] text-ink"
            >{{ $product['name'] }}</h1>

            <p class="absolute left-4 top-24 font-mono text-[18px] font-bold leading-[1.5] text-ink">
                {{ $product['price_formatted'] }}
            </p>

            <div class="absolute inset-x-4 top-[136px] font-sans text-[12px] leading-[18px] text-ink">
                @foreach ($descriptionParagraphs as $paragraph)
                    {{-- The FigCraft frame keeps a blank line (36px at 375) before the spec;
                         below 375 the tighter 18px gap avoids the quantity collision. --}}
                    <p @class(['mt-[18px] uppercase min-[375px]:mt-9' => ! $loop->first])>{{ $paragraph }}</p>
                @endforeach
            </div>

            @if ($product['in_stock'])
                <p
                    id="mobile-product-quantity-label"
                    class="absolute left-4 top-[256px] font-mono text-[8px] font-bold uppercase leading-[1.5] tracking-[0.04em] text-ink"
                >QUANTITY</p>

                <div
                    class="absolute left-4 top-[278px] flex h-11 w-[120px] items-center justify-between border-2 border-ink bg-white px-3"
                    data-quantity-stepper
                    data-max="{{ $product['stock_quantity'] }}"
                    role="group"
                    aria-labelledby="mobile-product-quantity-label"
                >
                    <button
                        type="button"
                        data-quantity-decrease
                        aria-label="Decrease quantity"
                        class="flex h-full w-6 items-center justify-start font-mono text-[16px] font-bold leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
                    >−</button>

                    <output
                        data-quantity-value
                        aria-live="polite"
                        class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 font-mono text-[12px] font-bold leading-none text-ink"
                    >1</output>

                    <button
                        type="button"
                        data-quantity-increase
                        aria-label="Increase quantity"
                        class="flex h-full w-6 items-center justify-end font-mono text-[16px] font-bold leading-none text-ink transition-opacity duration-200 hover:opacity-60 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
                    >+</button>
                </div>

                <button
                    type="button"
                    class="absolute inset-x-4 top-[342px] flex h-12 items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >ADD TO CART&nbsp;&nbsp;→</button>
            @else
                {{-- Derived out-of-stock state: the 375 design has no OOS frame, so the
                     note takes the quantity label slot and pushes the disabled CTA and
                     view-similar link up to leave the meta line at y410. --}}
                <p class="absolute inset-x-4 top-[256px] font-mono text-[11px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
                    THIS PRODUCT IS CURRENTLY OUT OF STOCK.
                </p>

                <button
                    type="button"
                    disabled
                    class="absolute inset-x-4 top-[278px] flex h-12 cursor-not-allowed items-center justify-center rounded-full bg-ink/60 font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white"
                >ADD TO CART&nbsp;&nbsp;→</button>

                <a
                    href="{{ route('shop.index', ['category' => $product['category']]) }}"
                    class="absolute inset-x-4 top-[334px] flex h-12 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >VIEW SIMILAR →</a>
            @endif

            <p class="absolute inset-x-4 top-[410px] font-mono text-[8px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                NATIONWIDE DELIVERY INCLUDED&nbsp;&nbsp;/&nbsp;&nbsp;30-DAY RETURNS
            </p>
        </section>

        {{-- Details / Related Products: 984–1408 --}}
        @if ($related->isNotEmpty())
            <section aria-labelledby="mobile-related-heading" class="relative mt-[52px] h-[424px]">
                <h2
                    id="mobile-related-heading"
                    class="absolute left-4 top-4 font-display text-[24px] uppercase leading-[26px] tracking-[-0.04em] text-ink"
                >YOU MAY ALSO LIKE</h2>

                <p aria-hidden="true" class="absolute right-4 top-[22px] font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink/60">
                    SWIPE →
                </p>

                <div
                    class="no-scrollbar absolute inset-x-0 top-[56px] overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-ink"
                    role="group"
                    aria-label="Related products carousel"
                    tabindex="0"
                >
                    <ul class="flex w-max gap-2 px-4">
                        @foreach ($related as $relatedProduct)
                            <li class="w-[148px] shrink-0">
                                <x-shop.mobile-product-card :product="$relatedProduct" compact />
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </div>
</x-layouts.customer>
