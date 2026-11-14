@php
    $rows = [
        [
            'tone' => 'text-brand',
            'animation' => 'animate-marquee-left',
            'content' => 'GRIP & STANCE — NEW DROP 001 — ',
        ],
        [
            'tone' => 'text-white/80',
            'animation' => 'animate-marquee-right',
            'content' => 'NATIONWIDE DELIVERY INCLUDED — 30-DAY RETURNS — MANILA TO THE WORLD — ',
        ],
    ];
@endphp

<section aria-label="Grip &amp; Stance announcements" class="group relative mt-[60px] h-[330px] overflow-hidden">
    <p class="sr-only">
        GRIP &amp; STANCE — NEW DROP 001 — NATIONWIDE DELIVERY INCLUDED — 30-DAY RETURNS — MANILA TO THE WORLD
    </p>

    <div
        aria-hidden="true"
        class="absolute -inset-x-[60px] inset-y-0 -rotate-2 overflow-hidden bg-ink"
    >
        <div class="flex flex-col pb-[16px] pt-[28px]">
            @foreach ($rows as $row)
                <div class="marquee-track ml-[88px] flex w-max {{ $row['animation'] }} motion-reduce:animate-none {{ $loop->first ? '' : 'mt-[26px]' }}">
                    <span class="shrink-0 whitespace-nowrap pl-10 font-display text-[144px] uppercase leading-[130px] tracking-[-0.04em] {{ $row['tone'] }}">
                        {{ $row['content'] }}
                    </span>
                    <span aria-hidden="true" class="shrink-0 whitespace-nowrap pl-10 font-display text-[144px] uppercase leading-[130px] tracking-[-0.04em] {{ $row['tone'] }}">
                        {{ $row['content'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</section>
