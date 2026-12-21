<x-app-layout>
    <x-slot name="title">Pengaturan</x-slot>

    {{-- Satu halaman Pengaturan terpadu tanpa submenu: Profil & Zona Waktu, Notifikasi & Pengingat, Kata Sandi, Hapus Akun --}}
    <div class="space-y-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan</h1>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.notification-settings-form')
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
