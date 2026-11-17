<section id="mobile-hero" aria-labelledby="mobile-hero-heading" class="relative h-[472px]">
    <x-ui.section-label as="p" size="micro" weight="bold" class="absolute left-4 top-6">EST. 2026 / MANILA</x-ui.section-label>

    <h1
        id="mobile-hero-heading"
        class="absolute left-4 top-[46px] w-[calc(100%_-_2rem)] font-display text-[64px] uppercase leading-[0.86] tracking-[-0.04em] text-ink"
    >
        <span class="block">OWN</span>
        <span class="block">YOUR</span>
        <span class="block">STANCE</span>
    </h1>

    <p class="absolute left-4 top-[220px] font-sans text-[12px] leading-[1.5] text-ink">
        PREMIUM FOOTWEAR &amp; APPAREL.
    </p>

    <div class="absolute inset-x-4 top-[246px] flex h-[154px] items-center justify-center bg-paper">
        <button
            type="button"
            aria-label="Play brand film"
            class="grid size-16 place-items-center rounded-full bg-ink text-white transition-transform duration-200 hover:scale-110 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink motion-reduce:transition-none motion-reduce:hover:scale-100"
        >
            <svg viewBox="0 0 20 24" class="ml-2 h-6 w-5" fill="currentColor" aria-hidden="true" focusable="false">
                <path d="M0 0 20 12 0 24Z" />
            </svg>
        </button>
    </div>

    <x-ui.pill href="{{ route('shop.index') }}" size="feature-mobile" class="absolute left-4 top-[416px]">SHOP THE DROP&nbsp;&nbsp;→</x-ui.pill>
</section>
