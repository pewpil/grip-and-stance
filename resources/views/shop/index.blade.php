@php
    $queryBase = array_filter([
        'q' => $search !== '' ? $search : null,
        'sort' => $sort !== 'featured' ? $sort : null,
    ], fn ($value) => $value !== null && $value !== '');

    $chips = [
        ['key' => 'all', 'label' => 'ALL', 'mobile_label' => 'ALL', 'count' => $filterCounts['all'] ?? 0, 'width' => 'w-16', 'mobile_width' => 'w-[52px]'],
        ['key' => 'Footwear', 'label' => 'FOOTWEAR', 'mobile_label' => 'FOOTWEAR', 'count' => $filterCounts['Footwear'] ?? 0, 'width' => 'w-[112px]', 'mobile_width' => 'w-[78px]'],
        ['key' => 'Apparel', 'label' => 'APPAREL', 'mobile_label' => 'APPAREL', 'count' => $filterCounts['Apparel'] ?? 0, 'width' => 'w-[100px]', 'mobile_width' => 'w-[73px]'],
        ['key' => 'Accessories', 'label' => 'ACCESSORIES', 'mobile_label' => 'ACCESSORIES', 'count' => $filterCounts['Accessories'] ?? 0, 'width' => 'w-[134px]', 'mobile_width' => 'w-[88px]'],
        ['key' => 'Limited Drops', 'label' => 'LIMITED DROPS', 'mobile_label' => 'LIMITED', 'count' => $filterCounts['Limited Drops'] ?? 0, 'width' => 'w-[146px]', 'mobile_width' => 'w-[73px]'],
    ];

    $sortBase = $activeCategory !== 'all'
        ? array_merge($queryBase, ['category' => $activeCategory])
        : $queryBase;

    $sortOptions = [
        ['label' => 'FEATURED', 'value' => 'featured'],
        ['label' => 'SORT: PRICE LOW → HIGH', 'value' => 'price_asc'],
        ['label' => 'SORT: PRICE HIGH → LOW', 'value' => 'price_desc'],
    ];

    $paddedCount = str_pad((string) $resultCount, 2, '0', STR_PAD_LEFT);
@endphp

<x-layouts.customer
    title="Shop All Products — Grip & Stance"
    description="Shop every Grip & Stance piece: footwear, apparel, accessories and limited drops. Prices in PHP with nationwide delivery."
    header-offset="page"
