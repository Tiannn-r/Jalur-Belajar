<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    @if ($activeGoals->isEmpty() && ! $nextTopic)
        {{-- Empty state ringkas (Concise UI) --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white px-6 py-12 text-center shadow-sm sm:p-14">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
                </svg>
            </div>

            <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">
                Belum ada tujuan belajar
            </h1>
            <p class="mt-2 text-sm text-slate-600">
                Buat tujuan baru atau impor roadmap Anda.
            </p>

            <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('goals.create') }}"
                   class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Buat Tujuan
                </a>
                <a href="{{ route('import.index') }}"
                   class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Import
                </a>
            </div>
        </section>
    @else
        <div class="space-y-6">
            <!-- Header Dashboard -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('import.index') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                        Import
                    </a>
                    <a href="{{ route('goals.create') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Tambah Tujuan
                    </a>
                </div>
            </div>

            <!-- Baris Metrik Tanpa Teks Filler -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5">
                    <p class="text-sm font-medium text-slate-600">Tujuan aktif</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">
                        {{ $summary['active_goals_count'] }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-white p-5">
                    <p class="text-sm font-medium text-slate-600">Topik selesai</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">
                        {{ $summary['completed_topics_count'] }}<span class="text-lg font-medium text-slate-500">/{{ $summary['total_topics_count'] }}</span>
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-600">Progres</p>
                        <span class="text-lg font-bold text-emerald-700 tabular-nums">{{ $summary['average_progress'] }}%</span>
                    </div>
                    <x-progress-bar :percent="$summary['average_progress']" class="mt-4" />
                </div>
            </div>

            <!-- Fokus Hari Ini -->
            @if ($nextTopic)
                <section class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-5 pl-6 sm:p-6 sm:pl-7">
                    <span class="absolute inset-y-0 left-0 w-1.5 bg-brand-400" aria-hidden="true"></span>

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-brand-700">Fokus hari ini</span>
                                <x-status-badge :status="$nextTopic->status" />
                            </div>
                            <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ $nextTopic->title }}</h2>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                <span class="rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700">{{ $nextTopic->stage_title }}</span>
                                <span class="rounded-md bg-slate-100 px-2 py-1 tabular-nums">{{ $nextTopic->estimated_hours }} jam</span>
                                <span class="rounded-md bg-slate-100 px-2 py-1 tabular-nums">{{ $nextTopic->due_date }}</span>
                            </div>
                        </div>

                        <a href="{{ route('topics.show', ['topic' => $nextTopic->id]) }}"
                           class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                            Lanjutkan
                        </a>
                    </div>
                </section>
            @endif

            <!-- Tujuan Aktif -->
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <h2 class="text-base font-bold text-slate-900">Tujuan Aktif</h2>
                    <a href="{{ route('goals.index') }}" class="inline-flex min-h-[44px] items-center px-2 text-sm font-semibold text-brand-700 hover:underline">
                        Semua
                    </a>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($activeGoals as $goal)
                        <a href="{{ route('goals.show', ['goal' => $goal->id]) }}"
                           class="block rounded-xl border border-slate-200/90 p-4 hover:border-brand-400 transition-colors">
                            <div class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between">
                                <h3 class="font-semibold text-slate-900">{{ $goal->title }}</h3>
                                <span class="text-xs font-semibold text-slate-600 tabular-nums">
                                    {{ $goal->completed_topics_count }}/{{ $goal->topics_count }} topik ({{ $goal->progress_percent }}%)
                                </span>
                            </div>
                            <x-progress-bar :percent="$goal->progress_percent" size="sm" class="mt-3" />
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- Tenggat & Selesai Terbaru -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6">
                    <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">
                        Tenggat Terdekat
                    </h2>
                    <ul class="mt-2 divide-y divide-slate-100">
                        @forelse ($upcomingTopics as $item)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('topics.show', ['topic' => $item->id]) }}"
                                   class="min-w-0 truncate text-sm font-medium text-slate-900 hover:text-brand-700">
                                    {{ $item->title }}
                                </a>
                                <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 tabular-nums">
                                    {{ $item->due_date }}
                                </span>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-600">Tidak ada tenggat dekat.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6">
                    <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">
                        Selesai Terbaru
                    </h2>
                    <ul class="mt-2 divide-y divide-slate-100">
                        @forelse ($recentCompletedTopics as $item)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('topics.show', ['topic' => $item->id]) }}"
                                   class="min-w-0 truncate text-sm font-medium text-slate-900 hover:text-brand-700">
                                    {{ $item->title }}
                                </a>
                                <span class="shrink-0 text-xs font-semibold text-emerald-700 tabular-nums">
                                    {{ $item->completed_at }}
                                </span>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-600">Belum ada topik selesai.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    @endif
</x-app-layout>
