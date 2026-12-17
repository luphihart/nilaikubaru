<x-layouts.bk title="Beranda Guru BK">
    <div class="mb-6 rounded-[20px] bg-tinta text-white pola-grid-tinta p-5 sm:p-6 flex items-center gap-3.5">
        @if ($pengaturanSekolah->logoUrl())
            <img src="{{ $pengaturanSekolah->logoUrl() }}" alt="Logo {{ $pengaturanSekolah->nama_sekolah }}" class="h-12 w-12 rounded-[10px] bg-white p-1 object-contain shrink-0">
        @else
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-kunyit text-teks font-judul text-xl font-bold">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0">
            <p class="text-xs font-medium text-white/75 leading-snug">
                {{ $pengaturanSekolah->nama_sekolah }}
            </p>
            <h1 class="font-judul text-lg sm:text-2xl font-bold leading-snug">Halo, {{ auth()->user()->name }}</h1>
            <p class="mt-0.5 text-xs sm:text-sm text-white/80">Anda dapat memantau nilai siswa, peringkat semester, dan daftar eligible SNBP (hanya baca).</p>
        </div>
    </div>

    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <a href="{{ route('bk.nilai.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-tinta/75 bg-permukaan p-6 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <h2 class="font-judul text-lg font-semibold text-teks group-hover:text-tinta">Pantau nilai siswa</h2>
            <p class="mt-1 text-sm text-teks-redup">Lihat daftar nilai per kelas dan semester 1–5.</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-tinta"><span>Buka nilai</span><svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></span>
        </a>
        <a href="{{ route('bk.ranking.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-sukses/75 bg-permukaan p-6 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <h2 class="font-judul text-lg font-semibold text-teks group-hover:text-tinta">Peringkat kelas &amp; jurusan</h2>
            <p class="mt-1 text-sm text-teks-redup">Lihat peringkat per kelas maupun lintas kelas paralel per jurusan.</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-tinta"><span>Buka peringkat</span><svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></span>
        </a>
        <a href="{{ route('bk.eligible.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-kunyit bg-permukaan p-6 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <h2 class="font-judul text-lg font-semibold text-teks group-hover:text-tinta">Daftar eligible SNBP</h2>
            <p class="mt-1 text-sm text-teks-redup">Pantau daftar eligible &amp; cadangan per jurusan serta ekspor Excel.</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-tinta"><span>Buka eligible</span><svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></span>
        </a>
    </div>

    {{-- Dashboard Progres Kuota SNBP & Statistik Jurusan --}}
    <x-panel-statistik-jurusan
        :statistik="$statistikJurusan"
        routeSnbp="bk.eligible.index"
        routeRanking="bk.ranking.index"
    />
</x-layouts.bk>
