<x-layouts.bk title="Nilai Siswa">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Nilai siswa</h1>
        <p class="mt-1 text-sm text-teks-redup">Tampilan hanya baca untuk pemantauan dan bimbingan.</p>
    </div>

    <form method="GET" action="{{ route('bk.nilai.index') }}" class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
        <div class="w-full lg:w-40">
            <label for="bk_ta" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
            <select id="bk_ta" name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taTerpilih == $t->id)>{{ $t->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-40">
            <label for="bk_sem" class="block text-xs font-medium text-teks-redup mb-1">Semester</label>
            <select id="bk_sem" name="semester" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @for ($s = 1; $s <= 5; $s++)
                    <option value="{{ $s }}" @selected($semester === $s)>Semester {{ $s }}</option>
                @endfor
            </select>
        </div>
        <div class="w-full sm:col-span-2 lg:flex-1 lg:min-w-[180px]">
            <label for="bk_kelas" class="block text-xs font-medium text-teks-redup mb-1">Kelas</label>
            <select id="bk_kelas" name="kelas_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @forelse ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>{{ $k->nama }}</option>
                @empty
                    <option value="">Belum ada kelas</option>
                @endforelse
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
    </form>

    @if (! $kelasTerpilih || $peserta->isEmpty() || $mapelList->isEmpty())
        <x-keadaan-kosong judul="Belum ada data nilai" keterangan="Nilai akan tampil setelah admin mengimpor nilai untuk kelas dan semester ini." />
    @else
        @php
            $jumlahBawahKktp = 0;
            foreach ($peserta as $pItem) {
                foreach ($mapelList as $mItem) {
                    $valCek = $nilaiMatrix[$pItem->siswa_id][$mItem->mapel_id] ?? null;
                    if ($pengaturanSekolah->nilaiDiBawahKktp($valCek)) {
                        $jumlahBawahKktp++;
                    }
                }
            }
        @endphp
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-[16px] border border-garis bg-permukaan px-4 py-3 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-teks-redup">Batas KKTP aktif:</span>
                <strong class="font-judul text-tinta tabular-nums">{{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }}</strong>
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
                                    <a href="{{ route('bk.cari-siswa.show', $r->siswa_id) }}" class="block font-semibold text-teks hover:text-tinta hover:underline truncate" title="{{ $r->siswa->nama }}">{{ $r->siswa->nama }}</a>
                                    <div class="flex items-center gap-2 text-xs text-teks-redup tabular-nums">
                                        <span>{{ $r->siswa->nis }}</span>
                                        <a href="{{ route('bk.siswa.transkrip', $r->siswa_id) }}" class="text-tinta font-medium hover:underline">PDF</a>
                                    </div>
                                </td>
                                @foreach ($mapelList as $mk)
                                    @php
                                        $val = $nilaiMatrix[$r->siswa_id][$mk->mapel_id] ?? null;
                                        $bawahKktp = $pengaturanSekolah->nilaiDiBawahKktp($val);
                                    @endphp
                                    <td class="px-3 py-3 text-right tabular-nums {{ $bawahKktp ? 'bg-bahaya-lembut/70 text-bahaya font-semibold' : '' }}" @if ($bawahKktp) title="Di bawah KKTP ({{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }})" @endif>
                                        @if ($val !== null)
                                            <span>{{ number_format((float) $val, 2, ',', '.') }}</span>
                                            @if ($bawahKktp)
                                                <span class="block text-[11px] font-semibold text-bahaya">&lt; KKTP</span>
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
</x-layouts.bk>
