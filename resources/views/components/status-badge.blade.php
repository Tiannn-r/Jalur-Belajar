@props(['status' => 'belum'])

@php
$map = [
    'belum' => ['label' => 'Belum', 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    'belum mulai' => ['label' => 'Belum mulai', 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    'dijeda' => ['label' => 'Dijeda', 'class' => 'bg-amber-50 text-amber-900 ring-amber-200'],
    'sedang' => ['label' => 'Sedang', 'class' => 'bg-blue-50 text-blue-800 ring-blue-200'],
    'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
    'aktif' => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
    'ditunda' => ['label' => 'Ditunda', 'class' => 'bg-amber-50 text-amber-900 ring-amber-200'],
    'diarsipkan' => ['label' => 'Diarsipkan', 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    'menyala' => ['label' => 'Menyala hari ini', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
    'belum menyala' => ['label' => 'Belum menyala hari ini', 'class' => 'bg-amber-50 text-amber-900 ring-amber-200'],
    'istirahat' => ['label' => 'Hari istirahat', 'class' => 'bg-sky-50 text-sky-800 ring-sky-200'],
    'putus' => ['label' => 'Streak putus', 'class' => 'bg-rose-50 text-rose-800 ring-rose-200'],
];

$key = strtolower((string) $status);
$item = $map[$key] ?? ['label' => ucfirst($key), 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.$item['class']]) }}>
    {{ $item['label'] }}
</span>
