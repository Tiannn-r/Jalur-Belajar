<x-app-layout>
    <x-slot name="title">Catatan</x-slot>

    <div class="rounded-2xl border border-slate-200/90 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Catatan</h1>

            <form method="GET" action="{{ route('notes.index') }}" class="flex w-full gap-2 sm:w-80">
                <label for="search-notes" class="sr-only">Cari catatan</label>
                <input id="search-notes"
                       name="q"
                       type="search"
                       value="{{ $search }}"
                       placeholder="Cari catatan"
                       class="block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                <button type="submit"
                        class="inline-flex min-h-[44px] shrink-0 items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                    Cari
                </button>
            </form>
        </div>

        <div class="space-y-4 px-5 py-6 sm:px-7">
            @forelse ($notes as $note)
                <article class="rounded-2xl border border-slate-200/90 bg-white p-5 hover:border-brand-400 transition-colors">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <a href="{{ route('topics.show', $note->topic_id) }}"
                               class="text-base font-bold text-slate-900 hover:text-brand-700">
                                {{ $note->topic?->title ?? 'Topik' }}
                            </a>
                            <p class="text-xs font-medium text-slate-600">
                                {{ $note->topic?->stage?->goal?->title ?? '' }}
                            </p>
                        </div>
                        <span class="text-xs font-medium text-slate-600">
                            {{ $note->updated_at?->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    </div>

                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-800">
                        {{ $note->body }}
                    </p>

                    <div class="mt-4">
                        <a href="{{ route('topics.show', $note->topic_id) }}"
                           class="inline-flex min-h-[40px] items-center text-xs font-semibold text-brand-700 hover:underline">
                            Buka Topik
                        </a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">Tidak ada catatan.</p>
                </div>
            @endforelse

            @if (method_exists($notes, 'links') && $notes->hasPages())
                <div class="pt-4">
                    {{ $notes->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
