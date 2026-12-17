@props(['title' => 'Guru BK'])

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
<body class="min-h-screen bg-kertas text-teks antialiased" x-data="{ menuHp: false }">
    <header class="sticky top-0 z-30 bg-tinta/95 backdrop-blur-md text-white shadow-sm">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 h-14 sm:h-15 flex items-center justify-between gap-4">
            <div class="flex items-center gap-5">
                <a href="{{ route('bk.beranda') }}" class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-kunyit text-teks font-judul font-bold text-sm">N</span>
                    <span class="font-judul font-bold text-base">Nilaiku</span>
                    <span class="text-[11px] px-1.5 py-0.5 rounded-full bg-white/15 text-white/85 font-medium tabular-nums">v{{ config('app.version') }}</span>
                </a>
                <nav class="hidden md:flex items-center gap-1 text-sm">
                    <a href="{{ route('bk.beranda') }}" class="px-3 py-1.5 rounded-[10px] transition {{ request()->routeIs('bk.beranda') ? 'bg-white/20 font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Beranda</a>
                    <a href="{{ route('bk.nilai.index') }}" class="px-3 py-1.5 rounded-[10px] transition {{ request()->routeIs('bk.nilai.*') ? 'bg-white/20 font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Nilai</a>
                    <a href="{{ route('bk.ranking.index') }}" class="px-3 py-1.5 rounded-[10px] transition {{ request()->routeIs('bk.ranking.*') ? 'bg-white/20 font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Peringkat</a>
                    <a href="{{ route('bk.eligible.index') }}" class="px-3 py-1.5 rounded-[10px] transition {{ request()->routeIs('bk.eligible.*') ? 'bg-white/20 font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Eligible SNBP</a>
                </nav>
            </div>
            <div class="flex items-center gap-2.5 text-sm">
                <button
                    type="button"
                    @click="$dispatch('buka-cari-siswa')"
                    aria-label="Cari siswa cepat"
                    class="min-h-[38px] px-2.5 sm:px-3 inline-flex items-center gap-1.5 rounded-[10px] bg-white/10 hover:bg-white/20 text-xs font-medium text-white transition cursor-pointer"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                    <span class="hidden sm:inline">Cari siswa</span>
                </button>
                <span class="hidden lg:inline text-xs px-2.5 py-1 rounded-full bg-white/15 font-medium">Guru BK · Hanya baca</span>
                <a href="{{ route('password.ganti') }}" class="hidden sm:inline text-white/85 hover:text-white">Kata sandi</a>
                <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                    @csrf
                    <button type="submit" class="text-white/85 hover:text-white cursor-pointer">Keluar</button>
                </form>
                <button type="button" @click="menuHp = !menuHp" aria-label="Buka menu" class="md:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-[10px] hover:bg-white/10 cursor-pointer">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>
        <div x-show="menuHp" x-cloak class="md:hidden border-t border-white/15 px-4 py-3 space-y-1 text-sm bg-tinta-gelap">
            <a href="{{ route('bk.beranda') }}" class="flex items-center min-h-[44px] px-3 rounded-[10px] {{ request()->routeIs('bk.beranda') ? 'bg-white/15 font-semibold' : '' }}">Beranda</a>
            <a href="{{ route('bk.nilai.index') }}" class="flex items-center min-h-[44px] px-3 rounded-[10px] {{ request()->routeIs('bk.nilai.*') ? 'bg-white/15 font-semibold' : '' }}">Nilai</a>
            <a href="{{ route('bk.ranking.index') }}" class="flex items-center min-h-[44px] px-3 rounded-[10px] {{ request()->routeIs('bk.ranking.*') ? 'bg-white/15 font-semibold' : '' }}">Peringkat</a>
            <a href="{{ route('bk.eligible.index') }}" class="flex items-center min-h-[44px] px-3 rounded-[10px] {{ request()->routeIs('bk.eligible.*') ? 'bg-white/15 font-semibold' : '' }}">Eligible SNBP</a>
            <div class="pt-2 mt-2 border-t border-white/15 flex items-center justify-between px-3 min-h-[44px]">
                <a href="{{ route('password.ganti') }}" class="text-white/85 hover:text-white min-h-[44px] inline-flex items-center">Ganti kata sandi</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="text-bahaya-lembut hover:text-white font-medium min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/></svg><span>Keluar</span></button></form>
            </div>
        </div>
    </header>

    <main class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <x-toast />
        {{ $slot }}
    </main>
    <x-pencarian-siswa-modal :suggestUrl="route('bk.cari-siswa.suggest')" />
</body>
</html>
