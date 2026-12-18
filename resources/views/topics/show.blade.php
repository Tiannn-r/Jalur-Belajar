<x-app-layout>
    <x-slot name="title">{{ $topic->title }}</x-slot>

    <div class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('goals.index') }}" class="hover:text-slate-900">Roadmap</a>
            <span>/</span>
            <a href="{{ route('goals.show', $topic->stage->goal) }}" class="hover:text-slate-900">
                {{ $topic->stage->goal->title }}
            </a>
            <span>/</span>
            <span class="text-slate-800">{{ $topic->stage->title }}</span>
        </nav>

        <!-- Header Topik -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$topic->status" />
                        @if ($topic->difficulty)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ ucfirst($topic->difficulty) }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $topic->title }}</h1>

                    @if ($topic->description)
                        <p class="max-w-2xl text-sm text-slate-600">{{ $topic->description }}</p>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-medium text-slate-700 tabular-nums">
                        @if ($topic->estimated_hours)
                            <span class="rounded-md bg-slate-100 px-2.5 py-1">{{ (float) $topic->estimated_hours }} jam</span>
                        @endif
                        @if ($topic->due_date)
                            <span class="rounded-md bg-slate-100 px-2.5 py-1">
                                {{ $topic->due_date instanceof \DateTimeInterface ? $topic->due_date->translatedFormat('d M Y') : $topic->due_date }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex items-end gap-2 shrink-0">
                    <form method="POST" action="{{ route('topics.status', $topic) }}" class="w-full sm:w-44">
                        @csrf
                        @method('PATCH')
                        <label for="topic-status" class="block text-xs font-semibold text-slate-700">Status</label>
                        <select id="topic-status"
                                name="status"
                                onchange="this.form.submit()"
                                class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm font-semibold text-slate-900 focus:border-brand-600 focus:ring-brand-600">
                            <option value="belum mulai" @selected($topic->status === 'belum mulai')>Belum mulai</option>
                            <option value="sedang" @selected($topic->status === 'sedang')>Sedang</option>
                            <option value="selesai" @selected($topic->status === 'selesai')>Selesai</option>
                        </select>
                    </form>

                    <form method="POST" action="{{ route('topics.destroy', $topic) }}" onsubmit="return confirm('Hapus topik ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors"
                                aria-label="Hapus topik">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Saran selesai saat seluruh sub-tugas dicentang -->
            @if ($allTasksDone && $topic->status !== 'selesai')
                <div class="mt-5 flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-emerald-900">Semua sub-tugas selesai. Tandai topik selesai?</p>
                    <form method="POST" action="{{ route('topics.status', $topic) }}">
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
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Sub-tugas -->
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Sub-tugas</h2>
                    <span class="text-xs font-semibold text-slate-600 tabular-nums">
                        {{ $topic->tasks->where('is_done', true)->count() }}/{{ $topic->tasks->count() }}
                    </span>
                </div>

                <ul class="mt-4 space-y-2">
                    @forelse ($topic->tasks as $task)
                        <li class="flex min-h-[44px] items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2">
                            <form method="POST" action="{{ route('tasks.update', $task) }}" class="flex flex-1 items-center gap-3 min-w-0">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_done" value="{{ $task->is_done ? 0 : 1 }}" />
                                <input type="checkbox"
                                       @checked($task->is_done)
                                       onchange="this.form.submit()"
                                       aria-label="Tandai {{ $task->title }}"
                                       class="h-5 w-5 shrink-0 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-600" />
                                <span class="text-sm {{ $task->is_done ? 'line-through text-slate-500' : 'text-slate-900' }}">
                                    {{ $task->title }}
                                </span>
                            </form>

                            <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700"
                                        aria-label="Hapus {{ $task->title }}">&times;</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-sm text-slate-600">Belum ada sub-tugas.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('tasks.store', $topic) }}" class="mt-4 flex gap-2">
                    @csrf
                    <label for="new-task" class="sr-only">Sub-tugas baru</label>
                    <input id="new-task"
                           name="title"
                           type="text"
                           required
                           placeholder="Sub-tugas baru"
                           class="block min-h-[44px] flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    <button type="submit"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                        Tambah
                    </button>
                </form>
            </section>

            <!-- Sumber Belajar -->
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Sumber Belajar</h2>
                    <span class="text-xs font-semibold text-slate-600 tabular-nums">{{ $topic->resources->count() }}</span>
                </div>

                <ul class="mt-4 space-y-2.5">
                    @forelse ($topic->resources as $resource)
                        <li class="flex items-start justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <form method="POST" action="{{ route('resources.update', $resource) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_done" value="{{ $resource->is_done ? 0 : 1 }}" />
                                    <input type="checkbox"
                                           @checked($resource->is_done)
                                           onchange="this.form.submit()"
                                           aria-label="Tandai {{ $resource->title }} selesai"
                                           class="mt-0.5 h-5 w-5 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-600" />
                                </form>

                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold {{ $resource->is_done ? 'line-through text-slate-500' : 'text-slate-900' }}">
                                        {{ $resource->title }}
                                    </p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded bg-white px-2 py-0.5 font-medium text-slate-700 ring-1 ring-slate-200">{{ ucfirst($resource->type) }}</span>
                                        @if ($resource->url)
                                            <a href="{{ $resource->url }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="font-semibold text-brand-700 hover:underline">
                                                Buka tautan
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('resources.destroy', $resource) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700"
                                        aria-label="Hapus {{ $resource->title }}">&times;</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-sm text-slate-600">Belum ada sumber belajar.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('resources.store', $topic) }}" class="mt-4 space-y-2.5 border-t border-slate-100 pt-4">
                    @csrf
                    <input type="text"
                           name="title"
                           required
                           value="{{ old('title') }}"
                           aria-label="Judul materi"
                           placeholder="Judul materi"
                           class="block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <select name="type" aria-label="Jenis materi" class="min-h-[44px] rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 sm:w-32">
                            <option value="link">Link</option>
                            <option value="video">Video</option>
                            <option value="buku">Buku</option>
                            <option value="kursus">Kursus</option>
                            <option value="artikel">Artikel</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <input type="url"
                               name="url"
                               value="{{ old('url') }}"
                               aria-label="URL"
                               placeholder="https://..."
                               class="block min-h-[44px] flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        <button type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                            Simpan
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('url')" />
                </form>
            </section>
        </div>

        <!-- Catatan Belajar -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">Catatan</h2>

            <form method="POST" action="{{ route('notes.store', $topic) }}" class="mt-4 space-y-3">
                @csrf
                <label for="note-body" class="sr-only">Catatan</label>
                <textarea id="note-body"
                          name="body"
                          required
                          rows="4"
                          placeholder="Tulis catatan..."
                          class="block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" />
                <div class="flex justify-end">
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>

            <div class="mt-6 space-y-3">
                @forelse ($topic->notes as $note)
                    <article class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $note->body }}</p>
                            <form method="POST" action="{{ route('notes.destroy', $note) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700"
                                        aria-label="Hapus catatan">&times;</button>
                            </form>
                        </div>
                        <p class="mt-2 text-xs font-medium text-slate-600">
                            {{ $note->updated_at?->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </article>
                @empty
                    <p class="text-sm text-slate-600">Belum ada catatan.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
