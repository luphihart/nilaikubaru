<x-layouts.admin title="Peringkat">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">
                {{ $modeRekap ? 'Rekap peringkat semester 1–5' : 'Peringkat semester' }}
            </h1>
            <p class="mt-1 text-sm text-teks-redup">
                {{ $modeRekap
                    ? 'Akumulasi rata-rata dan peringkat jurusan semester 1–5 untuk seluruh siswa kelas XII (semua mapel semester 1–5).'
                    : 'Peringkat kelas dan peringkat jurusan paralel (competition ranking). Siswa belum lengkap tidak memengaruhi peringkat siswa lain.' }}
            </p>
        </div>

        @if ($taTerpilih)
            <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('admin.ranking.ekspor', ['tahun_ajaran_id' => $taTerpilih, 'semester' => $semester, 'jurusan_id' => $jurusanId, 'kelas_id' => $kelasId])">
                    Ekspor Excel (.xlsx)
                </x-tombol>
                <form method="POST" action="{{ route('admin.ranking.hitung-ulang') }}" class="flex-1 sm:flex-none">
                    @csrf
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                    <input type="hidden" name="semester" value="{{ $semester }}">
                    <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Hitung ulang</x-tombol>
                </form>
            </div>
        @endif
    </div>

    {{-- Tab Cepat Semester 1–5 vs Rekap 1–5 --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @for ($s = 1; $s <= 5; $s++)
            <a href="{{ route('admin.ranking.index', ['tahun_ajaran_id' => $taTerpilih, 'semester' => $s, 'jurusan_id' => $jurusanId]) }}" class="shrink-0 min-h-[44px] px-4 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ ! $modeRekap && $semester === $s ? 'bg-tinta text-white' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}">
                Semester {{ $s }}
            </a>
        @endfor
        <a href="{{ route('admin.ranking.index', ['tahun_ajaran_id' => $taTerpilih, 'semester' => 'rekap', 'jurusan_id' => $jurusanId]) }}" class="shrink-0 min-h-[44px] px-4 inline-flex items-center gap-1.5 rounded-full text-xs sm:text-sm font-semibold transition {{ $modeRekap ? 'bg-tinta text-white' : 'bg-permukaan border border-tinta/30 text-tinta hover:bg-tinta/5' }}">
            <span>Rekap semester 1–5</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.ranking.index') }}" class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
        <div class="w-full lg:w-40">
            <label for="rk_ta" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
            <select id="rk_ta" name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taTerpilih == $t->id)>{{ $t->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-48">
            <label for="rk_sem" class="block text-xs font-medium text-teks-redup mb-1">Periode nilai</label>
            <select id="rk_sem" name="semester" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @for ($s = 1; $s <= 5; $s++)
                    <option value="{{ $s }}" @selected(! $modeRekap && $semester === $s)>Semester {{ $s }}</option>
                @endfor
                <option value="rekap" @selected($modeRekap)>Rekap semester 1–5 (Kelas XII)</option>
            </select>
        </div>
        <div class="w-full lg:w-44">
            <label for="rk_jur" class="block text-xs font-medium text-teks-redup mb-1">Jurusan</label>
            <select id="rk_jur" name="jurusan_id" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($jurusans as $j)
                    <option value="{{ $j->id }}" @selected($jurusanId === $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:flex-1 lg:min-w-[160px]">
            <label for="rk_kls" class="block text-xs font-medium text-teks-redup mb-1">{{ $modeRekap ? 'Kelas XII (opsional)' : 'Kelas (opsional)' }}</label>
            <select id="rk_kls" name="kelas_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                <option value="">Semua kelas paralel jurusan ini</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
    </form>

    @if ($modeRekap)
        @if ($rekapRankings->isEmpty())
            <x-keadaan-kosong
                judul="Belum ada rekap peringkat semester 1–5"
                keterangan="Tekan tombol Hitung ulang di atas untuk menghitung akumulasi rata-rata dan peringkat semester 1–5 siswa kelas XII pada tahun ajaran ini."
            />
        @else
            <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                {{-- Tampilan kartu mobile --}}
                <div class="md:hidden divide-y divide-garis">
                    @foreach ($rekapRankings as $r)
                        @php
                            $tigaBesar = $r->is_lengkap && $r->rank_jurusan !== null && $r->rank_jurusan <= 3;
                        @endphp
                        <div class="p-4 {{ $tigaBesar ? 'bg-kunyit-lembut/40' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-9 w-9 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-sm font-bold tabular-nums {{ $tigaBesar ? 'bg-kunyit text-teks' : 'bg-kertas border border-garis text-tinta' }}">
                                        {{ $r->is_lengkap ? '#'.$r->rank_jurusan : '—' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-teks leading-snug break-words">{{ $r->siswa->nama }}</p>
                                        <p class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }} · {{ $kelasBySiswa[$r->siswa_id] ?? '—' }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    @if ($tigaBesar)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kunyit text-teks whitespace-nowrap">
                                            <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                                            <span>3 besar</span>
                                        </span>
                                    @elseif ($r->is_lengkap)
                                        <x-badge-status status="sukses" teks="Lengkap" />
                                    @else
                                        <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 rounded-[10px] bg-kertas/80 border border-garis/70 px-3 py-2 flex items-center justify-between">
                                <span class="text-xs font-medium text-teks-redup">Rata-rata Sem 1–5</span>
                                <span class="font-judul text-base font-bold text-tinta tabular-nums">
                                    {{ $r->rata_rata_snbp !== null ? number_format((float) $r->rata_rata_snbp, 2, ',', '.') : '—' }}
                                </span>
                            </div>

                            <div class="mt-2 grid grid-cols-5 gap-1.5">
                                @for ($s = 1; $s <= 5; $s++)
                                    @php $v = $r->{'rata_sem'.$s}; @endphp
                                    <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-1 py-1.5 text-center">
                                        <div class="text-[11px] text-teks-redup">S{{ $s }}</div>
                                        <div class="text-xs font-semibold text-teks tabular-nums mt-0.5">
                                            {{ $v !== null ? number_format((float) $v, 2, ',', '.') : '—' }}
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tabel desktop --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rank 1–5</th>
                                <th scope="col" class="px-4 py-3 font-semibold sticky left-0 z-10 bg-kertas shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">Siswa</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kelas XII</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-right">Sem 1</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-right">Sem 2</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-right">Sem 3</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-right">Sem 4</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-right">Sem 5</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata 1–5</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($rekapRankings as $r)
                                @php
                                    $tigaBesar = $r->is_lengkap && $r->rank_jurusan !== null && $r->rank_jurusan <= 3;
                                @endphp
                                <tr class="{{ $tigaBesar ? 'bg-kunyit-lembut/40' : 'hover:bg-kertas/50' }}">
                                    <td class="px-4 py-3 text-right font-judul text-lg font-bold text-tinta tabular-nums whitespace-nowrap">
                                        {{ $r->is_lengkap ? $r->rank_jurusan : '—' }}
                                    </td>
                                    <td class="px-4 py-3 sticky left-0 z-10 {{ $tigaBesar ? 'bg-kunyit-lembut' : 'bg-permukaan' }} max-w-[160px] sm:max-w-[240px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">
                                        <div class="flex items-center gap-2.5">
                                            <span class="hidden sm:flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-judul font-bold {{ $tigaBesar ? 'bg-kunyit text-teks' : 'bg-kertas text-tinta border border-garis' }}">
                                                {{ strtoupper(substr($r->siswa->nama, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.cari-siswa.show', $r->siswa_id) }}" class="block font-semibold text-teks hover:text-tinta hover:underline truncate" title="{{ $r->siswa->nama }}">{{ $r->siswa->nama }}</a>
                                                <div class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $kelasBySiswa[$r->siswa_id] ?? '—' }}</td>
                                    @for ($s = 1; $s <= 5; $s++)
                                        @php $v = $r->{'rata_sem'.$s}; @endphp
                                        <td class="px-3 py-3 text-right tabular-nums text-teks-redup">
                                            {{ $v !== null ? number_format((float) $v, 2, ',', '.') : '—' }}
                                        </td>
                                    @endfor
                                    <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums whitespace-nowrap">
                                        {{ $r->rata_rata_snbp !== null ? number_format((float) $r->rata_rata_snbp, 2, ',', '.') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($tigaBesar)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kunyit text-teks whitespace-nowrap">
                                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                                                <span>3 besar</span>
                                            </span>
                                        @elseif ($r->is_lengkap)
                                            <x-badge-status status="sukses" teks="Lengkap" />
                                        @else
                                            <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                                        @endif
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
            <x-keadaan-kosong
                judul="Belum ada data peringkat"
                keterangan="Peringkat dihitung otomatis setelah import nilai, atau tekan tombol Hitung ulang peringkat di atas."
            />
        @else
            <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
                {{-- Tampilan kartu mobile --}}
                <div class="md:hidden divide-y divide-garis">
                    @foreach ($rankings as $r)
                        @php
                            $rankUtama = $kelasId ? $r->rank_kelas : $r->rank_jurusan;
                            $tigaBesar = $r->is_lengkap && $rankUtama !== null && $rankUtama <= 3;
                        @endphp
                        <div class="p-4 {{ $tigaBesar ? 'bg-kunyit-lembut/40' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-9 w-9 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-sm font-bold tabular-nums {{ $tigaBesar ? 'bg-kunyit text-teks' : 'bg-kertas border border-garis text-tinta' }}">
                                        {{ $r->is_lengkap ? '#'.$rankUtama : '—' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-teks leading-snug break-words">{{ $r->siswa->nama }}</p>
                                        <p class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }} · {{ $r->kelas->nama }} · {{ $r->jumlah_mapel }} mapel</p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    @if ($tigaBesar)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kunyit text-teks whitespace-nowrap">
                                            <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                                            <span>3 besar</span>
                                        </span>
                                    @elseif ($r->is_lengkap)
                                        <x-badge-status status="sukses" teks="Lengkap" />
                                    @else
                                        <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-2">
                                <div class="rounded-[10px] bg-kertas/70 border border-garis/70 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Rata-rata</div>
                                    <div class="font-judul text-sm font-bold text-tinta tabular-nums mt-0.5">
                                        {{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}
                                    </div>
                                </div>
                                <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Rank kelas</div>
                                    <div class="text-xs font-semibold text-teks tabular-nums mt-1">
                                        {{ $r->is_lengkap ? "{$r->rank_kelas} / {$r->total_kelas}" : '—' }}
                                    </div>
                                </div>
                                <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Rank jurusan</div>
                                    <div class="text-xs font-semibold text-teks tabular-nums mt-1">
                                        {{ $r->is_lengkap ? "{$r->rank_jurusan} / {$r->total_jurusan}" : '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tabel desktop --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">{{ $kelasId ? 'Rank kelas' : 'Rank jurusan' }}</th>
                                <th scope="col" class="px-4 py-3 font-semibold sticky left-0 z-10 bg-kertas shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">Siswa</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Mapel</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rank kelas</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rank jurusan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($rankings as $r)
                                @php
                                    $rankUtama = $kelasId ? $r->rank_kelas : $r->rank_jurusan;
                                    $tigaBesar = $r->is_lengkap && $rankUtama !== null && $rankUtama <= 3;
                                @endphp
                                <tr class="{{ $tigaBesar ? 'bg-kunyit-lembut/40' : 'hover:bg-kertas/50' }}">
                                    <td class="px-4 py-3 text-right font-judul text-lg font-bold text-tinta tabular-nums">
                                        {{ $r->is_lengkap ? $rankUtama : '—' }}
                                    </td>
                                    <td class="px-4 py-3 sticky left-0 z-10 {{ $tigaBesar ? 'bg-kunyit-lembut' : 'bg-permukaan' }} max-w-[160px] sm:max-w-[240px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">
                                        <div class="flex items-center gap-2.5">
                                            <span class="hidden sm:flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-judul font-bold {{ $tigaBesar ? 'bg-kunyit text-teks' : 'bg-kertas text-tinta border border-garis' }}">
                                                {{ strtoupper(substr($r->siswa->nama, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.cari-siswa.show', $r->siswa_id) }}" class="block font-semibold text-teks hover:text-tinta hover:underline truncate" title="{{ $r->siswa->nama }}">{{ $r->siswa->nama }}</a>
                                                <div class="text-xs text-teks-redup tabular-nums">{{ $r->siswa->nis }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">{{ $r->kelas->nama }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $r->jumlah_mapel }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums">
                                        {{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        {{ $r->is_lengkap ? "{$r->rank_kelas} / {$r->total_kelas}" : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        {{ $r->is_lengkap ? "{$r->rank_jurusan} / {$r->total_jurusan}" : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($tigaBesar)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-kunyit text-teks whitespace-nowrap">
                                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                                                <span>3 besar</span>
                                            </span>
                                        @elseif ($r->is_lengkap)
                                            <x-badge-status status="sukses" teks="Lengkap" />
                                        @else
                                            <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</x-layouts.admin>
