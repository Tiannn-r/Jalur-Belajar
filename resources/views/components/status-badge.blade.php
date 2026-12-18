@props(['status' => 'belum mulai'])

@php
// Pemetaan warna status konsisten dengan kontras >= 4.5:1
$map = [
    'belum mulai' => ['label' => 'Belum mulai', 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    'sedang' => ['label' => 'Sedang', 'class' => 'bg-blue-50 text-blue-800 ring-blue-200'],
    'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
    'aktif' => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
    'ditunda' => ['label' => 'Ditunda', 'class' => 'bg-amber-50 text-amber-800 ring-amber-200'],
    'diarsipkan' => ['label' => 'Diarsipkan', 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
];

$key = strtolower((string) $status);
$item = $map[$key] ?? ['label' => ucfirst($key), 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.$item['class']]) }}>
    {{ $item['label'] }}
</span>
