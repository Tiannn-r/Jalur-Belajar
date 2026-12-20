@props(['topic'])

@php
    $dotClass = match ($topic['status']) {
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
                    <a href="{{ route('topics.show', $topic['id']) }}"
                       class="text-sm font-bold text-slate-900 hover:text-brand-700 sm:text-base">
                        {{ $topic['title'] }}
                    </a>
                    <x-status-badge :status="$topic['status']" />
                    @if (! empty($topic['has_locked_items']))
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700" title="Memuat sub-tugas terkunci">
                            Terkunci
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 tabular-nums">
                    @if (! empty($topic['estimated_hours']))
                        <span class="rounded-md bg-slate-100 px-2 py-0.5">{{ $topic['estimated_hours'] }} jam</span>
                    @endif
                    @if (! empty($topic['due_date']))
                        <span class="rounded-md bg-slate-100 px-2 py-0.5">{{ $topic['due_date'] }}</span>
                    @endif
                    <span class="rounded-md bg-slate-100 px-2 py-0.5">
                        Sub-tugas {{ $topic['completed_tasks_count'] }}/{{ $topic['tasks_count'] }}
                    </span>
                </div>
            </div>

            {{-- Sesuai aturan A2: di halaman Roadmap hanya ada tombol Buka pada topik --}}
            <a href="{{ route('topics.show', $topic['id']) }}"
               class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition-colors">
                Buka
            </a>
        </div>
    </div>
</li>
