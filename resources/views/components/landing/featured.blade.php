<section id="featured" aria-labelledby="featured-heading" class="mt-[22px] px-10">
    <div class="mx-auto max-w-[1440px]">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-[22px]">
            <x-ui.section-label as="h2" id="featured-heading" weight="bold">FEATURED / SS26</x-ui.section-label>
            <x-ui.section-label>03 STORIES</x-ui.section-label>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.68fr_1fr]">
            <article class="relative flex min-h-[620px] bg-paper">
                <x-ui.media-placeholder class="absolute inset-0" />
                <div class="relative flex flex-1 flex-col justify-between gap-10 p-8 lg:p-10">
                    <h3 class="font-display text-[clamp(2.5rem,5vw,4.5rem)] uppercase leading-[0.86] tracking-[-0.04em] text-ink">
                        NEW SEASON
                    </h3>
                    <x-ui.pill href="#shop-categories" size="feature" class="self-start">SHOP THE DROP →</x-ui.pill>
                </div>
                <span class="dashed-edge pointer-events-none absolute inset-0 text-ink" aria-hidden="true"></span>
            </article>

            <div class="grid grid-cols-1 gap-5">
                <article class="relative flex min-h-[300px] bg-paper">
                    <x-ui.media-placeholder class="absolute inset-0" />
                    <div class="relative flex flex-1 flex-col justify-between gap-8 p-6">
                        <h3 class="font-display text-[clamp(1.75rem,2.8vw,2.5rem)] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
                            FOOTWEAR
                        </h3>
                        <x-ui.pill href="#shop-categories" size="feature-sm" class="self-start">SHOP NOW →</x-ui.pill>
                    </div>
                    <span class="dashed-edge pointer-events-none absolute inset-0 text-ink" aria-hidden="true"></span>
                </article>

                <article class="relative flex min-h-[300px] bg-paper">
                    <x-ui.media-placeholder class="absolute inset-0" />
                    <div class="relative flex flex-1 flex-col justify-between gap-8 p-6">
                        <h3 class="font-display text-[clamp(1.75rem,2.8vw,2.5rem)] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
                            LIMITED DROPS
                        </h3>
                        <x-ui.pill href="#shop-categories" size="feature-sm" class="self-start">EXPLORE DROPS →</x-ui.pill>
                    </div>
                    <span class="dashed-edge pointer-events-none absolute inset-0 text-ink" aria-hidden="true"></span>
                </article>
            </div>
        </div>
    </div>
</section>
