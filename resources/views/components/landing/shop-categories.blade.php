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

<section id="shop-categories" aria-labelledby="shop-categories-heading" class="mt-[55px] bg-ink pb-20 text-white">
    <div class="border-b border-white/20">
        <div class="mx-auto max-w-[1440px] px-10">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-[39px] pt-[42px]">
                <x-ui.section-label as="h2" id="shop-categories-heading" tone="brand" weight="bold">SHOP THE SYSTEM</x-ui.section-label>
                <x-ui.section-label tone="paper">04 CATEGORIES / SS26</x-ui.section-label>
            </div>
        </div>
    </div>

    @foreach ($categories as $category)
        <div class="min-h-[640px] border-b border-white/20">
            <div class="mx-auto max-w-[1440px] px-10 pt-[10px]">
                <div class="flex flex-wrap items-start justify-between gap-6">
                    <div class="flex items-start gap-6 lg:gap-[62px]">
                        <span class="mt-2 font-mono text-[14px] font-bold leading-none tracking-[0.04em] text-white">{{ $category['index'] }}</span>
                        <h3 class="font-display uppercase leading-[0.9] tracking-[-0.04em] text-[clamp(2rem,6.67vw,6rem)]">
                            <a
                                href="#shop-categories"
                                class="transition-colors duration-200 hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            >{{ $category['title'] }}</a>
                        </h3>
                    </div>

                    <span class="mr-1 mt-[30px] w-14 font-display text-[56px] leading-none text-brand" aria-hidden="true">↗</span>
                </div>
            </div>

            <div
                class="mt-5 overflow-x-auto no-scrollbar focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                tabindex="0"
                role="group"
                aria-label="{{ $category['title'] }} previews"
            >
                <div class="flex w-max items-start gap-5 pl-10 lg:pl-[120px]">
                    @foreach ($category['items'] as [$name, $meta])
                        <div class="w-[391px] shrink-0">
                            <x-ui.section-label as="p" tone="paper" weight="bold">{{ $name }}</x-ui.section-label>
                            <x-ui.media-placeholder dashed class="mt-2 h-[462px] w-full" :icon="40" />
                            <x-ui.section-label as="p" size="sm" tone="muted-paper" class="mt-2">{{ $meta }}</x-ui.section-label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</section>
