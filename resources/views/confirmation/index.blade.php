<x-layouts.customer
    title="Order Confirmed — Grip & Stance"
    :description="'Your Grip & Stance order #'.$order['number'].' has been received. Keep your order number for this demo sample.'"
    header-offset="page"
    :mobile-header-size="10"
    footer="inner"
>
    {{-- Desktop composition: card at x200/y160, 1040×1000 at 1440 --}}
    <div class="hidden md:block" data-confirmation-desktop>
    <div class="mt-[78px] px-10">
        <div class="mx-auto max-w-[1440px]">
            <div class="w-full min-w-0 overflow-x-auto">
                <section
                    class="relative mx-auto h-[1000px] w-[1040px] bg-white shadow-[inset_0_0_0_2px_#000]"
                    aria-labelledby="confirmation-heading"
                >
                    <p class="absolute left-10 top-10 font-mono text-[12px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                        ORDER RECEIVED / SS26
                    </p>

                    <h1 id="confirmation-heading" class="absolute left-10 top-[72px] w-[880px] font-display text-[64px] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                        ORDER CONFIRMED.
                    </h1>

                    <div class="absolute right-[60px] top-10 size-20 rounded-full bg-ink" aria-hidden="true">
                        <span class="absolute inset-x-0 top-3 h-12 text-center font-display text-[44px] leading-[48px] text-white">✓</span>
                    </div>

                    <p class="absolute left-10 top-[186px] font-mono text-[14px] font-bold uppercase leading-[1.5] tracking-[0.04em] text-ink">
                        ORDER #{{ $order['number'] }}
                    </p>

                    <span class="absolute left-[300px] top-[180px] flex h-7 w-[100px] items-center justify-center rounded-full bg-ink font-mono text-[9px] font-bold uppercase tracking-[0.04em] text-white">
                        {{ strtoupper($order['status']) }}
                    </span>

                    <div class="absolute left-10 top-[240px] h-0.5 w-[960px] bg-ink" aria-hidden="true"></div>

                    <h2 class="absolute left-10 top-[276px] font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                        CUSTOMER
                    </h2>
                    <ul class="absolute left-10 top-[304px] w-[440px] space-y-[8.4px] font-sans text-[13px] leading-[1.2] text-ink/80">
                        <li>{{ $order['customer']['name'] }}</li>
                        <li>{{ $order['customer']['email'] }}</li>
                        <li>{{ $order['customer']['phone'] }}</li>
                        <li>{{ $order['customer']['address'] }}</li>
                    </ul>

                    <h2 class="absolute left-[560px] top-[276px] font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                        PAYMENT
                    </h2>
                    <ul class="absolute left-[560px] top-[304px] w-[440px] space-y-[8.4px] font-sans text-[13px] leading-[1.2] text-ink/80">
                        <li>{{ $order['payment']['method'] }}</li>
                        <li>{{ $order['payment']['status_line'] }}</li>
                        <li>{{ $order['payment']['placed_line'] }}</li>
                        <li>{{ $order['payment']['demo_line'] }}</li>
                    </ul>

                    <h2 id="items-heading" class="absolute left-10 top-[460px] font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                        ITEMS
                    </h2>

                    <div class="absolute left-10 top-[480px] w-[960px]" role="table" aria-labelledby="items-heading">
                        <div role="row" class="grid h-[30px] grid-cols-[548px_172px_240px] items-start bg-ink pt-2 font-mono text-[8px] font-bold uppercase tracking-[0.04em] text-white">
                            <span role="columnheader" class="pl-3">ITEM</span>
                            <span role="columnheader" class="pl-3">QTY</span>
                            <span role="columnheader">TOTAL</span>
                        </div>

                        <ul role="rowgroup" class="mt-[10px] w-[960px] font-mono text-[10px] uppercase text-ink">
                            @foreach ($order['items'] as $item)
                                <li role="row" class="grid h-[38px] grid-cols-[548px_172px_240px] items-start">
                                    <span role="cell" class="pl-3 font-bold tracking-[0.02em]">{{ $item['name'] }}</span>
                                    <span role="cell" class="pl-3">
                                        <span class="block w-20 text-center text-ink/60">×{{ $item['quantity'] }}</span>
                                    </span>
                                    <span role="cell" class="w-[188px] text-right font-bold">{{ $item['line_total'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="absolute left-[660px] top-[680px] font-mono text-[12px] font-bold uppercase leading-[1.5] tracking-[0.04em] text-ink">
                        TOTAL
                    </p>
                    <p class="absolute left-[760px] top-[674px] w-[188px] text-right font-mono text-[18px] font-bold uppercase leading-[1.5] text-ink">
                        {{ $order['total'] }}
                    </p>

                    <a
                        href="{{ route('shop.index') }}"
                        class="absolute left-10 top-[850px] flex h-14 w-[280px] items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >CONTINUE SHOPPING&nbsp;&nbsp;→</a>

                    <p class="absolute left-10 top-[930px] w-[960px] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                        {{ $order['note'] }}
                    </p>
                </section>
            </div>
        </div>
    </div>

    <div class="h-[140px]" aria-hidden="true"></div>
    </div>

    @php
        $placedLine = (string) $order['payment']['placed_line'];
        $placedDate = trim(explode(':', $placedLine, 2)[1] ?? '');
        $placedLabel = $placedDate !== ''
            ? strtoupper(\Illuminate\Support\Carbon::parse($placedDate)->format('M j, Y'))
            : '';
    @endphp

    {{-- Mobile composition: 64–934, shared footer 934–1034 at 375 --}}
    <div class="md:hidden" data-confirmation-mobile>
        <div class="px-4 pt-8">
            <div class="flex flex-col gap-6">
                {{-- Intro: 96–350 --}}
                <section aria-labelledby="mobile-confirmation-heading" class="flex flex-col gap-6">
                    <div class="relative size-[72px] bg-ink" aria-hidden="true">
                        <svg
                            class="absolute left-4 top-[21px]"
                            width="40"
                            height="30"
                            viewBox="0 0 40 30"
                            fill="none"
                        >
                            <path d="M0 16L14 30L40 0" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <div class="flex flex-col gap-[10px]">
                        <h1
                            id="mobile-confirmation-heading"
                            class="font-display text-[min(44px,calc((100vw_-_2rem)/6.4))] uppercase leading-[38px] tracking-[-0.04em] text-ink"
                        >
                            <span class="block">ORDER</span>
                            <span class="block">CONFIRMED</span>
                        </h1>

                        <p class="font-mono text-[8px] uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                            ORDER #{{ $order['number'] }} / {{ $placedLabel }}
                        </p>
                    </div>

                    <p class="font-sans text-[12px] leading-[1.5] tracking-normal text-ink">
                        This is a sample order confirmation. We’ve received your order and will call {{ $order['customer']['phone'] }} if anything changes.
                    </p>
                </section>

                {{-- Your order: 374–661 --}}
                <section aria-labelledby="mobile-order-heading" class="flex flex-col gap-3 border-2 border-ink bg-white p-[18px]">
                    <h2 id="mobile-order-heading" class="font-display text-[16px] uppercase leading-none tracking-[-0.04em] text-ink">
                        YOUR ORDER
                    </h2>

                    <ul class="flex flex-col gap-3">
                        @foreach ($order['items'] as $item)
                            <li class="flex h-[13px] items-center justify-between gap-4">
                                <span class="min-w-0 truncate font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">
                                    {{ $item['name'] }}
                                </span>

                                <span class="flex w-[100px] shrink-0 items-center gap-[10px]">
                                    <span class="w-[10px] font-mono text-[8px] leading-[12px] text-ink/60">×{{ $item['quantity'] }}</span>
                                    <span class="w-[67px] font-mono text-[9px] font-bold leading-[13px] text-ink">{{ $item['line_total'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="h-0.5 w-full bg-ink" aria-hidden="true"></div>

                    <div class="flex h-6 items-center justify-between gap-4">
                        <p class="font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.04em] text-ink/60">ORDER TOTAL</p>
                        <p class="font-mono text-[16px] font-bold uppercase leading-[24px] text-ink">{{ $order['total'] }}</p>
                    </div>

                    <div class="h-0.5 w-full bg-ink" aria-hidden="true"></div>

                    <div class="flex h-[26px] items-center justify-between gap-4">
                        <p class="font-mono text-[9px] leading-[13px] tracking-[0.02em] text-ink/60">STATUS</p>
                        <span class="flex h-[26px] shrink-0 items-center rounded-full bg-ink px-3 font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-white">
                            {{ strtoupper($order['status']) }}
                        </span>
                    </div>

                    <div class="flex h-[15px] items-center justify-between gap-4">
                        <p class="font-mono text-[9px] leading-[13px] tracking-[0.02em] text-ink/60">PAYMENT</p>
                        <p class="text-right font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">{{ $order['payment']['method'] }}</p>
                    </div>

                    <div class="flex h-[15px] items-center justify-between gap-4">
                        <p class="font-mono text-[9px] leading-[13px] tracking-[0.02em] text-ink/60">CONTACT</p>
                        <p class="text-right font-mono text-[9px] font-bold leading-[13px] tracking-[0.02em] text-ink">{{ $order['customer']['phone'] }}</p>
                    </div>
                </section>

                {{-- Delivery address: 685–782 --}}
                <section aria-labelledby="mobile-delivery-heading" class="flex flex-col gap-2 border-2 border-ink bg-white p-[18px]">
                    <h2 id="mobile-delivery-heading" class="font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.04em] text-ink">
                        DELIVERY ADDRESS
                    </h2>

                    <p class="font-display text-[14px] leading-[17px] tracking-[-0.04em] text-ink">
                        {{ $order['customer']['address'] }}
                    </p>

                    <p class="font-mono text-[8px] leading-[12px] tracking-[0.02em] text-ink/60">
                        {{ strtoupper($order['customer']['name']) }} / {{ $order['customer']['email'] }}
                    </p>
                </section>

                {{-- Action: 806–894 --}}
                <div class="flex flex-col gap-6">
                    <a
                        href="{{ route('shop.index') }}"
                        class="flex h-[52px] items-center justify-center rounded-full bg-ink font-mono text-[11px] font-bold uppercase leading-[16px] tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink hover:shadow-[inset_0_0_0_2px_#000] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >CONTINUE SHOPPING →</a>

                    <p class="font-mono text-[8px] leading-[12px] tracking-[0.02em] text-ink/60">
                        NEED HELP? hello@gripandstance.test
                    </p>
                </div>
            </div>
        </div>

        {{-- 40px gap before the shared mobile footer at y934. --}}
        <div class="h-10" aria-hidden="true"></div>
    </div>
</x-layouts.customer>
