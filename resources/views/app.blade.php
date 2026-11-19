<x-layouts.customer
    title="Grip & Stance — Premium Footwear & Apparel, Manila Philippines"
    description="Grip & Stance is a Manila-based footwear and apparel label built for the uncompromising. Shop the SS26 drop: sneakers, boots, tees, hoodies and limited releases."
    header-offset="landing"
>
    <div class="desktop-only">
        <x-landing.hero />
        <x-landing.featured />
        <x-landing.marquee />
        <x-landing.shop-categories />
        <x-landing.spotlight />
        <x-landing.cta />
        <x-landing.articles />
        <x-landing.letter />
    </div>

    <div class="mobile-only">
        <x-landing.mobile-hero />
        <x-landing.mobile-categories />
        <x-landing.mobile-featured :products="$mobileFeatured" />
        <div class="mobile-landing__spacer" aria-hidden="true"></div>
    </div>
</x-layouts.customer>
