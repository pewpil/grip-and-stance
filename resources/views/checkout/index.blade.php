@php
    $paymentMethods = [
        ['value' => 'cash_on_delivery', 'label' => 'CASH ON DELIVERY', 'meta' => 'PAY WHEN YOUR ORDER ARRIVES', 'selected' => true],
        ['value' => 'e_wallet', 'label' => 'E-WALLET', 'meta' => 'GCASH / MAYA / PAYMONGO', 'selected' => false],
        ['value' => 'bank_transfer', 'label' => 'BANK TRANSFER', 'meta' => 'BPI / BDO / METROBANK', 'selected' => false],
    ];
@endphp

<x-layouts.customer
    title="Checkout — Grip & Stance"
    description="Complete your Grip & Stance order: customer details, delivery address and payment method. Prices in PHP, no shipping fee."
    header-offset="page"
    footer="inner"
    :cart-count="$itemCount"
    :mobile-header-size="10"
    :cart-count-padded="true"
>
    {{-- Desktop composition: 120–1205 --}}
    <div class="hidden md:block" data-checkout-desktop>
    {{-- Checkout header: 120–250 --}}
    <section class="mt-[38px] pb-[15.4px] pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <h1 class="font-display text-[clamp(4rem,7.64vw,6.875rem)] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                    CHECKOUT
                </h1>

                <p class="mt-[70px] w-[400px] max-w-full text-right font-mono text-[12px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">
                    SECURE GUEST CHECKOUT
                </p>
            </div>
        </div>
    </section>

    {{-- Content: 300–1080 --}}
    <section class="mt-[50px] pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <div class="flex flex-wrap items-start gap-10">
                <div class="w-full min-w-0 max-w-[800px] overflow-x-auto">
                    <form
                        class="relative h-[760px] w-[800px] bg-white shadow-[inset_0_0_0_2px_#000]"
                        aria-labelledby="customer-details-heading"
                    >
                        <h2 id="customer-details-heading" class="absolute left-8 top-7 font-display text-[24px] uppercase leading-none tracking-[-0.04em] text-ink">
                            CUSTOMER DETAILS
                        </h2>

                        <div class="absolute left-8 top-[80px] w-[736px]">
                            <x-checkout.form-field
                                id="customer-name"
                                name="customer_name"
                                label="CUSTOMER NAME"
                                placeholder="FULL NAME"
                                autocomplete="name"
                                required
                            />
                        </div>

                        <div class="absolute left-8 top-[172px] w-[736px]">
                            <x-checkout.form-field
                                id="customer-email"
                                name="customer_email"
                                type="email"
                                label="EMAIL ADDRESS"
                                placeholder="NAME@EXAMPLE.COM"
                                autocomplete="email"
                                required
                            />
                        </div>

                        <div class="absolute left-8 top-[264px] w-[736px]">
                            <x-checkout.form-field
                                id="customer-contact"
                                name="customer_contact"
                                type="tel"
                                label="CONTACT NUMBER"
                                placeholder="+63 900 000 0000"
                                autocomplete="tel"
                                required
                            />
                        </div>

                        <div class="absolute left-8 top-[356px] w-[736px]">
                            <x-checkout.form-field
                                id="customer-address"
                                name="customer_address"
                                label="DELIVERY ADDRESS"
                                placeholder="STREET, CITY, POSTAL CODE"
                                autocomplete="street-address"
                                required
                            />
                        </div>

                        <div class="absolute left-8 top-[448px] w-[736px]">
                            <label for="order-notes" class="block font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                                ORDER NOTES (OPTIONAL)
                            </label>

                            <textarea
                                id="order-notes"
                                name="order_notes"
                                rows="3"
                                placeholder="DELIVERY INSTRUCTIONS OR NOTES"
                                class="mt-[6.5px] h-24 w-full resize-none border-2 border-ink bg-white px-3 py-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            ></textarea>
                        </div>

                        <div class="absolute left-8 top-[596px] w-[736px]" role="radiogroup" aria-labelledby="payment-method-label">
                            <p id="payment-method-label" class="font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                                PAYMENT METHOD
                            </p>

                            <div class="mt-[10.5px] flex flex-wrap gap-4">
                                @foreach ($paymentMethods as $method)
                                    <x-checkout.payment-option
                                        :value="$method['value']"
                                        :label="$method['label']"
                                        :selected="$method['selected']"
                                    />
                                @endforeach
                            </div>
                        </div>
                    </form>
                </div>

                <aside class="h-[700px] w-[520px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]" aria-labelledby="order-summary-heading">
                    <div class="px-6 pt-6">
                        <h2 id="order-summary-heading" class="font-display text-[24px] uppercase leading-none tracking-[-0.04em] text-ink">
                            ORDER SUMMARY
                        </h2>

                        <ul class="mt-[36px] space-y-[29px]">
                            @foreach ($items as $item)
                                <li class="flex items-start justify-between gap-4">
                                    <span class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.02em] text-ink">
                                        {{ $item['name'] }} / {{ $item['price_formatted'] }} × {{ $item['quantity'] }}
                                    </span>
                                    <span class="shrink-0 font-mono text-[10px] font-bold uppercase leading-[1.5] text-ink">
                                        {{ $item['line_total_formatted'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-[33px] h-px w-full bg-ink/20" aria-hidden="true"></div>

                        <div class="mt-[23px] flex items-start justify-between gap-4">
                            <p class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">SUBTOTAL</p>
                            <p class="font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink">{{ $subtotal }}</p>
                        </div>

                        <div class="mt-[18px] flex items-start justify-between gap-4">
                            <p class="mt-[6px] font-mono text-[12px] font-bold uppercase leading-[1.5] tracking-[0.04em] text-ink">TOTAL</p>
                            <p class="font-mono text-[16px] font-bold uppercase leading-[1.5] text-ink">{{ $total }}</p>
                        </div>

                        <button
                            type="button"
                            class="mt-[36px] flex h-14 w-full items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >PLACE ORDER&nbsp;&nbsp;→</button>

                        <p class="mt-[30px] max-w-[472px] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                            NO SHIPPING FEE / SUBTOTAL EQUALS TOTAL. PRICE AND STOCK ARE RE-CHECKED WHEN YOU PLACE THE ORDER.
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- Actions: 1090–1145 --}}
    <section class="mt-[10px] pb-5 pt-5">
        <div class="mx-auto max-w-[1440px] px-10">
            <a
                href="{{ route('cart.index') }}"
                class="-my-2 block w-fit py-2 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/65 underline underline-offset-2 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
            >← BACK TO CART</a>
        </div>
    </section>

    <div class="h-[55px]" aria-hidden="true"></div>
    </div>

    {{-- Mobile composition: 64–1871, shared footer 1871–1971 --}}
    <div class="md:hidden" data-checkout-mobile>
        <div class="px-4 pt-6">
            <form class="flex flex-col gap-7" aria-labelledby="mobile-checkout-heading" data-checkout-mobile-form>
                {{-- Checkout / Head: 88–156 --}}
                <section aria-labelledby="mobile-checkout-heading" class="flex h-[68px] flex-col gap-2">
                    <h1
                        id="mobile-checkout-heading"
                        class="h-12 whitespace-nowrap font-display text-[min(56px,calc((100vw_-_2rem)/6.05))] uppercase leading-[48px] tracking-[-0.04em] text-ink"
                    >CHECKOUT</h1>

                    <p class="font-mono text-[8px] uppercase leading-[12px] tracking-[0.04em] text-ink/60">
                        GUEST CHECKOUT / REF GS-2026-0024
                    </p>
                </section>

                {{-- Checkout / Steps: 184–220 --}}
                <nav aria-label="Checkout progress">
                    <ol class="grid h-9 grid-cols-3 gap-1">
                        <li class="flex items-center justify-center border-2 border-ink bg-white px-1 text-center font-mono text-[8px] font-bold uppercase leading-none tracking-[0.04em] text-ink/60">
                            01 CART
                        </li>
                        <li aria-current="step" class="flex items-center justify-center border-2 border-ink bg-ink px-1 text-center font-mono text-[8px] font-bold uppercase leading-none tracking-[0.04em] text-white">
                            02 CHECKOUT
                        </li>
                        <li class="flex items-center justify-center border-2 border-ink bg-white px-1 text-center font-mono text-[8px] font-bold uppercase leading-none tracking-[0.04em] text-ink/60">
                            03 CONFIRM
                        </li>
                    </ol>
                </nav>

                {{-- Checkout / Contact: 248–472 --}}
                <section aria-labelledby="mobile-contact-heading" class="flex h-[224px] flex-col gap-4 bg-white p-[22px] shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-contact-heading" class="font-display text-[18px] uppercase leading-[18px] tracking-[-0.04em] text-ink">
                        CONTACT
                    </h2>

                    <x-checkout.mobile-field
                        id="mobile-customer-email"
                        name="customer_email"
                        type="email"
                        label="EMAIL ADDRESS"
                        value="maya@example.com"
                        autocomplete="email"
                        required
                    />

                    <x-checkout.mobile-field
                        id="mobile-customer-contact"
                        name="customer_contact"
                        type="tel"
                        label="CONTACT NUMBER"
                        value="+63 917 555 0148"
                        autocomplete="tel"
                        required
                    />
                </section>

                {{-- Checkout / Delivery: 500–724 --}}
                <section aria-labelledby="mobile-delivery-heading" class="flex h-[224px] flex-col gap-4 bg-white p-[22px] shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-delivery-heading" class="font-display text-[18px] uppercase leading-[18px] tracking-[-0.04em] text-ink">
                        DELIVERY
                    </h2>

                    <x-checkout.mobile-field
                        id="mobile-customer-name"
                        name="customer_name"
                        label="FULL NAME"
                        value="Maya Santos"
                        autocomplete="name"
                        required
                    />

                    <x-checkout.mobile-field
                        id="mobile-customer-address"
                        name="customer_address"
                        label="DELIVERY ADDRESS"
                        label-class="font-normal tracking-[0.02em]"
                        value="128 Estrella St, Makati City 1200"
                        autocomplete="street-address"
                        required
                    />
                </section>

                {{-- Checkout / Notes: 752–922 --}}
                <section aria-labelledby="mobile-notes-heading" class="flex flex-col gap-4 bg-white px-[22px] pb-4 pt-[22px] shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-notes-heading" class="font-display text-[18px] uppercase leading-[20px] tracking-[-0.04em] text-ink">
                        <label for="mobile-order-notes" class="block cursor-pointer">ORDER NOTES (OPTIONAL)</label>
                    </h2>

                    <textarea
                        id="mobile-order-notes"
                        name="order_notes"
                        rows="3"
                        placeholder="LANDMARK, DELIVERY INSTRUCTIONS, GATE CODE"
                        class="h-24 w-full resize-none border-2 border-ink bg-white p-3 font-sans text-[10px] uppercase leading-[15px] text-ink placeholder:text-ink/35 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    ></textarea>
                </section>

                {{-- Checkout / Payment: 950–1274 --}}
                <section aria-labelledby="mobile-payment-heading" class="flex h-[324px] flex-col gap-4 bg-white p-[22px] shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-payment-heading" class="font-display text-[18px] uppercase leading-[18px] tracking-[-0.04em] text-ink">
                        PAYMENT METHOD
                    </h2>

                    <div role="radiogroup" aria-labelledby="mobile-payment-heading" class="flex flex-col gap-4">
                        @foreach ($paymentMethods as $method)
                            <label
                                for="mobile-payment-{{ $method['value'] }}"
                                class="group flex h-[60px] cursor-pointer items-center gap-3 pr-4"
                            >
                                <input
                                    id="mobile-payment-{{ $method['value'] }}"
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $method['value'] }}"
                                    @checked($method['selected'])
                                    class="peer sr-only"
                                >

                                <span
                                    aria-hidden="true"
                                    class="grid size-5 shrink-0 place-items-center rounded-full border-2 border-ink bg-white peer-checked:[&>span]:opacity-100 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ink"
                                >
                                    <span class="size-2 rounded-full bg-ink opacity-0"></span>
                                </span>

                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.04em] text-ink">
                                        {{ $method['label'] }}
                                    </span>
                                    <span class="mt-[3px] block font-mono text-[8px] uppercase leading-[12px] tracking-normal text-ink/60">
                                        {{ $method['meta'] }}
                                    </span>
                                </span>

                                <span aria-hidden="true" class="w-[83px] shrink-0 text-right font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink">
                                    <span class="group-has-checked:hidden">SELECT</span>
                                    <span class="hidden group-has-checked:inline">SELECTED</span>
                                </span>
                            </label>

                            @if (! $loop->last)
                                <div class="h-px w-[100px] bg-ink/20" aria-hidden="true"></div>
                            @endif
                        @endforeach
                    </div>
                </section>

                {{-- Checkout / Summary: 1302–1595 --}}
                <section aria-labelledby="mobile-checkout-summary-heading" class="flex flex-col gap-3.5 bg-white p-[22px] shadow-[inset_0_0_0_2px_#000]">
                    <h2 id="mobile-checkout-summary-heading" class="font-display text-[18px] uppercase leading-[18px] tracking-[-0.04em] text-ink">
                        ORDER SUMMARY
                    </h2>

                    <ul class="flex flex-col gap-3.5">
                        @foreach ($items as $item)
                            <li class="flex h-[30px] items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <p class="overflow-hidden text-ellipsis whitespace-nowrap font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
                                        {{ $item['name'] }} ×{{ $item['quantity'] }}
                                    </p>
                                    <p class="mt-[3px] overflow-hidden text-ellipsis whitespace-nowrap font-mono text-[8px] uppercase leading-[12px] tracking-normal text-ink/60">
                                        {{ $item['category'] }} / {{ $item['price_formatted'] }}
                                    </p>
                                </div>

                                <p class="w-[74px] shrink-0 text-right font-mono text-[10px] font-bold uppercase leading-[15px] tracking-normal text-ink">
                                    {{ $item['line_total_formatted'] }}
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="h-0.5 w-full bg-ink" aria-hidden="true"></div>

                    <div class="flex h-[15px] items-center justify-between gap-4">
                        <p class="font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.04em] text-ink/60">
                            SUBTOTAL
                        </p>
                        <p class="w-[74px] shrink-0 text-right font-mono text-[10px] font-bold uppercase leading-[15px] tracking-normal text-ink">
                            {{ $subtotal }}
                        </p>
                    </div>

                    <div class="h-0.5 w-full bg-ink" aria-hidden="true"></div>

                    <div class="flex h-[24px] items-center justify-between gap-4">
                        <p class="font-mono text-[11px] font-bold uppercase leading-[16px] tracking-[0.04em] text-ink">
                            TOTAL
                        </p>
                        <p class="w-[118px] shrink-0 text-right font-mono text-[16px] font-bold uppercase leading-[24px] tracking-normal text-ink">
                            {{ $total }}
                        </p>
                    </div>
                </section>

                {{-- Checkout / Order action: 1623–1831 --}}
                <section aria-labelledby="mobile-order-action-heading" class="flex flex-col gap-7">
                    <h2 id="mobile-order-action-heading" class="sr-only">ORDER ACTION</h2>

                    <button
                        type="button"
                        class="flex h-[52px] w-full items-center justify-center rounded-full bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink hover:shadow-[inset_0_0_0_2px_#000] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >PLACE ORDER&nbsp;→</button>

                    <p class="font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60">
                        PRICE AND STOCK ARE RE-CHECKED WHEN YOU PLACE THE ORDER. IF ANYTHING CHANGED, YOU WILL BE ASKED TO REVIEW.
                    </p>

                    <div class="relative grid h-[76px] grid-cols-[1fr_1px_1fr_1px_1fr] bg-white p-0.5 shadow-[inset_0_0_0_2px_#000]">
                        <div class="flex flex-col items-center justify-center gap-1">
                            <p class="text-center font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink">CHECKOUT</p>
                            <p class="text-center font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">DEMO ONLY</p>
                        </div>

                        <div class="-my-0.5 h-[76px] w-px bg-ink" aria-hidden="true"></div>

                        <div class="flex flex-col items-center justify-center gap-1">
                            <p class="text-center font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink">RETURNS</p>
                            <p class="text-center font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">DEMO POLICY</p>
                        </div>

                        <div class="-my-0.5 h-[76px] w-px bg-ink" aria-hidden="true"></div>

                        <div class="flex flex-col items-center justify-center gap-1">
                            <p class="text-center font-mono text-[8px] font-bold uppercase leading-[12px] tracking-[0.02em] text-ink">NATIONWIDE</p>
                            <p class="text-center font-mono text-[7px] uppercase leading-[10px] tracking-[0.02em] text-ink/60">INCLUDED</p>
                        </div>
                    </div>
                </section>
            </form>
        </div>

        {{-- 40px gap before the shared mobile footer. --}}
        <div class="h-10" aria-hidden="true"></div>
    </div>
</x-layouts.customer>
