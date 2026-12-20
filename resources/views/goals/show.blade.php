<x-app-layout>
    <x-slot name="title">{{ $goal['title'] }}</x-slot>

    <div x-data="{ addStageOpen: false, addTopicOpen: false, activeStageTitle: '' }"
         @open-add-topic.window="activeStageTitle = $event.detail.stageTitle; addTopicOpen = true"
         class="space-y-6">
        <!-- Navigasi Atas -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('goals.index') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
                Roadmap
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('import.index') }}"
                   class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Import
                </a>
                <a href="{{ route('goals.edit', $goal['id']) }}"
                   class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Ubah
                </a>
                <button type="button"
                        @click="$dispatch('open-delete-goal', { id: {{ $goal['id'] }}, title: @js($goal['title']) })"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100 transition-colors">
                    Hapus
                </button>
            </div>
        </div>

        @if (! empty($mockError))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
                {{ $mockError }}
            </div>
        @endif

        <!-- Header Tujuan -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$goal['status']" />
                        @if (! empty($goal['priority']))
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ ucfirst($goal['priority']) }}
                            </span>
                        @endif
                        @if (! empty($goal['target_date']))
                            <span class="text-xs font-medium text-slate-600 tabular-nums">{{ $goal['target_date'] }}</span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $goal['title'] }}</h1>

                    @if (! empty($goal['description']))
                        <p class="max-w-2xl text-sm text-slate-600">{{ $goal['description'] }}</p>
                    @endif
                </div>

                <button type="button"
                        @click="addStageOpen = true"
                        class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Tambah Tahap
                </button>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-5">
                <div class="flex items-center justify-between text-sm tabular-nums">
                    <span class="font-semibold text-slate-800">Progres Roadmap</span>
                    <span class="font-bold text-emerald-700">
                        {{ $goal['progress_percent'] }}% ({{ $goal['completed_topics_count'] }}/{{ $goal['topics_count'] }})
                    </span>
                </div>
                <x-progress-bar :percent="$goal['progress_percent']" size="lg" class="mt-2.5" />
            </div>

            @if (! empty($latest_import_batch))
                <div class="mt-4 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium text-slate-700">
                        Diimpor {{ $latest_import_batch['created_at_human'] }} (item terkunci tidak dihapus saat urungkan)
                    </p>
                    <button type="button"
                            @click="$dispatch('mock-toast', { message: 'Import diurungkan untuk item belum terkunci (pratinjau UI).' })"
                            class="inline-flex min-h-[36px] items-center text-xs font-semibold text-brand-700 hover:underline">
                        Urungkan
                    </button>
                </div>
            @endif
        </section>

        <!-- Timeline Tahap & Topik (tombol pada topik hanya Buka) -->
        <section class="space-y-4">
            @forelse ($stages as $stage)
                <x-stage-timeline :stage="$stage" :iteration="$loop->iteration" />
            @empty
                <x-empty-state title="Belum ada tahap" description="Tambahkan tahap pertama untuk mulai menyusun topik.">
                    <button type="button"
                            @click="addStageOpen = true"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        Tambah Tahap
                    </button>
                </x-empty-state>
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
                <form @submit.prevent="addStageOpen = false; $dispatch('mock-toast', { message: 'Tahap ditambahkan (pratinjau UI).' })"
                      class="mt-4 space-y-4">
                    <div>
                        <label for="stage-title" class="block text-sm font-semibold text-slate-800">Nama tahap</label>
                        <input id="stage-title" type="text" required class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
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
                <form @submit.prevent="addTopicOpen = false; $dispatch('mock-toast', { message: 'Topik ditambahkan dengan 1 sub-tugas default (pratinjau UI).' })"
                      class="mt-4 space-y-4">
                    <div>
                        <label for="topic-title" class="block text-sm font-semibold text-slate-800">Judul topik</label>
                        <input id="topic-title" type="text" required class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="topic-hours" class="block text-sm font-semibold text-slate-800">Jam</label>
                            <input id="topic-hours" type="number" step="0.5" min="0" class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        </div>
                        <div>
                            <label for="topic-due" class="block text-sm font-semibold text-slate-800">Tenggat</label>
                            <input id="topic-due" type="date" class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addTopicOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-confirm-delete-goal-modal />
</x-app-layout>
