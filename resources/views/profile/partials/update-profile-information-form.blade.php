@php
    $timezones = [
        'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
        'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
        'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
        'Asia/Singapore' => 'Asia/Singapore (UTC+8)',
        'Asia/Tokyo' => 'Asia/Tokyo (UTC+9)',
        'UTC' => 'UTC (UTC+0)',
    ];
    $currentTimezone = old('timezone', $user->timezone ?: 'Asia/Jakarta');
@endphp

<section>
    <header>
        <h2 class="text-lg font-bold text-slate-900">Informasi Profil &amp; Zona Waktu</h2>
        <p class="mt-1 text-sm text-slate-600">
            Zona waktu menentukan pergantian hari streak (pukul 00:00), kuota hari istirahat, dan jam pengingat.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-sm text-slate-800">
                        Alamat email belum diverifikasi.
                        <button form="send-verification" class="font-semibold text-brand-700 underline">
                            Kirim ulang tautan verifikasi
                        </button>
                    </p>
                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1 text-sm font-medium text-emerald-700">
                            Tautan verifikasi baru telah dikirim ke email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="timezone" value="Zona Waktu" />
            <select id="timezone"
                    name="timezone"
                    class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                @foreach ($timezones as $tzKey => $tzLabel)
                    <option value="{{ $tzKey }}" @selected($currentTimezone === $tzKey)>{{ $tzLabel }}</option>
                @endforeach
                @if (! array_key_exists($currentTimezone, $timezones))
                    <option value="{{ $currentTimezone }}" selected>{{ $currentTimezone }}</option>
                @endif
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('timezone')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 2500)"
                   class="text-sm font-medium text-emerald-700">
                    Tersimpan.
                </p>
            @endif
        </div>
    </form>
</section>
