@props(['title' => 'Siswa'])

@php
    $tabs = [
        ['route' => 'siswa.beranda', 'pola' => 'siswa.beranda', 'teks' => 'Beranda', 'ikon' => 'M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z'],
        ['route' => 'siswa.nilai.index', 'pola' => 'siswa.nilai.*', 'teks' => 'Nilai', 'ikon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 12h6m-6 4h4'],
        ['route' => 'siswa.peringkat.index', 'pola' => 'siswa.peringkat.*', 'teks' => 'Peringkat', 'ikon' => 'M8 20V10m4 10V4m4 16v-6'],
        ['route' => 'siswa.snbp.index', 'pola' => 'siswa.snbp.*', 'teks' => 'SNBP', 'ikon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0v6m-6-3v3a6 6 0 0012 0v-3'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('components.layouts.partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-kertas text-teks antialiased pb-24 lg:pb-10">
    <header class="sticky top-0 z-30 bg-tinta/95 backdrop-blur-md text-white shadow-sm">
        <div class="max-w-[960px] mx-auto px-4 h-14 sm:h-15 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('siswa.beranda') }}" class="flex items-center gap-2 shrink-0">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-kunyit text-teks font-judul font-bold text-sm shrink-0">N</span>
                    <span class="font-judul font-bold text-sm sm:text-base whitespace-nowrap">Nilaiku</span>
                    <span class="text-[11px] px-1.5 py-0.5 rounded-full bg-white/15 text-white/85 font-medium tabular-nums">v{{ config('app.version') }}</span>
                </a>
                <nav class="hidden lg:flex items-center gap-1 text-sm">
                    @foreach ($tabs as $tab)
                        @php $aktif = request()->routeIs($tab['pola']); @endphp
                        <a href="{{ route($tab['route']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[10px] transition {{ $aktif ? 'bg-white/20 font-semibold text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="h-4 w-4 {{ $aktif ? 'text-kunyit' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['ikon'] }}"/></svg>
                            <span>{{ $tab['teks'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
            <div class="flex items-center gap-3 sm:gap-4 text-xs sm:text-sm shrink-0 whitespace-nowrap">
                <a href="{{ route('password.ganti') }}" class="min-h-[44px] inline-flex items-center text-white/85 hover:text-white">Kata sandi</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-[44px] inline-flex items-center text-white/85 hover:text-white cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-[960px] mx-auto px-4 py-6 sm:py-8">
        <x-toast />
        {{ $slot }}
    </main>

    {{-- Bilah bawah 4 tab untuk HP (Design.md bagian 3) --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-permukaan/95 backdrop-blur-md border-t border-garis shadow-[0_-6px_20px_rgba(14,59,67,0.08)] pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
        <div class="grid grid-cols-4 h-16 max-w-[540px] mx-auto px-1">
            @foreach ($tabs as $tab)
                @php $aktif = request()->routeIs($tab['pola']); @endphp
                <a href="{{ route($tab['route']) }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] sm:text-xs transition {{ $aktif ? 'text-tinta font-bold' : 'text-teks-redup font-medium' }}">
                    <span class="flex items-center justify-center px-3.5 py-1 rounded-full transition-colors {{ $aktif ? 'bg-tinta/10 text-tinta' : '' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $aktif ? '2.2' : '1.7' }}" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['ikon'] }}"/>
                        </svg>
                    </span>
                    <span>{{ $tab['teks'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    <x-dialog-konfirmasi />
</body>
</html>
