@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center']) }}>
    <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1.5 text-sm text-slate-600">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</section>
