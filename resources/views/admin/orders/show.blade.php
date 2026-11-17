<x-layouts.admin
    title="Order #{{ $order['number'] }} — Admin — Grip & Stance"
    description="Grip & Stance demo admin order details: customer, items, totals, status and payment for this demo order."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    bottom-padding="pb-[300px]"
>
    {{-- Status strip: 1100×56 at x300/y120 --}}
    <section class="relative h-14 w-full bg-ink" aria-label="Order summary">
        <p class="absolute left-5 top-[18px] font-mono text-[11px] font-bold uppercase leading-4 tracking-[0.04em] text-white">
            {{ $order['status'] }}
        </p>

        <p class="absolute left-[220px] top-[18px] whitespace-pre font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-white/65">PLACED {{ $order['placed_display'] }}</p>

        <p class="absolute right-5 top-[18px] w-[300px] text-right font-mono text-[11px] font-bold uppercase leading-4 tracking-[0em] text-white">
            TOTAL {{ $order['total'] }}
        </p>
    </section>

    {{-- Two columns: customer/status actions (500) and items/payment (580), 20 gap --}}
    <div class="mt-6 flex flex-wrap items-start gap-y-10 min-[1440px]:flex-nowrap min-[1440px]:gap-x-5">
        <div class="flex w-[500px] max-w-full flex-col gap-y-10">
            {{-- Customer panel: 500×320 at x300/y200 --}}
            <section
                class="relative h-80 w-[500px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
                aria-labelledby="customer-heading"
            >
                <h2 id="customer-heading" class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                    CUSTOMER
                </h2>

                <p class="absolute left-5 top-[70px] w-[460px] font-display text-[18px] uppercase leading-[1.2] text-ink">
                    {{ $order['customer']['name'] }}
                </p>

                <ul class="absolute left-5 top-[100px] w-[460px] space-y-[14.4px] font-sans text-[13px] leading-[1.2] text-ink">
                    <li>{{ $order['customer']['email'] }}</li>
                    <li>{{ $order['customer']['phone'] }}</li>
                    <li>{{ $order['customer']['address'] }}</li>
                    <li>{{ $order['customer']['checkout'] }}</li>
                </ul>
            </section>

            {{-- Status actions: 500×340 at x300/y560 --}}
            <section
                class="relative h-[340px] w-[500px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
                aria-labelledby="status-heading"
            >
                <h2 id="status-heading" class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                    UPDATE STATUS
                </h2>

                <p class="absolute left-5 top-[60px] font-mono text-[9px] uppercase leading-[13px] tracking-[0.04em] text-ink/60">
                    CURRENT STATUS
                </p>

                <span class="absolute left-5 top-[76px] flex h-[26px] w-fit items-center justify-center rounded-full bg-ink px-3 font-mono text-[8px] font-bold uppercase leading-none tracking-[0.02em] text-white {{ in_array($order['status'], ['Pending', 'Shipped'], true) ? 'min-w-[60px]' : 'min-w-[70px]' }}">
                    {{ $order['status'] }}
                </span>

                {{-- Mutations are a later pass: the form is inert. --}}
                <form class="contents" onsubmit="return false">
                    <label
                        for="next-status"
                        class="absolute left-5 top-[122px] font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                    >NEXT STATUS</label>

                    <div class="absolute left-5 top-[142px] w-[460px]">
                        <select
                            id="next-status"
                            name="status"
                            disabled
                            class="h-[52px] w-full appearance-none border-2 border-ink bg-white pb-2.5 pl-[10px] pr-10 font-mono text-[10px] uppercase tracking-[0.02em] text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            @foreach (['CONFIRMED', 'PREPARING', 'SHIPPED', 'COMPLETED', 'CANCELLED'] as $status)
                                <option value="{{ $status }}" @selected(($nextStatus ?? 'CONFIRMED') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>

                        <span class="pointer-events-none absolute left-[420px] top-[22px] flex h-[13px] w-[10px] items-center justify-center" aria-hidden="true">
                            <svg width="8" height="5" viewBox="0 0 8 5" fill="none" aria-hidden="true" focusable="false">
                                <path d="M0 0H8L4 5Z" fill="currentColor" />
                            </svg>
                        </span>
                    </div>

                    <button
                        type="button"
                        disabled
                        class="absolute left-5 top-[214px] flex h-12 w-[200px] items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >UPDATE STATUS&nbsp;&nbsp;→</button>

                    <button
                        type="button"
                        disabled
                        class="absolute left-[240px] top-[214px] flex h-12 w-[200px] items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >CANCEL ORDER</button>
                </form>

                <p class="absolute left-5 top-[282px] w-[460px] font-mono text-[9px] uppercase leading-[1.4] tracking-[0.02em] text-ink/60">
                    {{ $statusSequenceNote }}
                </p>
            </section>
        </div>

        <div class="flex w-[580px] max-w-full flex-col gap-y-5">
            {{-- Items panel: 580×380 at x820/y200 --}}
            <section
                class="relative h-[380px] w-[580px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
                aria-labelledby="items-heading"
            >
                <h2 id="items-heading" class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                    ITEMS
                </h2>

                <ul class="absolute left-5 top-[66px] w-[540px] max-w-[calc(100%_-_40px)]" aria-label="Order items">
                    @foreach ($order['items'] as $item)
                        <li class="flex h-[46px] items-start">
                            <span class="w-[280px] font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.02em] text-ink">
                                {{ $item['name'] }} / {{ $item['unit_price'] }} EA
                            </span>
                            <span class="ml-[30px] w-[70px] text-center font-mono text-[9px] leading-[13px] text-ink/60">
                                ×{{ $item['quantity'] }}
                            </span>
                            <span class="ml-auto w-[140px] text-right font-mono text-[9px] font-bold leading-[13px] text-ink">
                                {{ $item['line_total'] }}
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="absolute left-5 top-[218px] h-px w-[540px] max-w-[calc(100%_-_40px)] bg-ink/20" aria-hidden="true"></div>

                <p class="absolute left-5 top-[240px] font-mono text-[9px] uppercase leading-[13px] tracking-[0.04em] text-ink/60">
                    SUBTOTAL
                </p>

                <p class="absolute left-[340px] top-[240px] w-[220px] text-right font-mono text-[10px] font-bold uppercase leading-[15px] text-ink">
                    {{ $order['subtotal'] }}
                </p>

                <p class="absolute left-5 top-[284px] font-mono text-[11px] font-bold uppercase leading-4 tracking-[0.04em] text-ink">
                    TOTAL
                </p>

                <p class="absolute left-[320px] top-[278px] w-[240px] text-right font-mono text-[16px] font-bold uppercase leading-6 text-ink">
                    {{ $order['total'] }}
                </p>
            </section>

            {{-- Payment panel: 580×300 at x820/y600 --}}
            <section
                class="relative h-[300px] w-[580px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
                aria-labelledby="payment-heading"
            >
                <h2 id="payment-heading" class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink">
                    PAYMENT &amp; NOTES
                </h2>

                <p class="absolute left-5 top-[70px] font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
                    {{ $order['payment_method'] }}
                </p>

                <p class="absolute left-5 top-[110px] w-[540px] max-w-[calc(100%_-_40px)] font-sans text-[12px] uppercase leading-[1.5] text-ink/80">
                    ORDER NOTES: {{ $order['notes'] }}
                </p>
            </section>
        </div>
    </div>
</x-layouts.admin>
