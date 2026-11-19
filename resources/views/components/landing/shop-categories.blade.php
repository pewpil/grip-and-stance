@php
    $categories = [
        [
            'index' => '01',
            'title' => 'FOOTWEAR',
            'items' => [
                ['SNEAKERS', 'LOW TOP / SUEDE / SS26'],
                ['BOOTS', 'LEATHER / BLACK / ALL-TERRAIN'],
                ['TRAIL', 'MESH / GRIP / PERFORMANCE'],
                ['RUNNERS', 'DAILY / LIGHT / UNISEX'],
            ],
        ],
        [
            'index' => '02',
            'title' => 'APPAREL',
            'items' => [
                ['TEES', 'HEAVYWEIGHT / OVERSIZED / SS26'],
                ['HOODIES', 'FLEECE / BOXY / UNISEX'],
                ['CARGO', 'RIPSTOP / UTILITY / BLACK'],
            ],
        ],
        [
            'index' => '03',
            'title' => 'ACCESSORIES',
            'items' => [
                ['CAPS', '6-PANEL / EMBROIDERED / ONE SIZE'],
                ['BAGS', 'CANVAS / UTILITY / 18L'],
            ],
        ],
        [
            'index' => '04',
            'title' => 'LIMITED DROPS',
            'items' => [
                ['ARCHIVE', 'VAULT / 2024 / 1 OF 1'],
                ['COLLAB', 'STUDIO / SS26 / LIMITED'],
                ['1 OF 1', 'SAMPLE / HANDMADE / MANILA'],
                ['DEADSTOCK', 'RARE / NO RESTOCK / FINAL'],
            ],
        ],
    ];
@endphp

<section id="shop-categories" aria-labelledby="shop-categories-heading" class="shop-categories">
    <div class="shop-categories__header">
        <div class="shop-categories__container">
            <div class="shop-categories__header-row">
                <x-ui.section-label as="h2" id="shop-categories-heading" tone="brand" weight="bold">SHOP THE SYSTEM</x-ui.section-label>
                <x-ui.section-label tone="paper">04 CATEGORIES / SS26</x-ui.section-label>
            </div>
        </div>
    </div>

    @foreach ($categories as $category)
        <div class="shop-categories__group">
            <div class="shop-categories__group-inner">
                <div class="shop-categories__group-head">
                    <div class="shop-categories__title-wrap">
                        <span class="shop-categories__index">{{ $category['index'] }}</span>
                        <h3 class="shop-categories__heading">
                            <a
                                href="#shop-categories"
                                class="shop-categories__title-link"
                            >{{ $category['title'] }}</a>
                        </h3>
                    </div>

                    <span class="shop-categories__arrow" aria-hidden="true">↗</span>
                </div>
            </div>

            <div
                class="shop-categories__scroller"
                tabindex="0"
                role="group"
                aria-label="{{ $category['title'] }} previews"
            >
                <div class="shop-categories__track">
                    @foreach ($category['items'] as [$name, $meta])
                        <div class="shop-categories__item">
                            <x-ui.section-label as="p" tone="paper" weight="bold">{{ $name }}</x-ui.section-label>
                            <x-ui.media-placeholder dashed class="shop-categories__media" :icon="40" />
                            <x-ui.section-label as="p" size="sm" tone="muted-paper" class="shop-categories__meta">{{ $meta }}</x-ui.section-label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</section>
