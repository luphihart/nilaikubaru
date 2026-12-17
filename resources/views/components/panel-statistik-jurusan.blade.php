@props([
    'statistik',
    'routeSnbp' => 'admin.snbp.index',
    'routeRanking' => 'admin.ranking.index',
])

@php
    $ta = $statistik['tahun_ajaran'];
    $snbpTampil = $statistik['snbp_tampil'];
    $snbpSetting = $statistik['snbp_setting'];
    $ringkasan = $statistik['ringkasan'];
    $perJurusan = $statistik['per_jurusan'];
@endphp

@if ($ta && ! empty($perJurusan))
    <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks">Progres kuota SNBP &amp; statistik jurusan</h2>
                <p class="mt-0.5 text-xs text-teks-redup">
                    TA {{ $ta->nama }} · Perbandingan pendaftar terhadap kuota SNBP, rata-rata jurusan, dan kelengkapan nilai kelas XII.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if ($snbpTampil && $snbpSetting)
                    <span class="px-2.5 py-1 rounded-full bg-kertas border border-garis font-semibold text-tinta tabular-nums">
                        Total pendaftar: {{ $ringkasan['total_pendaftar'] }} / {{ $ringkasan['total_kuota'] }} kuota
                    </span>
                @endif
                @if ($ringkasan['total_belum_lengkap'] > 0)
                    <x-badge-status status="peringatan" :teks="$ringkasan['total_belum_lengkap'].' siswa XII belum lengkap'" />
                @elseif ($ringkasan['total_kelas_xii'] > 0)
                    <x-badge-status status="sukses" teks="Semua nilai XII lengkap" />
                @endif
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach ($perJurusan as $j)
                @php
                    $penuh = $j['kuota'] > 0 && $j['pendaftar'] >= $j['kuota'];
                @endphp
                <div class="rounded-[10px] border border-garis bg-kertas/35 p-4 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-judul text-base font-bold text-tinta">{{ $j['kode'] }}</p>
                                <p class="text-xs text-teks-redup truncate" title="{{ $j['nama'] }}">{{ $j['nama'] }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-[11px] text-teks-redup">Rata-rata</p>
                                <p class="font-judul text-base font-bold text-teks tabular-nums">
                                    {{ $j['rata_jurusan'] !== null ? number_format($j['rata_jurusan'], 2, ',', '.') : '—' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-1.5 text-center">
                            <div class="rounded-[10px] bg-permukaan border border-garis/70 px-1.5 py-1.5">
                                <div class="text-[11px] text-teks-redup">Aktif</div>
                                <div class="text-xs font-bold text-teks tabular-nums">{{ $j['siswa_aktif'] }}</div>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis/70 px-1.5 py-1.5">
                                <div class="text-[11px] text-teks-redup">Kelas XII</div>
                                <div class="text-xs font-bold text-teks tabular-nums">{{ $j['kelas_xii'] }}</div>
                            </div>
                            <div class="rounded-[10px] bg-permukaan border border-garis/70 px-1.5 py-1.5">
                                <div class="text-[11px] text-teks-redup">Blm lengkap</div>
                                <div class="text-xs font-bold tabular-nums {{ $j['belum_lengkap_snbp'] > 0 ? 'text-peringatan' : 'text-sukses' }}">{{ $j['belum_lengkap_snbp'] }}</div>
                            </div>
                        </div>

                        @if ($snbpTampil)
                            <div class="mt-3">
                                <div class="flex items-center justify-between text-xs mb-1 tabular-nums">
                                    <span class="text-teks-redup">Pendaftar SNBP</span>
                                    <span class="font-semibold {{ $penuh ? 'text-sukses' : 'text-teks' }}">
                                        {{ $j['pendaftar'] }} / {{ $j['kuota'] }} kuota
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-garis/70 overflow-hidden" role="progressbar" aria-valuenow="{{ $j['persen_kuota'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres kuota SNBP {{ $j['kode'] }}">
                                    <div class="h-full rounded-full transition-all {{ $penuh ? 'bg-sukses' : 'bg-tinta' }}" style="width: {{ $j['persen_kuota'] }}%"></div>
                                </div>
                                @if ($j['menunggu_verifikasi'] > 0)
                                    <p class="mt-1.5 text-[11px] font-semibold text-peringatan">{{ $j['menunggu_verifikasi'] }} bukti prestasi menunggu verifikasi</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="pt-2.5 border-t border-garis/80 flex items-center justify-between gap-2 text-xs font-semibold">
                        <a href="{{ route($routeRanking, ['tahun_ajaran_id' => $ta->id, 'semester' => 'rekap', 'jurusan_id' => $j['id']]) }}" class="text-teks-redup hover:text-tinta hover:underline">
                            Rekap 1–5
                        </a>
                        @if ($snbpTampil)
                            <a href="{{ route($routeSnbp, ['tahun_ajaran_id' => $ta->id, 'jurusan_id' => $j['id']]) }}" class="text-tinta hover:underline inline-flex items-center gap-1">
                                <span>Detail SNBP</span>
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
