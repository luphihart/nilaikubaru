<x-layouts.wali-kelas title="Beranda Wali Kelas">
    {{-- Banner Identitas Sekolah & Sapaan --}}
    <div class="mb-6 rounded-[20px] bg-tinta text-white pola-grid-tinta p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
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
                <h1 class="font-judul text-lg sm:text-2xl font-bold leading-snug">
                    Halo, {{ auth()->user()->name }}
                </h1>
                <p class="mt-0.5 text-xs sm:text-sm text-white/80">
                    Pantau nilai siswa khusus pada kelas yang Anda ampu (KKTP aktif: <strong class="text-white tabular-nums">{{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }}</strong>).
                </p>
            </div>
        </div>
    </div>

    <div class="mb-4">
        <h2 class="font-judul text-lg font-semibold text-teks">Kelas yang Anda ampu</h2>
        <p class="text-xs text-teks-redup">Pilih kelas untuk melihat matriks nilai per mata pelajaran.</p>
    </div>

    @if ($kelasDiampu->isEmpty())
        <x-keadaan-kosong
            judul="Belum ada kelas yang ditugaskan"
            keterangan="Hubungi admin sekolah untuk menautkan akun Anda sebagai wali kelas pada menu Kelas."
        />
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($kelasDiampu as $k)
                <div class="rounded-[16px] border border-garis border-t-[3px] border-t-tinta/75 bg-permukaan p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-kertas border border-garis text-tinta">
                                TA {{ $k->tahunAjaran->nama }}
                            </span>
                            <span class="text-xs text-teks-redup tabular-nums">Tingkat {{ $k->tingkat }} · <strong class="text-teks">{{ $k->riwayat_kelas_count }}</strong> siswa</span>
                        </div>
                        <h3 class="mt-3 font-judul text-xl font-bold text-teks">{{ $k->nama }}</h3>
                        <p class="text-sm text-teks-redup">{{ $k->jurusan->kode }} — {{ $k->jurusan->nama }}</p>
                    </div>
                    <div class="pt-3 border-t border-garis flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <a href="{{ route('wali-kelas.nilai.index', ['kelas_id' => $k->id]) }}" class="min-h-[36px] px-3 inline-flex items-center rounded-[10px] bg-tinta text-white hover:bg-tinta-gelap transition">
                            Nilai &amp; leger
                        </a>
                        <a href="{{ route('wali-kelas.ranking.index', ['kelas_id' => $k->id]) }}" class="min-h-[36px] px-3 inline-flex items-center rounded-[10px] border border-garis bg-kertas text-teks hover:bg-garis/40 transition">
                            Peringkat
                        </a>
                        @if ($k->tingkat === 12)
                            <a href="{{ route('wali-kelas.eligible.index', ['kelas_id' => $k->id]) }}" class="min-h-[36px] px-3 inline-flex items-center rounded-[10px] border border-tinta/30 bg-permukaan text-tinta hover:bg-tinta/5 transition">
                                Eligible SNBP
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.wali-kelas>
