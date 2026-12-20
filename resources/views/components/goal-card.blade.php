@props(['goal', 'showDelete' => true])

<article class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white transition-colors hover:border-brand-400">
    <span class="absolute inset-y-0 left-0 w-1.5 {{ $goal['status'] === 'aktif' ? 'bg-brand-400' : 'bg-slate-300' }}" aria-hidden="true"></span>

    <div class="flex flex-col gap-4 p-5 pl-6 sm:flex-row sm:items-center sm:gap-5">
        <a href="{{ route('goals.show', $goal['id']) }}"
           class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $goal['status'] === 'aktif' ? 'from-brand-600 to-brand-400' : 'from-slate-800 to-slate-600' }} text-lg font-bold tracking-tight text-white">
            {{ $goal['icon_text'] ?? mb_strtoupper(mb_substr($goal['title'], 0, 2)) }}
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <a href="{{ route('goals.show', $goal['id']) }}"
                       class="text-base font-bold text-slate-900 hover:text-brand-700 sm:text-lg">
                        {{ $goal['title'] }}
                    </a>
                    <x-status-badge :status="$goal['status']" />
                </div>

                @if ($showDelete)
                    <button type="button"
                            @click="$dispatch('open-delete-goal', { id: {{ $goal['id'] }}, title: @js($goal['title']) })"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors"
                            aria-label="Hapus {{ $goal['title'] }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                    </button>
                @endif
            </div>

            <x-progress-bar :percent="$goal['progress_percent']" class="mt-3" />

            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-0.5 tabular-nums">
                    <p class="text-sm font-bold text-brand-700">
                        {{ $goal['progress_percent'] }}% selesai · {{ $goal['completed_topics_count'] }}/{{ $goal['topics_count'] }} topik
                    </p>
                    @if (! empty($goal['next_topic']))
                        <p class="text-xs text-slate-600">
                            Berikutnya: <span class="font-semibold text-slate-800">{{ $goal['next_topic']['title'] }}</span>
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($goal['status'] !== 'aktif')
                        <form method="POST" action="{{ route('goals.status', $goal['id']) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="aktif" />
                            <button type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-50 transition-colors">
                                Aktifkan
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('goals.show', $goal['id']) }}"
                       class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition-colors">
                        Buka
                    </a>
                </div>
            </div>
        </div>
    </div>
</article>
