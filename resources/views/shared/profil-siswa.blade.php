@php
    $layoutKomponen = $isAdmin ? 'layouts.admin' : 'layouts.bk';
    $routeTranskrip = $isAdmin ? route('admin.siswa.transkrip', $siswa) : route('bk.siswa.transkrip', $siswa);
    $kelasTerakhir = $riwayatKelas->first();
@endphp

<x-dynamic-component :component="$layoutKomponen" :title="'Profil Siswa · '.$siswa->nama">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-teks-redup mb-1">Profil lengkap siswa</p>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">{{ $siswa->nama }}</h1>
            <p class="mt-1 text-sm text-teks-redup tabular-nums">
                NIS {{ $siswa->nis }}@if ($siswa->nisn) · NISN {{ $siswa->nisn }}@endif
                · {{ $siswa->jurusan?->kode }} — {{ $siswa->jurusan?->nama }}
                · Angkatan {{ $siswa->angkatan }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <x-tombol jenis="utama" class="flex-1 sm:flex-none" :href="$routeTranskrip">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0l-4-4m4 4l4-4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2"/></svg>
                <span>Unduh transkrip PDF</span>
            </x-tombol>
            <x-tombol type="button" jenis="sekunder" class="flex-1 sm:flex-none" @click="$dispatch('buka-cari-siswa')">
                Cari siswa lain
            </x-tombol>
        </div>
    </div>

    {{-- Ringkasan Kartu Atas --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="rounded-[16px] border border-garis bg-permukaan p-4">
            <p class="text-xs text-teks-redup">Status siswa</p>
            <div class="mt-2">
                <x-badge-status :status="$siswa->status->value === 'aktif' ? 'aktif' : 'nonaktif'" :teks="$siswa->status->label()" />
            </div>
            <p class="mt-1.5 text-xs text-teks-redup">{{ $kelasTerakhir?->kelas?->nama ? 'Kelas terakhir: '.$kelasTerakhir->kelas->nama : 'Belum masuk kelas' }}</p>
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan p-4">
            <p class="text-xs text-teks-redup">Rata-rata Sem 1–5</p>
            <p class="mt-1 font-judul text-2xl font-bold text-tinta tabular-nums">
                {{ $rankingSnbp?->rata_rata_snbp !== null ? number_format((float) $rankingSnbp->rata_rata_snbp, 2, ',', '.') : '—' }}
            </p>
            <p class="mt-1 text-xs text-teks-redup tabular-nums">
                {{ $rankingSnbp?->is_lengkap ? "Rank jurusan #{$rankingSnbp->rank_jurusan} / {$rankingSnbp->total_jurusan}" : 'Rekap 1–5 belum lengkap' }}
            </p>
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan p-4">
            <p class="text-xs text-teks-redup">Nilai PKL (Sem 6)</p>
            <p class="mt-1 font-judul text-2xl font-bold text-tinta tabular-nums">
                {{ $nilaiPkl ? number_format((float) $nilaiPkl->nilai, 2, ',', '.') : '—' }}
            </p>
            <p class="mt-1 text-xs text-teks-redup truncate">{{ $nilaiPkl?->tempat_pkl ?? 'Belum ada data PKL' }}</p>
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan p-4">
            <p class="text-xs text-teks-redup">Status SNBP</p>
            <div class="mt-2">
                @if ($pendaftaranSnbp)
                    @php $stSnbp = $pendaftaranSnbp->status_final ?? $pendaftaranSnbp->status_terakhir; @endphp
                    <x-badge-status :status="$stSnbp?->value ?? 'info'" :teks="$stSnbp?->label() ?? 'Terdaftar'" />
                @else
                    <x-badge-status status="belum_dibuka" teks="Belum mendaftar" />
                @endif
            </div>
            @if ($pendaftaranSnbp?->punya_prestasi)
                <p class="mt-1.5 text-xs text-teks-redup truncate" title="{{ $pendaftaranSnbp->prestasi_nama }}">
                    Prestasi: {{ $pendaftaranSnbp->prestasi_tingkat?->label() }} ({{ $pendaftaranSnbp->prestasi_status?->label() }})
                </p>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 mb-6">
        {{-- Riwayat Kelas --}}
        <div class="lg:col-span-5 rounded-[16px] border border-garis bg-permukaan p-5">
            <h2 class="font-judul text-base font-semibold text-teks mb-3">Riwayat kelas</h2>
            @if ($riwayatKelas->isEmpty())
                <p class="text-sm text-teks-redup">Belum ada riwayat penempatan kelas.</p>
            @else
                <div class="divide-y divide-garis">
                    @foreach ($riwayatKelas as $rk)
                        <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2 text-sm">
                            <div>
                                <p class="font-semibold text-teks">{{ $rk->kelas?->nama }}</p>
                                <p class="text-xs text-teks-redup">Tingkat {{ $rk->kelas?->tingkat }}</p>
                            </div>
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-kertas border border-garis font-medium text-tinta">
                                TA {{ $rk->tahunAjaran?->nama }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Peringkat per Semester --}}
        <div class="lg:col-span-7 rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="px-5 py-3.5 border-b border-garis">
                <h2 class="font-judul text-base font-semibold text-teks">Ringkasan peringkat semester 1–5</h2>
            </div>
            @if ($rankingSemesters->isEmpty())
                <p class="p-5 text-sm text-teks-redup">Belum ada data peringkat semester.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 font-semibold">Semester</th>
                                <th scope="col" class="px-4 py-2.5 font-semibold">Kelas</th>
                                <th scope="col" class="px-4 py-2.5 font-semibold text-right">Rata-rata</th>
                                <th scope="col" class="px-4 py-2.5 font-semibold text-right">Rank kelas</th>
                                <th scope="col" class="px-4 py-2.5 font-semibold text-right">Rank jurusan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($rankingSemesters as $r)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-teks">Sem {{ $r->semester }}</td>
                                    <td class="px-4 py-2.5 text-teks-redup">{{ $r->kelas?->nama }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-tinta">{{ $r->rata_rata !== null ? number_format((float) $r->rata_rata, 2, ',', '.') : '—' }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $r->is_lengkap ? "{$r->rank_kelas}/{$r->total_kelas}" : '—' }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $r->is_lengkap ? "{$r->rank_jurusan}/{$r->total_jurusan}" : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Nilai per Semester (Tab Alpine) --}}
    <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden" x-data="{ semTab: 1 }">
        <div class="px-5 py-4 border-b border-garis flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-judul text-base font-semibold text-teks">Rincian nilai per semester</h2>
            <div class="flex gap-1.5 overflow-x-auto">
                @for ($s = 1; $s <= 5; $s++)
                    <button
                        type="button"
                        @click="semTab = {{ $s }}"
                        class="min-h-[36px] px-3 rounded-full text-xs font-semibold transition cursor-pointer"
                        :class="semTab === {{ $s }} ? 'bg-tinta text-white' : 'bg-kertas text-teks hover:bg-garis/50'"
                    >
                        Sem {{ $s }} ({{ $nilaiPerSemester[$s]->count() }})
                    </button>
                @endfor
            </div>
        </div>

        @for ($s = 1; $s <= 5; $s++)
            <div x-show="semTab === {{ $s }}" x-cloak>
                @if ($nilaiPerSemester[$s]->isEmpty())
                    <p class="p-6 text-sm text-teks-redup text-center">Belum ada nilai untuk Semester {{ $s }}.</p>
                @else
                    <div class="divide-y divide-garis">
                        @foreach ($nilaiPerSemester[$s] as $n)
                            @php $bawah = $pengaturanSekolah->nilaiDiBawahKktp($n->nilai); @endphp
                            <div class="px-5 py-3 flex items-center justify-between gap-3 {{ $bawah ? 'bg-bahaya-lembut/40' : '' }}">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-teks">{{ $n->mapel?->nama }}</p>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="text-xs text-teks-redup">{{ $n->mapel?->kode }}</span>
                                        @if ($bawah)
                                            <x-badge-status status="bahaya" teks="Di bawah KKTP" />
                                        @endif
                                    </div>
                                </div>
                                <span class="font-judul text-lg font-bold tabular-nums {{ $bawah ? 'text-bahaya' : 'text-tinta' }}">
                                    {{ number_format((float) $n->nilai, 2, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endfor
    </div>
</x-dynamic-component>
