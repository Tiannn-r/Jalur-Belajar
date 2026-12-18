<x-app-layout>
    <x-slot name="title">{{ $goal->title }}</x-slot>

    @php
        $orderedStageIds = $goal->stages->pluck('id')->values()->all();
    @endphp

    <div x-data="{ addStageOpen: false, addTopicOpen: false, activeStageId: null, activeStageTitle: '' }" class="space-y-6">
        <!-- Navigasi Atas -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('goals.index') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
                Roadmap
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('import.index') }}"
                   class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Import
                </a>
                <a href="{{ route('goals.edit', $goal) }}"
                   class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Ubah
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Tujuan -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$goal->status" />
                        @if ($goal->priority)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ ucfirst($goal->priority) }}
                            </span>
                        @endif
                        @if ($goal->target_date)
                            <span class="text-xs font-medium text-slate-600 tabular-nums">
                                {{ $goal->target_date instanceof \DateTimeInterface ? $goal->target_date->translatedFormat('d M Y') : $goal->target_date }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $goal->title }}</h1>

                    @if ($goal->description)
                        <p class="max-w-2xl text-sm text-slate-600">{{ $goal->description }}</p>
                    @endif
                </div>

                <button type="button"
                        @click="addStageOpen = true"
                        class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Tambah Tahap
                </button>
            </div>

            <!-- Progress Bar Total -->
            <div class="mt-6 border-t border-slate-100 pt-5">
                <div class="flex items-center justify-between text-sm tabular-nums">
                    <span class="font-semibold text-slate-800">Progres Roadmap</span>
                    <span class="font-bold text-emerald-700">
                        {{ $goal->progress_percent }}% ({{ $goal->completed_topics_count }}/{{ $goal->topics_count }})
                    </span>
                </div>
                <x-progress-bar :percent="$goal->progress_percent" size="lg" class="mt-2.5" />
            </div>

            @if ($goal->topics_count > 0 && $goal->progress_percent === 100 && $goal->status !== 'selesai')
                <div class="mt-4 flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-emerald-900">Semua topik selesai. Tandai tujuan selesai?</p>
                    <form method="POST" action="{{ route('goals.status', $goal) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="selesai" />
                        <button type="submit"
                                class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Selesai
                        </button>
                    </form>
                </div>
            @endif

            @if ($latestImportBatch)
                <div class="mt-4 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium text-slate-700">
                        Diimpor {{ $latestImportBatch->created_at?->translatedFormat('d M Y, H:i') }} WIB
                    </p>
                    <form method="POST" action="{{ route('import.undo', $latestImportBatch) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-[36px] items-center text-xs font-semibold text-brand-700 hover:underline">
                            Urungkan
                        </button>
                    </form>
                </div>
            @endif
        </section>

        <!-- Timeline Tahap & Topik -->
        <section class="space-y-4">
            @forelse ($goal->stages as $stageIndex => $stage)
                @php
                    // Siapkan array ID untuk tukar posisi ke atas atau ke bawah
                    $moveUpIds = $orderedStageIds;
                    if ($stageIndex > 0) {
                        [$moveUpIds[$stageIndex - 1], $moveUpIds[$stageIndex]] = [$moveUpIds[$stageIndex], $moveUpIds[$stageIndex - 1]];
                    }
                    $moveDownIds = $orderedStageIds;
                    if ($stageIndex < count($orderedStageIds) - 1) {
                        [$moveDownIds[$stageIndex + 1], $moveDownIds[$stageIndex]] = [$moveDownIds[$stageIndex], $moveDownIds[$stageIndex + 1]];
                    }
                @endphp

                <div x-data="{ open: true }" class="rounded-2xl border border-slate-200/90 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <button type="button"
                                @click="open = ! open"
                                class="flex min-h-[44px] items-center gap-3 text-left">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700 tabular-nums">
                                {{ $loop->iteration }}
                            </span>
                            <h2 class="text-base font-bold text-slate-900">{{ $stage->title }}</h2>
                        </button>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 tabular-nums">
                                {{ $stage->completed_topics_count }}/{{ $stage->topics_count }}
                            </span>

                            @if (count($orderedStageIds) > 1)
                                <div class="inline-flex overflow-hidden rounded-xl border border-slate-300 bg-white">
                                    <form method="POST" action="{{ route('stages.reorder', $goal) }}">
                                        @csrf
                                        @method('PATCH')
                                        @foreach ($moveUpIds as $sid)
                                            <input type="hidden" name="stage_ids[]" value="{{ $sid }}" />
                                        @endforeach
                                        <button type="submit"
                                                @disabled($stageIndex === 0)
                                                class="inline-flex h-10 w-10 items-center justify-center text-sm text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                                                aria-label="Naikkan urutan tahap">&uarr;</button>
                                    </form>
                                    <form method="POST" action="{{ route('stages.reorder', $goal) }}">
                                        @csrf
                                        @method('PATCH')
                                        @foreach ($moveDownIds as $sid)
                                            <input type="hidden" name="stage_ids[]" value="{{ $sid }}" />
                                        @endforeach
                                        <button type="submit"
                                                @disabled($stageIndex === count($orderedStageIds) - 1)
                                                class="inline-flex h-10 w-10 items-center justify-center border-l border-slate-300 text-sm text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                                                aria-label="Turunkan urutan tahap">&darr;</button>
                                    </form>
                                </div>
                            @endif

                            <button type="button"
                                    @click="activeStageId = {{ $stage->id }}; activeStageTitle = @js($stage->title); addTopicOpen = true"
                                    class="inline-flex min-h-[40px] items-center rounded-xl bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 transition-colors">
                                Tambah Topik
                            </button>

                            <form method="POST" action="{{ route('stages.destroy', $stage) }}" onsubmit="return confirm('Hapus tahap beserta topiknya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors"
                                        aria-label="Hapus tahap {{ $stage->title }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div x-show="open" class="px-5 py-4 sm:px-6">
                        <ol class="relative ml-2.5 space-y-3 border-l-2 border-slate-200">
                            @forelse ($stage->topics as $topic)
                                @php
                                    $dotClass = match ($topic->status) {
                                        'selesai' => 'bg-emerald-600 ring-emerald-100',
                                        'sedang' => 'bg-blue-600 ring-blue-100',
                                        default => 'bg-slate-400 ring-slate-100',
                                    };
                                @endphp
                                <li class="relative pl-6">
                                    <span class="absolute -left-[9px] top-4 h-4 w-4 rounded-full ring-4 {{ $dotClass }}" aria-hidden="true"></span>

                                    <div class="rounded-xl border border-slate-200/90 bg-white p-4 hover:border-brand-400 transition-colors">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="min-w-0 space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ route('topics.show', $topic) }}"
                                                       class="text-sm font-bold text-slate-900 hover:text-brand-700 sm:text-base">
                                                        {{ $topic->title }}
                                                    </a>
                                                    <x-status-badge :status="$topic->status" />
                                                </div>

                                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 tabular-nums">
                                                    @if ($topic->estimated_hours)
                                                        <span class="rounded-md bg-slate-100 px-2 py-0.5">{{ (float) $topic->estimated_hours }} jam</span>
                                                    @endif
                                                    @if ($topic->due_date)
                                                        <span class="rounded-md bg-slate-100 px-2 py-0.5">
                                                            {{ $topic->due_date instanceof \DateTimeInterface ? $topic->due_date->translatedFormat('d M Y') : $topic->due_date }}
                                                        </span>
                                                    @endif
                                                    @if ($topic->tasks_count > 0)
                                                        <span class="rounded-md bg-slate-100 px-2 py-0.5">Tugas {{ $topic->completed_tasks_count }}/{{ $topic->tasks_count }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <a href="{{ route('topics.show', $topic) }}"
                                               class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition-colors">
                                                Buka
                                            </a>
                                        </div>
                                    </div>
                                </li>
                            @empty
                                <li class="pl-6 text-sm text-slate-600">Belum ada topik.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">Belum ada tahap pada roadmap ini.</p>
                    <button type="button"
                            @click="addStageOpen = true"
                            class="mt-4 inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        Tambah Tahap
                    </button>
                </div>
            @endforelse
        </section>

        <!-- Modal Tambah Tahap -->
        <div x-show="addStageOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true">
            <div @click.away="addStageOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Tambah Tahap</h3>
                <form method="POST" action="{{ route('stages.store', $goal) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="stage-title" class="block text-sm font-semibold text-slate-800">Nama tahap</label>
                        <input id="stage-title" name="title" type="text" required class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    </div>
                    <div>
                        <label for="stage-desc" class="block text-sm font-semibold text-slate-800">Deskripsi</label>
                        <textarea id="stage-desc" name="description" rows="2" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addStageOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Topik -->
        <div x-show="addTopicOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true">
            <div @click.away="addTopicOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Tambah Topik</h3>
                <p class="mt-1 text-xs font-medium text-slate-600" x-text="activeStageTitle"></p>
                <form method="POST" :action="'/stages/' + activeStageId + '/topics'" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="topic-title" class="block text-sm font-semibold text-slate-800">Judul topik</label>
                        <input id="topic-title" name="title" type="text" required class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="topic-hours" class="block text-sm font-semibold text-slate-800">Jam</label>
                            <input id="topic-hours" name="estimated_hours" type="number" step="0.5" min="0" class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        </div>
                        <div>
                            <label for="topic-due" class="block text-sm font-semibold text-slate-800">Tenggat</label>
                            <input id="topic-due" name="due_date" type="date" class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        </div>
                    </div>
                    <div>
                        <label for="topic-diff" class="block text-sm font-semibold text-slate-800">Kesulitan</label>
                        <select id="topic-diff" name="difficulty" class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                            <option value="">-</option>
                            <option value="mudah">Mudah</option>
                            <option value="sedang">Sedang</option>
                            <option value="sulit">Sulit</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addTopicOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
