@props(['stage', 'goalId', 'iteration' => 1])

<div x-data="{ open: true }" class="rounded-2xl border border-slate-200/90 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <button type="button"
                @click="open = ! open"
                class="flex min-h-[44px] items-center gap-3 text-left">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700 tabular-nums">
                {{ $iteration }}
            </span>
            <h2 class="text-base font-bold text-slate-900">{{ $stage['title'] }}</h2>
            @if (! empty($stage['is_completed']))
                <x-status-badge status="selesai" />
            @endif
            @if (! empty($stage['has_locked_items']))
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Terkunci</span>
            @endif
        </button>

        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 tabular-nums">
                {{ $stage['completed_topics_count'] }}/{{ $stage['topics_count'] }}
            </span>

            <div class="inline-flex overflow-hidden rounded-xl border border-slate-300 bg-white">
                <form method="POST" action="{{ route('stages.reorder', $goalId) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="stage_id" value="{{ $stage['id'] }}" />
                    <input type="hidden" name="direction" value="up" />
                    <button type="submit"
                            class="inline-flex h-10 w-10 items-center justify-center text-sm text-slate-700 hover:bg-slate-50"
                            aria-label="Naikkan urutan tahap">&uarr;</button>
                </form>
                <form method="POST" action="{{ route('stages.reorder', $goalId) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="stage_id" value="{{ $stage['id'] }}" />
                    <input type="hidden" name="direction" value="down" />
                    <button type="submit"
                            class="inline-flex h-10 w-10 items-center justify-center border-l border-slate-300 text-sm text-slate-700 hover:bg-slate-50"
                            aria-label="Turunkan urutan tahap">&darr;</button>
                </form>
            </div>

            <button type="button"
                    @click="$dispatch('open-add-topic', { stageId: {{ $stage['id'] }}, stageTitle: @js($stage['title']) })"
                    class="inline-flex min-h-[40px] items-center rounded-xl bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 transition-colors">
                Tambah Topik
            </button>

            @if (empty($stage['has_locked_items']))
                <form method="POST" action="{{ route('stages.destroy', $stage['id']) }}" onsubmit="return confirm('Hapus tahap ini beserta seluruh topiknya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100"
                            aria-label="Hapus tahap {{ $stage['title'] }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div x-show="open" class="px-5 py-4 sm:px-6">
        <ol class="relative ml-2.5 space-y-3 border-l-2 border-slate-200">
            @forelse ($stage['topics'] as $topic)
                <x-topic-card :topic="$topic" />
            @empty
                <li class="pl-6 text-sm text-slate-600">Belum ada topik.</li>
            @endforelse
        </ol>
    </div>
</div>
