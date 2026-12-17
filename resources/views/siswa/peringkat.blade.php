<x-layouts.siswa title="Peringkat">
    <div class="mb-5">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">
            {{ $modeRekap ? 'Rekap peringkat semester 1–5' : 'Peringkat semester' }}
        </h1>
        <p class="mt-1 text-sm text-teks-redup">
            {{ $modeRekap
                ? 'Akumulasi rata-rata seluruh mata pelajaran semester 1 sampai 5 di jurusanmu.'
                : 'Posisi peringkatmu di kelas dan jurusan tanpa menampilkan nilai siswa lain.' }}
        </p>
    </div>

    @if ($semuaRanking->isEmpty() && ! $rankingSnbp)
        <x-keadaan-kosong
            judul="Belum ada data peringkat"
            keterangan="Peringkat otomatis dihitung setelah admin mengimpor nilai semester."
        />
    @else
        <div class="mb-5 flex gap-2 overflow-x-auto no-scrollbar sm:flex-wrap pb-1">
            @for ($s = 1; $s <= 5; $s++)
                @php $ada = $semuaRanking->firstWhere('semester', $s) !== null; @endphp
                <a
                    href="{{ route('siswa.peringkat.index', ['semester' => $s]) }}"
                    class="shrink-0 min-h-[44px] px-4 inline-flex items-center justify-center rounded-full text-sm font-medium transition {{ ! $modeRekap && $semesterTerpilih === $s ? 'bg-tinta text-white font-semibold' : ($ada ? 'bg-permukaan border border-garis text-teks hover:bg-kertas' : 'bg-kertas border border-garis text-teks-redup') }}"
                >
                    Sem {{ $s }}
                </a>
            @endfor
            @if ($rankingSnbp)
                <a
                    href="{{ route('siswa.peringkat.index', ['semester' => 'rekap']) }}"
                    class="shrink-0 min-h-[44px] px-4 inline-flex items-center justify-center rounded-full text-sm font-semibold transition {{ $modeRekap ? 'bg-tinta text-white' : 'bg-permukaan border border-tinta/30 text-tinta hover:bg-tinta/5' }}"
                >
                    Rekap 1–5
                </a>
            @endif
        </div>

        @if ($modeRekap && $rankingSnbp)
            <div class="grid sm:grid-cols-2 gap-4 mb-6">
                <x-kartu-posisi
                    judul="Peringkat jurusan · Sem 1–5 ({{ $siswa->jurusan->kode }})"
                    :peringkat="$rankingSnbp->rank_jurusan"
                    :total="$rankingSnbp->total_jurusan"
                    :rataRata="$rankingSnbp->rata_rata_snbp"
                    :belumLengkap="! $rankingSnbp->is_lengkap"
                />

                <div class="rounded-[20px] border border-garis bg-permukaan p-5 sm:p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-teks-redup">Rincian rata-rata semester 1–5</p>
                            @if ($rankingSnbp->is_lengkap)
                                <x-badge-status status="sukses" teks="Lengkap" />
                            @else
                                <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-teks-redup tabular-nums">
                            Akumulasi {{ $rankingSnbp->jumlah_mapel_total }} nilai mapel
                            @if ($rankingSnbp->tahunAjaran)
                                · TA {{ $rankingSnbp->tahunAjaran->nama }}
                            @endif
                        </p>

                        <div class="mt-4 grid grid-cols-5 gap-1.5">
                            @for ($s = 1; $s <= 5; $s++)
                                @php $nilaiSem = $rankingSnbp->{'rata_sem'.$s}; @endphp
                                <div class="rounded-[10px] border border-garis bg-kertas/60 px-1.5 py-2.5 text-center">
                                    <div class="text-[11px] font-medium text-teks-redup">Sem {{ $s }}</div>
                                    <div class="mt-1 font-judul text-xs sm:text-sm font-bold text-teks tabular-nums">
                                        {{ $nilaiSem !== null ? number_format((float) $nilaiSem, 2, ',', '.') : '—' }}
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div class="mt-5 pt-3.5 border-t border-garis/80 flex items-center justify-between gap-2">
                        <span class="text-xs text-teks-redup">Digunakan sebagai dasar pemeringkatan SNBP</span>
                        <a href="{{ route('siswa.snbp.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-tinta hover:underline shrink-0">
                            <span>Menu SNBP</span>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        @elseif ($rankingAktif)
            <div class="grid sm:grid-cols-2 gap-4 mb-6">
                <x-kartu-posisi
                    judul="Peringkat kelas ({{ $rankingAktif->kelas->nama }})"
                    :peringkat="$rankingAktif->rank_kelas"
                    :total="$rankingAktif->total_kelas"
                    :rataRata="$rankingAktif->rata_rata"
                    :selisih="$selisihKelas"
                    :belumLengkap="! $rankingAktif->is_lengkap"
                />
                <x-kartu-posisi
                    judul="Peringkat jurusan ({{ $siswa->jurusan->kode }})"
                    :peringkat="$rankingAktif->rank_jurusan"
                    :total="$rankingAktif->total_jurusan"
                    :rataRata="$rankingAktif->rata_rata"
                    :selisih="$selisihJurusan"
                    :belumLengkap="! $rankingAktif->is_lengkap"
                />
            </div>
        @else
            <div class="mb-6">
                <x-keadaan-kosong
                    judul="Belum ada peringkat semester {{ $semesterTerpilih }}"
                    keterangan="Pilih semester lain yang sudah memiliki nilai."
                />
            </div>
        @endif

        {{-- Grafik garis perkembangan rata-rata antar semester (FR-36, Design.md 5.4) --}}
        @php
            $titikGrafik = $semuaRanking->filter(fn ($r) => $r->rata_rata !== null)->values();
        @endphp
        @if ($titikGrafik->count() >= 2)
            @php
                $w = 460; $h = 215; $padX = 46; $padY = 38;
                $vals = $titikGrafik->map(fn ($r) => (float) $r->rata_rata);
                $minVal = max(0, floor($vals->min() - 4));
                $maxVal = min(100, ceil($vals->max() + 4));
                if ($maxVal <= $minVal) { $minVal = 0; $maxVal = 100; }
                $stepX = ($w - 2 * $padX) / max(1, $titikGrafik->count() - 1);
                $coords = $titikGrafik->map(function ($r, $i) use ($padX, $padY, $h, $stepX, $minVal, $maxVal) {
                    $x = round($padX + $i * $stepX, 1);
                    $ratio = ((float) $r->rata_rata - $minVal) / ($maxVal - $minVal);
                    $y = round(($h - $padY) - $ratio * ($h - 2 * $padY), 1);
                    return ['x' => $x, 'y' => $y, 'sem' => $r->semester, 'val' => (float) $r->rata_rata];
                });
                $polyline = $coords->map(fn ($c) => "{$c['x']},{$c['y']}")->implode(' ');
                $firstCoord = $coords->first();
                $lastCoord = $coords->last();
                $areaPoints = "{$firstCoord['x']},".($h - $padY)." {$polyline} {$lastCoord['x']},".($h - $padY);
                $midY = round($padY + ($h - 2 * $padY) / 2, 1);
            @endphp
            <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h2 class="font-judul text-base sm:text-lg font-semibold text-teks">Perkembangan rata-rata antar semester</h2>
                    @if (! $modeRekap && $semesterTerpilih)
                        <span class="text-xs text-teks-redup">Titik aktif: <strong class="text-tinta">Sem {{ $semesterTerpilih }}</strong></span>
                    @endif
                </div>
                <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full h-auto" role="img" aria-label="Grafik perkembangan rata-rata nilai antar semester">
                    <defs>
                        <linearGradient id="gradAreaTren" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0E3B43" stop-opacity="0.18" />
                            <stop offset="100%" stop-color="#0E3B43" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>
                    <line x1="{{ $padX }}" y1="{{ $padY }}" x2="{{ $w - $padX }}" y2="{{ $padY }}" stroke="#E6ECEA" stroke-width="1" stroke-dasharray="4 4" />
                    <line x1="{{ $padX }}" y1="{{ $midY }}" x2="{{ $w - $padX }}" y2="{{ $midY }}" stroke="#E6ECEA" stroke-width="1" stroke-dasharray="4 4" />
                    <line x1="{{ $padX }}" y1="{{ $h - $padY }}" x2="{{ $w - $padX }}" y2="{{ $h - $padY }}" stroke="#D9E1DF" stroke-width="1.2" />
                    <polygon fill="url(#gradAreaTren)" points="{{ $areaPoints }}" />
                    <polyline fill="none" stroke="#0E3B43" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" points="{{ $polyline }}" />
                    @foreach ($coords as $c)
                        @php $aktifTitik = ! $modeRekap && $semesterTerpilih === $c['sem']; @endphp
                        @if ($aktifTitik)
                            <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="12" fill="#F0A202" fill-opacity="0.25" />
                        @endif
                        <circle
                            cx="{{ $c['x'] }}"
                            cy="{{ $c['y'] }}"
                            r="{{ $aktifTitik ? '7.5' : '6' }}"
                            fill="{{ $aktifTitik ? '#F0A202' : '#FFFFFF' }}"
                            stroke="#0E3B43"
                            stroke-width="{{ $aktifTitik ? '2.5' : '2.2' }}"
                        />
                        <text
                            x="{{ $c['x'] }}"
                            y="{{ $c['y'] - 15 }}"
                            text-anchor="middle"
                            font-size="15.5"
                            font-weight="{{ $aktifTitik ? '700' : '600' }}"
                            fill="{{ $aktifTitik ? '#0E3B43' : '#16242A' }}"
                        >{{ number_format($c['val'], 2, ',', '.') }}</text>
                        <text
                            x="{{ $c['x'] }}"
                            y="{{ $h - 10 }}"
                            text-anchor="middle"
                            font-size="14"
                            font-weight="{{ $aktifTitik ? '700' : '500' }}"
                            fill="{{ $aktifTitik ? '#0E3B43' : '#52646A' }}"
                        >Sem {{ $c['sem'] }}</text>
                    @endforeach
                </svg>
            </div>
        @endif

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="px-5 py-4 border-b border-garis">
                <h2 class="font-judul text-lg font-semibold text-teks">Ringkasan antar semester</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Semester</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Rank kelas</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Rank jurusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($semuaRanking as $r)
                            <tr class="{{ ! $modeRekap && $semesterTerpilih === $r->semester ? 'bg-kunyit-lembut/35' : 'hover:bg-kertas/50' }}">
                                <td class="px-4 py-3 font-semibold text-teks">Semester {{ $r->semester }}</td>
                                <td class="px-4 py-3 text-teks-redup">{{ $r->kelas->nama }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">
                                    {{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    @if ($r->is_lengkap)
                                        <strong>{{ $r->rank_kelas }}</strong> / {{ $r->total_kelas }}
                                    @else
                                        <x-badge-status status="belum_lengkap" teks="Belum lengkap" />
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    @if ($r->is_lengkap)
                                        <strong>{{ $r->rank_jurusan }}</strong> / {{ $r->total_jurusan }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.siswa>
