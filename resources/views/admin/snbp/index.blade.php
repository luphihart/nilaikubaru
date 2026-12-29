<x-layouts.admin title="Modul SNBP">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Modul eligible SNBP</h1>
            <p class="mt-1 text-sm text-teks-redup">Kelola pendaftar eligible, verifikasi bukti prestasi siswa, serta atur jadwal, kuota, dan bobot poin.</p>
        </div>

        <form method="GET" action="{{ route('admin.snbp.index') }}" class="w-full sm:w-auto flex items-center gap-2">
            <select name="tahun_ajaran_id" aria-label="Pilih tahun ajaran" onchange="this.form.submit()" class="w-full sm:w-auto min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taTerpilih == $t->id)>TA {{ $t->nama }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if ($setting)
        @php
            $isFinal = $setting->status->value === 'final';
            $tahapList = ['draft' => 'Draft', 'buka' => 'Dibuka', 'tutup' => 'Ditutup', 'final' => 'Final'];
            $totalPendaftarSemua = array_sum($jumlahPendaftarMap);
            $tabDefault = request('tab');
            if (! in_array($tabDefault, ['pendaftar', 'pengaturan'], true)) {
                $tabDefault = ($setting->is_aktif && ($totalPendaftarSemua > 0 || $jumlahMenungguVerifikasi > 0)) ? 'pendaftar' : 'pengaturan';
            }
            $kuotaJur = $kuotaMap[$jurusanTerpilih] ?? 0;
            $jumlahMenungguJurusan = $daftarEligible->filter(fn ($r) => $r['punya_prestasi'] && $r['prestasi_status']?->value === 'menunggu')->count();
            $jumlahEligibleJurusan = $daftarEligible->filter(fn ($r) => $r['status']->value === 'eligible')->count();
            $jumlahCadanganJurusan = $daftarEligible->filter(fn ($r) => $r['status']->value === 'cadangan')->count();
        @endphp

        <div
            x-data="{
                tab: '{{ $tabDefault }}',
                filterStatus: 'semua',
                cariPendaftar: '',
                modalManual: {{ $errors->has('siswa_id') || $errors->has('prestasi_nama') || $errors->has('prestasi_tingkat') ? 'true' : 'false' }},
                manualPunyaPrestasi: {{ old('punya_prestasi') ? 'true' : 'false' }},
                previewBuka: false,
                preview: {
                    nama: '',
                    nis: '',
                    kelas: '',
                    prestasiNama: '',
                    prestasiTingkat: '',
                    prestasiKeterangan: '',
                    prestasiStatus: '',
                    prestasiStatusLabel: '',
                    prestasiCatatan: '',
                    url: '',
                    isPdf: false,
                    verifikasiUrl: '',
                },
                bukaPreview(data) {
                    this.preview = data;
                    this.previewBuka = true;
                },
                cocokFilter(status, prestasiStatus, nama, nis) {
                    const q = this.cariPendaftar.trim().toLowerCase();
                    if (q && !nama.toLowerCase().includes(q) && !nis.toLowerCase().includes(q)) {
                        return false;
                    }
                    if (this.filterStatus === 'eligible') return status === 'eligible';
                    if (this.filterStatus === 'cadangan') return status === 'cadangan';
                    if (this.filterStatus === 'menunggu') return prestasiStatus === 'menunggu';
                    return true;
                }
            }"
            @keydown.escape.window="previewBuka = false; modalManual = false"
        >
            {{-- Ringkasan Visibilitas Modul & Tahap Periode Pendaftaran --}}
            <div class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 sm:p-5 space-y-4">
                {{-- Baris 1: Status & Alur + Sakelar Aktif/Nonaktif Modul --}}
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-garis">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-judul text-lg font-bold text-teks">Modul SNBP</span>
                            <x-badge-status :status="$setting->is_aktif ? 'sukses' : 'belum_dibuka'" :teks="$setting->is_aktif ? 'Modul Aktif' : 'Modul Nonaktif'" />
                            <span class="text-xs px-2.5 py-1 rounded-full bg-kertas border border-garis font-semibold text-teks">
                                Tahap: {{ $setting->status->label() }}
                            </span>
                            <span class="text-xs px-2.5 py-1 rounded-full border font-semibold {{ $setting->tampilkan_pendaftar_siswa ? 'bg-info-lembut text-info border-info/30' : 'bg-kertas text-teks-redup border-garis' }}">
                                Daftar pendaftar di siswa: {{ $setting->tampilkan_pendaftar_siswa ? 'Tampil' : 'Tersembunyi' }}
                            </span>
                            @if ($jumlahMenungguVerifikasi > 0)
                                <x-badge-status status="peringatan" :teks="$jumlahMenungguVerifikasi.' prestasi menunggu'" />
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-teks-redup">
                            {{ $setting->is_aktif
                                ? 'Modul tampil di halaman siswa kelas XII & Guru BK sesuai tahap periode.'
                                : 'Modul disembunyikan sementara dari halaman siswa & Guru BK.' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.snbp.toggle-aktif', $setting) }}" data-konfirmasi="{{ $setting->is_aktif ? 'Nonaktifkan modul SNBP? Halaman SNBP akan disembunyikan sementara dari siswa dan BK.' : 'Aktifkan modul SNBP agar halaman SNBP tampil untuk siswa kelas XII dan BK (sesuai tahap periode)?' }}" data-konfirmasi-judul="{{ $setting->is_aktif ? 'Nonaktifkan modul SNBP' : 'Aktifkan modul SNBP' }}" data-konfirmasi-ya="{{ $setting->is_aktif ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}" data-konfirmasi-jenis="{{ $setting->is_aktif ? 'bahaya' : 'utama' }}">
                            @csrf
                            <input type="hidden" name="aktifkan" value="{{ $setting->is_aktif ? 0 : 1 }}">
                            <x-tombol type="submit" :jenis="$setting->is_aktif ? 'sekunder' : 'utama'">
                                {{ $setting->is_aktif ? 'Nonaktifkan modul' : 'Aktifkan modul' }}
                            </x-tombol>
                        </form>

                        <form method="POST" action="{{ route('admin.snbp.toggle-pendaftar-siswa', $setting) }}">
                            @csrf
                            <input type="hidden" name="tampilkan" value="{{ $setting->tampilkan_pendaftar_siswa ? 0 : 1 }}">
                            <x-tombol type="submit" jenis="sekunder" title="Atur apakah siswa dapat melihat siapa saja yang mendaftar di jurusannya (tanpa menampilkan nilai)">
                                {{ $setting->tampilkan_pendaftar_siswa ? 'Sembunyikan pendaftar di siswa' : 'Tampilkan pendaftar ke siswa' }}
                            </x-tombol>
                        </form>

                        @if (! $isFinal)
                            <form method="POST" action="{{ route('admin.snbp.hitung-ulang', $setting) }}">
                                @csrf
                                <x-tombol type="submit" jenis="teks">Hitung ulang ranking</x-tombol>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Baris 2: Kontrol Tahap Periode (Draft -> Dibuka -> Ditutup -> Final) --}}
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="text-teks-redup font-medium mr-1">Tahap pendaftaran:</span>
                        @foreach ($tahapList as $k => $lbl)
                            <span class="px-2.5 py-1 rounded-full {{ $setting->status->value === $k ? 'bg-tinta text-white font-semibold' : 'bg-kertas text-teks-redup' }}">{{ $lbl }}</span>
                            @if (! $loop->last)
                                <svg class="h-3.5 w-3.5 text-teks-redup/60" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 5.5L12 10l-4.5 4.5"/></svg>
                            @endif
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($setting->status->value === 'draft')
                            <form method="POST" action="{{ route('admin.snbp.buka', $setting) }}" data-konfirmasi="Buka periode pendaftaran SNBP sekarang? Pastikan tanggal buka, deadline tutup, dan kuota sudah diatur." data-konfirmasi-judul="Buka pendaftaran SNBP" data-konfirmasi-ya="Ya, buka pendaftaran" data-konfirmasi-jenis="utama">
                                @csrf
                                <x-tombol type="submit" jenis="utama">Buka pendaftaran</x-tombol>
                            </form>
                        @elseif ($setting->status->value === 'buka')
                            <form method="POST" action="{{ route('admin.snbp.tutup', $setting) }}" data-konfirmasi="Tutup periode pendaftaran? Siswa tidak bisa mendaftar atau membatalkan lagi." data-konfirmasi-judul="Tutup pendaftaran SNBP" data-konfirmasi-ya="Ya, tutup pendaftaran" data-konfirmasi-jenis="bahaya">
                                @csrf
                                <x-tombol type="submit" jenis="sekunder">Tutup pendaftaran</x-tombol>
                            </form>
                            <form method="POST" action="{{ route('admin.snbp.finalisasi', $setting) }}" data-konfirmasi="Finalisasi SNBP sekarang? Snapshot status akan disimpan permanen dan nilai, kuota, poin prestasi, serta mapel prioritas akan terkunci." data-konfirmasi-judul="Finalisasi hasil SNBP" data-konfirmasi-ya="Ya, finalisasi" data-konfirmasi-jenis="bahaya">
                                @csrf
                                <x-tombol type="submit" jenis="bahaya">Finalisasi SNBP</x-tombol>
                            </form>
                        @elseif ($setting->status->value === 'tutup')
                            <form method="POST" action="{{ route('admin.snbp.buka-dari-tutup', $setting) }}">
                                @csrf
                                <x-tombol type="submit" jenis="sekunder">Buka kembali pendaftaran</x-tombol>
                            </form>
                            <form method="POST" action="{{ route('admin.snbp.finalisasi', $setting) }}" data-konfirmasi="Finalisasi SNBP sekarang? Snapshot status akan disimpan permanen dan nilai, kuota, poin prestasi, serta mapel prioritas akan terkunci." data-konfirmasi-judul="Finalisasi hasil SNBP" data-konfirmasi-ya="Ya, finalisasi" data-konfirmasi-jenis="bahaya">
                                @csrf
                                <x-tombol type="submit" jenis="bahaya">Finalisasi SNBP</x-tombol>
                            </form>
                        @else
                            <div x-data="{ bukaBatal: false }" class="w-full sm:w-auto flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                                <x-tombol type="button" jenis="sekunder" class="w-full sm:w-auto" @click="bukaBatal = !bukaBatal">Batalkan finalisasi</x-tombol>
                                <form x-show="bukaBatal" x-cloak method="POST" action="{{ route('admin.snbp.buka-kembali', $setting) }}" class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                                    @csrf
                                    <input type="text" name="alasan" required placeholder="Alasan pembatalan finalisasi (wajib dicatat di log)" class="w-full sm:min-w-[260px] min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm">
                                    <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto">Konfirmasi batalkan finalisasi</x-tombol>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Navigasi 2 Tab Utama --}}
            <div class="mb-5 flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="tab = 'pendaftar'"
                    class="shrink-0 min-h-[44px] px-4 inline-flex items-center gap-2 rounded-full text-sm font-semibold transition cursor-pointer"
                    :class="tab === 'pendaftar' ? 'bg-tinta text-white shadow-xs' : 'bg-permukaan border border-garis text-teks hover:bg-kertas'"
                >
                    <span>Daftar pendaftar &amp; verifikasi</span>
                    <span class="px-2 py-0.5 rounded-full text-xs tabular-nums" :class="tab === 'pendaftar' ? 'bg-white/20 text-white' : 'bg-kertas text-teks-redup'">
                        {{ $totalPendaftarSemua }}
                    </span>
                    @if ($jumlahMenungguVerifikasi > 0)
                        <span class="h-2 w-2 rounded-full bg-kunyit shrink-0" title="{{ $jumlahMenungguVerifikasi }} menunggu verifikasi"></span>
                    @endif
                </button>

                <button
                    type="button"
                    @click="tab = 'pengaturan'"
                    class="shrink-0 min-h-[44px] px-4 inline-flex items-center gap-2 rounded-full text-sm font-semibold transition cursor-pointer"
                    :class="tab === 'pengaturan' ? 'bg-tinta text-white shadow-xs' : 'bg-permukaan border border-garis text-teks hover:bg-kertas'"
                >
                    <span>Pengaturan periode &amp; bobot</span>
                </button>
            </div>

            {{-- TAB 1: DAFTAR PENDAFTAR & VERIFIKASI PRESTASI --}}
            <div x-show="tab === 'pendaftar'" x-cloak class="space-y-4">
                {{-- Pilih Jurusan (baris penuh, rapi tanpa scrollbar terpotong) --}}
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($jurusans as $j)
                        <a
                            href="{{ route('admin.snbp.index', ['tahun_ajaran_id' => $taTerpilih, 'jurusan_id' => $j->id, 'tab' => 'pendaftar']) }}"
                            class="min-h-[40px] px-4 inline-flex items-center gap-1.5 rounded-full text-sm font-semibold transition {{ $jurusanTerpilih === $j->id ? 'bg-tinta text-white shadow-xs' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}"
                        >
                            <span>{{ $j->kode }}</span>
                            <span class="text-xs opacity-80 tabular-nums">({{ $jumlahPendaftarMap[$j->id] ?? 0 }})</span>
                        </a>
                    @endforeach
                </div>

                <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                    <div class="px-5 py-4 border-b border-garis space-y-3">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-judul text-lg font-semibold text-teks">
                                    Daftar pendaftar · {{ $jurusans->firstWhere('id', $jurusanTerpilih)?->kode }}
                                </h2>
                                <p class="text-xs text-teks-redup mt-0.5">
                                    Kuota: <strong class="text-teks tabular-nums">{{ $kuotaJur }}</strong> ·
                                    Pendaftar aktif: <strong class="text-teks tabular-nums">{{ $daftarEligible->count() }}</strong> ·
                                    Mode: <strong class="text-teks">{{ $isFinal ? 'Final (Snapshot)' : 'Dinamis' }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                                @if (! $isFinal)
                                    <x-tombol type="button" jenis="utama" class="flex-1 sm:flex-none" @click="modalManual = true">
                                        + Tambah siswa manual
                                    </x-tombol>
                                @endif
                                <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('admin.snbp.ekspor', [$setting, 'jurusan_id' => $jurusanTerpilih])">
                                    Ekspor Excel
                                </x-tombol>
                                <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('admin.snbp.ekspor-pdss', [$setting, 'jurusan_id' => $jurusanTerpilih])">
                                    Ekspor PDSS (.xlsx)
                                </x-tombol>
                            </div>
                        </div>

                        @if ($daftarEligible->isNotEmpty())
                            {{-- Filter Cepat & Pencarian --}}
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="filterStatus = 'semua'" class="min-h-[36px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filterStatus === 'semua' ? 'bg-tinta text-white' : 'bg-kertas text-teks hover:bg-garis/50'">
                                        Semua ({{ $daftarEligible->count() }})
                                    </button>
                                    <button type="button" @click="filterStatus = 'eligible'" class="min-h-[36px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filterStatus === 'eligible' ? 'bg-sukses text-white' : 'bg-sukses-lembut/70 text-sukses hover:bg-sukses-lembut'">
                                        Eligible ({{ $jumlahEligibleJurusan }})
                                    </button>
                                    <button type="button" @click="filterStatus = 'cadangan'" class="min-h-[36px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filterStatus === 'cadangan' ? 'bg-peringatan text-white' : 'bg-peringatan-lembut/70 text-peringatan hover:bg-peringatan-lembut'">
                                        Cadangan ({{ $jumlahCadanganJurusan }})
                                    </button>
                                    <button type="button" @click="filterStatus = 'menunggu'" class="min-h-[36px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filterStatus === 'menunggu' ? 'bg-tinta text-white' : 'bg-kertas border border-peringatan/40 text-peringatan hover:bg-peringatan-lembut/60'">
                                        Menunggu verifikasi ({{ $jumlahMenungguJurusan }})
                                    </button>
                                </div>

                                <div class="w-full md:w-64">
                                    <input
                                        type="search"
                                        x-model="cariPendaftar"
                                        aria-label="Cari nama atau NIS pendaftar"
                                        placeholder="Cari nama atau NIS..."
                                        class="w-full min-h-[40px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm"
                                    >
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($daftarEligible->isEmpty())
                        <div class="p-6"><x-keadaan-kosong judul="Belum ada pendaftar di jurusan ini" keterangan="Siswa kelas XII dengan nilai semester 1–5 lengkap dapat mendaftar saat modul dibuka." /></div>
                    @else
                        {{-- Tampilan Kartu Mobile (< md) --}}
                        <div class="md:hidden divide-y divide-garis">
                            @foreach ($daftarEligible as $row)
                                @php
                                    $pStatusVal = $row['prestasi_status']?->value ?? '';
                                    $buktiUrl = $row['prestasi_bukti_url'] ?? '';
                                    $isPdf = $buktiUrl !== '' && str_ends_with(strtolower(parse_url($buktiUrl, PHP_URL_PATH) ?: ''), '.pdf');
                                    $previewPayload = [
                                        'nama' => $row['nama'],
                                        'nis' => $row['nis'],
                                        'kelas' => $row['kelas_nama'],
                                        'prestasiNama' => $row['prestasi_nama'] ?? '',
                                        'prestasiTingkat' => $row['prestasi_tingkat']?->label() ?? '',
                                        'prestasiKeterangan' => $row['prestasi_keterangan'] ?? '',
                                        'prestasiStatus' => $pStatusVal,
                                        'prestasiStatusLabel' => $row['prestasi_status']?->label() ?? '',
                                        'prestasiCatatan' => $row['prestasi_catatan_admin'] ?? '',
                                        'url' => $buktiUrl,
                                        'isPdf' => $isPdf,
                                        'verifikasiUrl' => route('admin.snbp.pendaftaran.verifikasi-prestasi', $row['pendaftaran']),
                                    ];
                                @endphp
                                <div
                                    x-show="cocokFilter('{{ $row['status']->value }}', '{{ $pStatusVal }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['nis']) }}')"
                                    class="p-4 space-y-3"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full font-judul text-sm font-bold tabular-nums {{ $row['status']->value === 'eligible' ? 'bg-sukses-lembut text-sukses' : 'bg-kertas text-tinta border border-garis' }}">
                                                {{ $row['urutan'] }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-teks truncate">{{ $row['nama'] }}</div>
                                                <div class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }} · {{ $row['kelas_nama'] }} · Rank #{{ $row['rank_jurusan'] ?? '—' }}</div>
                                            </div>
                                        </div>
                                        <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" class="shrink-0" />
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 text-center">
                                        <div class="rounded-[10px] bg-kertas px-2 py-1.5">
                                            <p class="text-[11px] text-teks-redup">Rata 1–5</p>
                                            <p class="text-sm font-semibold text-teks tabular-nums">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</p>
                                        </div>
                                        <div class="rounded-[10px] bg-kertas px-2 py-1.5">
                                            <p class="text-[11px] text-teks-redup">Poin</p>
                                            <p class="text-sm font-semibold tabular-nums {{ $row['poin_prestasi'] > 0 ? 'text-sukses' : 'text-teks-redup' }}">{{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}</p>
                                        </div>
                                        <div class="rounded-[10px] bg-tinta/10 px-2 py-1.5">
                                            <p class="text-[11px] text-tinta">Skor Akhir</p>
                                            <p class="font-judul text-sm font-bold text-tinta tabular-nums">{{ number_format($row['skor_akhir'], 2, ',', '.') }}</p>
                                        </div>
                                    </div>

                                    @if ($row['punya_prestasi'])
                                        <div class="rounded-[10px] border border-garis bg-kertas/60 p-3 space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                <span class="px-2 py-0.5 rounded-full bg-tinta/10 text-tinta text-[11px] font-semibold">
                                                    {{ $row['prestasi_tingkat']?->label() ?? '—' }}
                                                </span>
                                                @if ($row['prestasi_status'])
                                                    <x-badge-status :status="$row['prestasi_status']->badgeStatus()" :teks="$row['prestasi_status']->label()" />
                                                @endif
                                            </div>
                                            <p class="text-xs font-semibold text-teks">{{ $row['prestasi_nama'] }}</p>
                                            @if ($row['prestasi_catatan_admin'])
                                                <p class="text-[11px] text-bahaya">Catatan: {{ $row['prestasi_catatan_admin'] }}</p>
                                            @endif
                                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                                @if ($buktiUrl)
                                                    <button type="button" @click="bukaPreview({{ Js::from($previewPayload) }})" class="min-h-[40px] px-3 rounded-[10px] border border-tinta/30 bg-permukaan text-tinta text-xs font-semibold hover:bg-kertas cursor-pointer">
                                                        Preview sertifikat
                                                    </button>
                                                @endif
                                                @if (! $isFinal && $pStatusVal !== 'disetujui')
                                                    <form method="POST" action="{{ route('admin.snbp.pendaftaran.verifikasi-prestasi', $row['pendaftaran']) }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="disetujui">
                                                        <button type="submit" class="min-h-[40px] px-3 rounded-[10px] bg-sukses text-white text-xs font-semibold cursor-pointer">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    @if (! $isFinal)
                                        <div class="flex justify-end">
                                            <form method="POST" action="{{ route('admin.snbp.pendaftaran.batalkan', $row['pendaftaran']) }}" data-konfirmasi="Batalkan pendaftaran eligible SNBP atas nama {{ $row['nama'] }} ({{ $row['nis'] }})? Pendaftar cadangan di bawahnya dapat naik otomatis." data-konfirmasi-judul="Batalkan pendaftaran siswa" data-konfirmasi-ya="Ya, batalkan" data-konfirmasi-jenis="bahaya">
                                                @csrf
                                                <button type="submit" class="min-h-[36px] px-3 rounded-[10px] border border-bahaya/30 bg-bahaya-lembut/60 text-bahaya text-xs font-semibold hover:bg-bahaya hover:text-white transition cursor-pointer">
                                                    Batalkan pendaftaran
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- Tampilan Tabel Desktop (>= md) --}}
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-kertas text-teks-redup border-b border-garis">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold text-right">Urutan</th>
                                        <th scope="col" class="px-4 py-3 font-semibold sticky left-0 z-10 bg-kertas shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">Siswa</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                                        <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata 1–5</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Prestasi &amp; Bukti</th>
                                        <th scope="col" class="px-4 py-3 font-semibold text-right">Poin</th>
                                        <th scope="col" class="px-4 py-3 font-semibold text-right">Skor Akhir</th>
                                        <th scope="col" class="px-4 py-3 font-semibold text-right">Rank 1–5</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                        @if (! $isFinal)
                                            <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-garis">
                                    @foreach ($daftarEligible as $row)
                                        @php
                                            $pStatusVal = $row['prestasi_status']?->value ?? '';
                                            $buktiUrl = $row['prestasi_bukti_url'] ?? '';
                                            $isPdf = $buktiUrl !== '' && str_ends_with(strtolower(parse_url($buktiUrl, PHP_URL_PATH) ?: ''), '.pdf');
                                            $previewPayload = [
                                                'nama' => $row['nama'],
                                                'nis' => $row['nis'],
                                                'kelas' => $row['kelas_nama'],
                                                'prestasiNama' => $row['prestasi_nama'] ?? '',
                                                'prestasiTingkat' => $row['prestasi_tingkat']?->label() ?? '',
                                                'prestasiKeterangan' => $row['prestasi_keterangan'] ?? '',
                                                'prestasiStatus' => $pStatusVal,
                                                'prestasiStatusLabel' => $row['prestasi_status']?->label() ?? '',
                                                'prestasiCatatan' => $row['prestasi_catatan_admin'] ?? '',
                                                'url' => $buktiUrl,
                                                'isPdf' => $isPdf,
                                                'verifikasiUrl' => route('admin.snbp.pendaftaran.verifikasi-prestasi', $row['pendaftaran']),
                                            ];
                                        @endphp
                                        @if ($kuotaJur > 0 && $row['urutan'] === $kuotaJur + 1)
                                            <tr x-show="filterStatus === 'semua' && cariPendaftar.trim() === ''" class="bg-peringatan-lembut/60">
                                                <td colspan="{{ $isFinal ? 9 : 10 }}" class="px-4 py-2 text-xs font-semibold text-peringatan text-center">
                                                    ── Batas kuota ({{ $kuotaJur }} siswa) · Di bawah garis ini berstatus Cadangan ──
                                                </td>
                                            </tr>
                                        @endif
                                        <tr
                                            x-show="cocokFilter('{{ $row['status']->value }}', '{{ $pStatusVal }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['nis']) }}')"
                                            class="hover:bg-kertas/50 align-top"
                                        >
                                            <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">{{ $row['urutan'] }}</td>
                                            <td class="px-4 py-3 sticky left-0 z-10 bg-permukaan max-w-[160px] sm:max-w-[240px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-judul font-bold {{ $row['status']->value === 'eligible' ? 'bg-sukses-lembut text-sukses' : 'bg-kertas text-tinta border border-garis' }}">
                                                        {{ strtoupper(substr($row['nama'], 0, 1)) }}
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="font-semibold text-teks truncate" title="{{ $row['nama'] }}">{{ $row['nama'] }}</div>
                                                        <div class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $row['kelas_nama'] }}</td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</td>
                                            <td class="px-4 py-3 min-w-[240px]">
                                                @if ($row['punya_prestasi'])
                                                    <div class="space-y-1.5" x-data="{ tolakBuka: false }">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="px-2 py-0.5 rounded-full bg-tinta/10 text-tinta text-[11px] font-semibold">
                                                                {{ $row['prestasi_tingkat']?->label() ?? '—' }}
                                                            </span>
                                                            @if ($row['prestasi_status'])
                                                                <x-badge-status :status="$row['prestasi_status']->badgeStatus()" :teks="$row['prestasi_status']->label()" />
                                                            @endif
                                                        </div>
                                                        <p class="text-xs font-semibold text-teks leading-snug">{{ $row['prestasi_nama'] }}</p>
                                                        @if ($row['prestasi_keterangan'])
                                                            <p class="text-[11px] text-teks-redup">{{ $row['prestasi_keterangan'] }}</p>
                                                        @endif
                                                        @if ($row['prestasi_catatan_admin'])
                                                            <p class="text-[11px] text-bahaya">Catatan: {{ $row['prestasi_catatan_admin'] }}</p>
                                                        @endif
                                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                                            @if ($buktiUrl)
                                                                <button
                                                                    type="button"
                                                                    @click="bukaPreview({{ Js::from($previewPayload) }})"
                                                                    class="min-h-[36px] px-2.5 rounded-[10px] border border-tinta/30 bg-permukaan inline-flex items-center gap-1 text-xs font-semibold text-tinta hover:bg-kertas cursor-pointer"
                                                                >
                                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                                                    <span>Preview bukti</span>
                                                                </button>
                                                            @endif
                                                            @if (! $isFinal)
                                                                @if ($pStatusVal !== 'disetujui')
                                                                    <form method="POST" action="{{ route('admin.snbp.pendaftaran.verifikasi-prestasi', $row['pendaftaran']) }}" class="inline">
                                                                        @csrf
                                                                        <input type="hidden" name="status" value="disetujui">
                                                                        <button type="submit" class="min-h-[36px] px-3 rounded-[10px] bg-sukses-lembut text-sukses border border-sukses/25 text-xs font-semibold hover:bg-sukses hover:text-white transition cursor-pointer">
                                                                            Setujui
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                                @if ($pStatusVal !== 'ditolak')
                                                                    <button type="button" @click="tolakBuka = !tolakBuka" class="min-h-[36px] px-3 rounded-[10px] bg-bahaya-lembut/70 text-bahaya border border-bahaya/25 text-xs font-semibold hover:bg-bahaya hover:text-white transition cursor-pointer">
                                                                        Tolak
                                                                    </button>
                                                                @endif
                                                            @endif
                                                        </div>
                                                        @if (! $isFinal)
                                                            <form x-show="tolakBuka" x-cloak method="POST" action="{{ route('admin.snbp.pendaftaran.verifikasi-prestasi', $row['pendaftaran']) }}" class="pt-1.5 flex flex-col gap-2">
                                                                @csrf
                                                                <input type="hidden" name="status" value="ditolak">
                                                                <input type="text" name="catatan" maxlength="255" placeholder="Alasan penolakan (opsional)" class="w-full min-h-[40px] rounded-[10px] border border-garis bg-permukaan px-2.5 text-sm">
                                                                <div class="flex gap-1.5">
                                                                    <button type="submit" class="min-h-[36px] px-3 rounded-[10px] bg-bahaya text-white text-xs font-semibold cursor-pointer">Konfirmasi tolak</button>
                                                                    <button type="button" @click="tolakBuka = false" class="min-h-[36px] px-3 rounded-[10px] border border-garis text-xs text-teks-redup hover:bg-kertas cursor-pointer">Batal</button>
                                                                </div>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-xs text-teks-redup">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap {{ $row['poin_prestasi'] > 0 ? 'font-semibold text-sukses' : 'text-teks-redup' }}">
                                                {{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums whitespace-nowrap">
                                                {{ number_format($row['skor_akhir'], 2, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['rank_jurusan'] ?? '—' }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" />
                                            </td>
                                            @if (! $isFinal)
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <form method="POST" action="{{ route('admin.snbp.pendaftaran.batalkan', $row['pendaftaran']) }}" data-konfirmasi="Batalkan pendaftaran eligible SNBP atas nama {{ $row['nama'] }} ({{ $row['nis'] }})? Pendaftar cadangan di bawahnya dapat naik otomatis." data-konfirmasi-judul="Batalkan pendaftaran siswa" data-konfirmasi-ya="Ya, batalkan" data-konfirmasi-jenis="bahaya">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center min-h-[36px] px-3 rounded-[10px] border border-bahaya/30 bg-bahaya-lembut/60 text-bahaya text-xs font-semibold hover:bg-bahaya hover:text-white transition cursor-pointer">
                                                            Batalkan
                                                        </button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{-- TAB 2: PENGATURAN PERIODE, POIN PRESTASI, KUOTA, & MAPEL PRIORITAS --}}
            <div x-show="tab === 'pengaturan'" x-cloak class="space-y-6">
                {{-- Jadwal & Pengumuman --}}
                <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
                    <h2 class="font-judul text-lg font-semibold text-teks mb-4">Jadwal &amp; pengumuman untuk siswa</h2>
                    <form method="POST" action="{{ route('admin.snbp.jadwal', $setting) }}" class="space-y-4">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="tanggal_buka" class="block text-sm font-medium text-teks mb-1">Tanggal buka (opsional)</label>
                                <input id="tanggal_buka" type="datetime-local" name="tanggal_buka" value="{{ old('tanggal_buka', $setting->tanggal_buka?->format('Y-m-d\TH:i')) }}" @disabled($isFinal) class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm">
                                @error('tanggal_buka') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="tanggal_tutup" class="block text-sm font-medium text-teks mb-1">Deadline pendaftaran / tanggal tutup <span class="text-bahaya">*</span></label>
                                <input id="tanggal_tutup" type="datetime-local" name="tanggal_tutup" value="{{ old('tanggal_tutup', $setting->tanggal_tutup?->format('Y-m-d\TH:i')) }}" required @disabled($isFinal) class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm">
                                @error('tanggal_tutup') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="catatan_snbp" class="block text-sm font-medium text-teks mb-1">Catatan pengumuman untuk siswa</label>
                            <textarea
                                id="catatan_snbp"
                                name="catatan"
                                rows="4"
                                maxlength="1000"
                                placeholder="Tulis pengumuman penting yang akan tampil di halaman SNBP siswa..."
                                @disabled($isFinal)
                                class="w-full rounded-[10px] border border-garis bg-permukaan px-3.5 py-2.5 text-base sm:text-sm leading-relaxed"
                            >{{ old('catatan', $setting->catatan) }}</textarea>
                            @error('catatan') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            <div class="mt-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <p class="text-xs text-teks-redup">Tampil di bagian atas halaman SNBP siswa (maks. 1.000 karakter).</p>
                                @if (! $isFinal)
                                    <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto shrink-0">Simpan jadwal &amp; pengumuman</x-tombol>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Pengaturan Poin Prestasi --}}
                <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
                    <div class="mb-4">
                        <h2 class="font-judul text-lg font-semibold text-teks">Poin prestasi pendukung (semester 1–5)</h2>
                        <p class="text-xs text-teks-redup mt-0.5">
                            Skor Eligible = <strong>Rata-rata Sem 1–5 + Poin Prestasi</strong>. Berlaku untuk 1 prestasi tertinggi siswa setelah bukti sertifikat disetujui admin.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.snbp.bobot-prestasi', $setting) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label for="poin_prestasi_kota" class="block text-xs font-medium text-teks-redup mb-1">Kota / Kabupaten</label>
                                <input id="poin_prestasi_kota" type="number" step="0.05" min="0" max="50" name="poin_prestasi_kota" value="{{ old('poin_prestasi_kota', number_format($setting->poinUntukTingkat(\App\Enums\TingkatPrestasi::KotaKab), 2, '.', '')) }}" @disabled($isFinal) required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-right font-semibold tabular-nums text-base sm:text-sm">
                                @error('poin_prestasi_kota') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="poin_prestasi_provinsi" class="block text-xs font-medium text-teks-redup mb-1">Provinsi</label>
                                <input id="poin_prestasi_provinsi" type="number" step="0.05" min="0" max="50" name="poin_prestasi_provinsi" value="{{ old('poin_prestasi_provinsi', number_format($setting->poinUntukTingkat(\App\Enums\TingkatPrestasi::Provinsi), 2, '.', '')) }}" @disabled($isFinal) required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-right font-semibold tabular-nums text-base sm:text-sm">
                                @error('poin_prestasi_provinsi') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="poin_prestasi_nasional" class="block text-xs font-medium text-teks-redup mb-1">Nasional</label>
                                <input id="poin_prestasi_nasional" type="number" step="0.05" min="0" max="50" name="poin_prestasi_nasional" value="{{ old('poin_prestasi_nasional', number_format($setting->poinUntukTingkat(\App\Enums\TingkatPrestasi::Nasional), 2, '.', '')) }}" @disabled($isFinal) required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-right font-semibold tabular-nums text-base sm:text-sm">
                                @error('poin_prestasi_nasional') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="poin_prestasi_internasional" class="block text-xs font-medium text-teks-redup mb-1">Internasional</label>
                                <input id="poin_prestasi_internasional" type="number" step="0.05" min="0" max="50" name="poin_prestasi_internasional" value="{{ old('poin_prestasi_internasional', number_format($setting->poinUntukTingkat(\App\Enums\TingkatPrestasi::Internasional), 2, '.', '')) }}" @disabled($isFinal) required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-right font-semibold tabular-nums text-base sm:text-sm">
                                @error('poin_prestasi_internasional') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        @if (! $isFinal)
                            <div>
                                <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Simpan poin prestasi</x-tombol>
                            </div>
                        @endif
                    </form>
                </div>

                {{-- Kuota & Mapel Prioritas --}}
                <div class="grid lg:grid-cols-2 gap-6">
                    <div class="rounded-[16px] border border-garis bg-permukaan p-5">
                        <h2 class="font-judul text-lg font-semibold text-teks mb-3">Kuota per jurusan</h2>
                        <form method="POST" action="{{ route('admin.snbp.kuota', $setting) }}">
                            @csrf
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                                        <tr>
                                            <th scope="col" class="px-3 py-2.5 font-semibold">Jurusan</th>
                                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">Siswa XII</th>
                                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">Pendaftar</th>
                                            <th scope="col" class="px-3 py-2.5 font-semibold text-right">Kuota</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-garis">
                                        @foreach ($jurusans as $j)
                                            @php $kuota = $kuotaMap[$j->id] ?? 0; @endphp
                                            <tr>
                                                <td class="px-3 py-2.5 font-semibold text-teks">{{ $j->kode }}</td>
                                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $jumlahKelasXiiMap[$j->id] ?? 0 }}</td>
                                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $jumlahPendaftarMap[$j->id] ?? 0 }}</td>
                                                <td class="px-3 py-2.5 text-right">
                                                    <input type="number" min="0" max="1000" aria-label="Kuota {{ $j->kode }}" name="kuota[{{ $j->id }}]" value="{{ $kuota }}" @disabled($isFinal) class="w-20 min-h-[40px] rounded-[10px] border border-garis px-2.5 text-right tabular-nums">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (! $isFinal)
                                <div class="mt-4">
                                    <x-tombol type="submit" jenis="sekunder">Simpan kuota</x-tombol>
                                </div>
                            @endif
                        </form>
                    </div>

                    <div class="rounded-[16px] border border-garis bg-permukaan p-5">
                        <div class="mb-3">
                            <h2 class="font-judul text-lg font-semibold text-teks">Mapel prioritas (aturan imbang)</h2>
                            <p class="text-xs text-teks-redup">Dipakai saat skor akhir &amp; rata-rata imbang. Urutan 1 = prioritas tertinggi.</p>
                        </div>

                        <div class="mb-4 flex flex-wrap gap-1.5">
                            @foreach ($jurusans as $j)
                                <a href="{{ route('admin.snbp.index', ['tahun_ajaran_id' => $taTerpilih, 'jurusan_id' => $j->id, 'tab' => 'pengaturan']) }}" class="px-3 py-1.5 rounded-full text-xs font-semibold {{ $jurusanTerpilih === $j->id ? 'bg-tinta text-white' : 'bg-kertas text-teks border border-garis' }}">
                                    {{ $j->kode }}
                                </a>
                            @endforeach
                        </div>

                        @if ($prioritasList->isEmpty())
                            <p class="text-sm text-teks-redup py-3">Belum ada mapel prioritas untuk jurusan ini (otomatis memakai fallback sem 5 → 1 lalu NIS).</p>
                        @else
                            <div class="divide-y divide-garis border border-garis rounded-[10px] mb-4">
                                @foreach ($prioritasList as $idx => $pr)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-kunyit-lembut text-xs font-bold text-teks tabular-nums">{{ $pr->urutan }}</span>
                                            <span class="text-sm font-medium text-teks truncate">{{ $pr->mapel->nama }} ({{ $pr->mapel->kode }})</span>
                                        </div>
                                        @if (! $isFinal)
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <form method="POST" action="{{ route('admin.snbp.prioritas.geser', $pr) }}">
                                                    @csrf
                                                    <input type="hidden" name="arah" value="naik">
                                                    <button type="submit" @disabled($idx === 0) aria-label="Naikkan prioritas" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-[10px] border border-garis text-teks hover:bg-kertas disabled:opacity-30 cursor-pointer">
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 15.5v-11m-4.5 4.5L10 4.5 14.5 9"/></svg>
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.snbp.prioritas.geser', $pr) }}">
                                                    @csrf
                                                    <input type="hidden" name="arah" value="turun">
                                                    <button type="submit" @disabled($idx === $prioritasList->count() - 1) aria-label="Turunkan prioritas" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-[10px] border border-garis text-teks hover:bg-kertas disabled:opacity-30 cursor-pointer">
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 4.5v11m-4.5-4.5L10 15.5 14.5 11"/></svg>
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.snbp.prioritas.hapus', $pr) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="min-h-[40px] px-2.5 rounded-[10px] text-xs font-medium text-bahaya hover:bg-bahaya-lembut cursor-pointer">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (! $isFinal && $mapelTersedia->isNotEmpty())
                            <form method="POST" action="{{ route('admin.snbp.prioritas.tambah', $setting) }}" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="hidden" name="jurusan_id" value="{{ $jurusanTerpilih }}">
                                <select name="mapel_id" aria-label="Pilih mata pelajaran prioritas" required class="w-full sm:flex-1 min-w-0 min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                                    @foreach ($mapelTersedia as $m)
                                        <option value="{{ $m->id }}">{{ $m->kode }} — {{ $m->nama }}</option>
                                    @endforeach
                                </select>
                                <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto shrink-0">Tambah</x-tombol>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Modal Preview Sertifikat + Verifikasi Langsung --}}
            <div
                x-show="previewBuka"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-preview-sertifikat"
            >
                <div class="fixed inset-0 bg-teks/55 backdrop-blur-[2px]" @click="previewBuka = false"></div>
                <div class="relative z-10 w-full max-w-2xl rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[92vh] overflow-y-auto space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-preview-sertifikat" class="font-judul text-lg font-semibold text-teks truncate" x-text="preview.prestasiNama"></h2>
                            <p class="text-xs text-teks-redup mt-0.5">
                                <strong class="text-teks" x-text="preview.nama"></strong>
                                (<span class="tabular-nums" x-text="preview.nis"></span> · <span x-text="preview.kelas"></span>) ·
                                Tingkat <strong class="text-tinta" x-text="preview.prestasiTingkat"></strong>
                            </p>
                            <p x-show="preview.prestasiKeterangan" class="text-xs text-teks-redup mt-0.5" x-text="preview.prestasiKeterangan"></p>
                        </div>
                        <button type="button" @click="previewBuka = false" aria-label="Tutup preview" class="min-h-[44px] min-w-[44px] -mr-2 -mt-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer shrink-0">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="rounded-[10px] border border-garis bg-kertas p-2">
                        <template x-if="preview.isPdf">
                            <iframe :src="preview.url" class="w-full h-[52vh] rounded-[10px] bg-permukaan" title="Preview sertifikat PDF"></iframe>
                        </template>
                        <template x-if="!preview.isPdf && preview.url">
                            <img :src="preview.url" :alt="'Sertifikat ' + preview.nama" class="max-h-[52vh] mx-auto rounded-[10px] object-contain">
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-teks-redup">Status saat ini: <strong class="text-teks" x-text="preview.prestasiStatusLabel || '—'"></strong></span>
                        <a :href="preview.url" target="_blank" rel="noopener noreferrer" class="font-semibold text-tinta hover:underline">
                            Buka di tab baru
                        </a>
                    </div>

                    @if (! $isFinal)
                        <div class="pt-3 border-t border-garis space-y-3">
                            <div class="flex flex-col sm:flex-row gap-2">
                                <form method="POST" :action="preview.verifikasiUrl" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="status" value="disetujui">
                                    <button type="submit" class="w-full min-h-[44px] px-4 rounded-[10px] bg-sukses text-white text-sm font-semibold hover:bg-sukses/90 transition cursor-pointer">
                                        Setujui prestasi &amp; tambahkan poin
                                    </button>
                                </form>
                            </div>
                            <form method="POST" :action="preview.verifikasiUrl" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="hidden" name="status" value="ditolak">
                                <input type="text" name="catatan" maxlength="255" placeholder="Alasan penolakan (opsional, mis. sertifikat tidak terbaca / di bawah tingkat kota)" class="flex-1 min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                                <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto shrink-0">Tolak prestasi</x-tombol>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
            {{-- Modal Tambah Siswa Eligible Manual oleh Admin --}}
            @if (! $isFinal)
                <div
                    x-show="modalManual"
                    x-cloak
                    x-transition.opacity
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-teks/50 backdrop-blur-xs"
                    role="dialog"
                    aria-modal="true"
                >
                    <div @click.outside="modalManual = false" class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-[16px] border border-garis bg-permukaan shadow-xl">
                        <div class="px-5 py-4 border-b border-garis flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-judul text-lg font-bold text-teks">Tambah pendaftar SNBP manual</h3>
                                <p class="text-xs text-teks-redup mt-0.5">Jurusan {{ $jurusans->firstWhere('id', $jurusanTerpilih)?->kode }} · Daftarkan siswa kelas XII yang belum mendaftar.</p>
                            </div>
                            <button type="button" @click="modalManual = false" aria-label="Tutup modal" class="h-9 w-9 rounded-[10px] inline-flex items-center justify-center text-teks-redup hover:bg-kertas hover:text-teks cursor-pointer">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('admin.snbp.tambah-manual', $setting) }}" enctype="multipart/form-data" class="p-5 space-y-4">
                            @csrf

                            @if ($calonSiswaManual->isEmpty())
                                <p class="text-sm text-teks-redup py-4 text-center">Semua siswa kelas XII aktif di jurusan ini sudah terdaftar pada periode SNBP ini.</p>
                            @else
                                <div>
                                    <label for="manual_siswa_id" class="block text-sm font-medium text-teks mb-1">Pilih siswa kelas XII <span class="text-bahaya">*</span></label>
                                    <select id="manual_siswa_id" name="siswa_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                                        <option value="">— Pilih siswa —</option>
                                        @foreach ($calonSiswaManual as $cs)
                                            <option value="{{ $cs['id'] }}" @selected((int) old('siswa_id') === $cs['id'])>
                                                {{ $cs['nama'] }} ({{ $cs['nis'] }} · {{ $cs['kelas'] }}) — {{ $cs['is_lengkap'] ? 'Rata 1–5: '.number_format((float) $cs['rata_snbp'], 2, ',', '.') : 'Nilai belum lengkap' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('siswa_id') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                </div>

                                <div class="pt-2 border-t border-garis space-y-3">
                                    <label class="inline-flex items-center gap-2 text-sm font-medium text-teks cursor-pointer">
                                        <input type="checkbox" name="punya_prestasi" value="1" x-model="manualPunyaPrestasi" class="h-4 w-4">
                                        <span>Siswa memiliki prestasi tertinggi (opsional)</span>
                                    </label>

                                    <div x-show="manualPunyaPrestasi" x-cloak class="space-y-3 rounded-[10px] border border-garis bg-kertas/50 p-3.5">
                                        <div>
                                            <label for="manual_prestasi_nama" class="block text-xs font-medium text-teks-redup mb-1">Nama prestasi <span class="text-bahaya">*</span></label>
                                            <input id="manual_prestasi_nama" name="prestasi_nama" type="text" value="{{ old('prestasi_nama') }}" maxlength="200" placeholder="Mis. Juara 1 LKS Tingkat Provinsi" class="w-full min-h-[42px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                                            @error('prestasi_nama') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="manual_prestasi_tingkat" class="block text-xs font-medium text-teks-redup mb-1">Tingkat prestasi <span class="text-bahaya">*</span></label>
                                            <select id="manual_prestasi_tingkat" name="prestasi_tingkat" class="w-full min-h-[42px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                                                <option value="">— Pilih tingkat —</option>
                                                @foreach ($tingkatPrestasiList as $tp)
                                                    <option value="{{ $tp->value }}" @selected(old('prestasi_tingkat') === $tp->value)>{{ $tp->label() }}</option>
                                                @endforeach
                                            </select>
                                            @error('prestasi_tingkat') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="manual_prestasi_ket" class="block text-xs font-medium text-teks-redup mb-1">Penyelenggara / tahun (opsional)</label>
                                            <input id="manual_prestasi_ket" name="prestasi_keterangan" type="text" value="{{ old('prestasi_keterangan') }}" maxlength="300" class="w-full min-h-[42px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                                        </div>
                                        <div>
                                            <label for="manual_prestasi_bukti" class="block text-xs font-medium text-teks-redup mb-1">Bukti sertifikat (opsional, JPG/PNG/PDF maks 2 MB)</label>
                                            <input id="manual_prestasi_bukti" name="prestasi_bukti" type="file" accept=".jpg,.jpeg,.png,.pdf" class="block w-full">
                                            @error('prestasi_bukti') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                        </div>
                                        <label class="inline-flex items-center gap-2 text-xs font-medium text-teks cursor-pointer">
                                            <input type="checkbox" name="langsung_setujui" value="1" checked class="h-4 w-4">
                                            <span>Langsung setujui prestasi &amp; tambahkan poin</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="flex flex-wrap justify-end gap-2 pt-2">
                                    <x-tombol type="button" jenis="sekunder" @click="modalManual = false">Batal</x-tombol>
                                    <x-tombol type="submit">Daftarkan siswa</x-tombol>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            @endif
        </div>
    @endif
</x-layouts.admin>
