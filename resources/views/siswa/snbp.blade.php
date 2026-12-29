<x-layouts.siswa title="SNBP">
    {{-- Header Halaman --}}
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks leading-tight">Eligible SNBP</h1>
            <p class="mt-1 text-sm text-teks-redup">
                {{ $siswa->jurusan->nama }} · Kelas XII
            </p>
        </div>

        @if ($dibuka && $diKelasXii && $rankingSnbp && $rankingSnbp->is_lengkap)
            @if ($setting->status->value === 'final')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-tinta text-white shrink-0">
                    Hasil Final
                </span>
            @elseif ($setting->isMenungguWaktuBuka())
                <x-badge-status status="info" teks="Segera dibuka" class="shrink-0" />
            @elseif ($setting->isBisaDaftar())
                <x-badge-status status="sukses" teks="Pendaftaran dibuka" class="shrink-0" />
            @else
                <x-badge-status status="peringatan" teks="Pendaftaran ditutup" class="shrink-0" />
            @endif
        @endif
    </div>

    {{-- Keadaan A: Modul belum dibuka / bukan kelas XII / nilai belum lengkap --}}
    @if (! $dibuka)
        <x-keadaan-kosong
            judul="Pendaftaran SNBP belum dibuka"
            keterangan="Halaman ini akan aktif saat sekolah membukanya."
        />
    @elseif (! $diKelasXii)
        <x-keadaan-kosong
            judul="Khusus siswa kelas XII"
            keterangan="Pendaftaran eligible SNBP hanya tersedia bagi siswa kelas XII pada periode tahun ajaran ini."
        />
    @elseif (! $rankingSnbp || ! $rankingSnbp->is_lengkap)
        <x-keadaan-kosong
            judul="Nilai semester 1–5 belum lengkap"
            keterangan="Anda belum dapat mendaftar eligible SNBP sebelum seluruh nilai semester 1 sampai 5 lengkap. Hubungi admin sekolah jika ada nilai yang belum masuk."
        />
    @else
        {{-- Pengumuman Sekolah (ringkas & dapat diperluas) --}}
        @if ($setting->catatan)
            @php
                $catatanPanjang = mb_strlen($setting->catatan) > 180 || substr_count($setting->catatan, "\n") >= 3;
            @endphp
            <div
                x-data="{ buka: {{ $catatanPanjang ? 'false' : 'true' }} }"
                class="mb-5 rounded-[16px] border border-garis border-l-4 border-l-kunyit bg-permukaan px-4 sm:px-5 py-3.5"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 font-judul text-sm font-bold text-tinta">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-[10px] bg-kunyit-lembut text-tinta">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </span>
                        <span>Pengumuman sekolah</span>
                    </div>
                    @if ($catatanPanjang)
                        <button
                            type="button"
                            @click="buka = !buka"
                            class="inline-flex items-center gap-1 min-h-[34px] rounded-[10px] px-3 py-1 text-xs font-semibold text-tinta bg-tinta/[0.06] hover:bg-tinta/10 transition cursor-pointer shrink-0"
                        >
                            <span x-text="buka ? 'Tutup' : 'Baca lengkap'"></span>
                            <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4"/></svg>
                        </button>
                    @endif
                </div>

                <div
                    class="mt-2 text-xs sm:text-sm leading-relaxed text-teks/90"
                    :class="!buka ? 'line-clamp-2' : ''"
                >{!! nl2br(e($setting->catatan)) !!}</div>
            </div>
        @endif

        {{-- Layout Utama 2 Kolom di Desktop (Kiri 7: Aksi/Status/Countdown | Kanan 5: Ringkasan Akademik & Kuota) --}}
        <div class="grid lg:grid-cols-12 gap-5 items-start">
            {{-- KOLOM KIRI: Status Pendaftaran / Countdown / Form Pendaftaran --}}
            <div class="lg:col-span-7 space-y-5">
                {{-- Hitung Mundur Pembukaan Pendaftaran SNBP --}}
                @if ($setting->isMenungguWaktuBuka())
                    <div
                        class="rounded-[20px] border border-info/35 bg-info-lembut/60 p-5 sm:p-6"
                        x-data="{
                            targetMs: {{ $setting->tanggal_buka->timestamp * 1000 }},
                            offsetMs: {{ now()->timestamp * 1000 }} - Date.now(),
                            hari: '00',
                            jam: '00',
                            menit: '00',
                            detik: '00',
                            selesai: false,
                            timer: null,
                            hitung() {
                                const sisa = this.targetMs - (Date.now() + this.offsetMs);
                                if (sisa <= 0) {
                                    this.hari = '00';
                                    this.jam = '00';
                                    this.menit = '00';
                                    this.detik = '00';
                                    this.selesai = true;
                                    if (this.timer) clearInterval(this.timer);
                                    return;
                                }
                                const totalDetik = Math.floor(sisa / 1000);
                                const d = Math.floor(totalDetik / 86400);
                                const h = Math.floor((totalDetik % 86400) / 3600);
                                const m = Math.floor((totalDetik % 3600) / 60);
                                const s = totalDetik % 60;
                                this.hari = String(d).padStart(2, '0');
                                this.jam = String(h).padStart(2, '0');
                                this.menit = String(m).padStart(2, '0');
                                this.detik = String(s).padStart(2, '0');
                            },
                            init() {
                                this.hitung();
                                this.timer = setInterval(() => this.hitung(), 1000);
                            }
                        }"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <p class="text-xs font-semibold text-info">Hitung mundur pembukaan pendaftaran</p>
                                <h2 class="font-judul text-lg font-bold text-teks mt-0.5">
                                    Dibuka pada {{ $setting->tanggal_buka->format('d/m/Y H:i') }} WIB
                                </h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-permukaan border border-info/25 text-[11px] font-semibold text-info">
                                Belum dimulai
                            </span>
                        </div>

                        <div class="grid grid-cols-4 gap-2 sm:gap-3">
                            <div class="rounded-[10px] bg-permukaan border border-garis px-2 py-3 text-center">
                                <div class="font-judul text-2xl sm:text-3xl font-bold text-tinta tabular-nums" x-text="hari">00</div>
                                <div class="text-[11px] font-medium text-teks-redup mt-0.5">Hari</div>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis px-2 py-3 text-center">
                                <div class="font-judul text-2xl sm:text-3xl font-bold text-tinta tabular-nums" x-text="jam">00</div>
                                <div class="text-[11px] font-medium text-teks-redup mt-0.5">Jam</div>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis px-2 py-3 text-center">
                                <div class="font-judul text-2xl sm:text-3xl font-bold text-tinta tabular-nums" x-text="menit">00</div>
                                <div class="text-[11px] font-medium text-teks-redup mt-0.5">Menit</div>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis px-2 py-3 text-center">
                                <div class="font-judul text-2xl sm:text-3xl font-bold text-tinta tabular-nums" x-text="detik">00</div>
                                <div class="text-[11px] font-medium text-teks-redup mt-0.5">Detik</div>
                            </div>
                        </div>

                        <p class="mt-3 text-xs text-teks-redup leading-relaxed">
                            Gunakan waktu ini untuk memeriksa kembali kelengkapan nilai rapor Anda di menu <strong>Nilai</strong> sebelum pendaftaran dibuka.
                        </p>

                        <div x-show="selesai" x-cloak class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-[10px] bg-sukses-lembut border border-sukses/30 px-3.5 py-2.5 text-xs font-semibold text-sukses">
                            <span>Waktu pendaftaran sudah dibuka!</span>
                            <button type="button" onclick="window.location.reload()" class="px-3 py-1.5 rounded-[10px] bg-sukses text-white font-semibold hover:bg-sukses/90 cursor-pointer">
                                Muat ulang halaman
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Jika SUDAH mendaftar --}}
                @if ($statusSaya)
                    @php
                        $eligible = $statusSaya['status']->value === 'eligible';
                        $isFinal = $statusSaya['is_final'];
                    @endphp
                    <div class="rounded-[20px] border {{ $eligible ? 'border-sukses/40 bg-sukses-lembut/40' : 'border-peringatan/40 bg-peringatan-lembut/40' }} p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-badge-status :status="$statusSaya['status']->value" :teks="$statusSaya['status']->label()" />
                                @if ($isFinal)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-tinta text-white">Final</span>
                                @endif
                            </div>
                            @if ($statusSaya['status_berubah_at'])
                                <span class="text-[11px] text-teks-redup tabular-nums">
                                    Diperbarui {{ $statusSaya['status_berubah_at']->format('d/m/Y H:i') }}
                                </span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-medium text-teks-redup">Posisi pendaftar saat ini</p>
                            <p class="mt-1 font-judul text-3xl sm:text-4xl font-bold text-tinta tabular-nums leading-none">
                                Urutan #{{ $statusSaya['urutan'] }}
                                <span class="text-sm sm:text-base font-normal text-teks-redup">dari {{ $jumlahPendaftar }} pendaftar</span>
                            </p>
                        </div>

                        {{-- Breakdown Skor Eligible --}}
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-[10px] bg-permukaan border border-garis px-3 py-2.5">
                                <p class="text-[11px] text-teks-redup">Rata-rata 1–5</p>
                                <p class="mt-0.5 font-judul text-base sm:text-lg font-bold text-teks tabular-nums">
                                    {{ number_format($statusSaya['rata_rata_snbp'], 2, ',', '.') }}
                                </p>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis px-3 py-2.5">
                                <p class="text-[11px] text-teks-redup">Poin prestasi</p>
                                <p class="mt-0.5 font-judul text-base sm:text-lg font-bold tabular-nums {{ $statusSaya['poin_prestasi'] > 0 ? 'text-sukses' : 'text-teks-redup' }}">
                                    +{{ number_format($statusSaya['poin_prestasi'], 2, ',', '.') }}
                                </p>
                            </div>
                            <div class="rounded-[10px] bg-tinta text-white px-3 py-2.5">
                                <p class="text-[11px] text-white/80">Skor eligible</p>
                                <p class="mt-0.5 font-judul text-base sm:text-lg font-bold tabular-nums">
                                    {{ number_format($statusSaya['skor_akhir'], 2, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        {{-- Status Prestasi Siswa --}}
                        <div class="rounded-[16px] border border-garis bg-permukaan p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-teks-redup">Prestasi pendukung</span>
                                @if ($statusSaya['punya_prestasi'] && $statusSaya['prestasi_status'])
                                    <x-badge-status
                                        :status="$statusSaya['prestasi_status']->badgeStatus()"
                                        :teks="$statusSaya['prestasi_status']->label()"
                                    />
                                @endif
                            </div>

                            @if ($statusSaya['punya_prestasi'])
                                <div class="text-sm">
                                    <p class="font-semibold text-teks">{{ $statusSaya['prestasi_nama'] }}</p>
                                    <p class="text-xs text-teks-redup mt-0.5">
                                        Tingkat <strong class="text-teks">{{ $statusSaya['prestasi_tingkat']?->label() ?? '—' }}</strong>
                                        @if ($statusSaya['prestasi_tingkat'])
                                            · Bobot +{{ number_format($setting->poinUntukTingkat($statusSaya['prestasi_tingkat']), 2, ',', '.') }} poin bila disetujui
                                        @endif
                                    </p>
                                    @if ($statusSaya['prestasi_keterangan'])
                                        <p class="text-xs text-teks-redup mt-0.5">{{ $statusSaya['prestasi_keterangan'] }}</p>
                                    @endif
                                </div>

                                @if ($statusSaya['prestasi_bukti_url'])
                                    <div>
                                        <a href="{{ $statusSaya['prestasi_bukti_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-tinta hover:underline">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                            <span>Lihat bukti sertifikat</span>
                                        </a>
                                    </div>
                                @endif

                                @if ($statusSaya['prestasi_status']?->value === 'menunggu')
                                    <p class="text-xs text-peringatan">Poin prestasi ditambahkan otomatis ke skor eligible setelah disetujui admin.</p>
                                @elseif ($statusSaya['prestasi_status']?->value === 'ditolak')
                                    <p class="text-xs text-bahaya">
                                        Pengajuan prestasi ditolak sehingga tidak menambah poin.
                                        @if ($statusSaya['prestasi_catatan_admin'])
                                            Alasan: <strong>{{ $statusSaya['prestasi_catatan_admin'] }}</strong>
                                        @endif
                                    </p>
                                @endif
                            @else
                                <p class="text-xs text-teks-redup">Mendaftar tanpa lampiran prestasi tambahan (menggunakan rata-rata nilai semester 1–5).</p>
                            @endif
                        </div>

                        @if (! $eligible && ! $isFinal)
                            <p class="text-xs sm:text-sm text-peringatan font-medium leading-relaxed">
                                Status dapat naik menjadi Eligible jika pendaftar di atasmu membatalkan, prestasimu disetujui admin, atau kuota berubah.
                            </p>
                        @endif

                        @if ($setting->status->value === 'tutup')
                            <p class="text-xs text-teks-redup pt-2 border-t border-garis">
                                Pendaftaran sudah ditutup. Status masih dapat berubah hingga difinalisasi sekolah.
                            </p>
                        @elseif ($setting->isBisaDaftar())
                            <div class="pt-3 border-t border-garis">
                                <form method="POST" action="{{ route('siswa.snbp.batal') }}" data-konfirmasi="Batalkan pendaftaran eligible SNBP? Posisi Anda akan dilepas dan pendaftar cadangan di bawah Anda dapat naik." data-konfirmasi-judul="Batalkan pendaftaran SNBP" data-konfirmasi-ya="Ya, batalkan" data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto">Batalkan pendaftaran</x-tombol>
                                </form>
                            </div>
                        @endif
                    </div>
                @elseif (! $setting->isMenungguWaktuBuka())
                    {{-- Formulir Pendaftaran (hanya tampil jika tidak sedang menunggu waktu buka) --}}
                    <div class="rounded-[20px] border border-garis bg-permukaan p-5 sm:p-6">
                        <div class="mb-4">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-tinta bg-tinta/[0.08] px-2.5 py-0.5 rounded-full">
                                Formulir pendaftaran
                            </span>
                            <h2 class="mt-2 font-judul text-lg font-semibold text-teks">Konfirmasi prestasi &amp; daftar</h2>
                            <p class="mt-1 text-xs sm:text-sm text-teks-redup leading-relaxed">
                                Apakah Anda memiliki prestasi selama semester 1–5 (minimal tingkat Kota/Kabupaten)? Prestasi terbaik yang disetujui admin menambah skor eligible Anda.
                            </p>
                        </div>

                        @if ($pendaftaran && $pendaftaran->dibatalkan_at)
                            <div class="mb-4 rounded-[10px] border border-peringatan/30 bg-peringatan-lembut/60 px-3.5 py-2.5 text-xs font-medium text-peringatan">
                                Anda sempat membatalkan pendaftaran sebelumnya dan masih dapat mendaftar ulang sebelum batas waktu berakhir.
                            </div>
                        @endif

                        @if ($setting->isBisaDaftar())
                            @php
                                $awalPunyaPrestasi = old('punya_prestasi', $pendaftaran?->punya_prestasi ? '1' : '0') == '1';
                            @endphp
                            <form
                                method="POST"
                                action="{{ route('siswa.snbp.daftar') }}"
                                enctype="multipart/form-data"
                                x-data="{ punyaPrestasi: {{ $awalPunyaPrestasi ? 'true' : 'false' }} }"
                                class="space-y-4"
                            >
                                @csrf

                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <label
                                        class="flex items-start gap-3 rounded-[10px] border-2 p-3.5 cursor-pointer transition min-h-[44px]"
                                        :class="!punyaPrestasi ? 'border-tinta bg-tinta/[0.04]' : 'border-garis hover:border-tinta/30 hover:bg-kertas/50'"
                                    >
                                        <input type="radio" name="punya_prestasi" value="0" x-on:change="punyaPrestasi = false" :checked="!punyaPrestasi" class="mt-1 accent-tinta shrink-0">
                                        <span class="text-sm">
                                            <span class="block font-semibold text-teks">Tidak ada prestasi</span>
                                            <span class="block text-xs text-teks-redup mt-0.5">Daftar menggunakan rata-rata nilai rapor semester 1–5 saja.</span>
                                        </span>
                                    </label>

                                    <label
                                        class="flex items-start gap-3 rounded-[10px] border-2 p-3.5 cursor-pointer transition min-h-[44px]"
                                        :class="punyaPrestasi ? 'border-tinta bg-tinta/[0.04]' : 'border-garis hover:border-tinta/30 hover:bg-kertas/50'"
                                    >
                                        <input type="radio" name="punya_prestasi" value="1" x-on:change="punyaPrestasi = true" :checked="punyaPrestasi" class="mt-1 accent-tinta shrink-0">
                                        <span class="text-sm">
                                            <span class="block font-semibold text-teks">Ya, saya punya prestasi</span>
                                            <span class="block text-xs text-teks-redup mt-0.5">Minimal tingkat Kota/Kabupaten (wajib upload sertifikat).</span>
                                        </span>
                                    </label>
                                </div>

                                <div
                                    x-show="punyaPrestasi"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    class="rounded-[16px] border border-tinta/20 bg-kertas/70 p-4 space-y-4"
                                >
                                    <div>
                                        <p class="text-xs font-semibold text-teks mb-2">Tambahan poin prestasi (setelah diverifikasi admin):</p>
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                            @foreach ($tingkatPrestasiList as $tp)
                                                <div class="rounded-[10px] border border-garis bg-permukaan px-2.5 py-1.5 text-center">
                                                    <p class="text-[11px] text-teks-redup truncate">{{ $tp->label() }}</p>
                                                    <p class="text-xs font-bold text-tinta tabular-nums">+{{ number_format($setting->poinUntukTingkat($tp), 2, ',', '.') }} poin</p>
                                                </div>
                                            @endforeach
                                        </div>
                                        <p class="mt-2 text-[11px] text-teks-redup">
                                            Ajukan <strong>1 prestasi tertinggi</strong> selama semester 1–5 (akademik maupun non-akademik).
                                        </p>
                                    </div>

                                    <div>
                                        <label for="prestasi_nama" class="block text-xs font-semibold text-teks mb-1">Nama prestasi tertinggi <span class="text-bahaya">*</span></label>
                                        <input
                                            id="prestasi_nama"
                                            type="text"
                                            name="prestasi_nama"
                                            maxlength="200"
                                            value="{{ old('prestasi_nama', $pendaftaran?->prestasi_nama) }}"
                                            :required="punyaPrestasi"
                                            placeholder="Contoh: Juara 1 LKS Web Technologies"
                                            class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3.5 text-base sm:text-sm"
                                        >
                                        @error('prestasi_nama') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="prestasi_tingkat" class="block text-xs font-semibold text-teks mb-1">Tingkat prestasi <span class="text-bahaya">*</span></label>
                                            <select
                                                id="prestasi_tingkat"
                                                name="prestasi_tingkat"
                                                :required="punyaPrestasi"
                                                class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm"
                                            >
                                                <option value="">— Pilih tingkat —</option>
                                                @foreach ($tingkatPrestasiList as $tp)
                                                    <option value="{{ $tp->value }}" @selected(old('prestasi_tingkat', $pendaftaran?->prestasi_tingkat?->value) === $tp->value)>
                                                        {{ $tp->label() }} (+{{ number_format($setting->poinUntukTingkat($tp), 2, ',', '.') }} poin)
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('prestasi_tingkat') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label for="prestasi_keterangan" class="block text-xs font-semibold text-teks mb-1">Tahun / Penyelenggara (opsional)</label>
                                            <input
                                                id="prestasi_keterangan"
                                                type="text"
                                                name="prestasi_keterangan"
                                                maxlength="255"
                                                value="{{ old('prestasi_keterangan', $pendaftaran?->prestasi_keterangan) }}"
                                                placeholder="Contoh: Kemendikbud · 2025"
                                                class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3.5 text-base sm:text-sm"
                                            >
                                            @error('prestasi_keterangan') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label for="prestasi_bukti" class="block text-xs font-semibold text-teks mb-1">
                                            Bukti sertifikat (JPG, PNG, atau PDF · maks. 2 MB) <span class="text-bahaya">*</span>
                                        </label>
                                        <input
                                            id="prestasi_bukti"
                                            type="file"
                                            name="prestasi_bukti"
                                            accept=".jpg,.jpeg,.png,.pdf"
                                            :required="punyaPrestasi && {{ $pendaftaran?->prestasi_bukti_path ? 'false' : 'true' }}"
                                            class="w-full min-h-[44px] rounded-[10px] border border-dashed border-tinta/35 bg-permukaan px-3 py-2"
                                        >
                                        @if ($pendaftaran?->prestasi_bukti_path)
                                            <p class="mt-1.5 text-xs text-teks-redup">
                                                Sertifikat sebelumnya tersimpan (<a href="{{ $pendaftaran->prestasiBuktiUrl() }}" target="_blank" class="text-tinta font-semibold hover:underline">lihat file</a>). Unggah file baru jika ingin menggantinya.
                                            </p>
                                        @endif
                                        @error('prestasi_bukti') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="pt-2 space-y-2">
                                    <x-tombol type="submit" class="w-full min-h-[48px] text-base sm:text-sm">
                                        <span>{{ ($pendaftaran && $pendaftaran->dibatalkan_at) ? 'Daftar eligible lagi' : 'Daftar eligible sekarang' }}</span>
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                                    </x-tombol>
                                    <p class="text-[11px] text-center text-teks-redup">
                                        Pendaftaran dapat dibatalkan kapan saja sebelum batas waktu berakhir.
                                    </p>
                                </div>
                            </form>
                        @else
                            <div class="rounded-[10px] bg-kertas px-4 py-3 text-xs text-teks-redup font-medium">
                                {{ $setting->tanggal_tutup && now()->gt($setting->tanggal_tutup) ? 'Batas waktu pendaftaran telah berakhir.' : 'Pendaftaran sudah ditutup.' }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- KOLOM KANAN: Ringkasan Akademik & Info Kuota Jurusan --}}
            <div class="lg:col-span-5">
                @php
                    $persenKuota = $kuotaJurusan > 0 ? (int) min(100, round(($jumlahPendaftar / $kuotaJurusan) * 100)) : 0;
                    $kuotaTerpenuhi = $kuotaJurusan > 0 && $jumlahPendaftar >= $kuotaJurusan;
                @endphp
                <div class="rounded-[20px] border border-garis bg-permukaan overflow-hidden">
                    {{-- Bagian Atas: Hero Tinta --}}
                    <div class="bg-tinta pola-grid-tinta text-white p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <p class="text-xs font-semibold text-white/90">Rekap akademik SNBP</p>
                                <p class="text-xs text-white/75">Semester 1–5 · Jurusan {{ $siswa->jurusan->kode }}</p>
                            </div>
                            @if ($rankingSnbp->rank_jurusan !== null && $rankingSnbp->rank_jurusan <= 3)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-kunyit text-teks">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                                    <span>3 besar</span>
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-[10px] bg-white/10 border border-white/15 px-3.5 py-3">
                                <p class="text-xs font-medium text-white/80">Rata-rata Sem 1–5</p>
                                <p class="mt-0.5 font-judul text-2xl sm:text-3xl font-bold text-white tabular-nums">
                                    {{ number_format((float) $rankingSnbp->rata_rata_snbp, 2, ',', '.') }}
                                </p>
                                @if ($rankingSnbp->jumlah_mapel_total)
                                    <p class="mt-0.5 text-[11px] text-white/75 tabular-nums">Dari {{ $rankingSnbp->jumlah_mapel_total }} nilai mapel</p>
                                @endif
                            </div>
                            <div class="rounded-[10px] bg-white/10 border border-white/15 px-3.5 py-3">
                                <p class="text-xs font-medium text-white/80">Peringkat jurusan</p>
                                <p class="mt-0.5 font-judul text-2xl sm:text-3xl font-bold text-white tabular-nums">
                                    #{{ $rankingSnbp->rank_jurusan ?? '—' }}
                                </p>
                                <div class="mt-1 h-1 w-8 rounded-full bg-kunyit" aria-hidden="true"></div>
                                <p class="mt-1 text-[11px] text-white/75 tabular-nums">
                                    dari {{ $rankingSnbp->total_jurusan }} siswa
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian Bawah: Progres Kuota & Jadwal --}}
                    <div class="p-5 space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5 tabular-nums">
                                <span class="font-medium text-teks-redup">Keterisian kuota {{ $siswa->jurusan->kode }}</span>
                                <span class="font-bold {{ $kuotaTerpenuhi ? 'text-sukses' : 'text-tinta' }}">
                                    {{ $jumlahPendaftar }} / {{ $kuotaJurusan }} siswa
                                </span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-kertas border border-garis/60 overflow-hidden" role="progressbar" aria-valuenow="{{ $persenKuota }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres pendaftar terhadap kuota jurusan">
                                <div class="h-full rounded-full transition-all {{ $kuotaTerpenuhi ? 'bg-sukses' : 'bg-tinta' }}" style="width: {{ $persenKuota }}%"></div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-garis space-y-2 text-xs">
                            @if ($setting->tanggal_buka)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-teks-redup">Waktu buka</span>
                                    <strong class="text-teks tabular-nums">{{ $setting->tanggal_buka->format('d/m/Y H:i') }} WIB</strong>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-teks-redup">Batas pendaftaran</span>
                                <strong class="text-teks tabular-nums">{{ $setting->tanggal_tutup?->format('d/m/Y H:i') ?? '—' }} WIB</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar Pendaftar Jurusan (opsional sesuai sakelar admin, tanpa menampilkan nilai/skor/prestasi) --}}
        @if ($setting->tampilkan_pendaftar_siswa)
            <div
                class="mt-6 rounded-[20px] border border-garis bg-permukaan overflow-hidden"
                x-data="{
                    cari: '',
                    filter: 'semua',
                    cocok(status, nama, kelas) {
                        if (this.filter !== 'semua' && status !== this.filter) return false;
                        const q = this.cari.trim().toLowerCase();
                        if (!q) return true;
                        return nama.toLowerCase().includes(q) || kelas.toLowerCase().includes(q);
                    }
                }"
            >
                <div class="px-5 py-4 border-b border-garis space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-judul text-base sm:text-lg font-semibold text-teks">
                                Daftar pendaftar jurusan {{ $siswa->jurusan->kode }}
                            </h2>
                            <p class="text-xs text-teks-redup mt-0.5">
                                Diurutkan sesuai peringkat skor eligible ({{ $setting->status->value === 'final' ? 'Hasil Final' : 'Dinamis' }}). Nilai rapor dan detail prestasi dirahasiakan.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-kertas border border-garis text-xs font-semibold text-tinta tabular-nums">
                            {{ $daftarPendaftarPublik->count() }} pendaftar · Kuota {{ $kuotaJurusan }}
                        </span>
                    </div>

                    @if ($daftarPendaftarPublik->isNotEmpty())
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="filter = 'semua'" class="min-h-[34px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filter === 'semua' ? 'bg-tinta text-white' : 'bg-kertas text-teks hover:bg-garis/50'">
                                    Semua ({{ $daftarPendaftarPublik->count() }})
                                </button>
                                <button type="button" @click="filter = 'eligible'" class="min-h-[34px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filter === 'eligible' ? 'bg-sukses text-white' : 'bg-sukses-lembut/70 text-sukses hover:bg-sukses-lembut'">
                                    Eligible ({{ $daftarPendaftarPublik->filter(fn ($i) => $i['status']->value === 'eligible')->count() }})
                                </button>
                                <button type="button" @click="filter = 'cadangan'" class="min-h-[34px] px-3 rounded-full text-xs font-semibold transition cursor-pointer" :class="filter === 'cadangan' ? 'bg-peringatan text-white' : 'bg-peringatan-lembut/70 text-peringatan hover:bg-peringatan-lembut'">
                                    Cadangan ({{ $daftarPendaftarPublik->filter(fn ($i) => $i['status']->value === 'cadangan')->count() }})
                                </button>
                            </div>
                            <input
                                type="search"
                                x-model="cari"
                                placeholder="Cari nama atau kelas..."
                                aria-label="Cari pendaftar"
                                class="w-full sm:w-60 min-h-[38px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-xs"
                            >
                        </div>
                    @endif
                </div>

                @if ($daftarPendaftarPublik->isEmpty())
                    <p class="p-6 text-sm text-teks-redup text-center">Belum ada siswa yang mendaftar di jurusan ini.</p>
                @else
                    <div class="divide-y divide-garis max-h-[520px] overflow-y-auto">
                        @foreach ($daftarPendaftarPublik as $item)
                            @if ($kuotaJurusan > 0 && $item['urutan'] === $kuotaJurusan + 1)
                                <div x-show="filter === 'semua' && cari.trim() === ''" class="bg-peringatan-lembut/60 px-4 py-2 text-xs font-semibold text-peringatan text-center">
                                    ── Batas kuota ({{ $kuotaJurusan }} siswa) · Cadangan ──
                                </div>
                            @endif
                            <div
                                x-show="cocok('{{ $item['status']->value }}', {{ Js::from($item['nama']) }}, {{ Js::from($item['kelas_nama']) }})"
                                class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3 {{ $item['is_saya'] ? 'bg-kunyit-lembut/45' : 'hover:bg-kertas/50' }}"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="h-8 w-8 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-xs font-bold tabular-nums {{ $item['status']->value === 'eligible' ? 'bg-sukses-lembut text-sukses' : 'bg-kertas border border-garis text-teks-redup' }}">
                                        #{{ $item['urutan'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-teks truncate">
                                            {{ $item['nama'] }}
                                            @if ($item['is_saya'])
                                                <span class="ml-1 px-2 py-0.5 rounded-full bg-tinta text-white text-[10px] font-bold">Anda</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-teks-redup">{{ $item['kelas_nama'] }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <x-badge-status :status="$item['status']->value" :teks="$item['status']->label()" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    @endif
</x-layouts.siswa>
