@props(['judul' => 'Belum ada data', 'keterangan' => ''])

<div class="rounded-[16px] border border-garis bg-permukaan px-6 py-10 text-center">
    <div class="mx-auto mb-3.5 flex h-12 w-12 items-center justify-center rounded-[10px] bg-kertas border border-garis text-teks-redup">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4m6 4H5a2 2 0 01-2-2V6a2 2 0 012-2h7l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2z"/>
        </svg>
    </div>
    <h3 class="font-judul text-lg font-semibold text-teks">{{ $judul }}</h3>
    @if ($keterangan)
        <p class="mt-1.5 text-sm text-teks-redup max-w-md mx-auto leading-relaxed">{{ $keterangan }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5 flex justify-center">
            {{ $slot }}
        </div>
    @endif
</div>
