<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#B84A45">
        <link rel="manifest" href="/manifest.webmanifest">
        <x-favicon-links />

        <title>{{ config('app.name', 'JalurBelajar') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-[var(--surface-canvas)]">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
            <a href="/" class="inline-flex items-center justify-center" aria-label="{{ config('app.name', 'JalurBelajar') }}">
                <img src="{{ asset('images/logo-jb-full.png') }}"
                     alt="{{ config('app.name', 'JalurBelajar') }}"
                     class="h-20 w-auto object-contain">
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white border border-slate-200/90 shadow-sm rounded-2xl">
                {{ $slot }}
            </div>

            <a href="{{ route('terms') }}" class="mt-6 text-xs font-medium text-slate-600 hover:text-slate-900">
                Syarat &amp; Privasi
            </a>
        </div>
    </body>
</html>
