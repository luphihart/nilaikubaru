<x-layouts.wali-kelas title="Peringkat Kelas Ampu">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">
                {{ $modeRekap ? 'Rekap peringkat semester 1–5' : 'Peringkat kelas ampu' }}
            </h1>
            <p class="mt-1 text-sm text-teks-redup">Pemantauan peringkat siswa khusus pada kelas yang Anda ampu (hanya baca).</p>
        </div>

        @if ($kelasTerpilih)
            <x-tombol jenis="sekunder" class="w-full sm:w-auto" :href="route('wali-kelas.ranking.ekspor', ['kelas_id' => $kelasTerpilih->id, 'semester' => $semester])">
                Ekspor Excel (.xlsx)
            </x-tombol>
        @endif
    </div>

    @if ($kelasDiampu->isEmpty())
        <x-keadaan-kosong
            judul="Belum ada kelas yang ditugaskan"
            keterangan="Hubungi admin sekolah untuk menautkan akun Anda sebagai wali kelas pada menu Kelas."
        />
    @else
        <form method="GET" action="{{ route('wali-kelas.ranking.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-[1fr_14rem_auto] items-end gap-3">
            <div class="w-full min-w-0">
                <label for="wk_rk_kelas" class="block text-xs font-medium text-teks-redup mb-1">Kelas ampu</label>
                <select id="wk_rk_kelas" name="kelas_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($kelasDiampu as $k)
                        <option value="{{ $k->id }}" @selected($kelasTerpilih?->id === $k->id)>
                            {{ $k->nama }} ({{ $k->jurusan->kode }} · TA {{ $k->tahunAjaran->nama }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-full">
                <label for="wk_rk_sem" class="block text-xs font-medium text-teks-redup mb-1">Periode nilai</label>
                <select id="wk_rk_sem" name="semester" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($semesterTersedia as $s)
                        <option value="{{ $s }}" @selected(! $modeRekap && $semester === $s)>Semester {{ $s }}</option>
                    @endforeach
                    @if ($bisaRekap)
                        <option value="rekap" @selected($modeRekap)>Rekap semester 1–5</option>
                    @endif
                </select>
            </div>
            <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
        </form>

        @if ($modeRekap)
            @if ($rekapRankings->isEmpty())
                <x-keadaan-kosong judul="Belum ada rekap semester 1–5" keterangan="Rekap akan tampil setelah admin menghitung peringkat SNBP semester 1–5." />
            @else
                <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                    <div class="md:hidden divide-y divide-garis">
                        @foreach ($rekapRankings as $r)
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="h-9 w-9 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-sm font-bold tabular-nums bg-kertas border border-garis text-tinta">
                                            {{ $r->is_lengkap ? '#'.$r->rank_jurusan : '—' }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-sm text-teks break-words">{{ $r->siswa->nama }}</p>
                                            <p class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</p>
                                        </div>
                                    </div>
                                    <x-badge-status :status="$r->is_lengkap ? 'sukses' : 'belum_lengkap'" :teks="$r->is_lengkap ? 'Lengkap' : 'Belum lengkap'" />
                                </div>
                                <div class="mt-3 rounded-[10px] bg-kertas/80 border border-garis/70 px-3 py-2 flex items-center justify-between">
                                    <span class="text-xs font-medium text-teks-redup">Rata-rata Sem 1–5</span>
                                    <span class="font-judul text-base font-bold text-tinta tabular-nums">{{ $r->rata_rata_snbp !== null ? number_format((float) $r->rata_rata_snbp, 2, ',', '.') : '—' }}</span>
                                </div>
                                <div class="mt-2 grid grid-cols-5 gap-1.5">
                                    @for ($s = 1; $s <= 5; $s++)
                                        @php $v = $r->{'rata_sem'.$s}; @endphp
                                        <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-1 py-1.5 text-center">
                                            <div class="text-[11px] text-teks-redup">S{{ $s }}</div>
                                            <div class="text-xs font-semibold text-teks tabular-nums mt-0.5">{{ $v !== null ? number_format((float) $v, 2, ',', '.') : '—' }}</div>
                                        </div>
                                    @endfor
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-kertas text-teks-redup border-b border-garis">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rank Jurusan 1–5</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Siswa</th>
                                    @for ($s = 1; $s <= 5; $s++)
                                        <th scope="col" class="px-3 py-3 font-semibold text-right">Sem {{ $s }}</th>
                                    @endfor
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata 1–5</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($rekapRankings as $r)
                                    <tr class="hover:bg-kertas/50">
                                        <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">
                                            {{ $r->is_lengkap ? "{$r->rank_jurusan} / {$r->total_jurusan}" : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-teks">{{ $r->siswa->nama }}</div>
                                            <div class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</div>
                                        </td>
                                        @for ($s = 1; $s <= 5; $s++)
                                            @php $v = $r->{'rata_sem'.$s}; @endphp
                                            <td class="px-3 py-3 text-right tabular-nums text-teks-redup">{{ $v !== null ? number_format((float) $v, 2, ',', '.') : '—' }}</td>
                                        @endfor
                                        <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">
                                            {{ $r->rata_rata_snbp !== null ? number_format((float) $r->rata_rata_snbp, 2, ',', '.') : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <x-badge-status :status="$r->is_lengkap ? 'sukses' : 'belum_lengkap'" :teks="$r->is_lengkap ? 'Lengkap' : 'Belum lengkap'" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @else
            @if ($rankings->isEmpty())
                <x-keadaan-kosong judul="Belum ada data peringkat" keterangan="Peringkat akan tampil setelah admin mengimpor nilai semester ini." />
            @else
                <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                    <div class="md:hidden divide-y divide-garis">
                        @foreach ($rankings as $r)
                            @php $tigaBesar = $r->is_lengkap && $r->rank_kelas !== null && $r->rank_kelas <= 3; @endphp
                            <div class="p-4 {{ $tigaBesar ? 'bg-kunyit-lembut/40' : '' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="h-9 w-9 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-sm font-bold tabular-nums {{ $tigaBesar ? 'bg-kunyit text-teks' : 'bg-kertas border border-garis text-tinta' }}">
                                            {{ $r->is_lengkap ? '#'.$r->rank_kelas : '—' }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-sm text-teks break-words">{{ $r->siswa->nama }}</p>
                                            <p class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</p>
                                        </div>
                                    </div>
                                    <x-badge-status :status="$r->is_lengkap ? 'sukses' : 'belum_lengkap'" :teks="$r->is_lengkap ? 'Lengkap' : 'Belum lengkap'" />
                                </div>
                                <div class="mt-3 grid grid-cols-3 gap-2">
                                    <div class="rounded-[10px] bg-kertas/70 border border-garis/70 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Rata-rata</div>
                                        <div class="font-judul text-sm font-bold text-tinta tabular-nums mt-0.5">{{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}</div>
                                    </div>
                                    <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Rank kelas</div>
                                        <div class="text-xs font-semibold text-teks tabular-nums mt-1">{{ $r->is_lengkap ? "{$r->rank_kelas} / {$r->total_kelas}" : '—' }}</div>
                                    </div>
                                    <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2 py-2 text-center">
                                        <div class="text-[11px] text-teks-redup">Rank jurusan</div>
                                        <div class="text-xs font-semibold text-teks tabular-nums mt-1">{{ $r->is_lengkap ? "{$r->rank_jurusan} / {$r->total_jurusan}" : '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-kertas text-teks-redup border-b border-garis">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rank kelas</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Siswa</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Mapel</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-right">Rank jurusan</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($rankings as $r)
                                    @php $tigaBesar = $r->is_lengkap && $r->rank_kelas !== null && $r->rank_kelas <= 3; @endphp
                                    <tr class="{{ $tigaBesar ? 'bg-kunyit-lembut/40' : 'hover:bg-kertas/50' }}">
                                        <td class="px-4 py-3 text-right font-judul text-lg font-bold text-tinta tabular-nums">
                                            {{ $r->is_lengkap ? $r->rank_kelas : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-teks">{{ $r->siswa->nama }}</div>
                                            <div class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->jumlah_mapel }}</td>
                                        <td class="px-4 py-3 text-right font-semibold tabular-nums">
                                            {{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-right tabular-nums">
                                            {{ $r->is_lengkap ? "{$r->rank_jurusan} / {$r->total_jurusan}" : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <x-badge-status :status="$r->is_lengkap ? 'sukses' : 'belum_lengkap'" :teks="$r->is_lengkap ? 'Lengkap' : 'Belum lengkap'" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    @endif
</x-layouts.wali-kelas>
