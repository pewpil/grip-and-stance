@php
    $rows = [
        [
            'tone' => 'brand',
            'direction' => 'left',
            'content' => 'GRIP & STANCE — NEW DROP 001 — ',
        ],
        [
            'tone' => 'paper',
            'direction' => 'right',
            'content' => 'NATIONWIDE DELIVERY INCLUDED — 30-DAY RETURNS — MANILA TO THE WORLD — ',
        ],
    ];
@endphp

<section aria-label="Grip &amp; Stance announcements" class="marquee">
    <p class="visually-hidden">
        GRIP &amp; STANCE — NEW DROP 001 — NATIONWIDE DELIVERY INCLUDED — 30-DAY RETURNS — MANILA TO THE WORLD
    </p>

    <div aria-hidden="true" class="marquee__viewport">
        <div class="marquee__rows">
            @foreach ($rows as $row)
                <div @class([
                    'marquee__track',
                    'marquee__track--' . $row['direction'],
                    'marquee__row--' . $row['tone'],
                    'marquee__track--spaced' => ! $loop->first,
                ])>
                    <span class="marquee__text">
                        {{ $row['content'] }}
                    </span>
                    <span aria-hidden="true" class="marquee__text">
                        {{ $row['content'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</section>
