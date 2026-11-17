{{-- Sidebar logout sits at y1054 in the Products frame: 1200 − 1054 − 15 = 131. --}}
@php
    // Mobile frame (375×1500): shell 64, intro 80–164, search & filters
    // 164–324, list 324–1252, actions 1256–1424, end strip 1444–1500.
    $mobileVisibleCount = min($productCount, 5);
    $mobilePageCount = max(1, (int) ceil($productCount / 5));
    $mobileListLabel = sprintf('%02d OF %02d PRODUCTS', $mobileVisibleCount, $productCount);
    $mobileShowingLabel = sprintf('SHOWING %02d OF %02d PRODUCTS', $mobileVisibleCount, $productCount);

    // Once "load more" reveals every filtered product, the counters have to
    // describe the complete list rather than the five-card first page. The
    // no-script fallback renders the same complete copy because it reveals the
    // extra cards without running the counter updates.
    $mobileHasMore = $productCount > $mobileVisibleCount;
    $mobileCompleteListLabel = sprintf('%02d OF %02d PRODUCTS', $productCount, $productCount);
    $mobileCompleteShowingLabel = sprintf('SHOWING %02d OF %02d PRODUCTS', $productCount, $productCount);
    $mobileCompletePageLabel = sprintf('PAGE %d / %d', $mobilePageCount, $mobilePageCount);
    $mobileMeta = sprintf(
        '%02d PRODUCTS / %02d CATEGORIES',
        $filterCounts['all'] ?? 0,
        count(config('products.categories', [])),
    );

    // Filter links keep the search term and status; the category is replaced.
    $mobileQueryBase = array_filter([
        'q' => $search !== '' ? $search : null,
        'status' => $activeStatus !== 'all' ? $activeStatus : null,
    ], fn ($value): bool => $value !== null && $value !== '');

    $mobileCategoryLabels = [
        'all' => 'ALL',
        'Footwear' => 'FOOTWEAR',
        'Apparel' => 'APPAREL',
        'Accessories' => 'ACCESSORIES',
        'Limited Drops' => 'LIMITED',
    ];

    // Design chip widths (ALL 52, FOOTWEAR 74, APPAREL 69, ACCESSORIES 90,
    // LIMITED 69). Minimums keep the designed rhythm and still grow for
    // three-digit counts rather than clipping the label.
    $mobileChipWidths = [
        'all' => 'min-w-[52px]',
        'Footwear' => 'min-w-[74px]',
        'Apparel' => 'min-w-[69px]',
        'Accessories' => 'min-w-[90px]',
        'Limited Drops' => 'min-w-[69px]',
    ];
@endphp

<x-layouts.admin
    title="Products — Admin — Grip & Stance"
    description="Grip & Stance demo admin products table: search, filter and review catalog stock and status. Simulated demo data only."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    bottom-padding="pb-8"
    :logout-bottom="131"
    mobile-label="PRODUCTS"
    mobile-footer-label="PRODUCTS / 2026"
    mobile-full-bleed
