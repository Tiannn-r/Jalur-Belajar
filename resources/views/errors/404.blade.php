<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-favicon-links />
        <title>404 Halaman Tidak Ditemukan — {{ config('app.name', 'JalurBelajar') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[var(--surface-canvas)] text-slate-900">
        <main class="flex min-h-screen items-center justify-center px-4 py-12">
            <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <p class="text-sm font-bold text-brand-700 tabular-nums">404</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Halaman tidak ditemukan</h1>
                <p class="mt-2 text-sm text-slate-600">Tautan yang Anda buka mungkin sudah berubah atau dihapus.</p>
                <div class="mt-6">
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        Ke Dashboard
                    </a>
                </div>
            </section>
        </main>
    </body>
</html>
