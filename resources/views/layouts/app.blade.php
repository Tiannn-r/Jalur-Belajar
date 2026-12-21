<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#B84A45">
        <link rel="manifest" href="/manifest.webmanifest">
        <x-favicon-links />

        <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name', 'JalurBelajar') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[var(--surface-canvas)] text-slate-900">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-slate-900 focus:shadow">
            Loncat ke konten
        </a>

        <div x-data="{
                sidebarOpen: false,
                toastMessage: '',
                toastVisible: false,
                showToast(msg) {
                    this.toastMessage = msg;
                    this.toastVisible = true;
                    setTimeout(() => { this.toastVisible = false; }, 3500);
                }
            }"
             @app-toast.window="showToast($event.detail.message)"
             @mock-toast.window="showToast($event.detail.message)"
             class="min-h-screen flex">
            @include('layouts.navigation')

            <div class="flex-1 flex flex-col min-w-0 lg:pl-[var(--sidebar-width)]">
                <!-- Top Bar -->
                <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="sidebarOpen = true"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-700 hover:bg-slate-100 lg:hidden"
                                aria-label="Buka menu">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900 lg:hidden">
                            <img src="{{ asset('images/logo-jb-mark.png') }}" alt="" class="h-8 w-8 shrink-0 object-contain" aria-hidden="true">
                            <span class="text-base tracking-tight">{{ config('app.name', 'JalurBelajar') }}</span>
                        </a>
                    </div>

                    @auth
                        @php
                            $initials = collect(explode(' ', trim(Auth::user()->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex min-h-[44px] items-center gap-2 rounded-full py-1 pl-1 pr-2.5 text-sm font-medium text-slate-800 hover:bg-slate-100 transition-colors">
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">
                                        {{ $initials ?: 'JB' }}
                                    </span>
                                    <span class="hidden sm:inline max-w-[140px] truncate">{{ Auth::user()->name }}</span>
                                    <svg class="h-4 w-4 text-slate-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-slate-100 px-4 py-2.5">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ Auth::user()->name }}</p>
                                    <p class="truncate text-xs text-slate-600">{{ Auth::user()->email }}</p>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">Pengaturan</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                        Keluar
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    @else
                        <div class="flex items-center gap-2">
                            <a href="{{ route('login') }}"
                               class="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                                Masuk
                            </a>
                        </div>
                    @endauth
                </header>

                <!-- Konten Utama -->
                <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-5xl">
                        <x-flash-message />

                        @isset($header)
                            <div class="mb-5">
                                {{ $header }}
                            </div>
                        @endisset

                        {{ $slot }}
                    </div>
                </main>
            </div>

            <!-- Toast Pemberitahuan Global (Alpine) -->
            <div x-show="toastVisible"
                 x-transition
                 style="display: none;"
                 role="status"
                 aria-live="polite"
                 class="fixed bottom-4 right-4 z-50 max-w-sm rounded-xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-lg">
                <span x-text="toastMessage"></span>
            </div>
        </div>
    </body>
</html>