>
    {{-- Desktop composition --}}
    <div class="hidden md:block">
        {{-- Listing header: 112–344 --}}
        <section class="mt-[30px] pb-0.5 pt-4">
            <div class="mx-auto max-w-[1440px] px-10">
                <x-ui.section-label weight="bold">SHOP / ALL PRODUCTS</x-ui.section-label>

                <h1 class="mt-[14px] font-display text-[clamp(4rem,11.11vw,10rem)] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                    SHOP ALL
                </h1>

                <div class="mt-[14px] flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
                    <p class="font-sans text-[16px] leading-[19px] text-ink">
                        PREMIUM FOOTWEAR &amp; APPAREL FOR THE UNCOMPROMISING.
                    </p>
                    <p class="font-mono text-[12px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                        {{ $listingMeta }}
                    </p>
                </div>

                <div class="mt-[9px] h-0.5 w-full bg-ink" aria-hidden="true"></div>
            </div>
        </section>

        {{-- Filters: 344–472 --}}
        <section class="pt-4">
            <div class="mx-auto max-w-[1440px] px-10">
                <div class="flex min-h-[72px] flex-wrap items-center gap-x-6 gap-y-3 bg-white px-4 py-4 shadow-[inset_0_0_0_2px_#000]">
                    <form method="GET" action="{{ route('shop.index') }}" role="search" class="relative w-[360px] max-w-full shrink-0">
                        @if ($activeCategory !== 'all')
                            <input type="hidden" name="category" value="{{ $activeCategory }}">
                        @endif

                        @if ($sort !== 'featured')
                            <input type="hidden" name="sort" value="{{ $sort }}">
                        @endif

                        <label for="product-search" class="sr-only">Search products</label>

                        <input
                            id="product-search"
                            type="text"
                            inputmode="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="SEARCH PRODUCTS"
                            autocomplete="off"
                            class="h-10 w-full border-2 border-ink bg-white pl-[10px] pr-4 font-mono text-[10px] uppercase tracking-[0.04em] text-ink placeholder:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >

                        <button type="submit" class="sr-only">SEARCH</button>
                    </form>

                    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                        @foreach ($chips as $chip)
                            @php
                                $isActive = $activeCategory === $chip['key'];
                                $href = $chip['key'] === 'all'
                                    ? route('shop.index', $queryBase)
                                    : route('shop.index', array_merge($queryBase, ['category' => $chip['key']]));
                            @endphp

                            <a
                                href="{{ $href }}"
                                @if ($isActive) aria-current="page" @endif
                                @class([
                                    'inline-flex h-10 shrink-0 items-center justify-center rounded-full border-2 border-ink font-mono text-[10px] font-bold uppercase tracking-[0.02em] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                                    $chip['width'],
                                    'bg-ink text-white' => $isActive,
                                    'bg-white text-ink hover:bg-ink hover:text-white' => ! $isActive,
                                ])
                            >{{ $chip['label'] }} {{ $chip['count'] }}</a>
                        @endforeach
                    </div>

                    {{-- The default order is editorial, but the design's label reads "SORT: PRICE LOW → HIGH"; the source is authoritative here. --}}
                    <details class="relative ml-auto shrink-0">
                        <summary class="flex h-10 w-[268px] cursor-pointer list-none items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] uppercase tracking-[0.02em] text-ink marker:hidden [&::-webkit-details-marker]:hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $sortLabel }}
                        </summary>

                        <div class="absolute right-0 top-[48px] z-20 w-[268px] border-2 border-ink bg-white">
                            @foreach ($sortOptions as $option)
                                <a
                                    href="{{ route('shop.index', array_merge($sortBase, ['sort' => $option['value']])) }}"
                                    @if ($sort === $option['value']) aria-current="true" @endif
                                    @class([
                                        'flex h-10 items-center px-4 font-mono text-[10px] uppercase tracking-[0.02em] text-ink hover:bg-brand/40 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink',
                                        'font-bold' => $sort === $option['value'],
                                    ])
                                >{{ $option['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                </div>

                <div class="mt-6 flex items-center justify-between gap-4 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                    <p class="font-bold">{{ $paddedCount }} PRODUCTS</p>
                    <p>{{ $resultsMeta }}</p>
                </div>
            </div>
        </section>

        {{-- Product grid: 480–2220 --}}
        <section class="mt-[9px] px-10 pb-2.5 pt-2.5">
            <div class="mx-auto max-w-[1440px]">
                @if ($products->isEmpty())
                    <div class="border-2 border-ink bg-white px-10 py-24 text-center">
                        <p class="font-mono text-[12px] font-bold uppercase tracking-[0.1em] text-ink">NO PRODUCTS MATCH YOUR FILTERS.</p>
                        <a
                            href="{{ route('shop.index') }}"
                            class="mt-6 inline-block font-mono text-[10px] uppercase tracking-[0.04em] text-ink underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                        >CLEAR FILTERS</a>
                    </div>
                @else
                    <h2 class="sr-only">Products</h2>

                    <ul class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($products as $product)
                            <li>
                                <x-shop.product-card :product="$product" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <div class="h-[30px]" aria-hidden="true"></div>
    </div>

    {{-- Mobile composition: 64–1540 --}}
    <div class="md:hidden" data-mobile-listing>
        {{-- Listing / Intro: 64–180 --}}
        <section aria-labelledby="mobile-listing-heading" class="relative h-[116px]">
            <h1
                id="mobile-listing-heading"
                class="absolute left-4 top-[26px] w-[285px] whitespace-nowrap font-display text-[56px] uppercase leading-[61px] tracking-[-0.04em] text-ink"
            >SHOP ALL</h1>

            <p class="absolute left-4 top-[94px] font-mono text-[8px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                {{ $listingMeta }}
            </p>
        </section>

        {{-- Listing / Search & Filters: 180–340 --}}
        <section aria-label="Search and filters" class="relative h-[160px]">
            <form method="GET" action="{{ route('shop.index') }}" role="search" class="absolute inset-x-4 top-2">
                @if ($activeCategory !== 'all')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif

                @if ($sort !== 'featured')
                    <input type="hidden" name="sort" value="{{ $sort }}">
                @endif

                <label for="mobile-product-search" class="sr-only">Search products</label>

                <input
                    id="mobile-product-search"
                    type="text"
                    inputmode="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="SEARCH PRODUCTS"
                    autocomplete="off"
                    class="h-11 w-full border-2 border-ink bg-white pl-[10px] pr-3 font-mono text-[8px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >

                <button type="submit" class="sr-only">SEARCH</button>
            </form>

            <nav aria-label="Filter by category" class="no-scrollbar absolute inset-x-4 top-[66px] overflow-x-auto overflow-y-hidden">
                <ul class="flex w-max gap-1.5">
                    @foreach ($chips as $chip)
                        @php
                            $isActive = $activeCategory === $chip['key'];
                            $href = $chip['key'] === 'all'
                                ? route('shop.index', $queryBase)
                                : route('shop.index', array_merge($queryBase, ['category' => $chip['key']]));
                        @endphp

                        <li>
                            <a
                                href="{{ $href }}"
                                @if ($isActive) aria-current="page" @endif
                                @class([
                                    'inline-flex h-11 shrink-0 items-center justify-center rounded-full border-2 border-ink font-mono text-[8px] font-bold uppercase tracking-[0.02em] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-[-2px]',
                                    $chip['mobile_width'],
                                    'bg-ink text-white focus-visible:outline-white' => $isActive,
                                    'bg-white text-ink hover:bg-ink hover:text-white focus-visible:outline-ink' => ! $isActive,
                                ])
                            >{{ $chip['mobile_label'] }} {{ $chip['count'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <details class="absolute left-4 top-[116px] z-20 w-[200px]">
                <summary
                    class="flex h-11 w-[200px] cursor-pointer list-none items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[8px] font-bold uppercase tracking-[0.02em] text-ink marker:hidden [&::-webkit-details-marker]:hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >{{ $sortLabel }}</summary>

                <div class="absolute left-0 top-[48px] z-20 w-[200px] border-2 border-ink bg-white">
                    @foreach ($sortOptions as $option)
                        <a
                            href="{{ route('shop.index', array_merge($sortBase, ['sort' => $option['value']])) }}"
                            @if ($sort === $option['value']) aria-current="true" @endif
                            @class([
                                'flex h-11 items-center px-3 font-mono text-[8px] uppercase tracking-[0.02em] text-ink hover:bg-brand/40 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink',
                                'font-bold' => $sort === $option['value'],
                            ])
                        >{{ $option['label'] }}</a>
                    @endforeach
                </div>
            </details>

            <p class="pointer-events-none absolute right-4 top-[134px] w-[119px] text-right font-mono text-[8px] font-bold uppercase leading-[1.5] tracking-[0.02em] text-ink/60" aria-hidden="true">
                SWIPE →
            </p>
        </section>

        {{-- Listing / Product Grid: 340–1436 --}}
        <section aria-labelledby="mobile-products-heading" class="px-4">
            <h2 id="mobile-products-heading" class="sr-only">Products</h2>

            @if ($products->isEmpty())
                <div class="border-2 border-ink bg-white px-6 py-16 text-center">
                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.04em] text-ink">NO PRODUCTS MATCH YOUR FILTERS.</p>
                    <a
                        href="{{ route('shop.index') }}"
                        class="mt-5 inline-block font-mono text-[8px] uppercase tracking-[0.04em] text-ink underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >CLEAR FILTERS</a>
                </div>
            @else
                <ul class="grid grid-cols-2 gap-x-[7px] gap-y-5">
                    @foreach ($products as $product)
                        <li @if ($loop->index >= 6) data-mobile-extra-product hidden @endif>
                            <x-shop.mobile-product-card :product="$product" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Listing / Load More: 1448–1508 --}}
        <p class="sr-only" role="status" data-mobile-load-more-status></p>

        @if ($products->count() > 6)
            <div data-mobile-load-more-wrapper class="mt-3 px-4 py-2">
                <button
                    type="button"
                    data-mobile-load-more
                    class="flex h-11 w-full items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >LOAD MORE PRODUCTS<span aria-hidden="true" class="ml-2.5">→</span></button>
            </div>
        @endif

        <noscript>
            <style>
                @layer base {
                    [data-mobile-extra-product] {
                        display: block !important;
                    }

                    [data-mobile-load-more-wrapper] {
                        display: none !important;
                    }
                }
            </style>
        </noscript>

        <div class="h-8" aria-hidden="true"></div>
    </div>
</x-layouts.customer>
