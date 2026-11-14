@php
    $directory = [
        ['title' => 'FOOTWEAR', 'links' => ['SNEAKERS', 'BOOTS', 'TRAIL', 'RUNNERS']],
        ['title' => 'APPAREL', 'links' => ['TEES', 'HOODIES', 'CARGO']],
        ['title' => 'ACCESSORIES', 'links' => ['CAPS', 'BAGS', 'SOCKS']],
        ['title' => 'LIMITED DROPS', 'links' => ['ARCHIVE', 'COLLAB', '1 OF 1', 'DEADSTOCK']],
    ];
@endphp

<section aria-labelledby="cta-heading" class="mt-10 min-h-[1160px] pt-[46px]">
    <div class="mx-auto max-w-[1440px] px-10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <x-ui.section-label weight="bold">THE NEXT MOVE IS YOURS</x-ui.section-label>
            <x-ui.section-label>SS26 / DROP 001</x-ui.section-label>
        </div>

        <h2
            id="cta-heading"
            class="mt-[66px] text-center font-display uppercase leading-[0.86] tracking-[-0.04em] text-ink text-[11vw] sm:text-[clamp(2.5rem,13.9vw,12.5rem)]"
        >
            <span class="block">MOVE WITH</span>
            <span class="block">INTENT.</span>
        </h2>

        <div class="mt-[146px] flex justify-center">
            <x-ui.pill href="#shop-categories" size="lg">SHOP THE DROP →</x-ui.pill>
        </div>

        <x-ui.section-label size="sm" class="mt-11 text-center">
            NATIONWIDE DELIVERY INCLUDED / MANILA TO THE WORLD
        </x-ui.section-label>
    </div>

    <div class="mt-[33px] border-t-2 border-ink">
        <div class="mx-auto max-w-[1440px] px-10 pb-10 pt-10">
            <div class="grid grid-cols-2 gap-y-10 lg:grid-cols-4 lg:gap-x-4">
                @foreach ($directory as $group)
                    <div class="lg:relative">
                        @unless ($loop->first)
                            <span class="absolute inset-y-0 -left-2 hidden w-px bg-ink/20 lg:block" aria-hidden="true"></span>
                        @endunless

                        <h3 class="border-b-2 border-ink/20 pb-3 font-display text-[clamp(1.5rem,2.2vw,2rem)] uppercase leading-none tracking-[-0.04em] text-ink">
                            {{ $group['title'] }}
                        </h3>
                        <ul class="mt-2 space-y-5 font-mono text-[13px] uppercase leading-5">
                            @foreach ($group['links'] as $link)
                                <li>
                                    <a
                                        href="#shop-categories"
                                        class="font-mono text-[13px] uppercase leading-5 tracking-[0.02em] text-ink/65 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                                    >{{ $link }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
