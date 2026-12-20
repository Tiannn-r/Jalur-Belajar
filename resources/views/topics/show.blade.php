<x-app-layout>
    <x-slot name="title">{{ $topic['title'] }}</x-slot>

    {{-- Sesuai aturan A2 & A3: Detail Topik hanya menampilkan daftar sub-tugas topik itu --}}
    <div x-data="{
            addTaskOpen: false,
            discardOpen: false,
            discardTaskTitle: '',
            newTaskTitle: ''
        }"
         @open-discard-progress.window="discardTaskTitle = $event.detail.title; discardOpen = true"
         class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('goals.index') }}" class="hover:text-slate-900">Roadmap</a>
            <span>/</span>
            <a href="{{ route('goals.show', $topic['goal']['id']) }}" class="hover:text-slate-900">{{ $topic['goal']['title'] }}</a>
            <span>/</span>
            <span class="text-slate-800">{{ $topic['stage']['title'] }}</span>
        </nav>

        @if (! empty($mockError))
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="alert">
                <p class="text-sm font-medium text-amber-900">{{ $mockError }}</p>
                @if (! empty($active_session_task_id))
                    <a href="{{ route('focus.show', $active_session_task_id) }}"
                       class="inline-flex min-h-[40px] shrink-0 items-center justify-center rounded-xl bg-amber-800 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-900">
                        Buka Sesi Aktif
                    </a>
                @endif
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

                <button type="button"
                        @click="addTaskOpen = true"
                        class="w-full sm:w-auto inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    Tambah Sub-tugas
                </button>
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
                <form @submit.prevent="addTaskOpen = false; newTaskTitle = ''; $dispatch('mock-toast', { message: 'Sub-tugas ditambahkan (pratinjau UI).' })"
                      class="mt-4 space-y-4">
                    <div>
                        <label for="new-subtask-title" class="block text-sm font-semibold text-slate-800">Judul sub-tugas</label>
                        <input id="new-subtask-title"
                               type="text"
                               required
                               x-model="newTaskTitle"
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
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="discardOpen = false" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                    <button type="button" @click="discardOpen = false; $dispatch('mock-toast', { message: 'Progres sesi dijeda dibuang (pratinjau UI).' })" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Buang</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
