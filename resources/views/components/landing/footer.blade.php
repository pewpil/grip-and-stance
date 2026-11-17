@php
    $shop = route('shop.index');

    $columns = [
        [
            'title' => 'PRODUCTS',
            'links' => [
                ['NEW ARRIVALS', $shop],
                ['FOOTWEAR', route('shop.index', ['category' => 'Footwear'])],
                ['APPAREL', route('shop.index', ['category' => 'Apparel'])],
                ['ACCESSORIES', route('shop.index', ['category' => 'Accessories'])],
            ],
        ],
        [
            'title' => 'SPORTS',
            'links' => [
                ['RUNNING', $shop],
                ['TRAINING', $shop],
                ['TRAIL', $shop],
                ['LIFESTYLE', $shop],
            ],
        ],
        [
            'title' => 'COLLECTIONS',
            'links' => [
                ['SS26', $shop],
                ['ARCHIVE', route('shop.index', ['category' => 'Limited Drops'])],
                ['COLLABORATIONS', route('shop.index', ['category' => 'Limited Drops'])],
                ['LIMITED DROPS', route('shop.index', ['category' => 'Limited Drops'])],
            ],
        ],
        [
            'title' => 'INFO',
            'links' => [
                ['ABOUT', '/#letter'],
                ['JOURNAL', '/#articles'],
                ['STORES', '/#letter'],
                ['CAREERS', '/#letter'],
            ],
        ],
        [
            'title' => 'SUPPORT',
            'links' => [
                ['SHIPPING', '/#letter'],
                ['RETURNS', '/#letter'],
                ['SIZE GUIDE', $shop],
                ['CONTACT', '/#letter'],
            ],
        ],
        [
            'title' => 'FOLLOW US',
            'links' => [
                ['INSTAGRAM', 'https://www.instagram.com/'],
                ['TIKTOK', 'https://www.tiktok.com/'],
                ['X', 'https://x.com/'],
                ['YOUTUBE', 'https://www.youtube.com/'],
            ],
        ],
    ];
@endphp

<footer>
    <div class="hidden bg-ink pb-[50px] text-white md:block">
        <div class="h-0.5 w-full bg-white/20"></div>

        <div class="mx-auto max-w-[1440px] px-10 pt-[46px]">
            <h2 class="sr-only">Site footer</h2>

            <nav aria-label="Footer" class="grid grid-cols-2 gap-x-8 gap-y-10 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($columns as $column)
                    <div>
                        <h3 class="border-b border-white/20 pb-3 font-mono text-[12px] font-bold uppercase leading-none tracking-[0.1em] text-white">
                            {{ $column['title'] }}
                        </h3>

                        <ul class="mt-4 font-mono text-[11px] uppercase leading-7 tracking-[0.02em]">
                            @foreach ($column['links'] as [$label, $href])
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        @if (str_starts_with($href, 'http')) target="_blank" rel="noopener noreferrer" @endif
                                        class="text-white/65 transition-colors duration-200 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                                    >{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>

        <div class="mt-6 border-t border-white/20">
            <div class="mx-auto max-w-[1440px] px-10 py-6">
                <div class="grid grid-cols-1 items-center gap-3 font-mono text-[10px] uppercase leading-[1.6] tracking-[0.04em] text-white/65 sm:grid-cols-[auto_1fr_auto] sm:gap-8">
                    <p>© 2026 GRIP &amp; STANCE. ALL RIGHTS RESERVED.</p>
                    <p class="text-[8px] text-white">SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000</p>
                    <p class="sm:text-right">MANILA, PHILIPPINES — EST. 2026</p>
                </div>
            </div>
        </div>
    </div>

    <x-landing.mobile-footer />
</footer>
