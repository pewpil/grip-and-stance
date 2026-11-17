@props([
    'products' => collect(),
])

<section id="mobile-featured" aria-labelledby="mobile-featured-heading" class="relative h-[786px]">
    <x-ui.section-label as="h2" id="mobile-featured-heading" size="micro" weight="bold" class="absolute left-4 top-2">FEATURED / SS26</x-ui.section-label>

    <div class="absolute inset-x-4 top-[42px] grid grid-cols-2 gap-x-[7px] gap-y-5">
        @foreach ($products as $product)
            <x-shop.mobile-product-card :product="$product" />
        @endforeach
    </div>
</section>
