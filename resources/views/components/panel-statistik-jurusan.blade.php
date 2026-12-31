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
    $persenTotal = $ringkasan['total_kuota'] > 0
        ? (int) min(100, round(($ringkasan['total_pendaftar'] / $ringkasan['total_kuota']) * 100))
        : 0;
@endphp

@if ($ta && ! empty($perJurusan))
    <div class="mb-6 rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks">Progres kuota SNBP &amp; statistik jurusan</h2>
                <p class="mt-0.5 text-xs text-teks-redup">
                    TA {{ $ta->nama }} · Keterisian kuota pendaftar SNBP dan rata-rata nilai Semester 1–5 siswa kelas XII.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if ($snbpTampil && $snbpSetting)
                    <span class="px-3 py-1 rounded-full bg-kertas border border-garis font-semibold text-tinta tabular-nums">
                        Total pendaftar: {{ $ringkasan['total_pendaftar'] }} / {{ $ringkasan['total_kuota'] }} kuota ({{ $persenTotal }}%)
                    </span>
                @endif
                @if ($ringkasan['total_belum_lengkap'] > 0)
                    <x-badge-status status="peringatan" :teks="$ringkasan['total_belum_lengkap'].' siswa XII nilai belum lengkap'" />
                @elseif ($ringkasan['total_kelas_xii'] > 0)
                    <x-badge-status status="sukses" teks="Semua nilai XII lengkap" />
                @endif
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($perJurusan as $j)
                @php
                    $penuh = $j['kuota'] > 0 && $j['pendaftar'] >= $j['kuota'];
                @endphp
                <div class="rounded-[16px] border border-garis bg-kertas/30 p-4 sm:p-5 flex flex-col justify-between gap-4 hover:border-tinta/35 transition">
                    <div class="space-y-3.5">
                        {{-- Baris Atas: Jurusan & Rata-rata 1–5 --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-judul text-lg font-bold text-tinta">{{ $j['kode'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-permukaan border border-garis text-[11px] font-medium text-teks-redup tabular-nums">
                                        {{ $j['kelas_xii'] }} siswa XII
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-teks-redup truncate" title="{{ $j['nama'] }}">{{ $j['nama'] }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-[11px] text-teks-redup">Rata-rata 1–5</p>
                                <p class="font-judul text-xl font-bold text-teks tabular-nums leading-tight">
                                    {{ $j['rata_jurusan'] !== null ? number_format($j['rata_jurusan'], 2, ',', '.') : '—' }}
                                </p>
                            </div>
                        </div>

                        {{-- Progres Kuota SNBP --}}
                        @if ($snbpTampil)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5 tabular-nums">
                                    <span class="text-teks-redup">Pendaftar SNBP</span>
                                    <span class="font-semibold {{ $penuh ? 'text-sukses' : 'text-teks' }}">
                                        {{ $j['pendaftar'] }} / {{ $j['kuota'] }} kuota
                                        <span class="text-teks-redup font-normal">({{ $j['persen_kuota'] }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-permukaan border border-garis/70 overflow-hidden" role="progressbar" aria-valuenow="{{ $j['persen_kuota'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres kuota SNBP {{ $j['kode'] }}">
                                    <div class="h-full rounded-full transition-all {{ $penuh ? 'bg-sukses' : 'bg-tinta' }}" style="width: {{ $j['persen_kuota'] }}%"></div>
                                </div>
                            </div>
                        @endif

                        {{-- Catatan Perhatian (hanya muncul bila ada yang perlu ditindaklanjuti) --}}
                        @if ($j['belum_lengkap_snbp'] > 0 || ($snbpTampil && $j['menunggu_verifikasi'] > 0))
                            <div class="space-y-1 text-[11px] font-semibold">
                                @if ($j['belum_lengkap_snbp'] > 0)
                                    <p class="text-peringatan">{{ $j['belum_lengkap_snbp'] }} siswa nilai Sem 1–5 belum lengkap</p>
                                @endif
                                @if ($snbpTampil && $j['menunggu_verifikasi'] > 0)
                                    <p class="text-info">{{ $j['menunggu_verifikasi'] }} bukti prestasi menunggu verifikasi</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Tautan Cepat --}}
                    <div class="pt-3 border-t border-garis/80 flex items-center justify-between gap-2 text-xs font-semibold">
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
