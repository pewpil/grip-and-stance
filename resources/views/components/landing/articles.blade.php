@php
    $articles = [
        [
            'title' => 'THE ART OF STANDING YOUR GROUND',
            'tags' => 'CULTURE / MANILA',
            'synopsis' => 'A conversation about movement, patience, and the shoes we choose to wear.',
        ],
        [
            'title' => 'BUILT FOR THE LONG WALK',
            'tags' => 'DESIGN / PROCESS',
            'synopsis' => 'Inside the materials and decisions behind our SS26 silhouettes.',
        ],
        [
            'title' => 'NOTES FROM THE STREET',
            'tags' => 'COMMUNITY / STORIES',
            'synopsis' => 'Four people, four routes, and the city that keeps them moving.',
        ],
        [
            'title' => 'THE NEW RULES OF REST',
            'tags' => 'EDITORIAL / SS26',
            'synopsis' => 'Why slowing down is part of moving with intent.',
        ],
    ];
@endphp

<section id="articles" aria-labelledby="articles-heading" class="min-h-[560px]">
    <div class="h-0.5 w-full bg-ink" aria-hidden="true"></div>

    <div class="px-10 pt-[38px]">
        <div class="mx-auto max-w-[1440px]">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-[22px]">
                <x-ui.section-label as="h2" id="articles-heading" weight="bold">JOURNAL / SS26</x-ui.section-label>
                <x-ui.section-label>04 ARTICLES</x-ui.section-label>
            </div>

            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($articles as $article)
                    <li class="flex min-h-[430px] flex-col border-2 border-ink bg-paper">
                        <x-ui.media-placeholder class="aspect-[325/200] w-full border-b-2 border-ink" />

                        <div class="flex flex-1 flex-col p-[18px]">
                            <h3 class="font-display text-[24px] uppercase leading-[0.9] tracking-[-0.04em] text-ink">
                                {{ $article['title'] }}
                            </h3>

                            <p class="mt-9 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/65">
                                {{ $article['tags'] }}
                            </p>

                            <p class="mt-3 font-sans text-[14px] leading-[21px] text-ink/80">
                                {{ $article['synopsis'] }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
