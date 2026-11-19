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
    <body id="top" class="site-body">
        <a href="#content" class="skip-link">SKIP TO CONTENT</a>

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
