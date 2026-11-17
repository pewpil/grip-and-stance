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

    $shell = $offset === 'page'
        ? 'px-10 pt-7'
        : 'px-[47px] pt-[21px]';

    // The page header frame starts at x40 (centre 713), so the pill centres on the
    // page (720) without the landing's +7px optical offset.
    $navPosition = $offset === 'page'
        ? 'xl:left-1/2'
        : 'xl:left-[calc(50%+7px)]';

    // The mobile details frame sets CART/MENU at 10px and centres them in their
    // hits; home and listing keep the 9px labels on the left edge.
    // Keep both variants static so Tailwind's source scan emits each class.
    $mobileNavText = (int) $mobileHeaderSize === 10
        ? 'text-[10px]'
        : 'text-[9px]';

    $mobileNavAlign = (int) $mobileHeaderSize === 10
        ? 'justify-center text-center'
        : '';

    // The cart page shows the mobile count as CART (03); the desktop count is
    // always zero-padded. Home, listing and details keep the raw count.
    $mobileCartCount = (bool) $cartCountPadded
        ? str_pad((string) $cartCount, 2, '0', STR_PAD_LEFT)
        : $cartCount;
@endphp

<header>
    <div class="hidden md:block {{ $shell }} relative">
        <div class="flex max-w-[1346px] flex-wrap items-center justify-between gap-x-6 gap-y-5 xl:flex-nowrap">
            <a
                href="#top"
                aria-label="Grip &amp; Stance — home"
                class="font-display text-[32px] leading-none tracking-[-0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
            >GS<span aria-hidden="true">®</span></a>

            <nav
                aria-label="Primary"
                class="order-3 w-full xl:absolute {{ $navPosition }} xl:order-none xl:w-[min(568px,calc(100vw_-_820px))] xl:-translate-x-1/2"
            >
                <ul class="flex h-[54px] items-center justify-center gap-3 rounded-full bg-ink px-8 font-mono text-[12px] uppercase leading-none tracking-[-0.02em] text-white sm:gap-[22px]">
                    @foreach ($links as $label => $href)
                        <li>
                            <a
                                href="{{ $href }}"
                                class="inline-block whitespace-nowrap rounded-sm px-1 py-2 transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white {{ $label === 'SHOP' ? 'font-bold' : '' }}"
                            >{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex flex-wrap items-center justify-end gap-x-14 gap-y-3 font-mono uppercase leading-none text-ink">
                <div class="flex flex-wrap items-center gap-x-[25px] gap-y-2">
                    <a
                        href="{{ route('cart.index') }}"
                        @if (request()->routeIs('cart.index')) aria-current="page" @endif
                        class="inline-block w-20 text-left text-[12px] font-bold tracking-[-0.02em] transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >CART ({{ str_pad((string) $cartCount, 2, '0', STR_PAD_LEFT) }})</a>
                    <span class="text-[10px] tracking-[0.04em]">MANILA / PH</span>
                </div>

                <div class="flex items-center gap-3">
                    <a
                        href="https://www.instagram.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Grip &amp; Stance on Instagram"
                        class="grid size-[54px] place-items-center rounded-full border-2 border-ink bg-white text-[12px] font-bold transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >IG</a>
                    <a
                        href="https://www.tiktok.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Grip &amp; Stance on TikTok"
                        class="grid size-[54px] place-items-center rounded-full border-2 border-ink bg-white text-[12px] font-bold transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >TT</a>
                </div>
            </div>
        </div>
    </div>

    <div class="relative h-16 border-b-2 border-ink bg-brand md:hidden">
        <a
            href="{{ route('home') }}"
            aria-label="Grip &amp; Stance — home"
            class="absolute left-4 top-[22px] font-display text-[24px] leading-[26px] tracking-[-0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
        >GS<span aria-hidden="true">®</span></a>

        <a
            href="{{ route('cart.index') }}"
            @if (request()->routeIs('cart.index')) aria-current="page" @endif
            class="absolute right-[73px] top-[10px] flex h-11 w-[70px] items-center font-mono {{ $mobileNavText }} font-bold uppercase leading-[13px] tracking-[0.02em] text-ink transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink {{ $mobileNavAlign }}"
        >CART ({{ $mobileCartCount }})</a>

        <button
            type="button"
            aria-label="Open menu"
            aria-expanded="false"
            class="absolute right-[17px] top-[10px] flex h-11 w-[52px] items-center font-mono {{ $mobileNavText }} font-bold uppercase leading-[13px] tracking-[0.02em] text-ink transition-opacity duration-200 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink {{ $mobileNavAlign }}"
        >MENU</button>
    </div>
</header>
