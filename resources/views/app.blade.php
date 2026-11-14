<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#CEB2D8">

        <title>Grip &amp; Stance — Premium Footwear &amp; Apparel, Manila Philippines</title>

        <meta name="description" content="Grip &amp; Stance is a Manila-based footwear and apparel label built for the uncompromising. Shop the SS26 drop: sneakers, boots, tees, hoodies and limited releases.">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body id="top" class="bg-brand font-sans text-ink antialiased">
        <a
            href="#content"
            class="sr-only focus:not-sr-only focus:absolute focus:left-6 focus:top-6 focus:z-50 focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:font-mono focus:text-[11px] focus:uppercase focus:leading-none focus:tracking-[0.1em] focus:text-white"
        >SKIP TO CONTENT</a>

        <x-landing.header />

        <main id="content">
            <x-landing.hero />
            <x-landing.featured />
            <x-landing.marquee />
            <x-landing.shop-categories />
            <x-landing.spotlight />
            <x-landing.cta />
            <x-landing.articles />
            <x-landing.letter />
        </main>

        <x-landing.footer />
    </body>
</html>