>
    {{-- Desktop composition (unchanged at md+) --}}
    <div class="hidden md:block" data-admin-products-desktop>
    {{-- Add product: 160×44 pill at x1240/y120 --}}
    <div class="flex justify-end">
        <a
            href="/admin/products/create"
            class="flex h-11 w-40 items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >ADD PRODUCT&nbsp;&nbsp;+</a>
    </div>

    {{-- Filters: 1100×64 at x300/y180 --}}
    <form
        method="GET"
        action="{{ route('admin.products.index') }}"
        class="mt-4 flex min-h-16 w-full flex-wrap items-start gap-4 bg-white px-4 py-3 shadow-[inset_0_0_0_2px_#000]"
    >
        <div class="w-[340px] max-w-full shrink-0">
            <label for="product-search" class="sr-only">Search products</label>

            <input
                id="product-search"
                type="text"
                inputmode="search"
                name="q"
                value="{{ $search }}"
                placeholder="SEARCH PRODUCTS"
                autocomplete="off"
                class="h-10 w-full border-2 border-ink bg-white pb-1 pl-[10px] pr-3 font-mono text-[9px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
        </div>

        <div class="w-[180px] shrink-0">
            <label for="product-category" class="sr-only">Category</label>

            <select
                id="product-category"
                name="category"
                onchange="this.form.submit()"
                class="h-10 w-full appearance-none border-2 border-ink bg-white pb-0.5 pl-[10px] pr-2 font-mono text-[9px] uppercase tracking-[0.02em] {{ $activeCategory === 'all' ? 'text-ink/50' : 'text-ink' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
                @foreach ($categories as $category)
                    <option value="{{ $category['value'] }}" @selected($activeCategory === $category['value'])>
                        CATEGORY: {{ $category['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-[160px] shrink-0">
            <label for="product-status" class="sr-only">Status</label>

            <select
                id="product-status"
                name="status"
                onchange="this.form.submit()"
                class="h-10 w-full appearance-none border-2 border-ink bg-white pb-0.5 pl-[10px] pr-2 font-mono text-[9px] uppercase tracking-[0.02em] {{ $activeStatus === 'all' ? 'text-ink/50' : 'text-ink' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
                @foreach ($statusOptions as $status)
                    <option value="{{ $status['value'] }}" @selected($activeStatus === $status['value'])>
                        STATUS: {{ $status['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <a
            href="/admin/products"
            class="ml-4 mt-2.5 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >CLEAR FILTERS</a>
    </form>

    @if ($products->isEmpty())
        {{-- Empty filter result: keep the toolbar, replace the table --}}
        <div class="mt-4 flex h-[200px] w-full flex-col items-center justify-center gap-4 bg-white shadow-[inset_0_0_0_2px_#000]">
            <p class="font-mono text-[9px] uppercase tracking-[0.02em] text-ink/60">
                NO PRODUCTS MATCH YOUR FILTERS.
            </p>

            <a
                href="/admin/products"
                class="font-mono text-[9px] uppercase tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >CLEAR FILTERS</a>
        </div>
    @else
        {{-- Product table: 1100×840 at x300/y260 for the ten-row catalog --}}
        <div class="mt-4 w-full overflow-x-auto bg-white shadow-[inset_0_0_0_2px_#000]">
            <table class="w-full min-w-[1100px] table-fixed border-collapse font-mono uppercase">
                <caption class="sr-only">Products</caption>

                <colgroup>
                    <col class="w-[100px]">
                    <col class="w-[280px]">
                    <col class="w-[160px]">
                    <col class="w-[130px]">
                    <col class="w-[100px]">
                    <col class="w-[140px]">
                    <col class="w-[190px]">
                </colgroup>

                <thead>
                    <tr class="h-10 bg-ink text-white">
                        <th scope="col" class="h-10 pl-4 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">IMAGE</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">PRODUCT</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CATEGORY</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">PRICE</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">STOCK</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">STATUS</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ACTIONS</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($products as $product)
                        {{-- Design quirk: rules after the first seven rows only, and never after the last row --}}
                        <tr class="h-20 {{ ! $loop->last && $loop->index < 7 ? 'border-b border-ink/20' : '' }}">
                            <td class="pl-4 pt-3 align-top">
                                <div class="relative h-14 w-12 overflow-hidden bg-paper" aria-hidden="true">
                                    <x-ui.media-placeholder icon="64" class="absolute -left-2 -top-1" />
                                </div>
                            </td>

                            <th scope="row" class="pt-[30px] text-left align-top font-display text-[14px] uppercase leading-[15px] tracking-[-0.04em] text-ink">
                                {{ $product['name'] }}
                            </th>

                            <td class="pt-8 align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink/60">
                                {{ $product['category'] }}
                            </td>

                            <td class="pt-8 align-top text-[9px] font-bold leading-[13px] text-ink">
                                {{ $product['price'] }}
                            </td>

                            <td class="pt-8 align-top text-[10px] leading-[15px] text-ink">
                                {{ $product['stock_quantity'] }}
                            </td>

                            <td class="pt-8 align-top text-[8px] font-bold leading-[12px] tracking-[0.02em] {{ $product['is_active'] && $product['stock_quantity'] > 0 ? 'text-ink' : 'text-ink/60' }}">
                                {{ $product['status_label'] }}
                            </td>

                            <td class="pt-8 align-top text-[8px] leading-[12px] tracking-[0.02em] text-ink/65">
                                <span class="underline underline-offset-1">
                                    <a
                                        href="/admin/products/{{ $product['slug'] }}/edit"
                                        aria-label="Edit {{ $product['name'] }}"
                                        class="transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >EDIT</a> / <button
                                        type="button"
                                        disabled
                                        class="cursor-not-allowed underline transition-colors duration-200"
                                    >{{ $product['actions_label'] === 'EDIT / DEACTIVATE' ? 'DEACTIVATE' : 'DELETE' }}</button>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Footer meta: 1180×60 block, text at x300/y1120 for the default list --}}
    <div class="mt-2 h-[60px]">
        <p class="whitespace-pre pt-3 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/60">{{ $footerMeta }}</p>
    </div>
    </div>

    {{-- Mobile composition: 375×1500 (frame 2247 on the committed Mobile page) --}}
    <div class="md:hidden" data-admin-products data-admin-products-total="{{ $productCount }}" data-admin-products-pages="{{ $mobilePageCount }}">
        {{-- Intro: 80–164, heading 48 Archivo Black, meta 8 mono --}}
        <section aria-labelledby="mobile-admin-products-heading" class="relative mt-4 h-[84px]">
            <h1
                id="mobile-admin-products-heading"
                class="absolute inset-x-4 top-2 font-display text-[48px] uppercase leading-[0.86] tracking-[-0.04em] text-ink"
            >{{ strtoupper($pageTitle) }}</h1>

            <p class="absolute left-4 top-[60px] font-mono text-[8px] uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                {{ $mobileMeta }}
            </p>
        </section>

        {{-- Search & filters: 164–324 --}}
        <section aria-label="Search and filters" class="relative h-40">
            <form method="GET" action="{{ route('admin.products.index') }}" role="search" class="absolute inset-x-4 top-2">
                @if ($activeCategory !== 'all')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif

                @if ($activeStatus !== 'all')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif

                <label for="mobile-admin-product-search" class="sr-only">Search products</label>

                <div class="relative">
                    <input
                        id="mobile-admin-product-search"
                        type="text"
                        inputmode="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="SEARCH PRODUCTS"
                        autocomplete="off"
                        class="h-[46px] w-full border-2 border-ink bg-white pb-0.5 pl-[14px] pr-11 font-sans text-[12px] leading-[15px] tracking-normal text-ink placeholder:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >

                    <button
                        type="submit"
                        aria-label="Search products"
                        class="absolute right-0 top-0 flex size-[46px] items-center justify-center text-ink transition-colors duration-200 hover:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
                    >
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                            <circle cx="6.75" cy="6.75" r="4.75" stroke="currentColor" stroke-width="1.25" />
                            <path d="M10.4 10.4 14.5 14.5" stroke="currentColor" stroke-width="1.25" />
                        </svg>
                    </button>
                </div>
            </form>

            {{-- Chips scroll full-bleed: the next chip peeks at the right edge. --}}
            <nav aria-label="Filter by category" class="no-scrollbar absolute inset-x-0 top-[70px] h-11 overflow-x-auto overflow-y-hidden">
                <ul class="flex w-max gap-2 px-4">
                    @foreach ($categories as $category)
                        @php
                            $isActive = $activeCategory === $category['value'];
                            $chipLabel = $mobileCategoryLabels[$category['value']] ?? strtoupper($category['label']);
                            $chipHref = $category['value'] === 'all'
                                ? route('admin.products.index', $mobileQueryBase)
                                : route('admin.products.index', array_merge($mobileQueryBase, ['category' => $category['value']]));
                        @endphp

                        <li>
                            <a
                                href="{{ $chipHref }}"
                                @if ($isActive) aria-current="page" @endif
                                @class([
                                    'inline-flex h-11 shrink-0 items-center justify-center border-2 border-ink px-2 font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] whitespace-nowrap transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-[-2px]',
                                    $mobileChipWidths[$category['value']] ?? 'min-w-[52px]',
                                    'bg-ink text-white focus-visible:outline-white' => $isActive,
                                    'bg-white text-ink hover:bg-ink hover:text-white focus-visible:outline-ink' => ! $isActive,
                                ])
                            >{{ $chipLabel }} {{ $filterCounts[$category['value']] ?? 0 }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <p class="pointer-events-none absolute right-4 top-[120px] font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink/60" aria-hidden="true">
                SWIPE →
            </p>

            <p class="absolute left-4 top-[140px] font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60" data-admin-products-list-label>
                {{ $mobileListLabel }}
            </p>

            @if ($mobileHasMore)
                <p class="absolute left-4 top-[140px] hidden font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60" data-admin-products-list-label-complete>
                    {{ $mobileCompleteListLabel }}
                </p>
            @endif

            <p class="absolute right-4 top-[140px] font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink underline underline-offset-1">
                {{ $mobileSortLabel }}
            </p>
        </section>

        {{-- List: cards 343×172, 14px vertical rhythm, first card 4px in --}}
        <section aria-labelledby="mobile-admin-products-list-heading" class="pt-1">
            <h2 id="mobile-admin-products-list-heading" class="sr-only">Products</h2>

            <p class="sr-only" role="status" data-admin-products-status></p>

            <ul class="flex flex-col gap-[14px] px-4 pb-2">
                @forelse ($products as $product)
                    @php
                        $stock = $product['stock_quantity'];

                        $stockMeta = match (true) {
                            $stock === 0 => 'OUT OF STOCK',
                            $stock <= 5 => sprintf('%d LEFT / LOW STOCK', $stock),
                            default => 'IN STOCK',
                        };

                        // The pill describes the lifecycle only: stock lives in
                        // the stock meta beside it. An active product that is out
                        // of stock still reads as a solid ACTIVE pill.
                        $lifecycleLabel = $product['is_active'] ? 'ACTIVE' : 'INACTIVE';
                        $statusTone = $product['is_active']
                            ? 'border-2 border-ink bg-ink text-white'
                            : 'border-2 border-ink bg-white text-ink/60';
                    @endphp

                    <li @if ($loop->index >= 5) hidden data-admin-products-extra @endif>
                        <article aria-labelledby="mobile-admin-product-{{ $product['slug'] }}-name" class="relative h-[172px] max-w-[343px] border-2 border-ink bg-white">
                            <div class="absolute left-3 top-3.5 flex size-[88px] items-center justify-center border-2 border-ink bg-white" aria-hidden="true">
                                <x-ui.media-placeholder icon="64" />
                            </div>

                            {{-- A programmatic focus target after "load more"; the
                                 right offset leaves room for a three-digit stock at 320. --}}
                            <h3 id="mobile-admin-product-{{ $product['slug'] }}-name" tabindex="-1" class="absolute left-[116px] right-[68px] top-4 max-w-[146px] truncate font-display text-[14px] uppercase leading-none tracking-[-0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $product['name'] }}
                            </h3>

                            <p class="absolute left-[116px] top-9 font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60">
                                {{ $product['category'] }}
                            </p>

                            <p class="absolute left-[116px] top-[54px] font-mono text-[10px] font-bold leading-[15px] text-ink">
                                {{ $product['price'] }}
                            </p>

                            <p class="absolute right-3.5 top-3.5 text-right font-display text-[22px] leading-none tracking-[-0.04em] text-ink min-[375px]:left-[262px] min-[375px]:right-auto min-[375px]:text-left">
                                {{ $stock }}
                            </p>

                            <p @class([
                                'absolute top-[42px] whitespace-nowrap font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60',
                                'right-2 text-right min-[375px]:right-auto min-[375px]:left-[262px] min-[375px]:text-left' => $stock > 5,
                                'right-2 text-right' => $stock <= 5,
                            ])>
                                {{ $stockMeta }}
                            </p>

                            <span class="absolute left-3 top-[126px] inline-flex h-[26px] items-center justify-center whitespace-nowrap rounded-full px-3 font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] {{ $statusTone }}">
                                {{ $lifecycleLabel }}
                            </span>

                            <a
                                href="/admin/products/{{ $product['slug'] }}/edit"
                                aria-label="Edit {{ $product['name'] }}"
                                class="absolute right-[71px] top-[114px] flex h-11 w-[60px] items-center justify-center font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-ink transition-colors duration-200 hover:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
                            >EDIT →</a>

                            <button
                                type="button"
                                disabled
                                title="{{ $product['secondary_action'] === 'DEACTIVATE' ? 'Deactivate is not available in this demo' : 'Delete is not available in this demo' }}"
                                class="absolute right-[7px] top-[114px] flex h-11 w-[60px] cursor-not-allowed items-center justify-center font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-ink/40"
                            >{{ $product['secondary_action'] }}</button>
                        </article>
                    </li>
                @empty
                    <li class="flex min-h-[172px] flex-col items-center justify-center gap-4 border-2 border-ink bg-white px-6 py-10 text-center">
                        <p class="font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">
                            NO PRODUCTS MATCH YOUR FILTERS.
                        </p>

                        <a
                            href="{{ route('admin.products.index') }}"
                            class="font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >CLEAR FILTERS</a>
                    </li>
                @endforelse
            </ul>
        </section>

        {{-- Actions: buttons 12–60, counts 80–92, load more 108–156 --}}
        <section aria-label="Product actions" class="mt-1 px-4 pb-3 pt-3">
            <div class="flex gap-[9px]">
                <a
                    href="/admin/products/create"
                    class="flex h-12 flex-1 items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase leading-4 tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >ADD PRODUCT +</a>

                <button
                    type="button"
                    class="flex h-12 flex-1 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >EXPORT CSV</button>
            </div>

            <div class="mt-5 flex h-3 items-center justify-between gap-4 font-mono text-[8px] uppercase leading-3 tracking-[0.02em]" data-admin-products-counter>
                <p class="text-ink/60" data-admin-products-showing>{{ $mobileShowingLabel }}</p>
                <p class="font-bold text-ink" data-admin-products-page>PAGE 1 / {{ $mobilePageCount }}</p>
            </div>

            @if ($mobileHasMore)
                {{-- No-script copy: the noscript style below swaps the default
                     five-card counters for these complete-list counters. --}}
                <div class="mt-5 hidden h-3 items-center justify-between gap-4 font-mono text-[8px] uppercase leading-3 tracking-[0.02em]" data-admin-products-counter-complete>
                    <p class="text-ink/60">{{ $mobileCompleteShowingLabel }}</p>
                    <p class="font-bold text-ink">{{ $mobileCompletePageLabel }}</p>
                </div>

                <div class="mt-4" data-admin-products-load-more-wrapper>
                    <button
                        type="button"
                        data-admin-products-load-more
                        class="flex h-12 w-full items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >LOAD MORE PRODUCTS →</button>
                </div>

                <noscript>
                    <style>
                        @layer base {
                            [data-admin-products-extra] {
                                display: block !important;
                            }

                            [data-admin-products-list-label],
                            [data-admin-products-counter],
                            [data-admin-products-load-more-wrapper] {
                                display: none !important;
                            }

                            [data-admin-products-list-label-complete] {
                                display: block !important;
                            }

                            [data-admin-products-counter-complete] {
                                display: flex !important;
                            }
                        }
                    </style>
                </noscript>
            @endif
        </section>

        {{-- 20px before the shared end strip at y1444. --}}
        <div class="h-5" aria-hidden="true"></div>
    </div>
</x-layouts.admin>
