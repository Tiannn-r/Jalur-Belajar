@if (session('success') || session('error') || session('info'))
    @php
        $type = session('error') ? 'error' : (session('success') ? 'success' : 'info');
        $message = session('error') ?? session('success') ?? session('info');
        $styles = match ($type) {
            'error' => 'border-rose-200 bg-rose-50 text-rose-900',
            'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            default => 'border-blue-200 bg-blue-50 text-blue-900',
        };
    @endphp

    <div x-data="{ show: true }"
         x-show="show"
         class="mb-4 flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm {{ $styles }}"
         role="status">
        <span>{{ $message }}</span>
        <button type="button"
                @click="show = false"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg hover:bg-black/5"
                aria-label="Tutup">
            &times;
        </button>
    </div>
@endif
