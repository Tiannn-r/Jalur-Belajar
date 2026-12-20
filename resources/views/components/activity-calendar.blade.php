@props(['weeks' => []])

<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">Kalender 12 Minggu</h2>
        <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-emerald-600" aria-hidden="true"></span> Menyala
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-sky-500" aria-hidden="true"></span> Istirahat
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-slate-200" aria-hidden="true"></span> Kosong
            </span>
        </div>
    </div>

    <div class="overflow-x-auto pb-1">
        <div class="grid min-w-[300px] grid-cols-12 gap-1.5" role="grid" aria-label="Kalender aktivitas belajar 12 minggu">
            @foreach ($weeks as $week)
                <div class="grid grid-rows-7 gap-1.5" role="row">
                    @foreach ($week as $day)
                        @php
                            $cellColor = match ($day['state']) {
                                'lit' => 'bg-emerald-600',
                                'rest' => 'bg-sky-500',
                                default => 'bg-slate-200',
                            };
                            $titleText = match ($day['state']) {
                                'lit' => "{$day['label']}: Menyala ({$day['tasks_completed']} sub-tugas, {$day['minutes']} menit)",
                                'rest' => "{$day['label']}: Hari istirahat",
                                default => "{$day['label']}: Kosong",
                            };
                        @endphp
                        <span title="{{ $titleText }}"
                              aria-label="{{ $titleText }}"
                              class="block aspect-square w-full rounded {{ $cellColor }}"></span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</div>
