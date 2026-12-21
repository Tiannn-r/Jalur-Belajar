<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-favicon-links />
        <title>Kebijakan Privasi — {{ config('app.name', 'JalurBelajar') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[var(--surface-canvas)] text-slate-900">
        <main class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:py-12">
            <div class="mb-6 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">Kembali</a>
                <span class="inline-flex items-center gap-2 text-sm font-bold text-brand-700">
                    <img src="{{ asset('images/logo-jb-mark.png') }}" alt="" class="h-6 w-6 object-contain" aria-hidden="true">
                    <span>{{ config('app.name', 'JalurBelajar') }}</span>
                </span>
            </div>

            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 space-y-5">
                <h1 class="border-b border-slate-100 pb-4 text-xl font-bold text-slate-900">Kebijakan Privasi</h1>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">1. Data yang Dikumpulkan</h2>
                    <p>Nama, email, zona waktu, tujuan belajar, roadmap, sesi fokus, catatan, tautan materi, serta token push browser jika Anda mengaktifkan notifikasi.</p>
                </section>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">2. Isolasi &amp; Keamanan</h2>
                    <p>Seluruh data belajar hanya dapat diakses oleh akun Anda sendiri dan tidak dibagikan ke pihak ketiga.</p>
                </section>

                <section class="space-y-1.5 text-sm leading-relaxed text-slate-700">
                    <h2 class="font-semibold text-slate-900">3. Penghapusan Data</h2>
                    <p>Anda dapat menghapus akun beserta seluruh data permanen kapan saja melalui menu Pengaturan.</p>
                </section>
            </article>
        </main>
    </body>
</html>
