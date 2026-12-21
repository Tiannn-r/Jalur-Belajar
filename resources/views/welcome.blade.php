<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#B84A45">
        <link rel="manifest" href="/manifest.webmanifest">
        <x-favicon-links />
        <title>{{ config('app.name', 'JalurBelajar') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[var(--surface-canvas)] text-slate-900">
        <main class="min-h-screen flex flex-col justify-center items-center px-4 py-12">
            <div class="w-full max-w-md bg-white border border-slate-200/90 rounded-2xl shadow-sm p-7 sm:p-10 text-center">
                <img src="{{ asset('images/logo-jb-full.png') }}"
                     alt="{{ config('app.name', 'JalurBelajar') }}"
                     class="mx-auto h-24 w-auto object-contain">

                {{-- Headline 5 kata sesuai batas Concise UI (maks 4-6 kata) --}}
                <h1 class="mt-5 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Susun roadmap, pantau progres belajar.
                </h1>

                {{-- Subheadline 8 kata (maks 10-12 kata) --}}
                <p class="mt-3 text-sm sm:text-base text-slate-600">
                    Tujuan, tahap, topik, dan catatan dalam satu ruang.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center px-6 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center px-6 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                            Masuk
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center px-6 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-50 transition-colors">
                                Daftar
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <a href="{{ route('terms') }}" class="mt-6 text-xs font-medium text-slate-600 hover:text-slate-900">
                Syarat &amp; Privasi
            </a>
        </main>
    </body>
</html>
