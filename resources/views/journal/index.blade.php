<x-app-layout>
    <x-slot name="title">Jurnal</x-slot>

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Jurnal</h1>
        </div>

        <!-- Pencarian & Filter Tujuan -->
        <form method="GET" action="{{ route('journal.index') }}" class="flex flex-col gap-2 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm sm:flex-row">
            <label for="journal-q" class="sr-only">Cari jurnal</label>
            <input id="journal-q"
                   name="q"
                   type="search"
                   value="{{ $search }}"
                   placeholder="Cari refleksi atau sub-tugas"
                   class="block min-h-[44px] flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />

            <label for="journal-goal" class="sr-only">Filter tujuan</label>
            <select id="journal-goal"
                    name="goal_id"
                    class="min-h-[44px] rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 sm:w-56">
                <option value="">Semua tujuan</option>
                @foreach ($goals as $goal)
                    <option value="{{ $goal['id'] }}" @selected((int) $selected_goal_id === (int) $goal['id'])>
                        {{ $goal['title'] }}
                    </option>
                @endforeach
            </select>

            <button type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                Filter
            </button>
        </form>

        <!-- Timeline Jurnal per Tanggal -->
        @forelse ($days as $day)
            <section class="space-y-3">
                <h2 class="text-sm font-bold text-slate-700">{{ $day['date_label'] }}</h2>

                <div class="space-y-3 border-l-2 border-slate-200 pl-4">
                    @foreach ($day['entries'] as $entry)
                        <article class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $entry['task_title'] }}</h3>
                                    <p class="text-xs font-medium text-slate-600">{{ $entry['goal_title'] }}</p>
                                </div>
                                <div class="flex items-center gap-2 text-xs font-semibold tabular-nums">
                                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-800">{{ $entry['duration_minutes'] }} mnt</span>
                                    <span class="text-slate-600">{{ $entry['completed_time'] }}</span>
                                </div>
                            </div>

                            @if (! empty($entry['reflection']))
                                <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm leading-relaxed text-slate-800">
                                    {{ $entry['reflection'] }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <x-empty-state title="Belum ada entri jurnal" description="Refleksi dan riwayat sub-tugas selesai akan muncul otomatis di sini." />
        @endforelse
    </div>
</x-app-layout>
