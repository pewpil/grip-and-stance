@props([
    'subtotal',
    'total',
])

{{-- Summary section: 292px high, card at section 16/12, continue link at 16/272. --}}
<aside aria-labelledby="mobile-order-summary-heading" class="relative mt-2 h-[292px]">
    <div class="absolute inset-x-4 top-3 h-[238px] bg-white shadow-[inset_0_0_0_2px_#000]">
        <h2
            id="mobile-order-summary-heading"
            class="absolute left-5 top-5 font-display text-[18px] uppercase leading-[20px] tracking-[-0.04em] text-ink"
        >ORDER SUMMARY</h2>

        <p class="absolute left-5 top-[70px] font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60">
            SUBTOTAL
        </p>
        <p class="absolute right-[19px] top-[70px] w-[124px] text-right font-mono text-[10px] font-bold uppercase leading-[15px] text-ink">
            {{ $subtotal }}
        </p>

        <p class="absolute left-5 top-[104px] font-mono text-[10px] font-bold uppercase leading-[15px] tracking-[0.02em] text-ink">
            TOTAL
        </p>
        <p class="absolute right-[19px] top-[100px] w-[124px] text-right font-mono text-[14px] font-bold uppercase leading-[21px] text-ink">
            {{ $total }}
        </p>

        <p class="absolute inset-x-5 top-[140px] font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/60">
            NO SHIPPING FEE / NATIONWIDE DELIVERY INCLUDED
        </p>

        <a
            href="{{ route('checkout.index') }}"
            aria-label="PROCEED TO CHECKOUT"
            class="absolute inset-x-5 top-[170px] flex h-12 items-center justify-center rounded-full bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink hover:shadow-[inset_0_0_0_2px_#000] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        ><span aria-hidden="true">PROCEED TO CHECKOUT&nbsp;&nbsp;→</span></a>
    </div>

    <a
        href="{{ route('shop.index') }}"
        aria-label="CONTINUE SHOPPING"
        class="absolute left-4 top-[272px] inline-block font-mono text-[8px] uppercase leading-[12px] tracking-[0.02em] text-ink/65 underline underline-offset-2 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    ><span aria-hidden="true">← CONTINUE SHOPPING</span></a>
</aside>
