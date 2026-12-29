<x-layouts.siswa title="Beranda">
    {{-- Kartu Profil Siswa --}}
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
                <p class="text-xs font-medium text-white/75 truncate">{{ $pengaturanSekolah->nama_sekolah }}</p>
                <h1 class="font-judul text-lg sm:text-2xl font-bold leading-snug">
                    Halo, {{ auth()->user()->name }}
                </h1>
                <p class="mt-0.5 text-sm text-white/80 truncate">
                    @if ($kelasAktif)
                        {{ $kelasAktif->kelas->nama }} · {{ $kelasAktif->tahunAjaran->nama }}
                    @elseif ($siswa)
                        {{ $siswa->jurusan->nama }} · Angkatan {{ $siswa->angkatan }}
                    @endif
                </p>
            </div>
        </div>

        <div class="w-full sm:w-auto sm:max-w-xs rounded-[10px] bg-white/10 border border-white/15 px-4 py-3 shrink-0">
            <p class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-kunyit-lembut">
                <svg class="h-3.5 w-3.5 text-kunyit shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11.983 1.907a.75.75 0 00-1.292-.657l-8.5 9.5A.75.75 0 002.75 12h6.572l-1.305 6.093a.75.75 0 001.292.657l8.5-9.5A.75.75 0 0017.25 8h-6.572l1.305-6.093z"/></svg>
                <span>Vibes hari ini</span>
            </p>
            <p class="mt-1 text-xs sm:text-sm font-medium text-white leading-relaxed">
                "{{ $motivasiGenZ }}"
            </p>
        </div>
    </div>

    {{-- Kartu Posisi Utama --}}
    @if ($rankingTerakhir)
        <div class="grid sm:grid-cols-2 gap-4">
            <x-kartu-posisi
                judul="Peringkat kelas · Semester {{ $rankingTerakhir->semester }}"
                :peringkat="$rankingTerakhir->rank_kelas"
                :total="$rankingTerakhir->total_kelas"
                :rataRata="$rankingTerakhir->rata_rata"
                :selisih="$selisihKelas"
                :belumLengkap="! $rankingTerakhir->is_lengkap"
            />

            <x-kartu-posisi
                judul="Peringkat jurusan · Semester {{ $rankingTerakhir->semester }}"
                :peringkat="$rankingTerakhir->rank_jurusan"
                :total="$rankingTerakhir->total_jurusan"
                :rataRata="$rankingTerakhir->rata_rata"
                :selisih="$selisihJurusan"
                :belumLengkap="! $rankingTerakhir->is_lengkap"
            />
        </div>

        <div class="mt-5 grid sm:grid-cols-2 gap-3">
            <a href="{{ route('siswa.nilai.index', ['tab' => $rankingTerakhir->semester]) }}" class="flex items-center justify-between rounded-[16px] border border-garis bg-permukaan px-4 py-3.5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-sm transition-all duration-150">
                <div>
                    <p class="text-sm font-semibold text-teks">Lihat nilai semester {{ $rankingTerakhir->semester }}</p>
                    <p class="text-xs text-teks-redup">Rincian nilai per mata pelajaran</p>
                </div>
                <svg class="h-4 w-4 text-tinta shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
            </a>
            <a href="{{ route('siswa.peringkat.index') }}" class="flex items-center justify-between rounded-[16px] border border-garis bg-permukaan px-4 py-3.5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-sm transition-all duration-150">
                <div>
                    <p class="text-sm font-semibold text-teks">Riwayat &amp; grafik peringkat</p>
                    <p class="text-xs text-teks-redup">Perkembangan rata-rata semester 1–5</p>
                </div>
                <svg class="h-4 w-4 text-tinta shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
            </a>
        </div>
    @else
        <x-keadaan-kosong
            judul="Belum ada nilai yang ditampilkan"
            keterangan="Nilai dan peringkat semester akan tampil di sini setelah admin mengimpor nilai."
        />
    @endif

    {{-- Kartu Status SNBP (bisa diklik langsung ke halaman SNBP) --}}
    @php
        $menungguWaktuBuka = $snbpDibuka && $snbpSetting?->isMenungguWaktuBuka();
        $snbpStatusVal = $snbpDibuka ? ($menungguWaktuBuka ? 'segera' : ($snbpSetting?->status?->value ?? 'buka')) : 'draft';
        $snbpBadgeStatus = match ($snbpStatusVal) {
            'segera' => 'info',
            'buka' => 'sukses',
            'tutup' => 'peringatan',
            'final' => 'aktif',
            default => 'belum_dibuka',
        };
        $snbpBadgeTeks = match ($snbpStatusVal) {
            'segera' => 'Segera dibuka',
            'buka' => 'Dibuka',
            'tutup' => 'Ditutup',
            'final' => 'Final',
            default => 'Belum dibuka',
        };
        $snbpKet = match ($snbpStatusVal) {
            'segera' => 'Pendaftaran dibuka pada '.$snbpSetting->tanggal_buka->format('d/m/Y H:i').' WIB. Buka halaman SNBP untuk melihat hitung mundur.',
            'buka' => 'Pendaftaran sedang dibuka. Buka halaman SNBP untuk melihat posisi dan mendaftar.',
            'tutup' => 'Pendaftaran sudah ditutup. Buka halaman SNBP untuk memantau status Anda.',
            'final' => 'Hasil eligible SNBP sudah final. Buka halaman SNBP untuk melihat status resmi.',
            default => 'Halaman SNBP akan aktif saat sekolah membukanya.',
        };
    @endphp
    <a href="{{ route('siswa.snbp.index') }}" class="mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 rounded-[16px] border {{ $snbpStatusVal === 'buka' ? 'border-sukses/40 bg-sukses-lembut/40 hover:border-sukses' : 'border-garis bg-permukaan hover:border-tinta' }} p-4 sm:p-5 transition">
        <div class="min-w-0">
            <p class="font-judul text-base font-semibold text-teks">Pendaftaran eligible SNBP</p>
            <p class="text-xs text-teks-redup mt-0.5 leading-relaxed">{{ $snbpKet }}</p>
        </div>
        <div class="shrink-0 flex items-center justify-between sm:justify-end gap-2">
            <x-badge-status :status="$snbpBadgeStatus" :teks="$snbpBadgeTeks" />
            <svg class="h-4 w-4 text-tinta shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
        </div>
    </a>
</x-layouts.siswa>
