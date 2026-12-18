@props([
    'percent' => 0,
    'size' => 'md',
])

@php
$safePercent = max(0, min(100, (int) $percent));
$height = match ($size) {
    'sm' => 'h-1.5',
    'lg' => 'h-2.5',
    default => 'h-2',
};
@endphp

<div {{ $attributes->merge(['class' => 'w-full overflow-hidden rounded-full bg-slate-200 '.$height]) }}
     role="progressbar"
     aria-valuenow="{{ $safePercent }}"
     aria-valuemin="0"
     aria-valuemax="100">
    <div class="h-full rounded-full bg-emerald-600 transition-all duration-300"
         style="width: {{ $safePercent }}%"></div>
</div>
