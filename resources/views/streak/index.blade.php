<x-app-layout>
    <x-slot name="title">Streak</x-slot>

    <div class="space-y-6">
        <!-- Hero Pet Besar & Streak -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col items-center gap-6 text-center sm:flex-row sm:text-left">
                <x-pet-avatar :stage="$streak['pet']['stage']"
                              :mood="$streak['pet']['mood']"
                              :label="$streak['pet']['label']"
                              size="lg" />

                <div class="flex-1 space-y-2">
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        <x-status-badge :status="$streak['status']" />
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                            Tahap {{ ucfirst($streak['pet']['stage']) }}
                        </span>
                    </div>

                    <h1 class="text-3xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-4xl">
                        {{ $streak['current'] }} hari
                    </h1>

                    <p class="text-sm font-medium text-slate-600 tabular-nums">
                        Rekor terpanjang: <strong class="text-slate-900">{{ $streak['longest'] }} hari</strong>
                    </p>

                    <p class="text-xs text-slate-600">{{ $streak['pet']['label'] }}</p>
                </div>
            </div>
        </section>

        <!-- Kalender 12 Minggu -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
            <x-activity-calendar :weeks="$calendar_weeks" />
        </section>

        <!-- Hari Istirahat (Kuota 2 per minggu, Senin–Minggu) -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Hari Istirahat</h2>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800 tabular-nums ring-1 ring-sky-200">
                    Sisa kuota minggu ini: {{ $rest_day['remaining_this_week'] }}/{{ $rest_day['weekly_limit'] }}
                </span>
            </div>

            <form method="POST" action="{{ route('rest-days.store') }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="rest-date" class="block text-xs font-semibold text-slate-700">Pilih tanggal (hari ini atau mendatang)</label>
                    <input id="rest-date"
                           name="rest_date"
                           type="date"
                           min="{{ $rest_day['today_date'] }}"
                           value="{{ old('rest_date', $rest_day['today_date']) }}"
                           required
                           class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    <x-input-error :messages="$errors->get('rest_date')" class="mt-1" />
                </div>
                <button type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Pakai Hari Istirahat
                </button>
            </form>

            @if (! empty($rest_day['upcoming']))
                <ul class="space-y-2">
                    @foreach ($rest_day['upcoming'] as $item)
                        <li class="flex items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-2.5 text-sm">
                            <span class="font-semibold text-sky-900">{{ $item['label'] }}</span>
                            <form method="POST" action="{{ route('rest-days.destroy', $item['id']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex min-h-[36px] items-center text-xs font-semibold text-rose-700 hover:underline">
                                    Batalkan
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <!-- Daftar 8 Lencana Streak -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900">Lencana Streak</h2>
                <span class="text-xs font-semibold text-slate-600 tabular-nums">
                    {{ collect($badges)->where('unlocked', true)->count() }}/{{ count($badges) }} terbuka
                </span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($badges as $badge)
                    <x-streak-badge :badge="$badge" />
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
