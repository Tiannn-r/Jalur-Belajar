@props(['task'])

@php
    $formatMinutes = fn (int $seconds): string => max(1, (int) round($seconds / 60)) . ' mnt';
@endphp

<article class="rounded-2xl border p-4 sm:p-5 {{ $task['status'] === 'selesai' ? 'border-emerald-200 bg-emerald-50/30' : 'border-slate-200/90 bg-white' }}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                @if ($task['status'] === 'selesai')
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white" aria-label="Terkunci">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </span>
                @endif
                <h2 class="text-base font-bold text-slate-900">{{ $task['title'] }}</h2>
                <x-status-badge :status="$task['status']" />
                @if (! empty($task['is_default']))
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Default</span>
                @endif
            </div>

            {{-- Status SELESAI (terkunci permanen): tampil ringkasan belajar tanpa tombol ubah/hapus --}}
            @if ($task['status'] === 'selesai' && ! empty($task['summary']))
                @php $s = $task['summary']; @endphp
                <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-700 tabular-nums">
                    <span class="rounded-lg bg-white px-2.5 py-1 ring-1 ring-slate-200">{{ $formatMinutes($s['total_active_seconds']) }}</span>
                    <span class="rounded-lg bg-white px-2.5 py-1 ring-1 ring-slate-200">{{ $s['sessions_count'] }} sesi</span>
                    @if (! empty($s['first_started_at']) || ! empty($s['completed_at']))
                        <span class="rounded-lg bg-white px-2.5 py-1 ring-1 ring-slate-200">
                            {{ $s['first_started_at'] && $s['completed_at'] && $s['first_started_at'] !== $s['completed_at'] ? $s['first_started_at'].' – '.$s['completed_at'] : ($s['completed_at'] ?? $s['first_started_at']) }}
                        </span>
                    @endif
                    <span class="rounded-lg bg-white px-2.5 py-1 ring-1 ring-slate-200">{{ $s['notes_count'] }} catatan</span>
                    <span class="rounded-lg bg-white px-2.5 py-1 ring-1 ring-slate-200">{{ $s['resources_count'] }} sumber</span>
                </div>
                @if (! empty($s['reflection']))
                    <p class="rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-700 ring-1 ring-emerald-100">
                        "{{ $s['reflection'] }}"
                    </p>
                @endif
            @endif

            {{-- Status DIJEDA: tampil waktu tersimpan + penanda autopause bila ada --}}
            @if ($task['status'] === 'dijeda')
                <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-700 tabular-nums">
                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-amber-900 ring-1 ring-amber-200">
                        Tersimpan {{ $formatMinutes($task['saved_active_seconds'] ?? 0) }}
                    </span>
                    @if (! empty($task['is_auto_paused']))
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-700">Dijeda otomatis</span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Tombol Aksi sesuai Aturan A3 --}}
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($task['status'] === 'belum')
                <a href="{{ route('focus.show', $task['id']) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Mulai
                </a>
            @elseif ($task['status'] === 'dijeda')
                <button type="button"
                        @click="$dispatch('open-discard-progress', { id: {{ $task['id'] }}, title: @js($task['title']) })"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100 transition-colors">
                    Buang progres
                </button>
                <a href="{{ route('tasks.history', $task['id']) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    History
                </a>
                <a href="{{ route('focus.show', $task['id']) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Lanjutkan
                </a>
            @else
                {{-- Status selesai: hanya tombol History, tanpa tombol ubah/hapus/batal --}}
                <a href="{{ route('tasks.history', $task['id']) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    History
                </a>
            @endif
        </div>
    </div>
</article>
