<x-layouts.wali-kelas title="Nilai Kelas Ampu">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Nilai kelas ampu</h1>
            <p class="mt-1 text-sm text-teks-redup">Tampilan hanya baca khusus untuk kelas yang Anda ampu. Nilai di bawah KKTP ditandai otomatis.</p>
        </div>
        @if ($kelasTerpilih && $peserta->isNotEmpty() && $mapelList->isNotEmpty())
            <x-tombol jenis="sekunder" class="w-full sm:w-auto shrink-0" :href="route('wali-kelas.nilai.ekspor', ['kelas_id' => $kelasTerpilih->id, 'semester' => $semester])">
                Ekspor leger (.xlsx)
            </x-tombol>
        @endif
    </div>

    @if ($kelasDiampu->isEmpty())
        <x-keadaan-kosong
            judul="Belum ada kelas yang ditugaskan"
            keterangan="Hubungi admin sekolah untuk menautkan akun Anda sebagai wali kelas pada menu Kelas."
        />
    @else
        <form method="GET" action="{{ route('wali-kelas.nilai.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-[1fr_12rem_auto] items-end gap-3">
            <div class="w-full min-w-0">
                <label for="wk_kelas" class="block text-xs font-medium text-teks-redup mb-1">Kelas ampu</label>
                <select id="wk_kelas" name="kelas_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($kelasDiampu as $k)
                        <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>
                            {{ $k->nama }} ({{ $k->jurusan->kode }} · TA {{ $k->tahunAjaran->nama }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-full">
                <label for="wk_sem" class="block text-xs font-medium text-teks-redup mb-1">Semester</label>
                <select id="wk_sem" name="semester" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($semesterTersedia as $s)
                        <option value="{{ $s }}" @selected($semester === $s)>Semester {{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
        </form>

        @if (! $kelasTerpilih || $peserta->isEmpty() || $mapelList->isEmpty())
            <x-keadaan-kosong judul="Belum ada data nilai" keterangan="Nilai akan tampil setelah admin mengimpor nilai untuk kelas dan semester ini." />
        @else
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
                                        <div class="font-semibold text-teks truncate" title="{{ $r->siswa->nama }}">{{ $r->siswa->nama }}</div>
                                        <div class="flex items-center gap-2 text-xs text-teks-redup tabular-nums">
                                            <span>{{ $r->siswa->nis }}</span>
                                            <a href="{{ route('wali-kelas.siswa.transkrip', $r->siswa_id) }}" class="text-tinta font-medium hover:underline">PDF</a>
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
    @endif
</x-layouts.wali-kelas>
