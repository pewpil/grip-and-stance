@props([
    'product',
    'compact' => false,
])

@php
    $href = route('shop.show', $product['slug']);
    $inStock = (bool) $product['in_stock'];
    $price = $product['price_formatted'] ?? $product['price'];

    // The 148px related-carousel card keeps the design's fixed x90 stock box;
    // the wider home/listing card right-aligns its 70px label with the 8px insets.
    $stockClasses = $compact
        ? 'mobile-product-card__stock mobile-product-card__stock--compact'
        : 'mobile-product-card__stock';
@endphp

<article class="mobile-product-card">
    <a href="{{ $href }}" tabindex="-1" aria-hidden="true" class="mobile-product-card__media-link">
        <x-ui.media-placeholder class="mobile-product-card__media" :icon="64" />
    </a>

    <span class="mobile-product-card__border" aria-hidden="true"></span>

    <p class="mobile-product-card__category">
        {{ $product['category'] }}
    </p>

    <p class="{{ $stockClasses }}">
        {{ $product['stock_label'] }}
    </p>

    <h3 class="mobile-product-card__title">
        <a
            href="{{ $href }}"
            class="mobile-product-card__title-link"
        >{{ $product['name'] }}</a>
    </h3>

    <p class="mobile-product-card__price">
        {{ $price }}
    </p>

    <a
        href="{{ $href }}"
        class="mobile-product-card__details-link"
    >VIEW DETAILS <span aria-hidden="true">↗</span><span class="visually-hidden"> — {{ $product['name'] }}</span></a>

    @if ($inStock)
        <button
            type="button"
            class="mobile-product-card__action mobile-product-card__action--available"
        >ADD TO CART<span class="visually-hidden"> — {{ $product['name'] }}</span></button>
    @else
        <button
            type="button"
            disabled
            class="mobile-product-card__action mobile-product-card__action--disabled"
        >OUT OF STOCK<span class="visually-hidden"> — {{ $product['name'] }}</span></button>
    @endif
</article>
