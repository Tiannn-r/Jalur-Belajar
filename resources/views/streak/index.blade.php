<x-app-layout>
    <x-slot name="title">Streak</x-slot>

    <div x-data="{
            remaining: {{ (int) $rest_day['remaining_this_week'] }},
            selectedDate: @js($rest_day['today_date']),
            upcoming: @js($rest_day['upcoming']),
            addRestDay() {
                if (this.remaining <= 0) {
                    this.$dispatch('mock-toast', { message: 'Kuota hari istirahat minggu ini sudah habis (2/2).' });
                    return;
                }
                if (this.upcoming.some(r => r.rest_date === this.selectedDate)) {
                    this.$dispatch('mock-toast', { message: 'Tanggal tersebut sudah ditandai hari istirahat.' });
                    return;
                }
                this.upcoming.push({ id: Date.now(), rest_date: this.selectedDate, label: this.selectedDate });
                this.remaining--;
                this.$dispatch('mock-toast', { message: 'Hari istirahat disimpan (pratinjau UI).' });
            },
            cancelRestDay(id) {
                this.upcoming = this.upcoming.filter(r => r.id !== id);
                this.remaining = Math.min(2, this.remaining + 1);
                this.$dispatch('mock-toast', { message: 'Hari istirahat dibatalkan (pratinjau UI).' });
            }
        }"
         class="space-y-6">
        @if (! empty($mockError))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
                {{ $mockError }}
            </div>
        @endif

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

            <!-- Switcher Pratinjau Kondisi & 5 Tahap Pet (khusus review Tahap 2) -->
            <div class="mt-6 space-y-2 border-t border-slate-100 pt-4">
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="font-semibold text-slate-600 mr-1">Kondisi:</span>
                    @foreach (['menyala' => 'Menyala', 'menunggu' => 'Belum menyala', 'istirahat' => 'Istirahat', 'putus' => 'Putus'] as $key => $label)
                        <a href="{{ route('streak.index', array_filter(['state' => $key, 'pet' => $activePetOverride])) }}"
                           class="inline-flex min-h-[36px] items-center rounded-lg px-2.5 py-1 font-semibold {{ $activeState === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="font-semibold text-slate-600 mr-1">Tahap Pet:</span>
                    @foreach (['telur' => 'Telur (0)', 'anak' => 'Anak (1-6)', 'remaja' => 'Remaja (7-29)', 'dewasa' => 'Dewasa (30-99)', 'legendaris' => 'Legendaris (100+)'] as $petKey => $petLabel)
                        <a href="{{ route('streak.index', ['state' => $activeState, 'pet' => $petKey]) }}"
                           class="inline-flex min-h-[36px] items-center rounded-lg px-2.5 py-1 font-semibold {{ ($activePetOverride ?? $streak['pet']['stage']) === $petKey ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $petLabel }}
                        </a>
                    @endforeach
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
                    Sisa kuota minggu ini: <span x-text="remaining"></span>/2
                </span>
            </div>

            <form @submit.prevent="addRestDay()" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="rest-date" class="block text-xs font-semibold text-slate-700">Pilih tanggal (hari ini atau mendatang)</label>
                    <input id="rest-date"
                           type="date"
                           min="{{ $rest_day['today_date'] }}"
                           x-model="selectedDate"
                           required
                           class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                </div>
                <button type="submit"
                        :disabled="remaining <= 0"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40 transition-colors">
                    Pakai Hari Istirahat
                </button>
            </form>

            <ul class="space-y-2" x-show="upcoming.length > 0">
                <template x-for="item in upcoming" :key="item.id">
                    <li class="flex items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-2.5 text-sm">
                        <span class="font-semibold text-sky-900" x-text="item.label"></span>
                        <button type="button"
                                @click="cancelRestDay(item.id)"
                                class="inline-flex min-h-[36px] items-center text-xs font-semibold text-rose-700 hover:underline">
                            Batalkan
                        </button>
                    </li>
                </template>
            </ul>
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
