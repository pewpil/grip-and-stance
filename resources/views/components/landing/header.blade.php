@props([
    'offset' => 'landing',
    'cartCount' => 0,
    'mobileHeaderSize' => 9,
    'cartCountPadded' => false,
])

@php
    $links = [
        'SHOP' => route('shop.index'),
        'NEW DROP' => route('shop.index'),
        'STORY' => '/#letter',
        'JOURNAL' => '/#articles',
    ];

    // The page header frame starts at x40 (centre 713), so the pill centres on the
    // page (720) without the landing's +7px optical offset. The offset is a
    // modifier on the header and is applied to the nav in customer-shell.css.

    // The mobile details frame sets CART/MENU at 10px and centres them in their
    // hits; home and listing keep the 9px labels on the left edge.
    $mobileNavSizeClass =
        (int) $mobileHeaderSize === 10 ? 'site-header__mobile-action--size-10' : 'site-header__mobile-action--size-9';

    $mobileNavIsCentered = (int) $mobileHeaderSize === 10;

    // The cart page shows the mobile count as CART (03); the desktop count is
    // always zero-padded. Home, listing and details keep the raw count.
    $mobileCartCount = (bool) $cartCountPadded ? str_pad((string) $cartCount, 2, '0', STR_PAD_LEFT) : $cartCount;
@endphp

<header @class([
    'site-header',
    'site-header--page' => $offset === 'page',
    'site-header--landing' => $offset !== 'page',
])>
    <div class="site-header__desktop">
        <div class="site-header__inner">
            <a href="#top" aria-label="Grip &amp; Stance — home" class="site-header__logo">GS<span
                    aria-hidden="true">®</span></a>

            <nav aria-label="Primary" class="primary-nav">
                <ul class="primary-nav__list">
                    @foreach ($links as $label => $href)
                        <li>
                            <a href="{{ $href }}" @class(['primary-nav__link', 'is-active' => $label === 'SHOP'])>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="site-header__actions">
                <div class="site-header__meta">
                    <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif
                        class="site-header__cart">CART ({{ str_pad((string) $cartCount, 2, '0', STR_PAD_LEFT) }})</a>
                    <span class="site-header__locale">MANILA / PH</span>
                </div>

                <div class="site-header__social">
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer"
                        aria-label="Grip &amp; Stance on Instagram" class="site-header__social-link">IG</a>
                    <a href="https://www.tiktok.com/" target="_blank" rel="noopener noreferrer"
                        aria-label="Grip &amp; Stance on TikTok" class="site-header__social-link">TT</a>
                </div>
            </div>
        </div>
    </div>

    <div class="site-header__mobile">
        <a href="{{ route('home') }}" aria-label="Grip &amp; Stance — home" class="site-header__mobile-logo">GS<span
                aria-hidden="true">®</span></a>

        <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif
            @class([
                'site-header__mobile-action',
                'site-header__mobile-action--cart',
                $mobileNavSizeClass,
                'is-centered' => $mobileNavIsCentered,
            ])>CART ({{ $mobileCartCount }})</a>

        <button type="button" aria-label="Open menu" aria-expanded="false" @class([
            'site-header__mobile-action',
            'site-header__mobile-action--menu',
            $mobileNavSizeClass,
            'is-centered' => $mobileNavIsCentered,
        ])>MENU</button>
    </div>
</header>
