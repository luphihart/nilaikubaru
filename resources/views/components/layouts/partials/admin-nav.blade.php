@php
    $jumlahLaporanMenunggu = 0;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('laporan_nilais')) {
            $jumlahLaporanMenunggu = \App\Models\LaporanNilai::where('status', 'menunggu')->count();
        }
    } catch (\Throwable) {
        $jumlahLaporanMenunggu = 0;
    }

    $navGroups = [
        [
            'label' => 'Utama',
            'items' => [
                ['route' => 'admin.beranda', 'pola' => 'admin.beranda', 'teks' => 'Beranda', 'ikon' => 'M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z'],
            ],
        ],
        [
            'label' => 'Master data',
            'items' => [
                ['route' => 'admin.jurusan.index', 'pola' => 'admin.jurusan.*', 'teks' => 'Jurusan', 'ikon' => 'M4 7h16M4 12h16M4 17h10'],
                ['route' => 'admin.tahun-ajaran.index', 'pola' => 'admin.tahun-ajaran.*', 'teks' => 'Tahun ajaran', 'ikon' => 'M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z'],
                ['route' => 'admin.kelas.index', 'pola' => 'admin.kelas.*', 'teks' => 'Kelas', 'ikon' => 'M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm5 4h8'],
                ['route' => 'admin.mapel.index', 'pola' => 'admin.mapel.*', 'teks' => 'Mata pelajaran', 'ikon' => 'M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12z'],
                ['route' => 'admin.kurikulum.index', 'pola' => 'admin.kurikulum.*', 'teks' => 'Kurikulum', 'ikon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['route' => 'admin.siswa.index', 'pola' => 'admin.siswa.*', 'teks' => 'Siswa', 'ikon' => 'M16 14a4 4 0 014 4v1H4v-1a4 4 0 014-4m8-7a4 4 0 11-8 0 4 4 0 018 0z'],
                ['route' => 'admin.riwayat-kelas.index', 'pola' => 'admin.riwayat-kelas.*', 'teks' => 'Penempatan kelas', 'ikon' => 'M7 16l-4-4m0 0l4-4m-4 4h18m-4 4l4-4m0 0l-4-4'],
            ],
        ],
        [
            'label' => 'Nilai & SNBP',
            'items' => [
                ['route' => 'admin.import-nilai.index', 'pola' => 'admin.import-nilai.*', 'teks' => 'Impor nilai', 'ikon' => 'M12 16V4m0 0l-4 4m4-4l4 4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2'],
                ['route' => 'admin.nilai.index', 'pola' => 'admin.nilai.index', 'teks' => 'Nilai & kunci semester', 'ikon' => 'M9 12l2 2 4-4m5 2a8 8 0 11-16 0 8 8 0 0116 0z'],
                ['route' => 'admin.nilai.pindahan', 'pola' => 'admin.nilai.pindahan*', 'teks' => 'Nilai siswa pindahan', 'ikon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z'],
                ['route' => 'admin.nilai-pkl.index', 'pola' => 'admin.nilai-pkl.*', 'teks' => 'Nilai PKL (Sem 6)', 'ikon' => 'M20 7H4a2 2 0 00-2 2v9a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2zm-5 0V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v2'],
                ['route' => 'admin.laporan-nilai.index', 'pola' => 'admin.laporan-nilai.*', 'teks' => 'Laporan nilai', 'badge' => $jumlahLaporanMenunggu, 'ikon' => 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z'],
                ['route' => 'admin.ranking.index', 'pola' => 'admin.ranking.*', 'teks' => 'Peringkat', 'ikon' => 'M8 21V11m4 10V5m4 16v-7'],
                ['route' => 'admin.snbp.index', 'pola' => 'admin.snbp.*', 'teks' => 'Modul SNBP', 'ikon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0v6m-6-3v3a6 6 0 0012 0v-3'],
            ],
        ],
        [
            'label' => 'Akun & sistem',
            'items' => [
                ['route' => 'admin.pengaturan.index', 'pola' => 'admin.pengaturan.*', 'teks' => 'Pengaturan sekolah', 'ikon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                ['route' => 'admin.pengguna.index', 'pola' => 'admin.pengguna.*', 'teks' => 'Pengguna', 'ikon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0'],
                ['route' => 'admin.audit-log.index', 'pola' => 'admin.audit-log.*', 'teks' => 'Audit log', 'ikon' => 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['route' => 'password.ganti', 'pola' => 'password.ganti', 'teks' => 'Ganti kata sandi', 'ikon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4'],
            ],
        ],
    ];
@endphp

<div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
    @foreach ($navGroups as $group)
        <div>
            <p class="px-3 mb-2 text-xs font-semibold text-teks-redup">{{ $group['label'] }}</p>
            <ul class="space-y-1">
                @foreach ($group['items'] as $item)
                    @php $aktif = request()->routeIs($item['pola']); @endphp
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex items-center gap-2.5 min-h-[44px] px-3 rounded-[10px] text-sm font-medium transition-all duration-150 {{ $aktif ? 'bg-tinta text-white shadow-xs' : 'text-teks hover:bg-kertas hover:translate-x-0.5' }}"
                        >
                            <svg class="h-4 w-4 shrink-0 {{ $aktif ? 'text-kunyit' : 'text-teks-redup' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['ikon'] }}"/>
                            </svg>
                            <span class="truncate flex-1">{{ $item['teks'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $aktif ? 'bg-kunyit text-teks' : 'bg-bahaya-lembut text-bahaya' }}">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>

<div class="p-3 border-t border-garis bg-kertas/50">
    <div class="flex items-center gap-2.5 px-2 py-1.5">
        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-tinta text-white font-judul text-xs font-bold">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>
        <div class="min-w-0 text-xs">
            <div class="font-semibold text-teks truncate">{{ auth()->user()->name }}</div>
            <div class="text-teks-redup truncate">{{ auth()->user()->username }}</div>
        </div>
    </div>
    <form method="POST" action="{{ route('logout') }}" class="mt-1.5">
        @csrf
        <button type="submit" class="w-full flex items-center gap-2 min-h-[44px] px-3 text-left text-sm font-medium text-bahaya hover:bg-bahaya-lembut rounded-[10px] transition cursor-pointer">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/></svg>
            <span>Keluar</span>
        </button>
    </form>
</div>
