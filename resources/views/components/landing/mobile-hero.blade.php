<section id="mobile-hero" aria-labelledby="mobile-hero-heading" class="mobile-hero">
    <x-ui.section-label as="p" size="micro" weight="bold" class="mobile-hero__label">EST. 2026 / MANILA</x-ui.section-label>

    <h1 id="mobile-hero-heading" class="mobile-hero__title">
        <span class="mobile-hero__line">OWN</span>
        <span class="mobile-hero__line">YOUR</span>
        <span class="mobile-hero__line">STANCE</span>
    </h1>

    <p class="mobile-hero__intro">
        PREMIUM FOOTWEAR &amp; APPAREL.
    </p>

    <div class="mobile-hero__stage">
        <button
            type="button"
            aria-label="Play brand film"
            class="mobile-hero__play"
        >
            <svg viewBox="0 0 20 24" class="mobile-hero__play-icon" fill="currentColor" aria-hidden="true" focusable="false">
                <path d="M0 0 20 12 0 24Z" />
            </svg>
        </button>
    </div>

    <x-ui.pill href="{{ route('shop.index') }}" size="feature-mobile" class="mobile-hero__cta">SHOP THE DROP&nbsp;&nbsp;→</x-ui.pill>
</section>
