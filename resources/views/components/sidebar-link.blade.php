@props(['active' => false])

@php
$classes = $active
    ? 'group relative flex min-h-[44px] items-center gap-3 rounded-xl bg-indigo-50/90 px-3.5 py-2.5 text-sm font-semibold text-slate-900 transition-colors'
    : 'group relative flex min-h-[44px] items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if($active) aria-current="page" @endif>
    @if ($active)
        <span class="absolute left-0 top-2.5 bottom-2.5 w-1 rounded-r-full bg-slate-900" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</a>
