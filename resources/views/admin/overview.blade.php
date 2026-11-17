<x-layouts.admin
    title="Overview — Admin — Grip & Stance"
    description="Grip & Stance demo admin overview: summary counts, recent orders, low stock and order status. Simulated demo data only."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    mobile-full-bleed
>
    @php
        // The mobile export reorders the desktop cards and splits the grid into
        // 2 / 2 / 2 rows (gaps 8 and 24) rather than a uniform 6-up row.
        $mobileSummaryLabels = [
            'TOTAL ORDERS',
            'PENDING ORDERS',
            'TOTAL PRODUCTS',
            'TOTAL CUSTOMERS',
            'COMPLETED ORDERS',
            'TOTAL SALES',
        ];

        $summaryCardsByLabel = collect($summaryCards)->keyBy('label');

        $mobileSummaryCards = collect($mobileSummaryLabels)
            ->map(fn (string $label): ?array => $summaryCardsByLabel->get($label))
            ->filter()
            ->values();
    @endphp

    {{-- Desktop composition --}}
    <div class="hidden md:block" data-admin-overview-desktop>
    {{-- Summary: six 170×120 cards, one row at 1440 --}}
    <section aria-label="Overview summary">
        <ul class="grid grid-cols-2 gap-4 min-[640px]:grid-cols-3 min-[1440px]:grid-cols-6">
            @foreach ($summaryCards as $card)
                <li class="relative h-[120px] overflow-hidden bg-white shadow-[inset_0_0_0_2px_#000]">
                    <p class="absolute inset-x-3 top-3 truncate font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                        {{ $card['label'] }}
                    </p>

                    <p class="absolute inset-x-3 top-[42px] truncate font-display uppercase tracking-[-0.04em] text-ink {{ $card['value_size'] === 14 ? 'text-[14px] leading-[13px]' : 'text-[18px] leading-[16px]' }}">
                        {{ $card['value'] }}
                    </p>

                    <p class="absolute inset-x-3 top-[92px] truncate font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">
                        {{ $card['meta'] }}
                    </p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Recent orders: 1100×420 at 1440, table scrolls horizontally when narrower --}}
    <section aria-labelledby="recent-orders-heading" class="mt-10">
        <h2 id="recent-orders-heading" class="sr-only">Recent orders</h2>

        <div class="h-[420px] w-full overflow-x-auto bg-white shadow-[inset_0_0_0_2px_#000]">
            <table class="w-full min-w-[1100px] table-fixed border-collapse font-mono uppercase" aria-labelledby="recent-orders-heading">
                <colgroup>
                    <col class="w-[190px]">
                    <col class="w-[240px]">
                    <col class="w-[160px]">
                    <col class="w-[160px]">
                    <col class="w-[170px]">
                    <col class="w-[100px]">
                    <col class="w-[80px]">
                </colgroup>

                <thead>
                    <tr class="bg-ink text-white">
                        <th scope="col" class="h-10 pl-4 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ORDER</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CUSTOMER</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">DATE</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">TOTAL</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">PAYMENT</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">STATUS</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ACTION</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($recentOrders as $order)
                        <tr class="h-[60px] {{ $loop->last ? '' : 'border-b border-ink/20' }}">
                            <th scope="row" class="pl-4 pt-5 text-left align-top text-[9px] font-bold leading-[13px] tracking-[0.02em]">
                                #{{ $order['number'] }}
                            </th>
                            <td class="pt-5 align-top text-[9px] leading-[13px] tracking-[0.02em]">
                                {{ $order['customer'] }}
                            </td>
                            <td class="pt-5 align-top text-[9px] leading-[13px] tracking-[0.02em]">
                                {{ $order['date'] }}
                            </td>
                            <td class="pt-5 align-top text-[9px] leading-[13px] tracking-[0.02em]">
                                {{ $order['total'] }}
                            </td>
                            <td class="pt-5 align-top text-[9px] leading-[13px] tracking-[0.02em]">
                                {{ $order['payment'] }}
                            </td>
                            <td class="pt-[13.5px] align-top">
                                <span class="flex h-[26px] w-fit items-center justify-center rounded-full bg-ink px-3 text-[8px] font-bold leading-none tracking-[0.02em] text-white">
                                    {{ $order['status'] }}
                                </span>
                            </td>
                            <td class="align-top pt-5">
                                <a
                                    href="/admin/orders/{{ $order['number'] }}"
                                    aria-label="View order #{{ $order['number'] }}"
                                    class="block w-fit text-[8px] leading-3 tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >VIEW</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Low stock and order status: 530 + 20 + 550 across 1100 --}}
    <div class="mt-10 flex flex-col gap-4 min-[1440px]:flex-row min-[1440px]:gap-5">
        <section
            aria-labelledby="low-stock-heading"
            class="h-[200px] w-full overflow-hidden bg-white px-5 pt-5 shadow-[inset_0_0_0_2px_#000] min-[1440px]:w-[530px] min-[1440px]:shrink-0"
        >
            <h2 id="low-stock-heading" class="font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                LOW STOCK
            </h2>

            <ul class="mt-[26px]">
                @foreach ($lowStock as $item)
                    <li class="flex items-start justify-between border-b border-ink/20 pb-[25px] {{ $loop->first ? '' : 'mt-[31px]' }}">
                        <span class="font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
                            {{ $item['name'] }}
                        </span>
                        <span class="w-[140px] text-right font-mono text-[9px] uppercase leading-[13px] text-ink/60">
                            {{ $item['meta'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section
            aria-labelledby="order-status-heading"
            class="h-[360px] w-full bg-white px-5 pt-5 shadow-[inset_0_0_0_2px_#000] min-[1440px]:w-[550px] min-[1440px]:shrink-0"
        >
            <h2 id="order-status-heading" class="font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                ORDER STATUS
            </h2>

            <ul class="mt-6">
                @foreach ($orderStatus as $row)
                    <li class="flex h-[42px] items-start justify-between">
                        <span class="font-mono text-[9px] uppercase leading-[13px] tracking-[0.04em] text-ink/60">
                            {{ $row['label'] }}
                        </span>
                        <span class="w-20 text-right font-mono text-[11px] font-bold leading-[16px] text-ink">
                            {{ $row['count'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
    </div>

    {{-- Mobile composition: 375×1200. Header 0–64, intro 80–164, summary
         168–576, recent 592–875, low stock 899–1077, end strip 1144–1200. --}}
    <div class="pt-4 pb-[67px] md:hidden" data-admin-overview-mobile>
        <section aria-labelledby="mobile-overview-heading" class="relative h-[84px]">
            <h1
                id="mobile-overview-heading"
                class="absolute inset-x-4 top-2 font-display text-[48px] leading-[0.86] tracking-[-0.04em] text-ink"
            >OVERVIEW</h1>

            <p class="absolute left-4 top-[60px] font-mono text-[8px] uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                THU / NOV 13 2026 — MANILA
            </p>
        </section>

        {{-- 2×3 summary grid: 168 wide cards, 7px column gap, 8px then 24px rows --}}
        <section aria-label="Summary" class="mt-1">
            <ul class="grid grid-cols-2 gap-x-[7px] px-4 py-2">
                @foreach ($mobileSummaryCards as $card)
                    <li class="relative h-[120px] overflow-hidden bg-white shadow-[inset_0_0_0_2px_#000] {{ $loop->index >= 4 ? 'mt-6' : ($loop->index >= 2 ? 'mt-2' : '') }}">
                        <p class="absolute inset-x-3 top-3 truncate font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                            {{ $card['label'] }}
                        </p>

                        <p class="absolute inset-x-3 top-[42px] truncate font-display uppercase tracking-[-0.04em] text-ink {{ $card['value_size'] === 14 ? 'text-[14px] leading-[13px]' : 'text-[18px] leading-[16px]' }}">
                            {{ $card['value'] }}
                        </p>

                        <p class="absolute inset-x-3 top-[92px] truncate font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">
                            {{ $card['meta'] }}
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Recent orders: 343×283, first three rows, 76 each --}}
        <section aria-labelledby="mobile-recent-orders-heading" class="mt-4 px-4">
            <div class="h-[283px] overflow-hidden border-2 border-ink bg-white">
                <div class="flex h-[52px] items-center justify-between px-4">
                    <h2 id="mobile-recent-orders-heading" class="font-display text-[17px] uppercase leading-none tracking-[-0.04em] text-ink">
                        RECENT ORDERS
                    </h2>

                    <a
                        href="{{ route('admin.orders.index') }}"
                        aria-label="View all orders"
                        class="relative font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-ink underline underline-offset-1 transition-colors duration-200 after:absolute after:-inset-x-2 after:-inset-y-4 after:content-[''] hover:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >VIEW ALL →</a>
                </div>

                <div class="h-px bg-ink/20" aria-hidden="true"></div>

                @foreach ($recentOrders->take(3) as $order)
                    <div class="flex h-[76px] items-center justify-between px-4">
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <p class="font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">
                                #{{ $order['number'] }}
                            </p>

                            <p class="truncate font-sans text-[11px] leading-[13px] text-ink">
                                {{ $order['customer'] }}
                            </p>

                            <p class="font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">
                                {{ strtoupper(str_replace(', ', ' / ', $order['date'])) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-col items-end gap-[5px]">
                            <p class="font-mono text-[9px] font-bold leading-[13px] text-ink">
                                {{ $order['total'] }}
                            </p>

                            <span class="flex h-[26px] items-center justify-center rounded-full bg-ink px-3 font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-white">
                                {{ strtoupper($order['status']) }}
                            </span>
                        </div>
                    </div>

                    @if (! $loop->last)
                        <div class="h-px bg-ink/20" aria-hidden="true"></div>
                    @endif
                @endforeach
            </div>
        </section>

        {{-- Low stock: 343×178, first row's pill solid, second outlined --}}
        <section aria-labelledby="mobile-low-stock-heading" class="mt-6 px-4">
            <div class="h-[178px] overflow-hidden border-2 border-ink bg-white">
                <div class="flex h-12 items-center justify-between px-4">
                    <h2 id="mobile-low-stock-heading" class="font-display text-[17px] uppercase leading-none tracking-[-0.04em] text-ink">
                        LOW STOCK
                    </h2>

                    <p class="font-mono text-[8px] font-bold leading-3 tracking-[0.02em] text-ink/60">
                        {{ sprintf('%02d ITEMS', $lowStock->count()) }}
                    </p>
                </div>

                <div class="h-px bg-ink/20" aria-hidden="true"></div>

                @foreach ($lowStock as $item)
                    <div class="flex h-16 items-center justify-between gap-4 px-4">
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <p class="truncate font-display text-[12px] uppercase leading-3 tracking-[-0.02em] text-ink">
                                {{ $item['name'] }}
                            </p>

                            <p class="truncate font-mono text-[7px] leading-[10px] tracking-[0.02em] text-ink/60">
                                {{ $item['meta'] }} / {{ strtoupper($item['category']) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-[10px]">
                            <span class="flex h-[26px] items-center justify-center rounded-full font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] {{ $loop->first ? 'bg-ink px-3 text-white' : 'border-2 border-ink bg-white px-[10px] text-ink' }}">
                                LOW STOCK
                            </span>

                            <a
                                href="/admin/products/{{ $item['slug'] }}/edit"
                                aria-label="Edit {{ $item['name'] }} in products"
                                class="relative font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-ink underline underline-offset-1 transition-colors duration-200 after:absolute after:-inset-x-2 after:-inset-y-4 after:content-[''] hover:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >EDIT →</a>
                        </div>
                    </div>

                    @if (! $loop->last)
                        <div class="h-px bg-ink/20" aria-hidden="true"></div>
                    @endif
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.admin>
