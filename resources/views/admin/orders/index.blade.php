<x-layouts.admin
    title="Orders — Admin — Grip & Stance"
    description="Grip & Stance demo admin orders: search and filter the demo order set, review statuses and open an order. Simulated demo data only."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    bottom-padding="pb-10"
    mobile-label="ORDERS"
    mobile-footer-label="ORDERS / 2026"
    mobile-full-bleed
    :mobile-menu="true"
>
    {{-- Desktop composition (unchanged at md+) --}}
    <div class="hidden md:block" data-admin-orders-desktop>
    {{-- Filters: 1100×64 at x300/y120 --}}
    <form
        method="GET"
        action="{{ route('admin.orders.index') }}"
        class="flex min-h-16 w-full flex-wrap items-start gap-4 bg-white px-4 py-3 shadow-[inset_0_0_0_2px_#000]"
    >
        <div class="w-[360px] max-w-full shrink-0">
            <label for="order-search" class="sr-only">Search orders</label>

            <input
                id="order-search"
                type="text"
                inputmode="search"
                name="q"
                value="{{ $search }}"
                placeholder="SEARCH ORDER OR CUSTOMER"
                autocomplete="off"
                class="h-10 w-full border-2 border-ink bg-white pb-1 pl-[10px] pr-3 font-mono text-[9px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
        </div>

        <div class="w-[200px] shrink-0">
            <label for="order-status" class="sr-only">Status</label>

            <select
                id="order-status"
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

        <div class="w-[200px] shrink-0">
            <label for="order-date" class="sr-only">Date</label>

            <select
                id="order-date"
                name="date"
                onchange="this.form.submit()"
                class="h-10 w-full appearance-none border-2 border-ink bg-white pb-0.5 pl-[10px] pr-2 font-mono text-[9px] uppercase tracking-[0.02em] {{ $activeDate === 'all' ? 'text-ink/50' : 'text-ink' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
                @foreach ($dateOptions as $date)
                    <option value="{{ $date['value'] }}" @selected($activeDate === $date['value'])>
                        DATE: {{ $date['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <a
            href="{{ route('admin.orders.index') }}"
            class="ml-4 mt-2.5 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >CLEAR FILTERS</a>
    </form>

    @if ($orders->isEmpty())
        {{-- Empty filter result: keep the filters, replace the table and pagination --}}
        <div class="mt-[26px] flex h-[200px] w-full flex-col items-center justify-center gap-4 bg-white shadow-[inset_0_0_0_2px_#000]">
            <p class="font-mono text-[9px] uppercase tracking-[0.02em] text-ink/60">
                NO ORDERS MATCH YOUR FILTERS.
            </p>

            <a
                href="{{ route('admin.orders.index') }}"
                class="font-mono text-[9px] uppercase tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >CLEAR FILTERS</a>
        </div>
    @else
        {{-- Orders table: 1100×680 at x300/y210 (8 rows of 72 + 64 blank) --}}
        <div class="mt-[26px] h-[680px] w-full overflow-x-auto bg-white shadow-[inset_0_0_0_2px_#000]">
            <table class="w-full min-w-[1100px] table-fixed border-collapse font-mono uppercase">
                <caption class="sr-only">Orders</caption>

                <colgroup>
                    <col class="w-[190px]">
                    <col class="w-[240px]">
                    <col class="w-[160px]">
                    <col class="w-[150px]">
                    <col class="w-[170px]">
                    <col class="w-[110px]">
                    <col class="w-[80px]">
                </colgroup>

                <thead>
                    <tr class="h-10 bg-ink text-white">
                        <th scope="col" class="h-10 pl-4 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ORDER</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CUSTOMER</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">DATE / TIME</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">TOTAL</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">PAYMENT</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">STATUS</th>
                        <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ACTION</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($orders as $order)
                        <tr class="h-[72px] {{ $loop->last ? '' : 'border-b border-ink/20' }}">
                            <th scope="row" class="pl-4 pt-6 text-left align-top text-[9px] font-bold leading-[13px] tracking-[0.02em] text-ink">
                                #{{ $order['number'] }}
                            </th>

                            <td class="pt-6 align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                                {{ $order['customer'] }}
                            </td>

                            <td class="pt-6 align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                                {{ $order['date'] }}
                            </td>

                            <td class="pt-6 align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                                {{ $order['total'] }}
                            </td>

                            <td class="pt-6 align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                                {{ $order['payment'] }}
                            </td>

                            <td class="pt-[17.5px] align-top">
                                <span class="flex h-[26px] w-fit items-center justify-center rounded-full bg-ink px-3 text-[8px] font-bold leading-none tracking-[0.02em] text-white">
                                    {{ $order['status'] }}
                                </span>
                            </td>

                            <td class="pt-6 align-top">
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

        {{-- Pagination: 1180×70 frame at page y890, buttons at y900 --}}
        <nav aria-label="Orders pagination" class="flex h-[70px] w-full flex-wrap items-start gap-2 pt-2.5">
            @if ($currentPage > 1)
                <a
                    href="{{ route('admin.orders.index', array_merge(request()->query(), ['page' => $currentPage - 1])) }}"
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                ><span aria-hidden="true">←</span> PREV</a>
            @else
                <button
                    type="button"
                    disabled
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink opacity-40"
                ><span aria-hidden="true">←</span> PREV</button>
            @endif

            @for ($page = 1; $page <= $lastPage; $page++)
                <a
                    href="{{ route('admin.orders.index', array_merge(request()->query(), ['page' => $page])) }}"
                    @if ($page === $currentPage) aria-current="page" @endif
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 border-ink font-mono text-[9px] font-bold tracking-[0.02em] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink {{ $page === $currentPage ? 'bg-ink text-white' : 'bg-white text-ink hover:bg-ink hover:text-white' }}"
                >{{ $page }}</a>
            @endfor

            @if ($currentPage < $lastPage)
                <a
                    href="{{ route('admin.orders.index', array_merge(request()->query(), ['page' => $currentPage + 1])) }}"
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >NEXT <span aria-hidden="true">→</span></a>
            @else
                <button
                    type="button"
                    disabled
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink opacity-40"
                >NEXT <span aria-hidden="true">→</span></button>
            @endif
        </nav>
    @endif
    </div>

    {{-- Mobile composition: 375×1400. Topbar 0–64, intro 72–148, search
         148–208, six 343×140 cards 220–1160, load more 1180–1224,
         end strip 1344–1400. --}}
    @php
        // The export shows six of the twenty-four orders and keeps the rest of
        // page one behind LOAD MORE. The controller still owns the data,
        // totals, statuses and filtered count.
        $mobileVisibleCount = min($orders->count(), 6);
        $mobileHasMore = $orders->count() > $mobileVisibleCount;
        $mobileShowingLabel = sprintf('SHOWING %d OF %d ORDERS', $mobileVisibleCount, $totalOrders);
        $mobileCompleteShowingLabel = sprintf('SHOWING %d OF %d ORDERS', $orders->count(), $totalOrders);
    @endphp

    <div class="pb-[120px] md:hidden" data-admin-orders data-admin-orders-complete-label="{{ $mobileCompleteShowingLabel }}">
        <section aria-labelledby="mobile-admin-orders-heading" class="px-4 pt-2">
            <div class="pt-3">
                <h1
                    id="mobile-admin-orders-heading"
                    class="font-display text-[36px] leading-[36px] tracking-[-0.04em] text-ink"
                >ORDERS</h1>

                <p class="mt-2.5 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/60" aria-live="polite">
                    <span data-admin-orders-showing>{{ $mobileShowingLabel }}</span>

                    @if ($mobileHasMore)
                        <span class="hidden" data-admin-orders-showing-complete>{{ $mobileCompleteShowingLabel }}</span>
                    @endif
                </p>
            </div>
        </section>

        {{-- Search 220×44 at x16, 8px gap, filter 107×44; at 320 the search
             shrinks first so the row never overflows. --}}
        <form
            method="GET"
            action="{{ route('admin.orders.index') }}"
            role="search"
            aria-label="Search orders"
            class="mt-[13px] px-4"
        >
            <div class="grid grid-cols-[minmax(0,220px)_107px] gap-2">
                <div>
                    <label for="mobile-order-search" class="sr-only">Search orders</label>

                    <input
                        id="mobile-order-search"
                        type="text"
                        inputmode="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="SEARCH ORDERS"
                        autocomplete="off"
                        class="h-11 w-full border-2 border-ink bg-white py-0 pl-[10px] pr-2 font-mono text-[9px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div>
                    <label for="mobile-order-status" class="sr-only">Filter by status</label>

                    <select
                        id="mobile-order-status"
                        name="status"
                        onchange="this.form.submit()"
                        class="h-11 w-full appearance-none border-2 border-ink bg-white px-0.5 text-center font-mono text-[8px] font-bold uppercase tracking-[0.02em] text-ink [text-align-last:center] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status['value'] }}" @selected($activeStatus === $status['value'])>
                                FILTER: {{ strtoupper($status['label']) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($activeDate !== 'all')
                <input type="hidden" name="date" value="{{ $activeDate }}">
            @endif

            {{-- Keeps the GET form usable without JavaScript; the designed row
                 has no visible submit control. --}}
            <button type="submit" class="sr-only">SEARCH</button>
        </form>

        <section aria-labelledby="mobile-admin-orders-list-heading" class="mt-5 px-4">
            <h2 id="mobile-admin-orders-list-heading" class="sr-only">Orders</h2>

            <p class="sr-only" role="status" data-admin-orders-status></p>

            @if ($orders->isEmpty())
                <div class="flex min-h-[200px] flex-col items-center justify-center gap-4 border-2 border-ink bg-white px-6 py-10 text-center">
                    <h3 class="font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">
                        NO ORDERS MATCH YOUR FILTERS.
                    </h3>

                    <a
                        href="{{ route('admin.orders.index') }}"
                        class="font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/65 underline underline-offset-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >CLEAR FILTERS</a>
                </div>
            @else
                <ul class="flex flex-col gap-5">
                    @foreach ($orders as $order)
                        @php
                            $mobileDate = str_replace(',', ' /', $order['date']);
                        @endphp

                        <li @if ($loop->index >= $mobileVisibleCount) hidden data-admin-orders-extra @endif>
                            <article
                                aria-labelledby="mobile-order-{{ $order['number'] }}-customer"
                                class="relative min-h-[140px] max-w-[343px] border-2 border-ink bg-white p-[14px]"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <p class="font-mono text-[10px] font-bold uppercase leading-[15px] tracking-normal text-ink">
                                        #{{ $order['number'] }}
                                    </p>

                                    <p class="-mt-0.5 text-right font-mono text-[11px] font-bold uppercase leading-4 tracking-normal text-ink">
                                        {{ $order['total'] }}
                                    </p>
                                </div>

                                {{-- Programmatic focus target after LOAD MORE. --}}
                                <h2
                                    id="mobile-order-{{ $order['number'] }}-customer"
                                    tabindex="-1"
                                    class="mt-[7px] max-w-[220px] font-display text-[14px] uppercase leading-[15px] tracking-[-0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >{{ $order['customer'] }}</h2>

                                <p class="mt-[11px] font-mono text-[8px] uppercase leading-3 tracking-[0.02em] text-ink/60">
                                    {{ $mobileDate }}
                                </p>

                                <p class="mt-1 font-mono text-[8px] uppercase leading-3 tracking-[0.02em] text-ink">
                                    {{ strtoupper($order['payment']) }}
                                </p>

                                <span class="absolute right-[14px] top-[42px] inline-flex h-[26px] items-center justify-center whitespace-nowrap rounded-full bg-ink px-3 font-mono text-[8px] font-bold uppercase leading-3 tracking-[0.02em] text-white min-[375px]:left-[255px] min-[375px]:right-auto">
                                    {{ strtoupper($order['status']) }}
                                </span>

                                <a
                                    href="/admin/orders/{{ $order['number'] }}"
                                    aria-label="View order #{{ $order['number'] }}"
                                    class="absolute bottom-0.5 right-[14px] flex h-11 w-[77px] items-center justify-end pr-4 font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink underline underline-offset-1 transition-colors duration-200 hover:text-ink/60 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink"
                                >VIEW&nbsp;&nbsp;<span aria-hidden="true">→</span></a>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($mobileHasMore)
            <div class="mt-5 px-4" data-admin-orders-load-more-wrapper>
                <button
                    type="button"
                    data-admin-orders-load-more
                    class="flex h-11 w-full items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >LOAD MORE ORDERS&nbsp;&nbsp;<span aria-hidden="true">→</span></button>
            </div>

            <noscript>
                <style>
                    @layer base {
                        [data-admin-orders-extra] {
                            display: block !important;
                        }

                        [data-admin-orders-showing] {
                            display: none !important;
                        }

                        [data-admin-orders-showing-complete] {
                            display: inline !important;
                        }

                        [data-admin-orders-load-more-wrapper] {
                            display: none !important;
                        }
                    }
                </style>
            </noscript>
        @endif
    </div>
</x-layouts.admin>
