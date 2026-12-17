<x-layouts.admin title="Penempatan & Kenaikan Kelas">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Penempatan &amp; kenaikan kelas</h1>
        <p class="mt-1 text-sm text-teks-redup">Gunakan <strong>Impor Excel</strong> untuk pembagian massal ratusan siswa, <strong>Naik 1 klik</strong> dari kelas tahun lalu, atau <strong>Pilih cepat</strong> tanpa perlu mencentang satu per satu.</p>
    </div>

    @if (session('import_penempatan_errors'))
        @php $errList = session('import_penempatan_errors'); @endphp
        <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
            <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                <span>Impor penempatan kelas dibatalkan. Tidak ada data yang disimpan.</span>
            </h2>
            <ul class="mt-2 space-y-1 text-sm list-disc list-inside max-h-56 overflow-y-auto">
                @foreach (array_slice($errList, 0, 30) as $err)
                    <li>Baris {{ $err['baris'] }}, kolom "{{ $err['kolom'] }}": {{ $err['alasan'] }}</li>
                @endforeach
                @if (count($errList) > 30)
                    <li class="font-semibold">...dan {{ count($errList) - 30 }} masalah lainnya.</li>
                @endif
            </ul>
        </div>
    @endif

    {{-- Bagian 1: Import Penempatan Kelas Massal via Excel (Tercepat) --}}
    <div
        class="mb-6 rounded-[16px] border border-garis bg-permukaan p-5"
        x-data="{
            taImpor: '{{ $taTerpilih }}',
            jurusanImpor: '{{ $kelasTerpilih?->jurusan_id ?? '' }}',
            urlTemplate() {
                const p = new URLSearchParams({ tahun_ajaran_id: this.taImpor, jurusan_id: this.jurusanImpor });
                return '{{ route('admin.riwayat-kelas.template') }}?' + p.toString();
            }
        }"
    >
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks">1. Impor penempatan massal dari Excel (disarankan)</h2>
                <p class="text-xs text-teks-redup mt-0.5">Unduh template berisi daftar siswa yang belum ditempatkan, isi kolom <strong>Nama Kelas</strong> (mis. XII-B1, XII-B2), lalu unggah sekaligus.</p>
            </div>
            <x-tombol jenis="sekunder" href="#" x-bind:href="urlTemplate()" class="w-full sm:w-auto shrink-0">
                Unduh template penempatan (.xls)
            </x-tombol>
        </div>

        <form method="POST" action="{{ route('admin.riwayat-kelas.impor') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label for="rk_ta_impor" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
                <select id="rk_ta_impor" name="tahun_ajaran_id" x-model="taImpor" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($tahunAjarans as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rk_jur_impor" class="block text-xs font-medium text-teks-redup mb-1">Filter jurusan (untuk template)</label>
                <select id="rk_jur_impor" x-model="jurusanImpor" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    <option value="">Semua jurusan</option>
                    @foreach ($jurusans as $j)
                        <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rk_file" class="block text-xs font-medium text-teks-redup mb-1">File Excel (.xls / .xlsx)</label>
                <input id="rk_file" type="file" name="file" accept=".xls,.xlsx" required class="block w-full">
            </div>
            <div>
                <x-tombol type="submit" class="w-full">Impor penempatan</x-tombol>
            </div>
        </form>
    </div>

    {{-- Kelulusan Massal Kelas XII --}}
    @php $totalAktifXii = $kelasXiiTaIni->sum('siswa_aktif_count'); @endphp
    @if ($kelasXiiTaIni->isNotEmpty())
        <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                <div>
                    <h2 class="font-judul text-base sm:text-lg font-semibold text-teks">Kelulusan massal siswa kelas XII</h2>
                    <p class="text-xs text-teks-redup mt-0.5">
                        Ubah status siswa kelas XII pada TA terpilih menjadi <strong>Lulus</strong> sekaligus saat pergantian tahun ajaran. Seluruh riwayat kelas, nilai, dan peringkat tetap tersimpan aman sebagai arsip.
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-kertas border border-garis text-xs font-semibold text-tinta tabular-nums shrink-0">
                    {{ $totalAktifXii }} siswa XII masih aktif
                </span>
            </div>

            <form
                method="POST"
                action="{{ route('admin.riwayat-kelas.luluskan') }}"
                class="grid grid-cols-1 sm:flex sm:flex-wrap sm:items-end gap-3"
                data-konfirmasi="Luluskan siswa aktif pada kelas XII yang dipilih? Status siswa akan berubah menjadi Lulus dan tidak muncul lagi di daftar siswa aktif tahun ajaran baru (arsip nilai tetap aman)."
                data-konfirmasi-judul="Konfirmasi kelulusan massal kelas XII"
                data-konfirmasi-ya="Ya, luluskan sekarang"
                data-konfirmasi-jenis="bahaya"
            >
                @csrf
                <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                <div class="w-full sm:flex-1 min-w-0">
                    <label for="lulus_kelas_id" class="block text-xs font-medium text-teks-redup mb-1">Cakupan kelas XII (TA terpilih)</label>
                    <select id="lulus_kelas_id" name="kelas_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                        <option value="">Semua kelas XII pada TA ini ({{ $totalAktifXii }} siswa aktif)</option>
                        @foreach ($kelasXiiTaIni as $kx)
                            <option value="{{ $kx->id }}">{{ $kx->nama }} — {{ $kx->jurusan->kode }} ({{ $kx->siswa_aktif_count }} siswa aktif)</option>
                        @endforeach
                    </select>
                </div>
                <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto" :disabled="$totalAktifXii === 0">
                    Luluskan siswa XII
                </x-tombol>
            </form>
        </div>
    @endif

    {{-- Filter Tahun Ajaran & Kelas Tujuan --}}
    <form method="GET" action="{{ route('admin.riwayat-kelas.index') }}" class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-[12rem_1fr_auto] items-end gap-3">
        <div class="w-full">
            <label for="tahun_ajaran_id" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
            <select id="tahun_ajaran_id" name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                @foreach ($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}" @selected($taTerpilih == $ta->id)>{{ $ta->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full min-w-0">
            <label for="kelas_id" class="block text-xs font-medium text-teks-redup mb-1">Kelas tujuan</label>
            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                @forelse ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>{{ $k->nama }} ({{ $k->jurusan->kode }} · Tingkat {{ $k->tingkat }})</option>
                @empty
                    <option value="">Belum ada kelas di tahun ajaran ini</option>
                @endforelse
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
    </form>

    @if (! $kelasTerpilih)
        <x-keadaan-kosong
            judul="Belum ada kelas untuk tahun ajaran ini"
            keterangan="Buat kelas terlebih dahulu di menu Kelas sebelum menempatkan siswa."
        >
            <x-tombol :href="route('admin.kelas.index')">Buka menu Kelas</x-tombol>
        </x-keadaan-kosong>
    @else
        {{-- Bagian 2: Naik Kelas 1 Klik dari Kelas Tahun Ajaran Sebelumnya --}}
        @if ($kelasAsalList->isNotEmpty())
            <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 sm:p-5">
                <h2 class="font-judul text-lg font-semibold text-teks mb-1">2. Naik kelas otomatis 1 klik dari kelas tahun lalu</h2>
                <p class="text-xs text-teks-redup mb-3">Memindahkan seluruh siswa aktif dari kelas asal jurusan {{ $kelasTerpilih->jurusan->kode }} ke <strong>{{ $kelasTerpilih->nama }}</strong> sekaligus tanpa menimpa riwayat lama.</p>
                <form method="POST" action="{{ route('admin.riwayat-kelas.naik-dari-kelas') }}" class="grid grid-cols-1 sm:flex sm:flex-wrap sm:items-end gap-3" data-konfirmasi="Tempatkan seluruh siswa aktif dari kelas asal ke {{ $kelasTerpilih->nama }}?" data-konfirmasi-judul="Naikkan kelas massal" data-konfirmasi-ya="Ya, naikkan semua" data-konfirmasi-jenis="utama">
                    @csrf
                    <input type="hidden" name="kelas_tujuan_id" value="{{ $kelasTerpilih->id }}">
                    <div class="w-full sm:flex-1 min-w-0">
                        <label for="kelas_asal_id" class="block text-xs font-medium text-teks-redup mb-1">Kelas asal (tahun ajaran lain)</label>
                        <select id="kelas_asal_id" name="kelas_asal_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                            @foreach ($kelasAsalList as $ka)
                                <option value="{{ $ka->id }}">{{ $ka->nama }} — TA {{ $ka->tahunAjaran->nama }} ({{ $ka->riwayat_kelas_count }} siswa)</option>
                            @endforeach
                        </select>
                    </div>
                    <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Naikkan semua ke {{ $kelasTerpilih->nama }}</x-tombol>
                </form>
            </div>
        @endif

        <div class="grid lg:grid-cols-2 gap-6">
            {{-- Bagian 3: Daftar Calon Siswa dengan Pencarian + Pilih Cepat N Pertama --}}
            <div
                class="rounded-[16px] border border-garis bg-permukaan p-5"
                x-data="{
                    cari: '',
                    jumlahCepat: 36,
                    terpilih: [],
                    semuaSiswa: {{ Js::from($calonSiswa->map(fn ($s) => [
                        'id' => $s->id,
                        'nis' => $s->nis,
                        'nama' => $s->nama,
                        'angkatan' => $s->angkatan,
                    ])->values()) }},
                    get tersaring() {
                        const q = this.cari.trim().toLowerCase();
                        if (!q) return this.semuaSiswa;
                        return this.semuaSiswa.filter(s => s.nama.toLowerCase().includes(q) || s.nis.toLowerCase().includes(q));
                    },
                    pilihCepat() {
                        const n = Math.max(1, parseInt(this.jumlahCepat) || 0);
                        this.terpilih = this.tersaring.slice(0, n).map(s => String(s.id));
                    },
                    pilihSemuaTersaring() {
                        this.terpilih = this.tersaring.map(s => String(s.id));
                    },
                    kosongkan() {
                        this.terpilih = [];
                    }
                }"
            >
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h2 class="font-judul text-lg font-semibold text-teks">Siswa belum ditempatkan ({{ $calonSiswa->count() }})</h2>
                        <p class="text-xs text-teks-redup">Jurusan {{ $kelasTerpilih->jurusan->kode }} · <strong class="text-tinta" x-text="terpilih.length + ' siswa dipilih'"></strong></p>
                    </div>
                </div>

                @if ($calonSiswa->isEmpty())
                    <p class="text-sm text-teks-redup py-6 text-center">Semua siswa aktif jurusan {{ $kelasTerpilih->jurusan->kode }} sudah ditempatkan pada tahun ajaran ini.</p>
                @else
                    {{-- Pencarian & Pilih Cepat N Teratas --}}
                    <div class="space-y-2.5 pb-3 mb-3 border-b border-garis">
                        <input
                            type="search"
                            x-model="cari"
                            aria-label="Cari nama atau NIS siswa"
                            placeholder="Cari nama atau NIS..."
                            class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm"
                        >
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-teks-redup">Pilih cepat:</span>
                            <input type="number" min="1" x-model="jumlahCepat" aria-label="Jumlah pilih cepat" class="w-16 min-h-[40px] rounded-[10px] border border-garis px-2 text-sm text-center tabular-nums">
                            <button type="button" @click="pilihCepat()" class="min-h-[40px] px-3 rounded-[10px] bg-tinta text-white text-xs font-medium hover:bg-tinta-gelap cursor-pointer">
                                Pilih N teratas
                            </button>
                            <button type="button" @click="pilihSemuaTersaring()" class="min-h-[40px] px-3 rounded-[10px] border border-garis text-xs font-medium text-teks hover:bg-kertas cursor-pointer">
                                Semua (<span x-text="tersaring.length"></span>)
                            </button>
                            <button type="button" @click="kosongkan()" x-show="terpilih.length > 0" class="min-h-[40px] px-2.5 text-xs font-medium text-bahaya hover:underline cursor-pointer">
                                Reset
                            </button>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.riwayat-kelas.store') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $kelasTerpilih->id }}">

                        <div class="max-h-[380px] overflow-y-auto divide-y divide-garis">
                            <template x-for="s in tersaring" :key="s.id">
                                <label class="flex items-center justify-between gap-3 py-2.5 cursor-pointer hover:bg-kertas/50 px-1 rounded">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <input type="checkbox" name="siswa_ids[]" :value="String(s.id)" x-model="terpilih" class="h-4 w-4 shrink-0">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-teks truncate" x-text="s.nama"></div>
                                            <div class="text-xs text-teks-redup tabular-nums" x-text="'NIS ' + s.nis + ' · Angkatan ' + s.angkatan"></div>
                                        </div>
                                    </div>
                                </label>
                            </template>
                        </div>

                        <div class="mt-4 pt-3 border-t border-garis">
                            <x-tombol type="submit" class="w-full" ::disabled="terpilih.length === 0">
                                <span x-text="terpilih.length > 0 ? 'Tempatkan ' + terpilih.length + ' siswa ke {{ $kelasTerpilih->nama }}' : 'Pilih siswa terlebih dahulu'"></span>
                            </x-tombol>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Daftar siswa di kelas terpilih --}}
            <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden h-fit">
                <div class="px-5 py-4 border-b border-garis flex items-center justify-between">
                    <h2 class="font-judul text-lg font-semibold text-teks">Anggota {{ $kelasTerpilih->nama }} ({{ $anggotaKelas->count() }})</h2>
                </div>

                @if ($anggotaKelas->isEmpty())
                    <p class="text-sm text-teks-redup p-6 text-center">Belum ada siswa di kelas ini.</p>
                @else
                    <div class="divide-y divide-garis max-h-[500px] overflow-y-auto">
                        @foreach ($anggotaKelas as $idx => $r)
                            <div class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-kertas/50">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-teks truncate">{{ $idx + 1 }}. {{ $r->siswa->nama }}</div>
                                    <div class="text-xs text-teks-redup tabular-nums">NIS {{ $r->siswa->nis }}</div>
                                </div>
                                <form method="POST" action="{{ route('admin.riwayat-kelas.destroy', $r) }}" data-konfirmasi="Keluarkan {{ $r->siswa->nama }} dari {{ $kelasTerpilih->nama }}?" data-konfirmasi-judul="Keluarkan siswa dari kelas" data-konfirmasi-ya="Ya, keluarkan" data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-bahaya hover:underline cursor-pointer">Keluarkan</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-layouts.admin>
