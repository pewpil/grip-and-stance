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

<section id="articles" aria-labelledby="articles-heading" class="articles">
    <div class="articles__rule" aria-hidden="true"></div>

    <div class="articles__body">
        <div class="articles__inner">
            <div class="articles__header">
                <x-ui.section-label as="h2" id="articles-heading" weight="bold">JOURNAL / SS26</x-ui.section-label>
                <x-ui.section-label>04 ARTICLES</x-ui.section-label>
            </div>

            <ul class="articles__grid">
                @foreach ($articles as $article)
                    <li class="articles__card">
                        <x-ui.media-placeholder class="articles__media" />

                        <div class="articles__content">
                            <h3 class="articles__title">
                                {{ $article['title'] }}
                            </h3>

                            <p class="articles__tags">
                                {{ $article['tags'] }}
                            </p>

                            <p class="articles__synopsis">
                                {{ $article['synopsis'] }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
