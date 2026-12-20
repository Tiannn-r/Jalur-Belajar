<x-app-layout>
    <x-slot name="title">History — {{ $task['title'] }}</x-slot>

    @php
        $formatMinutes = fn (int $seconds): string => max(0, (int) round($seconds / 60)) . ' mnt';
    @endphp

    <div class="space-y-6">
        <a href="{{ route('topics.show', $task['topic_id']) }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
            Kembali ke Topik
        </a>

        <!-- Ringkasan Sub-tugas (terutama untuk status terkunci) -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :status="$task['status']" />
                @if (! empty($task['is_locked']))
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Terkunci permanen</span>
                @endif
            </div>

            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $task['title'] }}</h1>
            <p class="mt-1 text-xs font-medium text-slate-600">{{ $task['goal_title'] }} · {{ $task['topic_title'] }}</p>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4 tabular-nums">
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs font-medium text-slate-600">Total belajar</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ $formatMinutes($task['total_active_seconds']) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs font-medium text-slate-600">Total istirahat</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ $formatMinutes($task['total_paused_seconds']) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs font-medium text-slate-600">Jumlah sesi</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ $task['sessions_count'] }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <p class="text-xs font-medium text-slate-600">Rentang tanggal</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">
                        {{ $task['first_started_at'] ?? '-' }}{{ $task['completed_at'] ? ' – '.$task['completed_at'] : '' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Riwayat Sesi Permanen -->
        <section class="space-y-4">
            <h2 class="text-base font-bold text-slate-900">Riwayat Sesi</h2>

            @forelse ($sessions as $session)
                <article class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 tabular-nums">
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $session['date'] }}</p>
                            <p class="text-xs font-medium text-slate-600">{{ $session['started_time'] }} – {{ $session['ended_time'] }} WIB</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-800">Belajar {{ $formatMinutes($session['active_seconds']) }}</span>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-700">Istirahat {{ $formatMinutes($session['paused_seconds']) }}</span>
                            @if (! empty($session['is_auto_paused']))
                                <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-amber-900">Dijeda otomatis</span>
                            @endif
                        </div>
                    </div>

                    @if (! empty($session['reflection']))
                        <div class="rounded-xl bg-emerald-50/60 p-3.5">
                            <p class="text-xs font-semibold text-emerald-900">Refleksi</p>
                            <p class="mt-1 text-sm text-slate-800">{{ $session['reflection'] }}</p>
                        </div>
                    @endif

                    @if (! empty($session['notes']))
                        <div class="space-y-1.5">
                            <p class="text-xs font-semibold text-slate-700">Catatan</p>
                            @foreach ($session['notes'] as $note)
                                <p class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800">{{ $note['body'] }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if (! empty($session['resources']))
                        <div class="space-y-1.5">
                            <p class="text-xs font-semibold text-slate-700">Sumber Belajar</p>
                            <ul class="space-y-1">
                                @foreach ($session['resources'] as $res)
                                    <li class="text-sm">
                                        <a href="{{ $res['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">
                                            {{ $res['title'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </article>
            @empty
                <x-empty-state title="Belum ada riwayat sesi" description="Riwayat belajar akan tercatat otomatis setelah Anda menekan Mulai." />
            @endforelse
        </section>
    </div>
</x-app-layout>
