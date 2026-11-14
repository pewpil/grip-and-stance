<section id="hero" aria-labelledby="hero-heading" class="relative pt-[22px]">
    <div class="relative h-[589px] w-full overflow-hidden bg-paper">
        <x-ui.section-label class="absolute left-10 top-10" weight="bold">BRAND FILM / SS26</x-ui.section-label>

        <button
            type="button"
            aria-label="Play brand film"
            class="absolute left-1/2 top-1/2 z-10 grid size-16 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-ink text-white transition-transform duration-200 hover:scale-110 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink motion-reduce:transition-none motion-reduce:hover:scale-100"
        >
            <svg viewBox="0 0 20 24" class="ml-1 h-6 w-5" fill="currentColor" aria-hidden="true" focusable="false">
                <path d="M0 0 20 12 0 24Z" />
            </svg>
        </button>

        <div class="absolute inset-x-10 bottom-[74px]">
            <p class="font-display text-[8vw] uppercase leading-[0.86] tracking-[-0.04em] text-ink sm:text-[clamp(2.5rem,8.33vw,7.5rem)]">
                GRIP &amp; STANCE<span aria-hidden="true">®</span>
            </p>
            <x-ui.section-label as="p" size="md" class="mt-[18px]">PREMIUM FOOTWEAR &amp; APPAREL — MANILA, PHILIPPINES</x-ui.section-label>
        </div>

        <span class="dashed-edge pointer-events-none absolute inset-0 text-ink" aria-hidden="true"></span>
    </div>

    <div class="px-10 pt-[68px] text-center">
        <x-ui.section-label>EST. 2026 — MANILA, PHILIPPINES — SS26</x-ui.section-label>

        <h1
            id="hero-heading"
            class="mt-[54px] font-display uppercase leading-[0.86] tracking-[-0.04em] text-ink text-[clamp(2.5rem,13vw,14.375rem)] lg:text-[15.6vw] xl:text-[clamp(2.5rem,15.97vw,14.375rem)]"
        >
            <span class="block">OWN YOUR</span>
            <span class="block">STANCE</span>
        </h1>

        <x-ui.section-label as="p" size="md" class="mx-auto mt-[44px] max-w-3xl">
            PREMIUM FOOTWEAR &amp; APPAREL FOR THE UNCOMPROMISING.
        </x-ui.section-label>
    </div>

    <div class="mt-[191px] h-0.5 w-full bg-ink" aria-hidden="true"></div>

    <div class="mx-auto grid max-w-[1440px] grid-cols-1 items-center gap-10 px-10 pb-[90px] pt-[30px] font-mono text-[13px] uppercase leading-[1.5] tracking-[0.02em] text-ink sm:auto-rows-[40px] sm:grid-cols-3 sm:gap-4">
        <p class="sm:col-start-1">
            BASED IN<br>
            MANILA, PHILIPPINES
        </p>

        <div class="relative mx-auto size-36 sm:absolute sm:bottom-0 sm:left-1/2 sm:-translate-x-1/2" aria-hidden="true">
            <svg
                viewBox="0 0 144 144"
                class="absolute inset-0 size-full animate-spin-slow motion-reduce:animate-none"
                focusable="false"
            >
                <defs>
                    <path id="scroll-badge-circle" d="M72,72 m-56,0 a56,56 0 1,1 112,0 a56,56 0 1,1 -112,0" fill="none" />
                </defs>
                <text class="fill-ink font-mono text-[9px] font-bold" style="letter-spacing: 0.06em;">
                    <textPath href="#scroll-badge-circle" startOffset="0">SCROLL DOWN • SCROLL DOWN • SCROLL DOWN • SCROLL DOWN • </textPath>
                </text>
            </svg>
            <span class="absolute inset-0 grid place-items-center font-display text-[32px] leading-none">↓</span>
        </div>

        <p class="sm:col-start-3 sm:text-right">
            FOOTWEAR / APPAREL<br>
            SHIPPING NATIONWIDE
        </p>
    </div>
</section>
