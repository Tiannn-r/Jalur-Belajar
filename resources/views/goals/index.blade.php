<x-app-layout>
    <x-slot name="title">Roadmap</x-slot>

    <div class="space-y-4">
        @if (! empty($mockError))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
                {{ $mockError }}
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200/90 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <h1 class="text-xl font-bold tracking-tight text-brand-700">Roadmap</h1>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('import.index') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                        Import
                    </a>
                    <a href="{{ route('goals.create') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Tambah Tujuan
                    </a>
                </div>
            </div>

            <div class="px-5 py-6 sm:px-7">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-bold text-slate-900">Tujuan Belajar</h2>

                    <div class="flex flex-wrap gap-2">
                        @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'ditunda' => 'Ditunda', 'selesai' => 'Selesai', 'diarsipkan' => 'Diarsipkan'] as $value => $label)
                            <a href="{{ route('goals.index', $value === 'semua' ? [] : ['status' => $value]) }}"
                               class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors {{ $currentStatus === $value ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    @forelse ($goals as $goal)
                        <x-goal-card :goal="$goal" />
                    @empty
                        <x-empty-state title="Belum ada tujuan" description="Buat tujuan pertama atau impor roadmap Anda.">
                            <a href="{{ route('goals.create') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                                Tambah Tujuan
                            </a>
                            <a href="{{ route('import.index') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                Import
                            </a>
                        </x-empty-state>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <x-confirm-delete-goal-modal />
</x-app-layout>
