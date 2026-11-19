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

<footer class="site-footer">
    <div class="site-footer__desktop">
        <div class="site-footer__rule"></div>

        <div class="site-footer__container">
            <h2 class="site-footer__title">Site footer</h2>

            <nav aria-label="Footer" class="site-footer__nav">
                @foreach ($columns as $column)
                    <div>
                        <h3 class="site-footer__heading">
                            {{ $column['title'] }}
                        </h3>

                        <ul class="site-footer__links">
                            @foreach ($column['links'] as [$label, $href])
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        @if (str_starts_with($href, 'http')) target="_blank" rel="noopener noreferrer" @endif
                                        class="site-footer__link"
                                    >{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>

        <div class="site-footer__bottom">
            <div class="site-footer__bottom-inner">
                <div class="site-footer__meta">
                    <p>© 2026 GRIP &amp; STANCE. ALL RIGHTS RESERVED.</p>
                    <p class="site-footer__contact">SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000</p>
                    <p class="site-footer__locale">MANILA, PHILIPPINES — EST. 2026</p>
                </div>
            </div>
        </div>
    </div>

    <x-landing.mobile-footer />
</footer>
