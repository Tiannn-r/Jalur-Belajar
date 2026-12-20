<x-app-layout>
    <x-slot name="title">{{ $topic['title'] }}</x-slot>

    {{-- Sesuai aturan A2 & A3: Detail Topik hanya menampilkan daftar sub-tugas topik itu --}}
    <div x-data="{
            addTaskOpen: false,
            discardOpen: false,
            discardTaskId: null,
            discardTaskTitle: ''
        }"
         @open-discard-progress.window="discardTaskId = $event.detail.id; discardTaskTitle = $event.detail.title; discardOpen = true"
         class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('goals.index') }}" class="hover:text-slate-900">Roadmap</a>
            <span>/</span>
            <a href="{{ route('goals.show', $topic['goal']['id']) }}" class="hover:text-slate-900">{{ $topic['goal']['title'] }}</a>
            <span>/</span>
            <span class="text-slate-800">{{ $topic['stage']['title'] }}</span>
        </nav>

        @if (! empty($active_session_task_id))
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="alert">
                <p class="text-sm font-medium text-amber-900">
                    Ada sesi Mode Fokus yang sedang berjalan. Simpan atau selesaikan dulu sebelum memulai sub-tugas lain.
                </p>
                <a href="{{ route('focus.show', $active_session_task_id) }}"
                   class="inline-flex min-h-[40px] shrink-0 items-center justify-center rounded-xl bg-amber-800 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-900">
                    Buka Sesi Aktif
                </a>
            </div>
        @endif

        <!-- Header Topik -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$topic['status']" />
                        @if (! empty($topic['has_locked_items']))
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                Memuat item terkunci
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $topic['title'] }}</h1>
                    <p class="text-xs font-medium text-slate-600 tabular-nums">
                        {{ collect($tasks)->where('status', 'selesai')->count() }}/{{ count($tasks) }} sub-tugas selesai
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="addTaskOpen = true"
                            class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Tambah Sub-tugas
                    </button>

                    @if (empty($topic['has_locked_items']))
                        <form method="POST" action="{{ route('topics.destroy', $topic['id']) }}" onsubmit="return confirm('Hapus topik ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100 transition-colors">
                                Hapus Topik
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <!-- Daftar Sub-tugas -->
        <section class="space-y-3" aria-label="Daftar sub-tugas">
            @forelse ($tasks as $task)
                <x-task-row :task="$task" />
            @empty
                <x-empty-state title="Belum ada sub-tugas" description="Tambahkan sub-tugas untuk mulai belajar.">
                    <button type="button"
                            @click="addTaskOpen = true"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        Tambah Sub-tugas
                    </button>
                </x-empty-state>
            @endforelse
        </section>

        <!-- Modal Tambah Sub-tugas -->
        <div x-show="addTaskOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true">
            <div @click.away="addTaskOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Tambah Sub-tugas</h3>
                <form method="POST" action="{{ route('tasks.store', $topic['id']) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="new-subtask-title" class="block text-sm font-semibold text-slate-800">Judul sub-tugas</label>
                        <input id="new-subtask-title"
                               name="title"
                               type="text"
                               required
                               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addTaskOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Buang Progres (sub-tugas dijeda / autopause) -->
        <div x-show="discardOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true">
            <div @click.away="discardOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Buang progres sesi?</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Progres sesi dijeda terakhir pada <strong x-text="discardTaskTitle" class="text-slate-900"></strong> akan dibuang.
                </p>
                <form method="POST" :action="'/tasks/' + discardTaskId + '/discard-progress'" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    @csrf
                    <button type="button" @click="discardOpen = false" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Buang</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
