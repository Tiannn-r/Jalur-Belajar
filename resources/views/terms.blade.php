<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-favicon-links />
        <title>Syarat &amp; Privasi — {{ config('app.name', 'JalurBelajar') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[var(--surface-canvas)] text-slate-900">
        <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:py-12">
            <div class="mb-6 flex items-center justify-between">
                <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-medium text-slate-700 hover:text-slate-900">
                    Kembali
                </a>
                <span class="inline-flex items-center gap-2 text-sm font-bold text-brand-700">
                    <img src="{{ asset('images/logo-jb-mark.png') }}" alt="" class="h-6 w-6 object-contain" aria-hidden="true">
                    <span>{{ config('app.name', 'JalurBelajar') }}</span>
                </span>
            </div>

            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 space-y-5">
                <h1 class="border-b border-slate-100 pb-4 text-xl font-bold text-slate-900">
                    Syarat &amp; Ketentuan dan Privasi
                </h1>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">1. Layanan</h2>
                    <p>JalurBelajar menyimpan tujuan, roadmap, tautan materi, dan catatan belajar Anda.</p>
                </section>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">2. Kepemilikan Data</h2>
                    <p>Seluruh data milik akun Anda dan tidak dapat diakses pengguna lain.</p>
                </section>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">3. Penghapusan Akun</h2>
                    <p>Anda dapat menghapus akun beserta seluruh datanya kapan saja lewat Pengaturan.</p>
                </section>
            </article>
        </div>
    </body>
</html>
