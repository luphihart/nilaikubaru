<x-layouts.wali-kelas title="Eligible SNBP Kelas Ampu">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Pantau eligible SNBP</h1>
        <p class="mt-1 text-sm text-teks-redup">Status pendaftaran dan peringkat eligible SNBP khusus siswa kelas XII yang Anda ampu.</p>
    </div>

    @if ($kelasXiiDiampu->isEmpty())
        <x-keadaan-kosong
            judul="Tidak ada kelas XII yang diampu"
            keterangan="Pemantauan pendaftaran eligible SNBP tersedia bagi wali kelas tingkat XII."
        />
    @else
        <form method="GET" action="{{ route('wali-kelas.eligible.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]">
                <label for="wk_el_kelas" class="block text-xs font-medium text-teks-redup mb-1">Kelas XII ampu</label>
                <select id="wk_el_kelas" name="kelas_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($kelasXiiDiampu as $k)
                        <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>
                            {{ $k->nama }} ({{ $k->jurusan->kode }} · TA {{ $k->tahunAjaran->nama }})
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        @if (! $dibuka)
            <x-keadaan-kosong
                judul="Modul SNBP belum dibuka"
                keterangan="Data pendaftar SNBP kelas Anda akan tampil di sini setelah admin mengaktifkan modul SNBP."
            />
        @else
            @php
                $jumlahEligible = $daftarKelas->filter(fn ($r) => $r['status']->value === 'eligible')->count();
                $jumlahCadangan = $daftarKelas->filter(fn ($r) => $r['status']->value === 'cadangan')->count();
            @endphp

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                <div class="rounded-[16px] border border-garis bg-permukaan p-4">
                    <p class="text-xs text-teks-redup">Siswa di {{ $kelasTerpilih->nama }}</p>
                    <p class="mt-1 font-judul text-2xl font-bold text-tinta tabular-nums">{{ $totalSiswaKelas }}</p>
                </div>
                <div class="rounded-[16px] border border-garis bg-permukaan p-4">
                    <p class="text-xs text-teks-redup">Sudah mendaftar</p>
                    <p class="mt-1 font-judul text-2xl font-bold text-tinta tabular-nums">{{ $daftarKelas->count() }}</p>
                </div>
                <div class="rounded-[16px] border border-garis bg-permukaan p-4">
                    <p class="text-xs text-teks-redup">Masuk eligible</p>
                    <p class="mt-1 font-judul text-2xl font-bold text-sukses tabular-nums">{{ $jumlahEligible }}</p>
                </div>
                <div class="rounded-[16px] border border-garis bg-permukaan p-4">
                    <p class="text-xs text-teks-redup">Cadangan (kuota {{ $kuotaJurusan }})</p>
                    <p class="mt-1 font-judul text-2xl font-bold text-peringatan tabular-nums">{{ $jumlahCadangan }}</p>
                </div>
            </div>

            <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                <div class="px-5 py-4 border-b border-garis flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-teks-redup">
                        Periode: <strong class="text-teks">{{ $setting->status->label() }}</strong> ·
                        Kuota jurusan {{ $kelasTerpilih->jurusan->kode }}: <strong class="text-teks tabular-nums">{{ $kuotaJurusan }}</strong> siswa
                    </p>
                </div>

                @if ($daftarKelas->isEmpty())
                    <div class="p-6">
                        <x-keadaan-kosong judul="Belum ada pendaftar dari kelas ini" keterangan="Siswa kelas {{ $kelasTerpilih->nama }} yang mendaftar SNBP akan otomatis tampil di sini." />
                    </div>
                @else
                    <div class="md:hidden divide-y divide-garis">
                        @foreach ($daftarKelas as $row)
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-teks break-words">{{ $row['nama'] }}</p>
                                        <p class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }} · Urutan jurusan: #{{ $row['urutan'] }}</p>
                                    </div>
                                    <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" />
                                </div>
                                <div class="mt-3 grid grid-cols-3 gap-2">
                                    <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Rata 1–5</div>
                                        <div class="text-xs font-semibold text-teks tabular-nums mt-1">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</div>
                                    </div>
                                    <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Poin</div>
                                        <div class="text-xs font-semibold tabular-nums mt-1 {{ $row['poin_prestasi'] > 0 ? 'text-sukses' : 'text-teks-redup' }}">{{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}</div>
                                    </div>
                                    <div class="rounded-[10px] bg-kertas/80 border border-garis/70 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Skor akhir</div>
                                        <div class="font-judul text-sm font-bold text-tinta tabular-nums mt-0.5">{{ number_format($row['skor_akhir'], 2, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-kertas text-teks-redup border-b border-garis">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Urutan Jurusan</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Siswa</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata 1–5</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Prestasi</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Poin</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Skor Akhir</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($daftarKelas as $row)
                                    <tr class="hover:bg-kertas/50">
                                        <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">#{{ $row['urutan'] }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-teks">{{ $row['nama'] }}</div>
                                            <div class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-xs">
                                            @if ($row['punya_prestasi'])
                                                <div class="font-semibold text-teks">{{ $row['prestasi_nama'] }}</div>
                                                <div class="text-teks-redup">{{ $row['prestasi_tingkat']?->label() }} · {{ $row['prestasi_status']?->label() }}</div>
                                            @else
                                                <span class="text-teks-redup">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right tabular-nums {{ $row['poin_prestasi'] > 0 ? 'font-semibold text-sukses' : 'text-teks-redup' }}">
                                            {{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">{{ number_format($row['skor_akhir'], 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    @endif
</x-layouts.wali-kelas>
