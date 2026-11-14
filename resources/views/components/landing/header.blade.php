@php
    $links = [
        'SHOP' => '#shop-categories',
        'NEW DROP' => '#featured',
        'STORY' => '#letter',
        'JOURNAL' => '#articles',
    ];
@endphp

<header class="px-[47px] pt-[21px]">
    <div class="mx-auto flex max-w-[1346px] flex-wrap items-center justify-between gap-x-6 gap-y-5 xl:relative xl:flex-nowrap">
        <a
            href="#top"
            aria-label="Grip &amp; Stance — home"
            class="font-display text-[32px] leading-none tracking-[-0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
        >GS<span aria-hidden="true">®</span></a>

        <nav
            aria-label="Primary"
            class="order-3 w-full xl:absolute xl:left-[calc(50%+7px)] xl:order-none xl:w-[min(568px,calc(100vw_-_780px))] xl:-translate-x-1/2"
        >
            <ul class="flex h-[54px] items-center justify-center gap-3 rounded-full bg-ink px-8 font-mono text-[12px] uppercase leading-none tracking-[-0.02em] text-white sm:gap-8">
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
                <span class="text-[12px] font-bold">CART (00)</span>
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
</header>
