<x-app-layout>
    <x-slot name="title">Roadmap</x-slot>

    <div x-data="{ deleteModalOpen: false, deleteGoalId: null, deleteTargetTitle: '' }"
         class="rounded-2xl border border-slate-200/90 bg-white shadow-sm">
        <!-- Header Panel -->
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <circle cx="12" cy="12" r="5" />
                        <circle cx="12" cy="12" r="1.5" fill="currentColor" />
                    </svg>
                </span>
                <h1 class="text-xl font-bold tracking-tight text-brand-700">Roadmap</h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('import.index') }}"
                   class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    <svg class="h-4 w-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Import</span>
                </a>

                <a href="{{ route('goals.create') }}"
                   class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v7M8.5 12h7" />
                    </svg>
                    <span>Tambah Tujuan</span>
                </a>
            </div>
        </div>

        <!-- Filter & Daftar Tujuan -->
        <div class="px-5 py-6 sm:px-7">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-base font-bold text-slate-900">Tujuan Belajar</h2>

                <div class="flex flex-wrap gap-2">
                    @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'ditunda' => 'Ditunda', 'selesai' => 'Selesai', 'diarsipkan' => 'Diarsipkan'] as $value => $label)
                        <a href="{{ route('goals.index', $value === 'semua' ? [] : ['status' => $value]) }}"
                           class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors {{ $currentStatus === $value ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 space-y-4">
                @forelse ($goals as $goal)
                    <article class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white transition-colors hover:border-brand-400">
                        <span class="absolute inset-y-0 left-0 w-1.5 {{ $goal->status === 'aktif' ? 'bg-brand-400' : 'bg-slate-300' }}" aria-hidden="true"></span>

                        <div class="flex flex-col gap-4 p-5 pl-6 sm:flex-row sm:items-center sm:gap-5">
                            <a href="{{ route('goals.show', $goal) }}"
                               class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $goal->status === 'aktif' ? 'from-brand-600 to-brand-400' : 'from-slate-800 to-slate-600' }} text-xl font-bold tracking-tight text-white">
                                {{ $goal->icon_text ?? mb_strtoupper(mb_substr($goal->title, 0, 2)) }}
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <a href="{{ route('goals.show', $goal) }}"
                                           class="text-base font-bold text-slate-900 hover:text-brand-700 sm:text-lg">
                                            {{ $goal->title }}
                                        </a>
                                        <x-status-badge :status="$goal->status" />
                                    </div>

                                    <button type="button"
                                            @click="deleteGoalId = {{ $goal->id }}; deleteTargetTitle = @js($goal->title); deleteModalOpen = true"
                                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors"
                                            aria-label="Hapus {{ $goal->title }}">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>

                                <x-progress-bar :percent="$goal->progress_percent" class="mt-3" />

                                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="text-left sm:flex-1 sm:text-center tabular-nums">
                                        <p class="text-sm font-bold text-brand-700">{{ $goal->progress_percent }}% selesai</p>
                                        <p class="text-xs text-slate-600">{{ $goal->completed_topics_count }} dari {{ $goal->topics_count }} topik</p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($goal->status !== 'aktif')
                                            <form method="POST" action="{{ route('goals.status', $goal) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="aktif" />
                                                <button type="submit"
                                                        class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-50 transition-colors">
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('goals.show', $goal) }}"
                                           class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition-colors">
                                            Buka
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-800">Belum ada tujuan.</p>
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <a href="{{ route('goals.create') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                                Tambah Tujuan
                            </a>
                            <a href="{{ route('import.index') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                Import
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if (method_exists($goals, 'links') && $goals->hasPages())
                <div class="mt-6">
                    {{ $goals->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Hapus dengan opsi Arsipkan -->
        <div x-show="deleteModalOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true">
            <div @click.away="deleteModalOpen = false"
                 class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus tujuan?</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Roadmap <strong x-text="deleteTargetTitle" class="text-slate-900"></strong> ikut dihapus. Pilih arsip bila masih ingin menyimpannya.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button"
                            @click="deleteModalOpen = false"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Batal
                    </button>

                    <form method="POST" :action="'/goals/' + deleteGoalId + '/status'">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="diarsipkan" />
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                            Arsipkan
                        </button>
                    </form>

                    <form method="POST" :action="'/goals/' + deleteGoalId">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
