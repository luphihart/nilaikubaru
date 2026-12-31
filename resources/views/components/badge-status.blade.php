@props(['status' => 'netral', 'teks' => null])

@php
    $config = match ($status) {
        'eligible', 'sukses', 'aktif' => ['bg' => 'bg-sukses-lembut text-sukses border-sukses/20', 'ikon' => 'check', 'default' => 'Aktif'],
        'cadangan' => ['bg' => 'bg-peringatan-lembut text-peringatan border-peringatan/20', 'ikon' => 'clock', 'default' => 'Cadangan'],
        'peringatan', 'belum_lengkap' => ['bg' => 'bg-peringatan-lembut text-peringatan border-peringatan/20', 'ikon' => 'alert', 'default' => 'Perhatian'],
        'gagal', 'bahaya', 'nonaktif_bahaya' => ['bg' => 'bg-bahaya-lembut text-bahaya border-bahaya/20', 'ikon' => 'x', 'default' => 'Gagal'],
        'info' => ['bg' => 'bg-info-lembut text-info border-info/20', 'ikon' => 'dot', 'default' => 'Info'],
        'belum_dibuka' => ['bg' => 'bg-kertas text-teks-redup border-garis', 'ikon' => 'lock', 'default' => 'Belum dibuka'],
        'nonaktif' => ['bg' => 'bg-kertas text-teks-redup border-garis', 'ikon' => 'dot', 'default' => 'Nonaktif'],
        default => ['bg' => 'bg-kertas text-teks-redup border-garis', 'ikon' => 'dot', 'default' => 'Info'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-3 py-1 rounded-full border text-xs font-semibold leading-none {$config['bg']}"]) }}>
    @if ($config['ikon'] === 'check')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.5 3.5L15 7"/></svg>
    @elseif ($config['ikon'] === 'clock')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path stroke-linecap="round" d="M10 6.5V10l2.5 1.5"/></svg>
    @elseif ($config['ikon'] === 'alert')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path stroke-linecap="round" d="M10 6.5v4m0 3h.01"/></svg>
    @elseif ($config['ikon'] === 'x')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l8 8m0-8l-8 8"/></svg>
    @elseif ($config['ikon'] === 'lock')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4.5" y="9" width="11" height="7.5" rx="1.8"/><path stroke-linecap="round" d="M7 9V6.8a3 3 0 016 0V9"/></svg>
    @else
        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    <span>{{ $teks ?? ($slot->isEmpty() ? $config['default'] : $slot) }}</span>
</span>
