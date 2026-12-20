<x-app-layout>
    <x-slot name="title">Ringkasan</x-slot>

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ringkasan</h1>
                <p class="mt-0.5 text-sm font-medium text-slate-600">{{ $period_label }}</p>
            </div>

            <!-- 4 Tab Periode -->
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Periode ringkasan">
                @foreach (['today' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini'] as $key => $label)
                    <a href="{{ route('summary.index', ['tab' => $key]) }}"
                       role="tab"
                       aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl px-4 py-2 text-xs font-semibold transition-colors {{ $tab === $key ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- 4 Metrik Utama + Perbandingan -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4 tabular-nums">
            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Total waktu</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total_minutes'] }} mnt</p>
                <p class="mt-1 text-xs font-semibold {{ $comparison['minutes_diff_percent'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $comparison['minutes_diff_percent'] >= 0 ? '+' : '' }}{{ $comparison['minutes_diff_percent'] }}% vs periode lalu
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Sub-tugas selesai</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['tasks_completed'] }}</p>
                <p class="mt-1 text-xs font-semibold {{ $comparison['tasks_diff'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $comparison['tasks_diff'] >= 0 ? '+' : '' }}{{ $comparison['tasks_diff'] }} vs periode lalu
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Hari menyala</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['lit_days'] }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Jumlah sesi</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['sessions_count'] }}</p>
            </div>
        </div>

        <!-- Sorotan: Tujuan Terbanyak & Hari Terbaik -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Tujuan paling banyak dikerjakan</p>
                <p class="mt-2 text-base font-bold text-slate-900">{{ $metrics['top_goal']['title'] ?? '-' }}</p>
                @if (! empty($metrics['top_goal']))
                    <p class="mt-1 text-xs font-semibold text-brand-700 tabular-nums">{{ $metrics['top_goal']['minutes'] }} menit</p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Hari terbaik</p>
                <p class="mt-2 text-base font-bold text-slate-900">{{ $metrics['best_day']['date'] ?? '-' }}</p>
                @if (! empty($metrics['best_day']))
                    <p class="mt-1 text-xs font-semibold text-emerald-700 tabular-nums">{{ $metrics['best_day']['minutes'] }} menit</p>
                @endif
            </section>
        </div>

        <!-- Progres Target Periode Ini -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900">Progres Target Periode Ini</h2>
                <a href="{{ route('targets.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Kelola Target</a>
            </div>

            <div class="mt-4 space-y-3">
                @forelse ($targets as $target)
                    <div class="rounded-xl border border-slate-200/90 p-4">
                        <div class="flex items-center justify-between gap-2 text-sm">
                            <span class="font-bold text-slate-900">{{ $target['title'] ?: $target['period_label'] }}</span>
                            <span class="font-semibold text-emerald-700 tabular-nums">
                                {{ $target['current_value'] }}/{{ $target['target_value'] }} {{ $target['metric_label'] }} ({{ $target['percent'] }}%)
                            </span>
                        </div>
                        <x-progress-bar :percent="$target['percent']" size="sm" class="mt-2.5" />
                    </div>
                @empty
                    <p class="text-sm text-slate-600">Belum ada target pada periode ini.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
