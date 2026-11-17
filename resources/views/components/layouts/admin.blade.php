@props([
    'title' => 'Admin — Grip & Stance',
    'description' => 'Grip & Stance demo back office. Simulated admin access only; never use real credentials.',
    'pageTitle' => 'Overview',
    'meta' => 'ADMIN / MANILA',
    'activeNav' => '',
    'bottomPadding' => 'pb-[100px]',
    // Sidebar logout text top in the Overview frame: 1200 − 1154 − 15 = 31.
    'logoutBottom' => 31,
    // Mobile shell labels default to the page title; pass them for designs whose
    // topbar label or end-strip year differs from the desktop page title.
    'mobileLabel' => null,
    'mobileFooterLabel' => null,
    // Page-18 mobile screens replace the page label with an ADMIN / MENU control.
    'mobileMenu' => false,
    // Overview and other designed mobile compositions draw their own 16px gutters.
    'mobileFullBleed' => false,
])

@php
    $mobilePageLabel = $mobileLabel ?? strtoupper($pageTitle);
    $mobileEndLabel = $mobileFooterLabel ?? $mobilePageLabel.' / 2026';

    $navItems = [
        ['key' => 'overview', 'label' => 'Overview', 'href' => '/admin'],
        ['key' => 'products', 'label' => 'Products', 'href' => '/admin/products'],
        ['key' => 'categories', 'label' => 'Categories', 'href' => '/admin/categories'],
        ['key' => 'orders', 'label' => 'Orders', 'href' => '/admin/orders'],
        ['key' => 'customers', 'label' => 'Customers', 'href' => '/admin/customers'],
    ];
@endphp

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
    <body class="bg-brand font-sans text-ink antialiased">
        <a
            href="#admin-content"
            class="sr-only focus:not-sr-only focus:absolute focus:left-6 focus:top-6 focus:z-50 focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:font-mono focus:text-[11px] focus:uppercase focus:leading-none focus:tracking-[0.1em] focus:text-white"
        >SKIP TO CONTENT</a>

        <div class="flex min-h-screen w-full">
            {{-- Sidebar: black 260 wide, full page height, content pinned to the viewport --}}
            <aside class="hidden w-[260px] shrink-0 bg-ink md:flex" aria-label="Admin">
                <div class="sticky top-0 flex h-screen w-full flex-col px-6 pt-7" style="padding-bottom: {{ $logoutBottom }}px">
                    <p class="font-display text-[20px] leading-[22px] tracking-[-0.02em] text-white">
                        GRIP &amp; STANCE<span aria-hidden="true">®</span>
                    </p>

                    <p class="mt-[6px] font-mono text-[9px] uppercase leading-[13px] tracking-[0.04em] text-white/60">
                        ADMIN / SS26
                    </p>

                    <div class="mt-[31px] h-px w-[212px] bg-white/20" aria-hidden="true"></div>

                    <nav class="mt-[23px]" aria-label="Admin sections">
                        <ul class="space-y-[22px]">
                            @foreach ($navItems as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        @if ($activeNav === $item['key']) aria-current="page" @endif
                                        class="block font-mono text-[11px] uppercase leading-4 tracking-[0.04em] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white {{ $activeNav === $item['key'] ? 'font-bold text-white' : 'text-white/65 hover:text-white' }}"
                                    >{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-auto">
                        @csrf
                        <button
                            type="submit"
                            class="block font-mono text-[10px] uppercase leading-[15px] tracking-[0.04em] text-white/65 transition-colors duration-200 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                        >LOGOUT&nbsp;&nbsp;→</button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Topbar: 80 high with a 2px black rule at the bottom --}}
                <header class="relative hidden h-20 shrink-0 border-b-2 border-ink px-10 pt-6 md:block">
                    <h1 class="font-display text-[32px] uppercase leading-[35px] tracking-[-0.04em] text-ink">
                        {{ $pageTitle }}
                    </h1>

                    <p class="absolute right-10 top-[30px] w-[400px] text-right font-mono text-[10px] uppercase leading-[15px] tracking-[0.04em] text-ink/60">
                        {{ $meta }}
                    </p>
                </header>

                <x-admin.mobile-header :label="$mobilePageLabel" :menu="$mobileMenu" />

                <main id="admin-content" class="flex-1 {{ $mobileFullBleed ? '' : 'px-4' }} md:px-10 md:pt-10">
                    {{ $slot }}

                    {{-- The desktop gutter sits on a spacer so the mobile shell can
                         place its end strip flush with the designed content. --}}
                    <div class="hidden {{ $bottomPadding }} md:block" aria-hidden="true"></div>
                </main>

                <x-admin.mobile-footer :label="$mobileEndLabel" />
            </div>
        </div>
    </body>
</html>
