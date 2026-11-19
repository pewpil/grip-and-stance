@props([
    'products' => collect(),
])

<section id="mobile-featured" aria-labelledby="mobile-featured-heading" class="mobile-featured">
    <x-ui.section-label as="h2" id="mobile-featured-heading" size="micro" weight="bold" class="mobile-featured__label">FEATURED / SS26</x-ui.section-label>

    <div class="mobile-featured__grid">
        @foreach ($products as $product)
            <x-shop.mobile-product-card :product="$product" />
        @endforeach
    </div>
</section>
