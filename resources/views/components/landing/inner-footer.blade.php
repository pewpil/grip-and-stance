<footer class="inner-footer">
    <div class="inner-footer__desktop">
        <div class="inner-footer__inner">
            <p class="inner-footer__wordmark">
                GRIP &amp; STANCE<span aria-hidden="true">®</span>
            </p>

            <nav aria-label="Footer" class="inner-footer__nav">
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
                        class="inner-footer__link"
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>

    <x-landing.mobile-footer />
</footer>
