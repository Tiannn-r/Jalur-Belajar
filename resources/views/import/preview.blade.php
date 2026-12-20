<x-app-layout>
    <x-slot name="title">Pratinjau Import</x-slot>

    @php
        $hasErrors = ! empty($preview['errors']);
    @endphp

    <div x-data="{ targetMode: 'new' }" class="space-y-6">
        <a href="{{ route('import.index') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
            Kembali
        </a>

        @if (! empty($isSuccessPreview))
            <section class="rounded-2xl border border-emerald-200 bg-white px-6 py-10 text-center shadow-sm sm:p-12">
                <h1 class="text-xl font-bold text-slate-900">Import selesai</h1>
                <p class="mt-2 text-sm text-slate-600 tabular-nums">
                    {{ $preview['summary']['stages'] }} tahap, {{ $preview['summary']['topics'] }} topik, {{ $preview['summary']['tasks'] }} sub-tugas.
                </p>
                <div class="mt-6 flex flex-col items-center justify-center gap-2 sm:flex-row">
                    <a href="{{ route('goals.show', 1) }}" class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        Buka Roadmap
                    </a>
                    <button type="button" @click="$dispatch('mock-toast', { message: 'Import diurungkan (pratinjau UI).' })"
                            class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Urungkan
                    </button>
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8 space-y-6">
                <ol class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                    <li class="rounded-xl bg-emerald-50 px-3 py-2 font-semibold text-emerald-800">1. Sumber</li>
                    <li class="rounded-xl bg-emerald-50 px-3 py-2 font-semibold text-emerald-800">2. Data</li>
                    <li class="rounded-xl bg-brand-50 px-3 py-2 font-semibold text-brand-700 ring-1 ring-brand-200">3. Pratinjau</li>
                    <li class="rounded-xl bg-slate-100 px-3 py-2 font-medium text-slate-600">4. Simpan</li>
                </ol>

                <h1 class="text-xl font-bold tracking-tight text-slate-900">Pratinjau Import</h1>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 tabular-nums">
                    <div class="rounded-xl bg-slate-50 p-3.5 text-center">
                        <p class="text-xl font-bold text-slate-900">{{ $preview['summary']['stages'] }}</p>
                        <p class="text-xs font-medium text-slate-600">Tahap</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3.5 text-center">
                        <p class="text-xl font-bold text-slate-900">{{ $preview['summary']['topics'] }}</p>
                        <p class="text-xs font-medium text-slate-600">Topik</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3.5 text-center">
                        <p class="text-xl font-bold text-slate-900">{{ $preview['summary']['tasks'] }}</p>
                        <p class="text-xs font-medium text-slate-600">Sub-tugas</p>
                    </div>
                    <div class="rounded-xl {{ $hasErrors ? 'bg-rose-50' : 'bg-amber-50' }} p-3.5 text-center">
                        <p class="text-xl font-bold {{ $hasErrors ? 'text-rose-800' : 'text-amber-800' }}">
                            {{ $hasErrors ? $preview['summary']['errors'] : $preview['summary']['warnings'] }}
                        </p>
                        <p class="text-xs font-medium {{ $hasErrors ? 'text-rose-800' : 'text-amber-800' }}">
                            {{ $hasErrors ? 'Kesalahan' : 'Peringatan' }}
                        </p>
                    </div>
                </div>

                @if ($hasErrors)
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900" role="alert">
                        <p class="font-semibold">Perbaiki kesalahan berikut sebelum mengimpor:</p>
                        <ul class="mt-1.5 list-disc pl-5 space-y-1">
                            @foreach ($preview['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($preview['warnings']))
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($preview['warnings'] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex min-h-[40px] cursor-pointer items-center gap-2">
                            <input type="radio" x-model="targetMode" value="new" class="h-4 w-4 text-brand-600 focus:ring-brand-600" />
                            <span class="font-semibold text-slate-800">Tujuan baru</span>
                        </label>
                        <label class="inline-flex min-h-[40px] cursor-pointer items-center gap-2">
                            <input type="radio" x-model="targetMode" value="existing" class="h-4 w-4 text-brand-600 focus:ring-brand-600" />
                            <span class="font-semibold text-slate-800">Gabung tujuan ada</span>
                        </label>
                    </div>

                    <div x-show="targetMode === 'new'" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Judul tujuan</label>
                            <input type="text" value="{{ $preview['goal_title'] }}" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Tanggal mulai</label>
                            <input type="date" value="{{ $preview['start_date'] }}" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div x-show="targetMode === 'existing'" style="display: none;">
                        <label class="block text-xs font-semibold text-slate-700">Pilih tujuan</label>
                        <select class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                            @foreach ($goals as $goal)
                                <option value="{{ $goal['id'] }}">{{ $goal['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach ($preview['items'] as $stage)
                        <div x-data="{ open: true }" class="rounded-xl border border-slate-200 bg-white">
                            <button type="button" @click="open = ! open" class="flex min-h-[48px] w-full items-center justify-between px-4 py-3 text-left">
                                <span class="text-sm font-bold text-slate-900">{{ $stage['title'] }}</span>
                                <span class="text-xs font-semibold text-slate-600 tabular-nums">{{ count($stage['topics']) }} topik</span>
                            </button>
                            <div x-show="open" class="border-t border-slate-100 px-4 py-3 space-y-2.5">
                                @foreach ($stage['topics'] as $topic)
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-semibold text-slate-900">{{ $topic['title'] }}</span>
                                            <x-status-badge :status="$topic['status']" />
                                        </div>
                                        @if (! empty($topic['tasks']))
                                            <ul class="mt-2 list-disc pl-5 text-xs text-slate-700 space-y-0.5">
                                                @foreach ($topic['tasks'] as $taskTitle)
                                                    <li>{{ $taskTitle }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <a href="{{ route('import.index') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Ubah
                    </a>
                    @if ($hasErrors)
                        <button type="button" disabled class="inline-flex min-h-[44px] cursor-not-allowed items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white opacity-50">
                            Import
                        </button>
                    @else
                        <a href="{{ route('import.preview', ['done' => 1]) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                            Import
                        </a>
                    @endif
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
