@php
    $picks = [
        ['SNEAKERS', 'PHP 4,890.00'],
        ['BOOTS', 'PHP 3,950.00'],
        ['TRAIL', 'PHP 5,290.00'],
        ['HOODIES', 'PHP 3,290.00'],
        ['CAPS', 'PHP 1,190.00'],
    ];
@endphp

<section aria-labelledby="spotlight-heading" class="mt-10 min-h-[420px] px-10">
    <div class="mx-auto max-w-[1440px]">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-[22px]">
            <x-ui.section-label as="h2" id="spotlight-heading" weight="bold">SPOTLIGHT / SS26</x-ui.section-label>
            <x-ui.section-label>05 PICKS</x-ui.section-label>
        </div>

        <ul class="grid grid-cols-2 gap-x-10 gap-y-12 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($picks as [$name, $price])
                <li>
                    <x-ui.media-placeholder class="aspect-square w-full rounded-full border-2 border-ink" />
                    <h3 class="mt-5 text-center font-mono text-[12px] font-bold uppercase leading-none tracking-[0.04em] text-ink">{{ $name }}</h3>
                    <p class="mt-2 text-center font-mono text-[10px] uppercase leading-none tracking-[0.02em] text-ink/65">{{ $price }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
