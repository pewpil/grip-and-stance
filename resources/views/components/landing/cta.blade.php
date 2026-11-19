@php
    $directory = [
        ['title' => 'FOOTWEAR', 'links' => ['SNEAKERS', 'BOOTS', 'TRAIL', 'RUNNERS']],
        ['title' => 'APPAREL', 'links' => ['TEES', 'HOODIES', 'CARGO']],
        ['title' => 'ACCESSORIES', 'links' => ['CAPS', 'BAGS', 'SOCKS']],
        ['title' => 'LIMITED DROPS', 'links' => ['ARCHIVE', 'COLLAB', '1 OF 1', 'DEADSTOCK']],
    ];
@endphp

<section aria-labelledby="cta-heading" class="cta">
    <div class="cta__inner">
        <div class="cta__header">
            <x-ui.section-label weight="bold">THE NEXT MOVE IS YOURS</x-ui.section-label>
            <x-ui.section-label>SS26 / DROP 001</x-ui.section-label>
        </div>

        <h2 id="cta-heading" class="cta__title">
            <span class="cta__title-line">MOVE WITH</span>
            <span class="cta__title-line">INTENT.</span>
        </h2>

        <div class="cta__button-row">
            <x-ui.pill href="#shop-categories" size="lg">SHOP THE DROP →</x-ui.pill>
        </div>

        <x-ui.section-label size="sm" class="cta__note">
            NATIONWIDE DELIVERY INCLUDED / MANILA TO THE WORLD
        </x-ui.section-label>
    </div>

    <div class="cta__directory">
        <div class="cta__directory-inner">
            <div class="cta__grid">
                @foreach ($directory as $group)
                    <div class="cta__group">
                        @unless ($loop->first)
                            <span class="cta__group-divider" aria-hidden="true"></span>
                        @endunless

                        <h3 class="cta__group-title">
                            {{ $group['title'] }}
                        </h3>
                        <ul class="cta__links">
                            @foreach ($group['links'] as $link)
                                <li>
                                    <a
                                        href="#shop-categories"
                                        class="cta__link"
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
