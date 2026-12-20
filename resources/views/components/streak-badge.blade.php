@props(['badge'])

@php
    $unlocked = (bool) ($badge['unlocked'] ?? false);
@endphp

<div class="flex flex-col items-center justify-center rounded-2xl border p-4 text-center {{ $unlocked ? 'border-amber-200 bg-amber-50/70' : 'border-slate-200 bg-slate-50/70 opacity-70' }}">
    <span class="inline-flex h-11 w-11 items-center justify-center rounded-full text-sm font-bold tabular-nums {{ $unlocked ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-600' }}">
        {{ $badge['threshold_days'] }}
    </span>
    <p class="mt-2 text-xs font-bold {{ $unlocked ? 'text-slate-900' : 'text-slate-600' }}">
        {{ $badge['label'] }}
    </p>
    <p class="mt-0.5 text-[11px] font-medium {{ $unlocked ? 'text-amber-800' : 'text-slate-500' }}">
        {{ $unlocked ? ($badge['awarded_at'] ?? 'Diraih') : 'Terkunci' }}
    </p>
</div>
