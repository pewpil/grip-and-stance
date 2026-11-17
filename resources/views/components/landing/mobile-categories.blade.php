@php
    $categories = [
        ['title' => 'FOOTWEAR', 'value' => 'Footwear'],
        ['title' => 'APPAREL', 'value' => 'Apparel'],
        ['title' => 'ACCESSORIES', 'value' => 'Accessories'],
        ['title' => 'LIMITED DROPS', 'value' => 'Limited Drops'],
    ];
@endphp

<nav id="mobile-categories" aria-label="Shop by category" class="relative h-[172px]">
    <ul class="absolute inset-x-4 top-1">
        @foreach ($categories as $category)
            <li class="relative after:pointer-events-none after:absolute after:inset-x-0 after:top-full after:h-px after:bg-ink/20 after:content-['']">
                <a
                    href="{{ route('shop.index', ['category' => $category['value']]) }}"
                    class="flex h-10 items-center justify-between pb-px pr-4 font-display text-[18px] uppercase leading-none tracking-[-0.04em] text-ink transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    <span>{{ $category['title'] }}</span>
                    <span class="text-[16px]" aria-hidden="true">↗</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
