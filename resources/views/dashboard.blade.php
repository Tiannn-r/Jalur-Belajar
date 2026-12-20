<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="space-y-6">
        @if (! empty($mockError))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
                {{ $mockError }}
            </div>
        @endif

        <!-- Kartu Pet & Streak Global -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <x-pet-avatar :stage="$streak['pet']['stage']"
                                  :mood="$streak['pet']['mood']"
                                  :label="$streak['pet']['label']"
                                  size="md" />

                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
                                {{ $streak['current'] }} hari
                            </p>
                            <x-status-badge :status="$streak['status']" />
                        </div>
                        <p class="text-xs font-medium text-slate-600 tabular-nums">
                            Rekor {{ $streak['longest'] }} hari · Tahap {{ ucfirst($streak['pet']['stage']) }}
                        </p>
                        @if ($streak['status'] === 'belum menyala')
                            <p class="text-xs font-medium text-amber-800">Selesaikan 1 sub-tugas untuk menyalakan streak hari ini.</p>
                        @elseif ($streak['status'] === 'putus')
                            <p class="text-xs font-medium text-rose-800">Streak baru putus. Rekor {{ $streak['longest'] }} hari tetap tersimpan.</p>
                        @endif
                    </div>
                </div>

                <a href="{{ route('streak.index') }}"
                   class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Detail Streak
                </a>
            </div>

            <!-- Pengingat Hari Istirahat bila aktif hari ini -->
            @if (! empty($streak['is_rest_day_today']))
                <div class="mt-4 flex flex-col gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium text-sky-900">
                        Hari ini ditandai <strong>Hari Istirahat</strong>. Streak aman; jika tetap belajar dan selesai, kuota istirahat kembali.
                    </p>
                    <button type="button"
                            @click="$dispatch('mock-toast', { message: 'Hari istirahat dibatalkan (pratinjau UI).' })"
                            class="inline-flex min-h-[36px] shrink-0 items-center text-xs font-semibold text-sky-900 underline">
                        Batalkan
                    </button>
                </div>
            @endif
        </section>

        <!-- Lanjutkan Belajar (Sesi berjalan atau sub-tugas dijeda) -->
        @if (! empty($active_session))
            <section class="relative overflow-hidden rounded-2xl border border-brand-200 bg-white p-5 pl-6 shadow-sm">
                <span class="absolute inset-y-0 left-0 w-1.5 bg-brand-600" aria-hidden="true"></span>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold text-brand-700">Lanjutkan belajar</p>
                        <h2 class="text-base font-bold text-slate-900">{{ $active_session['task_title'] }}</h2>
                        <p class="text-xs text-slate-600">
                            {{ $active_session['goal_title'] }} · {{ $active_session['topic_title'] }}
                        </p>
                    </div>
                    <a href="{{ route('focus.show', $active_session['task_id']) }}"
                       class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Lanjutkan
                    </a>
                </div>
            </section>
        @endif

        <!-- Mau Belajar Apa Hari Ini? -->
        <section class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Mau belajar apa hari ini?</h1>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('import.index') }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                        Import
                    </a>
                    <a href="{{ route('goals.create') }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Tambah Tujuan
                    </a>
                </div>
            </div>

            @if (empty($active_goals))
                <x-empty-state title="Belum ada tujuan aktif" description="Buat tujuan baru atau impor roadmap yang sudah Anda miliki.">
                    <a href="{{ route('goals.create') }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        Buat Tujuan
                    </a>
                    <a href="{{ route('import.index') }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Import
                    </a>
                </x-empty-state>
            @else
                <div class="space-y-4">
                    @foreach ($active_goals as $goal)
                        <x-goal-card :goal="$goal" :show-delete="false" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
