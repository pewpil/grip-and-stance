@props([
    'title' => 'Grip & Stance — Premium Footwear & Apparel, Manila Philippines',
    'description' => 'Grip & Stance is a Manila-based footwear and apparel label built for the uncompromising. Shop the SS26 drop: sneakers, boots, tees, hoodies and limited releases.',
    'headerOffset' => 'landing',
    'footer' => 'site',
    'cartCount' => 0,
    'mobileHeaderSize' => 9,
    'cartCountPadded' => false,
])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#CEB2D8">

        <title>{{ $title }}</title>

        <meta name="description" content="{{ $description }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body id="top" class="bg-brand font-sans text-ink antialiased">
        <a
            href="#content"
            class="sr-only focus:not-sr-only focus:absolute focus:left-6 focus:top-6 focus:z-50 focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:font-mono focus:text-[11px] focus:uppercase focus:leading-none focus:tracking-[0.1em] focus:text-white"
        >SKIP TO CONTENT</a>

        <x-landing.header
            :offset="$headerOffset"
            :cart-count="$cartCount"
            :mobile-header-size="$mobileHeaderSize"
            :cart-count-padded="$cartCountPadded"
        />

        <main id="content">
            {{ $slot }}
        </main>

        @if ($footer === 'inner')
            <x-landing.inner-footer />
        @else
            <x-landing.footer />
        @endif
    </body>
</html>
