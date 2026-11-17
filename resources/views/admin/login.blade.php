<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#CEB2D8">

        <title>Admin Login — Grip &amp; Stance</title>

        <meta name="description" content="Sign in to the Grip &amp; Stance demo back office. Simulated access only — do not use real credentials.">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-brand font-sans text-ink antialiased">
        <main class="flex min-h-screen w-full bg-brand">
            {{-- Brand panel: black 720×900 at 0/0 --}}
            <aside class="relative hidden w-[720px] shrink-0 overflow-hidden bg-ink xl:block xl:min-h-[900px]" aria-label="Grip & Stance back office">
                <p class="absolute left-10 top-10 font-display text-[24px] uppercase leading-none tracking-[-0.02em] text-white">
                    GRIP &amp; STANCE<span aria-hidden="true">®</span>
                </p>

                <p class="absolute left-10 top-[150px] w-[640px] font-display text-[130px] uppercase leading-[0.82] tracking-[-0.04em] text-white">
                    BACK<br>OFFICE
                </p>

                <p class="absolute left-10 top-[470px] w-[560px] font-mono text-[11px] uppercase leading-[1.5] tracking-[0.04em] text-white/65">
                    PRODUCTS / CATEGORIES / CUSTOMERS / ORDERS
                </p>

                <p class="absolute left-10 top-[820px] font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-white/60">
                    MANILA, PHILIPPINES&nbsp;&nbsp;/&nbsp;&nbsp;EST. 2026
                </p>
            </aside>

            {{-- Login card: white 520×580 at 840/160 --}}
            <div class="flex min-w-0 flex-1 items-start justify-center px-6 py-12 xl:justify-end min-[1280px]:px-5 xl:pt-[160px] min-[1440px]:pr-20">
                <section class="min-h-[580px] w-[520px] max-w-full bg-white px-10 pb-[35px] pt-10 shadow-[inset_0_0_0_2px_#000]" aria-labelledby="login-heading">
                    <p class="font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.1em] text-ink">
                        DEMO ADMIN ACCESS
                    </p>

                    <h1 id="login-heading" class="mt-[13px] font-display text-[48px] uppercase leading-[52px] tracking-[-0.04em] text-ink">
                        SIGN IN
                    </h1>

                    @if ($errors->any())
                        <div id="login-error" role="alert" class="mt-[12px] flex h-16 w-full flex-col justify-center border-2 border-ink bg-white px-4">
                            <p class="font-mono text-[10px] font-bold uppercase leading-[1.5] tracking-[0.02em] text-ink">
                                INVALID EMAIL OR PASSWORD.
                            </p>
                            <p class="font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                                CHECK YOUR DETAILS AND TRY AGAIN.
                            </p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.store') }}">
                        @csrf

                        <div class="mt-[30px]">
                            <label for="admin-email" class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink">
                                EMAIL ADDRESS
                            </label>

                            <input
                                id="admin-email"
                                type="email"
                                name="email"
                                value="{{ old('email', $demoEmail) }}"
                                required
                                autocomplete="username"
                                spellcheck="false"
                                @if ($errors->any())
                                    aria-invalid="true"
                                    aria-describedby="login-error"
                                @endif
                                class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        </div>

                        <div class="mt-[18px]">
                            <label for="admin-password" class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink">
                                PASSWORD
                            </label>

                            <input
                                id="admin-password"
                                type="password"
                                name="password"
                                value="{{ $demoPassword }}"
                                required
                                autocomplete="current-password"
                                @if ($errors->any())
                                    aria-invalid="true"
                                    aria-describedby="login-error"
                                @endif
                                class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] tracking-[0.02em] text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        </div>

                        <button
                            type="submit"
                            class="mt-[28px] flex h-14 w-full items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                        >SIGN IN&nbsp;&nbsp;→</button>
                    </form>

                    <p class="mt-[34px] w-full font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                        DEMO CREDENTIALS: {{ strtoupper($demoEmail) }} / {{ strtoupper($demoPassword) }}
                    </p>

                    <p class="mt-[36.5px] w-full font-mono text-[9px] font-bold uppercase leading-[1.5] tracking-[0.02em] text-ink">
                        SIMULATED LOGIN — NOT SUITABLE FOR PRODUCTION. DO NOT USE REAL CREDENTIALS.
                    </p>

                    <a
                        href="{{ url('/') }}"
                        class="mt-[36.5px] block w-fit font-mono text-[10px] uppercase leading-[1.5] tracking-[0.04em] text-ink/65 underline decoration-current decoration-1 transition-colors duration-200 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink"
                    >← BACK TO STORE</a>
                </section>
            </div>
        </main>
    </body>
</html>
