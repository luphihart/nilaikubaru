<x-layouts.admin title="Laporan Ketidaksesuaian Nilai">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Laporan ketidaksesuaian nilai</h1>
            <p class="mt-1 text-sm text-teks-redup">Tinjau pengaduan siswa terkait selisih nilai rapor fisik dan nilai di sistem, lalu koreksi langsung bila valid.</p>
        </div>
    </div>

    {{-- Filter Status --}}
    <div class="mb-5 flex flex-wrap gap-2">
        @php
            $tabs = [
                'menunggu' => ['label' => 'Menunggu', 'count' => $ringkasan['menunggu']],
                'disetujui' => ['label' => 'Disetujui', 'count' => $ringkasan['disetujui']],
                'ditolak' => ['label' => 'Ditolak', 'count' => $ringkasan['ditolak']],
                'semua' => ['label' => 'Semua', 'count' => array_sum($ringkasan)],
            ];
        @endphp
        @foreach ($tabs as $key => $info)
            <a
                href="{{ route('admin.laporan-nilai.index', ['status' => $key]) }}"
                class="shrink-0 min-h-[44px] px-4 inline-flex items-center gap-2 rounded-full text-sm font-semibold transition {{ $statusFilter === $key ? 'bg-tinta text-white' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}"
            >
                <span>{{ $info['label'] }}</span>
                <span class="px-2 py-0.5 rounded-full text-xs tabular-nums {{ $statusFilter === $key ? 'bg-white/20 text-white' : 'bg-kertas text-teks-redup' }}">{{ $info['count'] }}</span>
            </a>
        @endforeach
    </div>

    <div
        class="rounded-[16px] border border-garis bg-permukaan overflow-hidden"
        x-data="{
            modalTangani: false,
            item: {
                action: '',
                nama: '',
                nis: '',
                mapel: '',
                semester: '',
                nilaiSistem: '',
                nilaiSeharusnya: '',
                keterangan: '',
                status: 'disetujui',
                terapkanKoreksi: true,
                nilaiKoreksi: '',
                catatan: '',
            },
            bukaTangani(data) {
                this.item = Object.assign({
                    status: 'disetujui',
                    terapkanKoreksi: data.nilaiSeharusnya !== '',
                    nilaiKoreksi: data.nilaiSeharusnya,
                    catatan: '',
                }, data);
                this.modalTangani = true;
            }
        }"
        @keydown.escape.window="modalTangani = false"
    >
        @if ($laporans->isEmpty())
            <div class="p-6">
                <x-keadaan-kosong
                    judul="Tidak ada laporan pada kategori ini"
                    keterangan="Pengaduan ketidaksesuaian nilai yang dikirim siswa dari halaman Nilai akan tampil otomatis di sini."
                />
            </div>
        @else
            {{-- Kartu Mobile --}}
            <div class="md:hidden divide-y divide-garis">
                @foreach ($laporans as $l)
                    @php
                        $payload = [
                            'action' => route('admin.laporan-nilai.tangani', $l),
                            'nama' => $l->siswa->nama,
                            'nis' => $l->siswa->nis,
                            'mapel' => $l->mapel->nama,
                            'semester' => $l->semester,
                            'nilaiSistem' => $l->nilai_sistem !== null ? number_format((float) $l->nilai_sistem, 2, ',', '.') : 'Belum ada',
                            'nilaiSeharusnya' => $l->nilai_seharusnya !== null ? rtrim(rtrim(number_format((float) $l->nilai_seharusnya, 2, '.', ''), '0'), '.') : '',
                            'keterangan' => $l->keterangan,
                        ];
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-teks">{{ $l->siswa->nama }}</p>
                                <p class="text-xs text-teks-redup tabular-nums">{{ $l->siswa->nis }} · {{ $l->siswa->jurusan?->kode }} · {{ $l->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-badge-status :status="$l->status->badgeStatus()" :teks="$l->status->label()" />
                        </div>
                        <div class="rounded-[10px] border border-garis bg-kertas/50 p-3 text-xs space-y-1">
                            <p class="font-semibold text-teks">Sem {{ $l->semester }} · {{ $l->mapel->nama }}</p>
                            <p class="text-teks-redup tabular-nums">
                                Di sistem: <strong class="text-teks">{{ $l->nilai_sistem !== null ? number_format((float) $l->nilai_sistem, 2, ',', '.') : '—' }}</strong>
                                · Laporan siswa: <strong class="text-tinta">{{ $l->nilai_seharusnya !== null ? number_format((float) $l->nilai_seharusnya, 2, ',', '.') : '—' }}</strong>
                            </p>
                            <p class="text-teks leading-relaxed pt-1">{{ $l->keterangan }}</p>
                        </div>
                        @if ($l->catatan_admin)
                            <p class="text-xs text-teks-redup">Catatan admin: <span class="text-teks">{{ $l->catatan_admin }}</span></p>
                        @endif
                        <div class="flex justify-end">
                            <x-tombol type="button" jenis="sekunder" @click="bukaTangani(@js($payload))">
                                {{ $l->status->value === 'menunggu' ? 'Tinjau & tangani' : 'Perbarui keputusan' }}
                            </x-tombol>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Semester &amp; Mapel</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Di sistem</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Laporan siswa</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Keterangan</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($laporans as $l)
                            @php
                                $payload = [
                                    'action' => route('admin.laporan-nilai.tangani', $l),
                                    'nama' => $l->siswa->nama,
                                    'nis' => $l->siswa->nis,
                                    'mapel' => $l->mapel->nama,
                                    'semester' => $l->semester,
                                    'nilaiSistem' => $l->nilai_sistem !== null ? number_format((float) $l->nilai_sistem, 2, ',', '.') : 'Belum ada',
                                    'nilaiSeharusnya' => $l->nilai_seharusnya !== null ? rtrim(rtrim(number_format((float) $l->nilai_seharusnya, 2, '.', ''), '0'), '.') : '',
                                    'keterangan' => $l->keterangan,
                                ];
                            @endphp
                            <tr class="hover:bg-kertas/50 align-top">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.cari-siswa.show', $l->siswa_id) }}" class="font-semibold text-teks hover:text-tinta hover:underline">{{ $l->siswa->nama }}</a>
                                    <div class="text-xs text-teks-redup tabular-nums">{{ $l->siswa->nis }} · {{ $l->siswa->jurusan?->kode }}</div>
                                    <div class="text-[11px] text-teks-redup mt-0.5">{{ $l->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-teks">{{ $l->mapel->nama }}</div>
                                    <div class="text-xs text-teks-redup">Semester {{ $l->semester }}</div>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-teks-redup">
                                    {{ $l->nilai_sistem !== null ? number_format((float) $l->nilai_sistem, 2, ',', '.') : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-tinta tabular-nums">
                                    {{ $l->nilai_seharusnya !== null ? number_format((float) $l->nilai_seharusnya, 2, ',', '.') : '—' }}
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <p class="text-xs text-teks leading-relaxed">{{ $l->keterangan }}</p>
                                    @if ($l->catatan_admin)
                                        <p class="mt-1 text-[11px] text-teks-redup">Admin: <span class="text-teks">{{ $l->catatan_admin }}</span></p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-badge-status :status="$l->status->badgeStatus()" :teks="$l->status->label()" />
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="bukaTangani(@js($payload))" class="text-tinta font-semibold hover:underline cursor-pointer">
                                        {{ $l->status->value === 'menunggu' ? 'Tangani' : 'Ubah' }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-garis">
                {{ $laporans->links() }}
            </div>
        @endif

        {{-- Modal Tangani Laporan --}}
        <div
            x-show="modalTangani"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-teks/50 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div @click.outside="modalTangani = false" class="w-full max-w-lg rounded-[16px] border border-garis bg-permukaan shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-garis flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-judul text-lg font-bold text-teks">Tangani laporan nilai</h3>
                        <p class="text-xs text-teks-redup mt-0.5" x-text="item.nama + ' (' + item.nis + ')'"></p>
                    </div>
                    <button type="button" @click="modalTangani = false" aria-label="Tutup modal" class="h-9 w-9 rounded-[10px] inline-flex items-center justify-center text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="item.action" class="p-5 space-y-4">
                    @csrf
                    <div class="rounded-[10px] border border-garis bg-kertas/60 p-3.5 text-xs space-y-1">
                        <p class="font-semibold text-teks" x-text="'Semester ' + item.semester + ' · ' + item.mapel"></p>
                        <p class="text-teks-redup">
                            Nilai di sistem: <strong class="text-teks" x-text="item.nilaiSistem"></strong> ·
                            Menurut siswa: <strong class="text-tinta" x-text="item.nilaiSeharusnya || '—'"></strong>
                        </p>
                        <p class="text-teks pt-1 leading-relaxed" x-text="item.keterangan"></p>
                    </div>

                    <div>
                        <label for="tangani_status" class="block text-sm font-medium text-teks mb-1">Keputusan admin</label>
                        <select id="tangani_status" name="status" x-model="item.status" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm">
                            <option value="disetujui">Setujui laporan</option>
                            <option value="ditolak">Tolak laporan</option>
                        </select>
                    </div>

                    <div x-show="item.status === 'disetujui'" class="rounded-[10px] border border-garis bg-kertas/40 p-3.5 space-y-2.5">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-teks cursor-pointer">
                            <input type="checkbox" name="terapkan_koreksi" value="1" x-model="item.terapkanKoreksi" class="h-4 w-4">
                            <span>Langsung koreksi nilai di sistem &amp; hitung ulang peringkat</span>
                        </label>
                        <div x-show="item.terapkanKoreksi">
                            <label for="nilai_koreksi" class="block text-xs font-medium text-teks-redup mb-1">Nilai baru (0–100)</label>
                            <input id="nilai_koreksi" name="nilai_koreksi" type="text" inputmode="decimal" x-model="item.nilaiKoreksi" placeholder="Mis. 88" class="w-full min-h-[42px] rounded-[10px] border border-garis bg-permukaan px-3 text-sm tabular-nums">
                            <p class="mt-1 text-[11px] text-teks-redup">Pastikan semester terkait tidak sedang terkunci agar koreksi otomatis dapat disimpan.</p>
                        </div>
                    </div>

                    <div>
                        <label for="catatan_admin" class="block text-sm font-medium text-teks mb-1">Catatan tanggapan untuk siswa (opsional)</label>
                        <textarea id="catatan_admin" name="catatan_admin" rows="2" maxlength="500" x-model="item.catatan" placeholder="Mis. Nilai sudah dicocokkan dengan rapor fisik dan diperbarui." class="w-full rounded-[10px] border border-garis bg-permukaan px-3 py-2 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTangani = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan keputusan</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
