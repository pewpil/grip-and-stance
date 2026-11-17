<footer class="bg-ink text-white">
    <div class="hidden md:block">
        <div class="mx-auto flex h-[100px] max-w-[1440px] flex-wrap items-start justify-between gap-x-6 gap-y-2 px-10 pt-9">
            <p class="font-display text-[20px] uppercase leading-none tracking-[-0.02em] text-white">
                GRIP &amp; STANCE<span aria-hidden="true">®</span>
            </p>

            <nav aria-label="Footer" class="mt-[4px] flex w-[600px] max-w-full flex-wrap items-center justify-end gap-3 font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-white/65">
                @foreach ([
                    ['INSTAGRAM', 'https://www.instagram.com/'],
                    ['TIKTOK', 'https://www.tiktok.com/'],
                    ['X', 'https://x.com/'],
                    ['JOURNAL', '/#articles'],
                ] as $index => [$label, $href])
                    @if ($index > 0)
                        <span aria-hidden="true">/</span>
                    @endif

                    <a
                        href="{{ $href }}"
                        @if (str_starts_with($href, 'http')) target="_blank" rel="noopener noreferrer" @endif
                        class="transition-colors duration-200 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>

    <x-landing.mobile-footer />
</footer>
