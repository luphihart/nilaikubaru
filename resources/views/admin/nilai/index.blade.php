<x-layouts.admin title="Nilai & Kunci Semester">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Nilai &amp; kunci semester</h1>
            <p class="mt-1 text-sm text-teks-redup">Lihat nilai per kelas, koreksi nilai individual, dan kunci nilai setelah input semester selesai.</p>
        </div>
        <x-tombol jenis="sekunder" class="w-full sm:w-auto" :href="route('admin.nilai.pindahan')">Lengkapi nilai siswa pindahan</x-tombol>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.nilai.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
        <div class="w-full lg:w-44">
            <label for="filter_ta" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
            <select id="filter_ta" name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taTerpilih == $t->id)>{{ $t->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-48">
            <label for="filter_sem" class="block text-xs font-medium text-teks-redup mb-1">Semester</label>
            <select id="filter_sem" name="semester" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @for ($s = 1; $s <= 5; $s++)
                    <option value="{{ $s }}" @selected($semester === $s)>Semester {{ $s }}</option>
                @endfor
            </select>
        </div>
        <div class="w-full sm:col-span-2 lg:flex-1 lg:min-w-[180px]">
            <label for="filter_kelas" class="block text-xs font-medium text-teks-redup mb-1">Kelas</label>
            <select id="filter_kelas" name="kelas_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @forelse ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>{{ $k->nama }}</option>
                @empty
                    <option value="">Belum ada kelas untuk tingkat semester ini</option>
                @endforelse
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
    </form>

    {{-- Panel Status & Tombol Kunci Semester (R-IMP-16) --}}
    @if ($taTerpilih)
        @php $terkunci = $kunciSemester?->is_terkunci ?? false; @endphp
        <div class="mb-6 rounded-[16px] border {{ $terkunci ? 'border-peringatan/40 bg-peringatan-lembut' : 'border-garis bg-permukaan' }} p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4" x-data="{ bukaModal: false }">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="font-judul font-semibold text-teks">Status Semester {{ $semester }}:</span>
                    <x-badge-status :status="$terkunci ? 'peringatan' : 'sukses'" :teks="$terkunci ? 'Terkunci' : 'Terbuka'" />
                </div>
                <p class="mt-1 text-xs text-teks-redup">
                    @if ($terkunci)
                        Dikunci pada {{ $kunciSemester->dikunci_at?->format('d/m/Y H:i') }}. Seluruh import dan koreksi nilai untuk semester ini dinonaktifkan.
                    @else
                        Nilai masih dapat diimpor atau dikoreksi. Kunci semester setelah seluruh nilai selesai diinput.
                    @endif
                </p>
            </div>

            @if (! $terkunci)
                <form method="POST" action="{{ route('admin.nilai.kunci') }}" data-konfirmasi="Kunci nilai Semester {{ $semester }}? Impor dan koreksi akan ditolak sampai kunci dibuka kembali." data-konfirmasi-judul="Kunci nilai semester {{ $semester }}" data-konfirmasi-ya="Ya, kunci semester" data-konfirmasi-jenis="utama">
                    @csrf
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                    <input type="hidden" name="semester" value="{{ $semester }}">
                    <x-tombol type="submit">Kunci nilai semester</x-tombol>
                </form>
            @else
                <div class="w-full sm:w-auto">
                    <x-tombol jenis="sekunder" class="w-full sm:w-auto" @click="bukaModal = !bukaModal">Buka kunci nilai</x-tombol>
                    <form x-show="bukaModal" x-cloak method="POST" action="{{ route('admin.nilai.buka-kunci') }}" class="mt-3 flex flex-col sm:flex-row sm:items-center gap-2">
                        @csrf
                        <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">
                        <input type="text" name="alasan" required placeholder="Alasan membuka kunci (wajib)" class="w-full sm:flex-1 sm:min-w-[220px] min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                        <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto">Konfirmasi buka</x-tombol>
                    </form>
                </div>
            @endif
        </div>
    @endif

    {{-- Tabel Matriks Nilai --}}
    @if (! $kelasTerpilih || $peserta->isEmpty() || $mapelList->isEmpty())
        <x-keadaan-kosong
            judul="Belum ada data nilai untuk ditampilkan"
            keterangan="Pastikan kelas, kurikulum, dan penempatan siswa sudah diisi lalu impor nilai."
        >
            <x-tombol :href="route('admin.import-nilai.index')">Buka Impor Nilai</x-tombol>
        </x-keadaan-kosong>
    @else
        @php
            $jumlahBawahKktp = 0;
            foreach ($peserta as $pItem) {
                foreach ($mapelList as $mItem) {
                    $selCek = $nilaiMatrix[$pItem->siswa_id][$mItem->mapel_id] ?? null;
                    if ($selCek && $pengaturanSekolah->nilaiDiBawahKktp($selCek->nilai)) {
                        $jumlahBawahKktp++;
                    }
                }
            }
        @endphp
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-[16px] border border-garis bg-permukaan px-4 py-3 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-teks-redup">Batas KKTP aktif:</span>
                <strong class="font-judul text-tinta tabular-nums">{{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }}</strong>
                <a href="{{ route('admin.pengaturan.index') }}" class="text-xs font-semibold text-tinta hover:underline">Ubah KKTP</a>
            </div>
            @if ($jumlahBawahKktp > 0)
                <x-badge-status status="bahaya" :teks="$jumlahBawahKktp.' nilai di bawah KKTP'" />
            @else
                <x-badge-status status="sukses" teks="Semua nilai mencapai KKTP" />
            @endif
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-3 sm:px-4 py-3 font-semibold sticky left-0 z-10 bg-kertas max-w-[140px] sm:max-w-[220px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">Siswa</th>
                            @foreach ($mapelList as $mk)
                                <th scope="col" class="px-3 py-3 font-semibold text-right whitespace-nowrap" title="{{ $mk->mapel->nama }}">{{ $mk->mapel->kode }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($peserta as $r)
                            <tr class="hover:bg-kertas/50">
                                <td class="px-3 sm:px-4 py-3 sticky left-0 z-10 bg-permukaan max-w-[140px] sm:max-w-[220px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">
                                    <a href="{{ route('admin.cari-siswa.show', $r->siswa_id) }}" class="block font-semibold text-teks hover:text-tinta hover:underline truncate" title="{{ $r->siswa->nama }}">{{ $r->siswa->nama }}</a>
                                    <div class="flex items-center gap-2 text-xs text-teks-redup tabular-nums">
                                        <span>{{ $r->siswa->nis }}</span>
                                        <a href="{{ route('admin.siswa.transkrip', $r->siswa_id) }}" class="text-tinta font-medium hover:underline">PDF</a>
                                    </div>
                                </td>
                                @foreach ($mapelList as $mk)
                                    @php
                                        $sel = $nilaiMatrix[$r->siswa_id][$mk->mapel_id] ?? null;
                                        $bawahKktp = $sel && $pengaturanSekolah->nilaiDiBawahKktp($sel->nilai);
                                    @endphp
                                    <td class="px-3 py-3 text-right tabular-nums {{ $bawahKktp ? 'bg-bahaya-lembut/70' : '' }}" x-data="{ ubah: false }" @if ($bawahKktp) title="Di bawah KKTP ({{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }})" @endif>
                                        @if ($sel)
                                            <button type="button" @click="ubah = !ubah" @disabled($terkunci ?? false) class="font-medium {{ $bawahKktp ? 'text-bahaya font-semibold' : 'text-teks' }} hover:text-tinta hover:underline disabled:no-underline disabled:opacity-60 cursor-pointer">
                                                {{ number_format((float) $sel->nilai, 2, ',', '.') }}
                                            </button>
                                            @if ($bawahKktp)
                                                <span class="block text-[11px] font-semibold text-bahaya">&lt; KKTP</span>
                                            @endif
                                            @if (! ($terkunci ?? false))
                                                <form x-show="ubah" x-cloak method="POST" action="{{ route('admin.nilai.koreksi', $sel) }}" class="mt-2 p-2.5 rounded-[10px] border border-garis bg-kertas text-left space-y-2 min-w-[190px]">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="text" name="nilai" value="{{ $sel->nilai }}" required inputmode="decimal" class="w-full min-h-[40px] rounded-[10px] border border-garis bg-permukaan px-2.5 text-sm">
                                                    <input type="text" name="alasan" required placeholder="Alasan koreksi" class="w-full min-h-[40px] rounded-[10px] border border-garis bg-permukaan px-2.5 text-sm">
                                                    <div class="flex gap-1.5">
                                                        <button type="submit" class="min-h-[36px] px-3 rounded-[10px] bg-tinta text-white text-xs font-medium cursor-pointer">Simpan</button>
                                                        <button type="button" @click="ubah = false" class="min-h-[36px] px-2.5 rounded-[10px] text-xs text-teks-redup hover:bg-permukaan cursor-pointer">Batal</button>
                                                    </div>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-teks-redup">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.admin>
