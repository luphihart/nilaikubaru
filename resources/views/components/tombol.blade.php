@props([
    'jenis' => 'utama',
    'ukuran' => 'sedang',
    'type' => 'button',
    'href' => null,
])

@php
    $skala = match ($ukuran) {
        'kecil' => 'min-h-8 px-3 py-1 text-xs',
        'besar' => 'min-h-12 px-6 py-3 text-base',
        default => 'min-h-10 px-4 py-2 text-sm',
    };

    $base = "inline-flex items-center justify-center gap-2 {$skala} font-semibold rounded-[8px] transition-all duration-150 cursor-pointer active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-tinta/30 focus-visible:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100";

    $varian = match ($jenis) {
        'sekunder' => 'border border-garis text-tinta bg-permukaan shadow-xs hover:border-tinta/50 hover:bg-kertas',
        'bahaya' => 'bg-bahaya text-white shadow-xs hover:bg-bahaya/90 hover:shadow-sm',
        'teks' => 'text-tinta hover:bg-kertas',
        default => 'bg-tinta text-white shadow-xs hover:bg-tinta-gelap hover:shadow-sm',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$base $varian"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "$base $varian"]) }}>
        {{ $slot }}
    </button>
@endif
