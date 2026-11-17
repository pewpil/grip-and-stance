@props([
    'subtotal',
    'total',
])

<aside class="h-[460px] w-[460px] bg-white shadow-[inset_0_0_0_2px_#000]" aria-label="Order summary">
    <div class="px-6 pt-6">
        <h2 class="font-display text-[24px] uppercase leading-none tracking-[-0.04em] text-ink">
            ORDER SUMMARY
        </h2>

        <div class="mt-[44px] flex items-start justify-between gap-4">
            <p class="font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/60">SUBTOTAL</p>
            <p class="font-mono text-[12px] font-bold uppercase leading-[1.5] text-ink">{{ $subtotal }}</p>
        </div>

        <div class="mt-[16px] h-px w-full bg-ink/20" aria-hidden="true"></div>

        <div class="mt-[21px] flex items-start justify-between gap-4">
            <p class="mt-[4px] font-mono text-[12px] font-bold uppercase leading-[1.5] tracking-[0.04em] text-ink">TOTAL</p>
            <p class="font-mono text-[16px] font-bold uppercase leading-[1.5] text-ink">{{ $total }}</p>
        </div>

        <a
            href="{{ route('checkout.index') }}"
            class="mt-[38px] flex h-14 w-full items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        >PROCEED TO CHECKOUT&nbsp;&nbsp;→</a>

        <p class="mt-[26px] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
            NO SHIPPING FEE / SUBTOTAL EQUALS TOTAL.
        </p>
    </div>
</aside>
