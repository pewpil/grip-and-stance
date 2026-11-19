<section id="hero" aria-labelledby="hero-heading" class="hero">
    <div class="hero__stage">
        <x-ui.section-label class="hero__label" weight="bold">BRAND FILM / SS26</x-ui.section-label>

        <button
            type="button"
            aria-label="Play brand film"
            class="hero__play"
        >
            <svg viewBox="0 0 20 24" class="hero__play-icon" fill="currentColor" aria-hidden="true" focusable="false">
                <path d="M0 0 20 12 0 24Z" />
            </svg>
        </button>

        <div class="hero__title-wrap">
            <p class="hero__title">
                GRIP &amp; STANCE<span aria-hidden="true">®</span>
            </p>
            <x-ui.section-label as="p" size="md" class="hero__tagline">PREMIUM FOOTWEAR &amp; APPAREL — MANILA, PHILIPPINES</x-ui.section-label>
        </div>

        <span class="hero__edge" aria-hidden="true"></span>
    </div>

    <div class="hero__intro">
        <x-ui.section-label>EST. 2026 — MANILA, PHILIPPINES — SS26</x-ui.section-label>

        <h1 id="hero-heading" class="hero__heading">
            <span class="hero__title-line">OWN YOUR</span>
            <span class="hero__title-line">STANCE</span>
        </h1>

        <x-ui.section-label as="p" size="md" class="hero__lede">
            PREMIUM FOOTWEAR &amp; APPAREL FOR THE UNCOMPROMISING.
        </x-ui.section-label>
    </div>

    <div class="hero__rule" aria-hidden="true"></div>

    <div class="hero__info">
        <p class="hero__info-left">
            BASED IN<br>
            MANILA, PHILIPPINES
        </p>

        <div class="hero__badge" aria-hidden="true">
            <svg
                viewBox="0 0 144 144"
                class="hero__badge-spin"
                focusable="false"
            >
                <defs>
                    <path id="scroll-badge-circle" d="M72,72 m-56,0 a56,56 0 1,1 112,0 a56,56 0 1,1 -112,0" fill="none" />
                </defs>
                <text class="hero__badge-text">
                    <textPath href="#scroll-badge-circle" startOffset="0">SCROLL DOWN • SCROLL DOWN • SCROLL DOWN • SCROLL DOWN • </textPath>
                </text>
            </svg>
            <span class="hero__badge-arrow">↓</span>
        </div>

        <p class="hero__info-right">
            FOOTWEAR / APPAREL<br>
            SHIPPING NATIONWIDE
        </p>
    </div>
</section>
