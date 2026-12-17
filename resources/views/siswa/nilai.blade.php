<x-layouts.siswa title="Nilai">
    <div
        x-data="{
            modalLapor: {{ $errors->has('mapel_id') || $errors->has('keterangan') || $errors->has('nilai_seharusnya') ? 'true' : 'false' }},
            laporMapelId: '{{ old('mapel_id', '') }}',
            laporMapelNama: '',
            laporNilaiSistem: '',
            bukaLapor(mapelId = '', mapelNama = '', nilaiSistem = '') {
                this.laporMapelId = String(mapelId || '');
                this.laporMapelNama = mapelNama || '';
                this.laporNilaiSistem = nilaiSistem || '';
                this.modalLapor = true;
            }
        }"
        @keydown.escape.window="modalLapor = false"
    >
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Nilai per mapel</h1>
            <p class="mt-1 text-sm text-teks-redup">{{ $siswa->nama }} · {{ $siswa->jurusan->nama }}</p>
        </div>
        <div class="flex flex-wrap gap-2 w-full sm:w-auto shrink-0">
            @if ($tab !== 'pkl' && $mapelLapor->isNotEmpty())
                <x-tombol type="button" jenis="sekunder" class="flex-1 sm:flex-none" @click="bukaLapor()">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    <span>Lapor kesalahan nilai</span>
                </x-tombol>
            @endif
            <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('siswa.transkrip.pdf')">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0l-4-4m4 4l4-4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2"/></svg>
                <span>Unduh transkrip PDF</span>
            </x-tombol>
        </div>
    </div>

    {{-- Tab semester 1..5 | PKL (dapat digeser horizontal di HP, Design.md 5.3) --}}
    <div class="mb-5 flex gap-2 overflow-x-auto no-scrollbar sm:flex-wrap pb-1">
        @for ($s = 1; $s <= 5; $s++)
            @php
                $aktif = $tab === (string) $s;
                $ada = in_array($s, $semesterTersedia, true);
            @endphp
            <a
                href="{{ route('siswa.nilai.index', ['tab' => $s]) }}"
                class="shrink-0 min-h-[44px] px-4 inline-flex items-center justify-center rounded-full text-sm font-medium transition {{ $aktif ? 'bg-tinta text-white' : ($ada ? 'bg-permukaan border border-garis text-teks hover:bg-kertas' : 'bg-kertas border border-garis text-teks-redup') }}"
            >
                Sem {{ $s }}
            </a>
        @endfor
        <a
            href="{{ route('siswa.nilai.index', ['tab' => 'pkl']) }}"
            class="shrink-0 min-h-[44px] px-4 inline-flex items-center justify-center rounded-full text-sm font-medium transition {{ $tab === 'pkl' ? 'bg-tinta text-white' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}"
        >
            PKL (Sem 6)
        </a>
    </div>

    @if ($tab === 'pkl')
        @if ($nilaiPkl)
            <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
                <p class="text-sm text-teks-redup">Nilai Praktik Kerja Lapangan (Semester 6)</p>
                <p class="mt-2 font-judul text-5xl font-bold text-tinta tabular-nums">{{ number_format((float) $nilaiPkl->nilai, 2, ',', '.') }}</p>
                <div class="mt-4 pt-4 border-t border-garis space-y-1.5 text-sm">
                    <p><span class="text-teks-redup">Tempat PKL:</span> <strong class="text-teks">{{ $nilaiPkl->tempat_pkl ?? '—' }}</strong></p>
                    <p><span class="text-teks-redup">Tahun ajaran:</span> <strong class="text-teks">{{ $nilaiPkl->tahunAjaran->nama }}</strong></p>
                    @if ($nilaiPkl->keterangan)
                        <p><span class="text-teks-redup">Keterangan:</span> {{ $nilaiPkl->keterangan }}</p>
                    @endif
                </div>
                <p class="mt-4 text-xs text-teks-redup">Nilai PKL dicatat terpisah dan tidak masuk perhitungan rata-rata SNBP.</p>
            </div>
        @else
            <x-keadaan-kosong
                judul="Belum ada nilai PKL"
                keterangan="Nilai PKL semester 6 akan tampil setelah admin mengimpornya."
            />
        @endif
    @else
        @if ($daftarNilai->isEmpty())
            <x-keadaan-kosong
                judul="Belum ada nilai semester {{ $tab }}"
                keterangan="Nilai akan tampil di sini setelah admin mengimpor nilai semester {{ $tab }}."
            />
        @else
            @if ($ranking)
                <div class="mb-4 rounded-[16px] border border-garis bg-permukaan p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-teks-redup">Rata-rata semester {{ $tab }}</p>
                        <p class="font-judul text-3xl font-bold text-tinta tabular-nums">
                            {{ $ranking->rata_rata !== null ? number_format((float) $ranking->rata_rata, 2, ',', '.') : '—' }}
                        </p>
                    </div>
                    <div class="sm:text-right">
                        @if ($ranking->is_lengkap)
                            <p class="text-sm text-teks tabular-nums">
                                Peringkat kelas <strong>{{ $ranking->rank_kelas }}</strong>/{{ $ranking->total_kelas }}
                                · jurusan <strong>{{ $ranking->rank_jurusan }}</strong>/{{ $ranking->total_jurusan }}
                            </p>
                        @else
                            <x-badge-status status="belum_lengkap" teks="Nilai belum lengkap" />
                        @endif
                    </div>
                </div>
            @endif

            {{-- Daftar nilai per mapel (kartu mobile-first, Design.md 5.3) --}}
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-teks-redup px-1">
                <span>Batas KKTP sekolah: <strong class="text-teks tabular-nums">{{ number_format((float) $pengaturanSekolah->kktp, 2, ',', '.') }}</strong></span>
                @php
                    $jmlBawahKktp = $daftarNilai->filter(fn ($i) => $pengaturanSekolah->nilaiDiBawahKktp($i->nilai))->count();
                @endphp
                @if ($jmlBawahKktp > 0)
                    <x-badge-status status="bahaya" :teks="$jmlBawahKktp.' mapel di bawah KKTP'" />
                @else
                    <x-badge-status status="sukses" teks="Semua mapel mencapai KKTP" />
                @endif
            </div>
            <div class="rounded-[16px] border border-garis bg-permukaan divide-y divide-garis overflow-hidden">
                @foreach ($daftarNilai as $item)
                    @php $bawahKktp = $pengaturanSekolah->nilaiDiBawahKktp($item->nilai); @endphp
                    <div class="flex items-center justify-between gap-4 px-4 sm:px-5 py-3.5 {{ $bawahKktp ? 'bg-bahaya-lembut/40' : '' }}">
                        <div class="min-w-0">
                            <p class="font-medium text-teks">{{ $item->mapel->nama }}</p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                <span class="text-xs text-teks-redup">{{ $item->mapel->kode }}</span>
                                @if ($bawahKktp)
                                    <x-badge-status status="bahaya" teks="Di bawah KKTP" />
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <button
                                type="button"
                                @click="bukaLapor({{ $item->mapel_id }}, {{ Js::from($item->mapel->nama) }}, {{ Js::from(number_format((float) $item->nilai, 2, ',', '.')) }})"
                                class="text-xs font-medium text-teks-redup hover:text-tinta hover:underline cursor-pointer"
                                title="Laporkan jika nilai tidak sesuai rapor fisik"
                            >
                                Lapor
                            </button>
                            <p class="font-judul text-xl font-bold {{ $bawahKktp ? 'text-bahaya' : 'text-tinta' }} tabular-nums">
                                {{ number_format((float) $item->nilai, 2, ',', '.') }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Riwayat Laporan Ketidaksesuaian Nilai Siswa --}}
    @if ($riwayatLaporan->isNotEmpty())
        <div class="mt-6 rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="px-5 py-3.5 border-b border-garis">
                <h2 class="font-judul text-base font-semibold text-teks">Riwayat laporan ketidaksesuaian nilai</h2>
            </div>
            <div class="divide-y divide-garis">
                @foreach ($riwayatLaporan as $lap)
                    <div class="px-5 py-3.5 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-teks">Sem {{ $lap->semester }} · {{ $lap->mapel?->nama }}</p>
                            <x-badge-status :status="$lap->status->badgeStatus()" :teks="$lap->status->label()" />
                        </div>
                        <p class="text-xs text-teks-redup tabular-nums">
                            Di sistem: <strong class="text-teks">{{ $lap->nilai_sistem !== null ? number_format((float) $lap->nilai_sistem, 2, ',', '.') : '—' }}</strong>
                            @if ($lap->nilai_seharusnya !== null)
                                · Dilaporkan seharusnya: <strong class="text-tinta">{{ number_format((float) $lap->nilai_seharusnya, 2, ',', '.') }}</strong>
                            @endif
                            · {{ $lap->created_at?->format('d/m/Y H:i') }}
                        </p>
                        <p class="text-xs text-teks leading-relaxed">{{ $lap->keterangan }}</p>
                        @if ($lap->catatan_admin)
                            <div class="rounded-[10px] bg-kertas px-3 py-2 text-xs text-teks-redup">
                                <strong class="text-teks">Tanggapan admin:</strong> {{ $lap->catatan_admin }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Modal Lapor Ketidaksesuaian Nilai --}}
    @if ($tab !== 'pkl' && $mapelLapor->isNotEmpty())
        <div
            x-show="modalLapor"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-teks/50 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div @click.outside="modalLapor = false" class="w-full max-w-md rounded-[16px] border border-garis bg-permukaan shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-garis flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-judul text-lg font-bold text-teks">Lapor ketidaksesuaian nilai</h3>
                        <p class="text-xs text-teks-redup mt-0.5">Semester {{ $tab }} · Cocokkan dengan buku rapor fisik Anda.</p>
                    </div>
                    <button type="button" @click="modalLapor = false" aria-label="Tutup modal" class="h-9 w-9 rounded-[10px] inline-flex items-center justify-center text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('siswa.laporan-nilai.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="semester" value="{{ $tab }}">

                    <div>
                        <label for="lapor_mapel_id" class="block text-sm font-medium text-teks mb-1">Mata pelajaran <span class="text-bahaya">*</span></label>
                        <select id="lapor_mapel_id" name="mapel_id" x-model="laporMapelId" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                            <option value="">— Pilih mata pelajaran —</option>
                            @foreach ($mapelLapor as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }}</option>
                            @endforeach
                        </select>
                        @error('mapel_id') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="laporNilaiSistem !== ''" class="rounded-[10px] bg-kertas px-3 py-2 text-xs text-teks-redup">
                        Nilai tercatat di sistem saat ini: <strong class="text-teks tabular-nums" x-text="laporNilaiSistem"></strong>
                    </div>

                    <div>
                        <label for="nilai_seharusnya" class="block text-sm font-medium text-teks mb-1">Nilai di rapor fisik (opsional, 0–100)</label>
                        <input id="nilai_seharusnya" name="nilai_seharusnya" type="text" inputmode="decimal" value="{{ old('nilai_seharusnya') }}" placeholder="Mis. 89" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm tabular-nums">
                        @error('nilai_seharusnya') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="lapor_keterangan" class="block text-sm font-medium text-teks mb-1">Penjelasan singkat <span class="text-bahaya">*</span></label>
                        <textarea id="lapor_keterangan" name="keterangan" rows="3" required minlength="5" maxlength="500" placeholder="Mis. Di rapor cetak semester {{ $tab }} nilai tertulis 89, sedangkan di sistem masih 85." class="w-full rounded-[10px] border border-garis bg-permukaan px-3 py-2 text-sm">{{ old('keterangan') }}</textarea>
                        @error('keterangan') <p class="mt-1 text-xs text-bahaya">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <x-tombol type="button" jenis="sekunder" @click="modalLapor = false">Batal</x-tombol>
                        <x-tombol type="submit">Kirim laporan</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
</x-layouts.siswa>
