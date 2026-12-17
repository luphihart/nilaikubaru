@props(['title' => 'Admin'])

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
<body class="min-h-screen bg-kertas text-teks antialiased" x-data="{ menuBuka: false }" @keydown.escape.window="menuBuka = false">
    {{-- Header HP --}}
    <header class="lg:hidden sticky top-0 z-30 flex items-center justify-between gap-2 h-14 px-4 bg-tinta/95 backdrop-blur-md text-white shadow-sm">
        <button
            type="button"
            @click="menuBuka = true"
            aria-label="Buka menu navigasi"
            class="min-h-[44px] min-w-[44px] -ml-2 inline-flex items-center justify-center rounded-[10px] hover:bg-tinta-gelap cursor-pointer shrink-0"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <span class="font-judul font-bold text-base truncate min-w-0">{{ $title }}</span>
        <div class="flex items-center gap-1.5 shrink-0">
            <button
                type="button"
                @click="$dispatch('buka-cari-siswa')"
                aria-label="Cari siswa cepat"
                class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-[10px] bg-white/10 hover:bg-white/20 cursor-pointer"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            </button>
            <span class="text-xs px-2 py-0.5 rounded-full bg-white/15 font-medium">Admin</span>
        </div>
    </header>

    {{-- Laci menu HP --}}
    <div
        x-show="menuBuka"
        x-cloak
        class="lg:hidden fixed inset-0 z-40 flex"
        role="dialog"
        aria-modal="true"
    >
        <div
            class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]"
            x-show="menuBuka"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="menuBuka = false"
        ></div>
        <nav
            class="relative z-10 w-72 max-w-[85vw] bg-permukaan h-full flex flex-col border-r border-garis shadow-2xl"
            x-show="menuBuka"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
        >
            <div class="flex items-center justify-between h-14 px-4 bg-tinta text-white">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-7 w-7 items-center justify-center rounded-[10px] bg-kunyit text-teks font-judul font-bold text-sm">N</div>
                    <span class="font-judul font-bold text-base">Nilaiku</span>
                    <span class="text-[11px] px-1.5 py-0.5 rounded-full bg-white/15 text-white/85 font-medium tabular-nums">v{{ config('app.version') }}</span>
                </div>
                <button type="button" @click="menuBuka = false" aria-label="Tutup menu" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-[10px] hover:bg-tinta-gelap cursor-pointer">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            @include('components.layouts.partials.admin-nav')
        </nav>
    </div>

    <div class="lg:flex min-h-screen">
        {{-- Sidebar Laptop --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-permukaan border-r border-garis">
            <a href="{{ route('admin.beranda') }}" class="flex items-center gap-3 h-16 px-5 bg-tinta text-white">
                <div class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-kunyit text-teks font-judul font-bold text-base shrink-0">N</div>
                <div class="min-w-0">
                    <div class="font-judul font-bold leading-tight truncate">Nilaiku</div>
                    <div class="text-xs text-white/75 tabular-nums">Panel Admin · v{{ config('app.version') }}</div>
                </div>
            </a>
            <div class="px-3 pt-3">
                <button
                    type="button"
                    @click="$dispatch('buka-cari-siswa')"
                    class="w-full min-h-[40px] px-3 rounded-[10px] border border-garis bg-kertas/80 hover:bg-kertas text-xs text-teks-redup flex items-center justify-between gap-2 transition cursor-pointer"
                >
                    <span class="inline-flex items-center gap-2 truncate">
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                        <span>Cari siswa...</span>
                    </span>
                    <kbd class="px-1.5 py-0.5 rounded bg-permukaan border border-garis text-[10px] font-semibold text-teks-redup">Ctrl K</kbd>
                </button>
            </div>
            @include('components.layouts.partials.admin-nav')
        </aside>

        {{-- Konten utama --}}
        <main class="flex-1 min-w-0 w-full lg:pl-64">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8">
                <x-toast />
                {{ $slot }}
            </div>
        </main>
    </div>
    <x-dialog-konfirmasi />
    <x-pencarian-siswa-modal :suggestUrl="route('admin.cari-siswa.suggest')" />
</body>
</html>
