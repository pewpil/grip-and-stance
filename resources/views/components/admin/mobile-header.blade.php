@props([
    'label' => 'OVERVIEW',
    // The mobile Admin screens in page 18 use the larger wordmark and a menu
    // affordance instead of a page label. The menu overlay itself is a later
    // state; this renders the labelled control that will open it.
    'menu' => false,
])

{{-- Mobile admin topbar: 375×64 black, shared by every mobile admin page. --}}
<header {{ $attributes->class(['relative h-16 bg-ink text-white md:hidden']) }}>
    @if ($menu)
        <p class="absolute left-4 top-6 font-display text-[16px] leading-[17px] tracking-[-0.02em]">
            GRIP &amp; STANCE<span aria-hidden="true">®</span>
        </p>

        <button
            type="button"
            data-admin-menu-trigger
            aria-haspopup="dialog"
            aria-expanded="false"
            class="absolute right-4 top-2.5 flex h-11 w-[90px] items-center justify-center font-mono text-[10px] font-bold uppercase leading-[14px] tracking-[0.02em] text-white transition-colors duration-200 hover:text-white/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
        >ADMIN / MENU</button>
    @else
        <p class="absolute left-4 top-[18px] font-display text-[14px] leading-[15px] tracking-[-0.02em]">
            GRIP &amp; STANCE<span aria-hidden="true">®</span>
        </p>

        <p class="absolute left-4 top-[39px] font-mono text-[7px] uppercase leading-[10px] tracking-[0.04em] text-white/65">
            ADMIN
        </p>

        <p class="absolute right-4 top-[24px] max-w-[184px] truncate text-right font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.04em]">
            {{ $label }}
        </p>
    @endif
</header>
