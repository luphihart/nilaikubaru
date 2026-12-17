@props([
    'jenis' => 'utama',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[42px] px-4 py-2.5 text-sm sm:text-base font-medium rounded-[10px] transition-all duration-150 cursor-pointer active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100';

    $varian = match ($jenis) {
        'sekunder' => 'border border-tinta/30 text-tinta bg-permukaan shadow-xs hover:border-tinta hover:bg-kertas/80',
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
