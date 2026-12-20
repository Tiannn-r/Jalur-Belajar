@props([
    'stage' => 'telur',
    'mood' => 'menunggu',
    'label' => 'Pet belajar',
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'h-16 w-16',
        'lg' => 'h-32 w-32 sm:h-36 sm:w-36',
        default => 'h-24 w-24',
    };

    $bgClass = match ($mood) {
        'ceria' => 'bg-gradient-to-br from-amber-50 to-brand-50 ring-brand-200',
        'tidur' => 'bg-gradient-to-br from-sky-50 to-indigo-50 ring-sky-200',
        'sedih' => 'bg-gradient-to-br from-slate-100 to-slate-50 ring-slate-200',
        default => 'bg-gradient-to-br from-slate-50 to-amber-50/50 ring-slate-200',
    };

    $bodyFill = match ($stage) {
        'anak' => '#F4A261',
        'remaja' => '#E76F51',
        'dewasa' => '#C25F5B',
        'legendaris' => '#B84A45',
        default => '#FDE8D7',
    };

    $accentFill = match ($stage) {
        'legendaris' => '#F59E0B',
        'dewasa' => '#FBBF24',
        default => '#F97316',
    };
@endphp

{{-- Komponen Pet SVG/CSS murni (5 tahap x 4 suasana) tanpa gambar eksternal --}}
<div {{ $attributes->merge(['class' => "relative inline-flex shrink-0 items-center justify-center rounded-3xl ring-1 {$bgClass} {$sizeClass}"]) }}
     role="img"
     aria-label="{{ $label }}">
    <svg viewBox="0 0 120 120" class="h-full w-full p-2" aria-hidden="true">
        {{-- Halo emas khusus tahap legendaris --}}
        @if ($stage === 'legendaris')
            <ellipse cx="60" cy="20" rx="22" ry="6" fill="none" stroke="#F59E0B" stroke-width="3.5" />
            <circle cx="24" cy="30" r="3" fill="#F59E0B" />
            <circle cx="96" cy="28" r="2.5" fill="#F59E0B" />
        @endif

        {{-- Mahkota kecil untuk tahap dewasa --}}
        @if ($stage === 'dewasa')
            <path d="M44 30 L50 18 L60 26 L70 18 L76 30 Z" fill="#F59E0B" stroke="#92400E" stroke-width="1.5" stroke-linejoin="round" />
        @endif

        {{-- Api menyala ketika suasana ceria --}}
        @if ($mood === 'ceria')
            <g class="animate-pulse">
                <path d="M96 42 C104 34, 102 22, 95 16 C93 24, 88 26, 89 35 C89 40, 92 43, 96 42 Z" fill="#F97316" />
                <path d="M95 40 C99 36, 98 29, 95 25 C93 29, 91 32, 92 37 C92 39, 93 40, 95 40 Z" fill="#FDE047" />
            </g>
        @endif

        {{-- Simbol Zzz ketika suasana tidur (hari istirahat) --}}
        @if ($mood === 'tidur')
            <text x="84" y="30" font-size="12" font-weight="700" fill="#0369A1">Z</text>
            <text x="95" y="21" font-size="9" font-weight="700" fill="#0284C7">z</text>
        @endif

        {{-- Bentuk tubuh sesuai 5 tahap --}}
        @if ($stage === 'telur')
            <path d="M60 24 C40 24, 30 52, 32 76 C34 94, 46 102, 60 102 C74 102, 86 94, 88 76 C90 52, 80 24, 60 24 Z"
                  fill="{{ $bodyFill }}" stroke="#B84A45" stroke-width="2.5" />
            <path d="M41 56 L51 62 L60 54 L69 62 L79 56" fill="none" stroke="#C25F5B" stroke-width="2" stroke-linecap="round" />
        @else
            {{-- Sayap/ekor untuk dewasa & legendaris --}}
            @if (in_array($stage, ['dewasa', 'legendaris'], true))
                <path d="M26 68 C14 58, 14 44, 28 48 C24 56, 26 62, 32 68 Z" fill="{{ $accentFill }}" opacity="0.85" />
                <path d="M94 68 C106 58, 106 44, 92 48 C96 56, 94 62, 88 68 Z" fill="{{ $accentFill }}" opacity="0.85" />
            @endif

            {{-- Telinga untuk anak, remaja, dewasa, legendaris --}}
            <path d="M38 46 L32 24 L50 36 Z" fill="{{ $bodyFill }}" stroke="#7C2D12" stroke-width="2" stroke-linejoin="round" />
            <path d="M82 46 L88 24 L70 36 Z" fill="{{ $bodyFill }}" stroke="#7C2D12" stroke-width="2" stroke-linejoin="round" />

            {{-- Badan utama --}}
            <ellipse cx="60" cy="68" rx="30" ry="28" fill="{{ $bodyFill }}" stroke="#7C2D12" stroke-width="2.2" />
            {{-- Perut hangat --}}
            <ellipse cx="60" cy="76" rx="18" ry="15" fill="#FFF7ED" />

            {{-- Syal belajar untuk remaja ke atas --}}
            @if (in_array($stage, ['remaja', 'dewasa', 'legendaris'], true))
                <path d="M36 74 Q60 84 84 74 L82 81 Q60 91 38 81 Z" fill="#1E293B" />
            @endif
        @endif

        {{-- Ekspresi wajah sesuai 4 suasana --}}
        @if ($mood === 'ceria')
            <circle cx="48" cy="60" r="4" fill="#0F172A" />
            <circle cx="49.5" cy="58.5" r="1.3" fill="#FFFFFF" />
            <circle cx="72" cy="60" r="4" fill="#0F172A" />
            <circle cx="73.5" cy="58.5" r="1.3" fill="#FFFFFF" />
            <path d="M53 69 Q60 76 67 69" fill="none" stroke="#0F172A" stroke-width="2.5" stroke-linecap="round" />
            <circle cx="40" cy="66" r="3" fill="#FDA4AF" opacity="0.7" />
            <circle cx="80" cy="66" r="3" fill="#FDA4AF" opacity="0.7" />
        @elseif ($mood === 'tidur')
            <path d="M43 61 Q48 65 53 61" fill="none" stroke="#0F172A" stroke-width="2.5" stroke-linecap="round" />
            <path d="M67 61 Q72 65 77 61" fill="none" stroke="#0F172A" stroke-width="2.5" stroke-linecap="round" />
            <ellipse cx="60" cy="71" rx="3" ry="2.2" fill="#0F172A" />
        @elseif ($mood === 'sedih')
            <circle cx="48" cy="62" r="3.5" fill="#0F172A" />
            <circle cx="72" cy="62" r="3.5" fill="#0F172A" />
            <path d="M53 74 Q60 68 67 74" fill="none" stroke="#0F172A" stroke-width="2.3" stroke-linecap="round" />
            <path d="M77 66 C79 69, 79 72, 77 72 C75 72, 75 69, 77 66 Z" fill="#38BDF8" />
        @else
            {{-- menunggu / mengantuk --}}
            <path d="M44 60 L53 60" stroke="#0F172A" stroke-width="2.8" stroke-linecap="round" />
            <path d="M67 60 L76 60" stroke="#0F172A" stroke-width="2.8" stroke-linecap="round" />
            <path d="M55 71 L65 71" stroke="#0F172A" stroke-width="2.2" stroke-linecap="round" />
        @endif
    </svg>
</div>
