<x-layouts.admin title="Pengaturan Sekolah">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Pengaturan sekolah, kop transkrip &amp; KKTP</h1>
        <p class="mt-1 text-sm text-teks-redup">Atur identitas sekolah, batas KKTP, kop surat transkrip nilai PDF, dan tanda tangan kepala sekolah.</p>
    </div>

    <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid lg:grid-cols-12 gap-6">
            {{-- Kartu Identitas Sekolah --}}
            <div class="lg:col-span-7 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="font-judul text-lg font-semibold text-teks">Identitas sekolah</h2>
                    <p class="text-xs text-teks-redup mt-0.5">Nama, alamat, dan logo sekolah ditampilkan di halaman login, beranda, serta identitas transkrip nilai.</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label for="nama_sekolah" class="block text-sm font-medium text-teks mb-1">Nama sekolah <span class="text-bahaya">*</span></label>
                        <input
                            id="nama_sekolah"
                            name="nama_sekolah"
                            type="text"
                            value="{{ old('nama_sekolah', $pengaturan->nama_sekolah) }}"
                            required
                            maxlength="150"
                            placeholder="Mis. SMK Negeri 2 Pati"
                            class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base"
                        >
                        @error('nama_sekolah') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat" class="block text-sm font-medium text-teks mb-1">Alamat sekolah (tampil pada identitas transkrip)</label>
                        <input
                            id="alamat"
                            name="alamat"
                            type="text"
                            value="{{ old('alamat', $pengaturan->alamat) }}"
                            maxlength="255"
                            placeholder="Mis. JL. GEMBONG KM 4 RENDOLE TROMOL POS 5"
                            class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm"
                        >
                        @error('alamat') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="pt-2 border-t border-garis">
                    <label for="logo" class="block text-sm font-medium text-teks mb-2">Logo sekolah (login &amp; beranda, PNG/JPG/WEBP maks 2 MB)</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        @if ($pengaturan->logoUrl())
                            <div class="flex items-center gap-3 shrink-0">
                                <img src="{{ $pengaturan->logoUrl() }}" alt="Logo {{ $pengaturan->nama_sekolah }}" class="h-16 w-16 rounded-[10px] object-contain border border-garis bg-kertas p-1.5">
                                <label class="inline-flex items-center gap-2 text-xs text-bahaya font-medium cursor-pointer">
                                    <input type="checkbox" name="hapus_logo" value="1" class="h-4 w-4">
                                    <span>Hapus logo</span>
                                </label>
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <input id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="block w-full">
                            @error('logo') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu Pengaturan KKTP --}}
            <div class="lg:col-span-5 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 flex flex-col justify-between space-y-5 h-fit">
                <div class="space-y-4">
                    <div>
                        <h2 class="font-judul text-lg font-semibold text-teks">Batas nilai KKTP</h2>
                        <p class="text-xs text-teks-redup mt-0.5">Kriteria Ketercapaian Tujuan Pembelajaran (skala 0–100).</p>
                    </div>

                    <div>
                        <label for="kktp" class="block text-sm font-medium text-teks mb-1">Nilai minimal KKTP <span class="text-bahaya">*</span></label>
                        <input
                            id="kktp"
                            name="kktp"
                            type="text"
                            inputmode="decimal"
                            value="{{ old('kktp', rtrim(rtrim(number_format((float) $pengaturan->kktp, 2, '.', ''), '0'), '.')) }}"
                            required
                            placeholder="75"
                            class="w-full min-h-[48px] rounded-[10px] border border-garis px-3.5 font-judul text-2xl font-bold text-tinta tabular-nums"
                        >
                        @error('kktp') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-[10px] border border-bahaya/25 bg-bahaya-lembut/60 p-3.5 text-xs text-teks space-y-1">
                        <p class="font-semibold text-bahaya">Penanda di bawah KKTP:</p>
                        <p class="text-teks-redup leading-relaxed">
                            Setiap nilai mapel yang kurang dari <strong class="text-teks tabular-nums">{{ number_format((float) $pengaturan->kktp, 2, ',', '.') }}</strong> ditandai otomatis pada halaman Nilai Admin, Guru BK, Wali Kelas, dan Siswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kartu Kop Surat Transkrip Nilai PDF --}}
        <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks">Kop surat transkrip nilai PDF</h2>
                <p class="text-xs text-teks-redup mt-0.5">Digunakan di bagian atas dokumen Transkrip Nilai Rapor PDF. Bila Logo Kop Surat dikosongkan, sistem akan memakai Logo Sekolah di atas.</p>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="kop_baris1" class="block text-xs font-medium text-teks-redup mb-1">Kop baris 1 (Pemerintah / Yayasan)</label>
                    <input id="kop_baris1" name="kop_baris1" type="text" value="{{ old('kop_baris1', $pengaturan->kop_baris1) }}" maxlength="150" placeholder="PEMERINTAH PROVINSI JAWA TENGAH" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_baris2" class="block text-xs font-medium text-teks-redup mb-1">Kop baris 2 (Dinas / Instansi)</label>
                    <input id="kop_baris2" name="kop_baris2" type="text" value="{{ old('kop_baris2', $pengaturan->kop_baris2) }}" maxlength="150" placeholder="DINAS PENDIDIKAN DAN KEBUDAYAAN" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_baris3" class="block text-xs font-medium text-teks-redup mb-1">Kop baris 3 (Nama sekolah lengkap — tebal)</label>
                    <input id="kop_baris3" name="kop_baris3" type="text" value="{{ old('kop_baris3', $pengaturan->kop_baris3) }}" maxlength="150" placeholder="SEKOLAH MENENGAH KEJURUAN NEGERI 2 PATI" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_baris4" class="block text-xs font-medium text-teks-redup mb-1">Kop baris 4 (Kabupaten / Kota — tebal)</label>
                    <input id="kop_baris4" name="kop_baris4" type="text" value="{{ old('kop_baris4', $pengaturan->kop_baris4) }}" maxlength="150" placeholder="KABUPATEN PATI" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="kop_alamat" class="block text-xs font-medium text-teks-redup mb-1">Alamat pada kop surat</label>
                    <input id="kop_alamat" name="kop_alamat" type="text" value="{{ old('kop_alamat', $pengaturan->kop_alamat) }}" maxlength="255" placeholder="Jalan Gembong KM 4 - Rendole Kotak Pos 5 PATI 59163" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_telp" class="block text-xs font-medium text-teks-redup mb-1">Telp / Fax</label>
                    <input id="kop_telp" name="kop_telp" type="text" value="{{ old('kop_telp', $pengaturan->kop_telp) }}" maxlength="100" placeholder="(0295) 4101142, 381298" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_email" class="block text-xs font-medium text-teks-redup mb-1">Email</label>
                    <input id="kop_email" name="kop_email" type="text" value="{{ old('kop_email', $pengaturan->kop_email) }}" maxlength="120" placeholder="smkn2pati@yahoo.co.id" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_web" class="block text-xs font-medium text-teks-redup mb-1">Website</label>
                    <input id="kop_web" name="kop_web" type="text" value="{{ old('kop_web', $pengaturan->kop_web) }}" maxlength="120" placeholder="www.smkn2pati.sch.id" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kop_sosmed" class="block text-xs font-medium text-teks-redup mb-1">Facebook / Media sosial (opsional)</label>
                    <input id="kop_sosmed" name="kop_sosmed" type="text" value="{{ old('kop_sosmed', $pengaturan->kop_sosmed) }}" maxlength="150" placeholder="www.facebook.com/smkn2pati.sch.id" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
            </div>

            <div class="pt-3 border-t border-garis">
                <label for="kop_logo" class="block text-sm font-medium text-teks mb-2">Logo kop surat (mis. Logo Pemprov/Dinas, PNG/JPG/WEBP maks 2 MB)</label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    @if ($pengaturan->kop_logo_path)
                        <div class="flex items-center gap-3 shrink-0">
                            <img src="{{ asset($pengaturan->kop_logo_path) }}" alt="Logo kop surat" class="h-16 w-16 rounded-[10px] object-contain border border-garis bg-kertas p-1.5">
                            <label class="inline-flex items-center gap-2 text-xs text-bahaya font-medium cursor-pointer">
                                <input type="checkbox" name="hapus_kop_logo" value="1" class="h-4 w-4">
                                <span>Hapus logo kop</span>
                            </label>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <input id="kop_logo" name="kop_logo" type="file" accept=".png,.jpg,.jpeg,.webp" class="block w-full">
                        @error('kop_logo') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Kartu Tanda Tangan Kepala Sekolah --}}
        <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 space-y-4">
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks">Pengesahan &amp; tanda tangan kepala sekolah</h2>
                <p class="text-xs text-teks-redup mt-0.5">Ditampilkan di bagian kanan bawah Transkrip Nilai PDF. Unggah gambar tanda tangan (disarankan PNG latar transparan) bila ingin tampil otomatis.</p>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label for="kota_ttd" class="block text-xs font-medium text-teks-redup mb-1">Kota tanggal cetak</label>
                    <input id="kota_ttd" name="kota_ttd" type="text" value="{{ old('kota_ttd', $pengaturan->kota_ttd) }}" maxlength="100" placeholder="Pati" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kepsek_nama" class="block text-xs font-medium text-teks-redup mb-1">Nama kepala sekolah &amp; gelar</label>
                    <input id="kepsek_nama" name="kepsek_nama" type="text" value="{{ old('kepsek_nama', $pengaturan->kepsek_nama) }}" maxlength="150" placeholder="Wijanarko, S.Pd., M.Si." class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm">
                </div>
                <div>
                    <label for="kepsek_nip" class="block text-xs font-medium text-teks-redup mb-1">NIP kepala sekolah</label>
                    <input id="kepsek_nip" name="kepsek_nip" type="text" value="{{ old('kepsek_nip', $pengaturan->kepsek_nip) }}" maxlength="50" placeholder="196709101990031004" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-sm tabular-nums">
                </div>
            </div>

            <div class="pt-3 border-t border-garis">
                <label for="kepsek_ttd" class="block text-sm font-medium text-teks mb-2">Gambar tanda tangan / stempel kepala sekolah (opsional, PNG/JPG maks 2 MB)</label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    @if ($pengaturan->kepsekTtdUrl())
                        <div class="flex items-center gap-3 shrink-0">
                            <img src="{{ $pengaturan->kepsekTtdUrl() }}" alt="Tanda tangan kepala sekolah" class="h-16 max-w-[180px] rounded-[10px] object-contain border border-garis bg-kertas p-1.5">
                            <label class="inline-flex items-center gap-2 text-xs text-bahaya font-medium cursor-pointer">
                                <input type="checkbox" name="hapus_kepsek_ttd" value="1" class="h-4 w-4">
                                <span>Hapus TTD</span>
                            </label>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <input id="kepsek_ttd" name="kepsek_ttd" type="file" accept=".png,.jpg,.jpeg,.webp" class="block w-full">
                        @error('kepsek_ttd') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <x-tombol type="submit" class="w-full sm:w-auto min-h-[48px] px-6">Simpan semua pengaturan</x-tombol>
        </div>
    </form>
</x-layouts.admin>
