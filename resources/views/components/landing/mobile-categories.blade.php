@php
    $categories = [
        ['title' => 'FOOTWEAR', 'value' => 'Footwear'],
        ['title' => 'APPAREL', 'value' => 'Apparel'],
        ['title' => 'ACCESSORIES', 'value' => 'Accessories'],
        ['title' => 'LIMITED DROPS', 'value' => 'Limited Drops'],
    ];
@endphp

<nav id="mobile-categories" aria-label="Shop by category" class="mobile-categories">
    <ul class="mobile-categories__list">
        @foreach ($categories as $category)
            <li class="mobile-categories__item">
                <a
                    href="{{ route('shop.index', ['category' => $category['value']]) }}"
                    class="mobile-categories__link"
                >
                    <span>{{ $category['title'] }}</span>
                    <span class="mobile-categories__arrow" aria-hidden="true">↗</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
