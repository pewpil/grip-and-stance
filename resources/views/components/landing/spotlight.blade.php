@php
    $picks = [
        ['SNEAKERS', 'PHP 4,890.00'],
        ['BOOTS', 'PHP 3,950.00'],
        ['TRAIL', 'PHP 5,290.00'],
        ['HOODIES', 'PHP 3,290.00'],
        ['CAPS', 'PHP 1,190.00'],
    ];
@endphp

<section aria-labelledby="spotlight-heading" class="spotlight">
    <div class="spotlight__inner">
        <div class="spotlight__header">
            <x-ui.section-label as="h2" id="spotlight-heading" weight="bold">SPOTLIGHT / SS26</x-ui.section-label>
            <x-ui.section-label>05 PICKS</x-ui.section-label>
        </div>

        <ul class="spotlight__grid">
            @foreach ($picks as [$name, $price])
                <li>
                    <x-ui.media-placeholder class="spotlight__media" />
                    <h3 class="spotlight__name">{{ $name }}</h3>
                    <p class="spotlight__price">{{ $price }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
