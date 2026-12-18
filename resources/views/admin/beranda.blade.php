<x-layouts.admin title="Beranda">
    {{-- Banner Identitas Sekolah & Tahun Ajaran --}}
    <div class="mb-6 rounded-[20px] bg-tinta text-white pola-grid-tinta p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6 min-w-0">
            @if ($pengaturanSekolah->logoUrl())
                <img
                    src="{{ $pengaturanSekolah->logoUrl() }}"
                    alt="Logo {{ $pengaturanSekolah->nama_sekolah }}"
                    class="h-16 w-16 sm:h-24 sm:w-24 rounded-[16px] bg-permukaan p-2 object-contain shrink-0"
                >
            @else
                <div class="flex h-16 w-16 sm:h-20 sm:w-20 shrink-0 items-center justify-center rounded-full bg-kunyit text-teks font-judul text-2xl sm:text-3xl font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-xs font-medium text-white/90">
                        <span class="h-2 w-2 rounded-full bg-kunyit shrink-0" aria-hidden="true"></span>
                        <span>TA aktif: <strong>{{ $tahunAjaranAktif?->nama ?? 'Belum diatur' }}</strong></span>
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/10 text-xs font-medium text-white/85 tabular-nums">
                        KKTP: {{ rtrim(rtrim(number_format((float) $pengaturanSekolah->kktp, 2, ',', '.'), '0'), ',') }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm font-medium text-white/80 leading-snug">
                    {{ $pengaturanSekolah->nama_sekolah }}
                </p>
                <h1 class="mt-0.5 font-judul text-2xl sm:text-3xl font-bold leading-tight">
                    Selamat datang, {{ auth()->user()->name }}
                </h1>
                <p class="mt-1.5 text-sm text-white/80 max-w-2xl">
                    Pantau kelengkapan data akademik, impor nilai semester 1–6, dan kelola pendaftaran eligible SNBP dari satu tempat.
                </p>
            </div>
        </div>
    </div>

    {{-- 4 Kartu Ringkasan KPI --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <a href="{{ route('admin.jurusan.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-tinta/75 bg-permukaan p-4 sm:p-5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs sm:text-sm font-medium text-teks-redup leading-snug">Jurusan aktif</p>
                <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-[10px] bg-kertas text-tinta group-hover:bg-tinta group-hover:text-white transition-colors">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10"/></svg>
                </span>
            </div>
            <p class="mt-2.5 sm:mt-3 font-judul text-2xl sm:text-4xl font-bold text-tinta tabular-nums">{{ $ringkasan['jurusan'] }}</p>
            <p class="mt-1.5 sm:mt-2 inline-flex items-center gap-1 text-xs font-medium text-tinta group-hover:underline"><span>Kelola jurusan</span><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></p>
        </a>

        <a href="{{ route('admin.kelas.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-tinta/75 bg-permukaan p-4 sm:p-5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs sm:text-sm font-medium text-teks-redup leading-snug">Kelas (TA aktif)</p>
                <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-[10px] bg-kertas text-tinta group-hover:bg-tinta group-hover:text-white transition-colors">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm5 4h8"/></svg>
                </span>
            </div>
            <p class="mt-2.5 sm:mt-3 font-judul text-2xl sm:text-4xl font-bold text-tinta tabular-nums">{{ $ringkasan['kelas'] }}</p>
            <p class="mt-1.5 sm:mt-2 inline-flex items-center gap-1 text-xs font-medium text-tinta group-hover:underline"><span>Kelola kelas</span><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></p>
        </a>

        <a href="{{ route('admin.siswa.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-sukses/75 bg-permukaan p-4 sm:p-5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs sm:text-sm font-medium text-teks-redup leading-snug">Siswa aktif</p>
                <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-[10px] bg-sukses-lembut/70 text-sukses group-hover:bg-sukses group-hover:text-white transition-colors">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 14a4 4 0 014 4v1H4v-1a4 4 0 014-4m8-7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </span>
            </div>
            <p class="mt-2.5 sm:mt-3 font-judul text-2xl sm:text-4xl font-bold text-tinta tabular-nums">{{ $ringkasan['siswa'] }}</p>
            <p class="mt-1.5 sm:mt-2 text-xs text-teks-redup tabular-nums">{{ $ringkasan['siswa_ditempatkan'] }} masuk kelas</p>
        </a>

        <a href="{{ route('admin.snbp.index') }}" class="group rounded-[16px] border border-garis border-t-[3px] border-t-kunyit bg-permukaan p-4 sm:p-5 hover:-translate-y-0.5 hover:border-tinta/40 hover:shadow-md transition-all duration-200">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs sm:text-sm font-medium text-teks-redup leading-snug">Pendaftar SNBP</p>
                <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-[10px] bg-kunyit-lembut text-teks group-hover:bg-kunyit transition-colors">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6"/></svg>
                </span>
            </div>
            <p class="mt-2.5 sm:mt-3 font-judul text-2xl sm:text-4xl font-bold text-tinta tabular-nums">{{ $pendaftarSnbp }}</p>
            <div class="mt-1.5 sm:mt-2">
                @if ($snbpSetting && $snbpSetting->isTerbukaUntukSiswa())
                    <x-badge-status status="sukses" :teks="$snbpSetting->status->label()" />
                @else
                    <x-badge-status status="belum_dibuka" teks="Belum dibuka" />
                @endif
            </div>
        </a>
    </div>

    {{-- Widget Progres Kelengkapan Nilai TA Aktif (Semester 1–5) --}}
    @if ($tahunAjaranAktif && ! empty($progresNilai))
        <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-judul text-lg font-semibold text-teks">Progres nilai TA {{ $tahunAjaranAktif->nama }}</h2>
                    <p class="mt-0.5 text-xs text-teks-redup">Jumlah kelas yang sudah memiliki nilai terimpor dan status kunci per semester.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.import-nilai.index') }}" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-[10px] border border-garis bg-kertas/70 text-xs font-semibold text-tinta hover:bg-kertas transition">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2"/></svg>
                        <span>Impor nilai</span>
                    </a>
                    <a href="{{ route('admin.nilai.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-tinta hover:underline px-1">
                        <span>Kelola nilai</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($progresNilai as $p)
                    <a
                        href="{{ route('admin.nilai.index', ['tahun_ajaran_id' => $tahunAjaranAktif->id, 'semester' => $p['semester']]) }}"
                        class="group rounded-[10px] border border-garis bg-kertas/35 hover:bg-kertas/80 hover:border-tinta/40 p-3.5 transition flex flex-col justify-between"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-judul text-sm font-bold text-tinta group-hover:underline">Semester {{ $p['semester'] }}</p>
                                <p class="text-[11px] text-teks-redup">{{ $p['label_tingkat'] }}</p>
                            </div>
                            @if ($p['terkunci'])
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sukses-lembut text-sukses text-[11px] font-semibold shrink-0">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 2a4 4 0 00-4 4v2H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-1V6a4 4 0 00-4-4zm2 6V6a2 2 0 10-4 0v2h4z" clip-rule="evenodd"/></svg>
                                    <span>Kunci</span>
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-permukaan border border-garis text-teks-redup text-[11px] font-medium shrink-0">
                                    Terbuka
                                </span>
                            @endif
                        </div>

                        <div class="mt-3">
                            <div class="h-2 w-full rounded-full bg-garis/70 overflow-hidden" role="progressbar" aria-valuenow="{{ $p['persen'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres nilai semester {{ $p['semester'] }}">
                                <div
                                    class="h-full rounded-full transition-all {{ $p['persen'] >= 100 && $p['total_kelas'] > 0 ? 'bg-sukses' : 'bg-tinta' }}"
                                    style="width: {{ $p['persen'] }}%"
                                ></div>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-xs tabular-nums">
                                <span class="font-medium text-teks">{{ $p['kelas_terisi'] }}/{{ $p['total_kelas'] }} kelas</span>
                                <span class="font-semibold {{ $p['persen'] >= 100 && $p['total_kelas'] > 0 ? 'text-sukses' : 'text-teks-redup' }}">{{ $p['persen'] }}%</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Dashboard Progres Kuota SNBP & Statistik Jurusan --}}
    <x-panel-statistik-jurusan
        :statistik="$statistikJurusan"
        routeSnbp="admin.snbp.index"
        routeRanking="admin.ranking.index"
    />

    {{-- Grid Bawah: Alur Kerja & Aktivitas Terbaru --}}
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
            <h2 class="font-judul text-lg font-semibold text-teks">Alur kerja tahun ajaran</h2>
            <p class="mt-0.5 text-xs text-teks-redup">Ikuti urutan berikut agar impor nilai dan peringkat berjalan lancar.</p>

            <div class="mt-4 space-y-2.5">
                @php
                    $adaNilaiTerisi = collect($progresNilai)->contains(fn ($p) => $p['kelas_terisi'] > 0);
                    $langkah = [
                        ['no' => 1, 'judul' => 'Master data & kelas', 'ket' => 'Pastikan tahun ajaran aktif, jurusan, dan daftar kelas (bisa impor Excel) sudah lengkap.', 'route' => 'admin.kelas.index', 'selesai' => $ringkasan['kelas'] > 0],
                        ['no' => 2, 'judul' => 'Mapel & kurikulum per tingkat', 'ket' => 'Susun urutan mapel per jurusan dan tingkat untuk header template nilai.', 'route' => 'admin.kurikulum.index', 'selesai' => $ringkasan['mapel'] > 0],
                        ['no' => 3, 'judul' => 'Data siswa & penempatan kelas', 'ket' => 'Impor siswa (password awal siswa123) lalu tempatkan ke kelas via Excel atau 1 klik.', 'route' => 'admin.riwayat-kelas.index', 'selesai' => $ringkasan['siswa_ditempatkan'] > 0],
                        ['no' => 4, 'judul' => 'Impor nilai, kunci semester, & SNBP', 'ket' => 'Unduh template nilai, unggah, kunci semester setelah selesai, lalu aktifkan SNBP saat waktunya.', 'route' => 'admin.import-nilai.index', 'selesai' => $adaNilaiTerisi],
                    ];
                @endphp

                @foreach ($langkah as $l)
                    <a href="{{ route($l['route']) }}" class="flex items-start gap-3.5 p-3.5 rounded-[10px] border border-garis hover:-translate-y-0.5 hover:border-tinta/40 hover:bg-kertas/60 transition-all duration-150">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold tabular-nums {{ $l['selesai'] ? 'bg-sukses-lembut text-sukses' : 'bg-kunyit-lembut text-teks' }}">
                            @if ($l['selesai'])
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.5 3.5L15 7"/></svg>
                            @else
                                {{ $l['no'] }}
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-teks">{{ $l['judul'] }}</p>
                            <p class="mt-0.5 text-xs text-teks-redup leading-relaxed">{{ $l['ket'] }}</p>
                        </div>
                        <svg class="h-4 w-4 text-tinta shrink-0 self-center" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-judul text-lg font-semibold text-teks">Aktivitas terbaru</h2>
                <a href="{{ route('admin.audit-log.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-tinta hover:underline"><span>Semua log</span><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg></a>
            </div>

            @if ($aktivitasTerbaru->isEmpty())
                <p class="text-sm text-teks-redup py-8 text-center">Belum ada aktivitas tercatat.</p>
            @else
                <div class="divide-y divide-garis flex-1">
                    @foreach ($aktivitasTerbaru as $log)
                        @php $badge = $log->badgeAksi(); @endphp
                        <div class="py-3 first:pt-0 last:pb-0 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $badge['kelas'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                <span class="text-[11px] text-teks-redup tabular-nums shrink-0" title="{{ $log->created_at?->format('d/m/Y H:i:s') }}">
                                    {{ $log->created_at?->diffForHumans() }}
                                </span>
                            </div>
                            <p class="text-sm font-medium text-teks leading-snug">
                                {{ $log->ringkasan() }}
                            </p>
                            <p class="text-xs text-teks-redup flex flex-wrap items-center gap-1.5">
                                <span>Oleh <span class="font-medium text-teks">{{ $log->user?->name ?? 'Sistem' }}</span></span>
                                @if ($log->user?->role)
                                    <span class="px-1.5 py-0.5 rounded-full bg-kertas border border-garis text-[10px] font-semibold text-tinta">{{ $log->user->role->label() }}</span>
                                @endif
                                <span>· {{ $log->created_at?->format('d/m/Y H:i') }}</span>
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
