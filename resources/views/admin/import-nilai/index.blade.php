<x-layouts.admin title="Import Nilai">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Impor nilai semester 1–5</h1>
        <p class="mt-1 text-sm text-teks-redup">Bila ada satu saja kesalahan (termasuk sel nilai kosong), seluruh impor dibatalkan dan tidak ada nilai yang disimpan.</p>
    </div>

    {{-- Panel Error Permanen (Design.md 5.6) --}}
    @if (session('import_errors'))
        @php $errorsList = session('import_errors'); @endphp
        <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
            <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                <span>Impor dibatalkan. Tidak ada nilai yang disimpan.</span>
            </h2>
            <p class="mt-1 text-sm">Ditemukan {{ count($errorsList) }} masalah:</p>
            <ul class="mt-3 space-y-1 text-sm list-disc list-inside max-h-64 overflow-y-auto">
                @foreach (array_slice($errorsList, 0, 50) as $err)
                    <li>
                        @if (($err['baris'] ?? 0) > 0)
                            Baris {{ $err['baris'] }}, kolom "{{ $err['kolom'] }}": {{ $err['alasan'] }}
                        @else
                            {{ $err['kolom'] }}: {{ $err['alasan'] }}
                        @endif
                    </li>
                @endforeach
                @if (count($errorsList) > 50)
                    <li class="font-semibold">...dan {{ count($errorsList) - 50 }} masalah lainnya (unduh laporan lengkap).</li>
                @endif
            </ul>
            @if (session('import_batch_id'))
                <div class="mt-4">
                    <x-tombol jenis="sekunder" :href="route('admin.import-nilai.laporan-error', session('import_batch_id'))">
                        Unduh laporan error (.csv)
                    </x-tombol>
                </div>
            @endif
        </div>
    @endif

    {{-- Panel Konfirmasi Timpa Nilai Lama --}}
    @if (session('konfirmasi_timpa_info'))
        @php $info = session('konfirmasi_timpa_info'); @endphp
        <div class="mb-6 rounded-[16px] border border-peringatan/40 bg-peringatan-lembut p-5 text-peringatan">
            <h2 class="font-judul text-lg font-bold">Konfirmasi timpa nilai lama</h2>
            <p class="mt-1 text-sm">
                Cakupan ini sudah memiliki <strong>{{ $info['jumlah_timpa'] }}</strong> nilai tersimpan
                ({{ $info['jumlah_siswa'] }} siswa × {{ $info['jumlah_mapel'] }} mapel).
                Unggah ulang file dan centang kotak <strong>"Ya, timpa nilai yang sudah ada"</strong> di bawah untuk melanjutkan. Nilai lama akan dicatat di audit log.
            </p>
        </div>
    @endif

    {{-- Alur 3 Langkah (Design.md 5.6) --}}
    <div
        class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6"
        x-data="{
            ta: '{{ old('tahun_ajaran_id', $taTerpilih) }}',
            semester: '{{ old('semester', 1) }}',
            cakupan: '{{ old('cakupan', 'kelas') }}',
            kelasId: '{{ old('kelas_id', '') }}',
            jurusanId: '{{ old('jurusan_id', $jurusans->first()?->id) }}',
            semuaKelas: {{ Js::from($kelasList->map(fn ($k) => [
                'id' => (string) $k->id,
                'ta' => (string) $k->tahun_ajaran_id,
                'tingkat' => (int) $k->tingkat,
                'nama' => $k->nama,
            ])->values()) }},
            get tingkatSesuai() {
                const s = parseInt(this.semester) || 1;
                if (s <= 2) return 10;
                if (s <= 4) return 11;
                return 12;
            },
            get kelasTersaring() {
                return this.semuaKelas.filter(k => k.ta === String(this.ta) && k.tingkat === this.tingkatSesuai);
            },
            sinkronKelas() {
                const ada = this.kelasTersaring.some(k => k.id === String(this.kelasId));
                if (!ada) {
                    this.kelasId = this.kelasTersaring.length > 0 ? this.kelasTersaring[0].id : '';
                }
            },
            init() {
                this.sinkronKelas();
                this.$watch('ta', () => this.sinkronKelas());
                this.$watch('semester', () => this.sinkronKelas());
            },
            urlTemplate() {
                const params = new URLSearchParams({
                    tahun_ajaran_id: this.ta,
                    semester: this.semester,
                    cakupan: this.cakupan,
                    kelas_id: this.cakupan === 'kelas' ? this.kelasId : '',
                    jurusan_id: this.cakupan === 'jurusan' ? this.jurusanId : '',
                });
                return '{{ route('admin.import-nilai.template') }}?' + params.toString();
            }
        }"
    >
        <form method="POST" action="{{ route('admin.import-nilai.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Langkah 1 --}}
            <div>
                <h2 class="font-judul text-lg font-semibold text-teks mb-3">1. Pilih cakupan &amp; unduh template</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="tahun_ajaran_id" class="block text-sm font-medium text-teks mb-1">Tahun ajaran</label>
                        <select id="tahun_ajaran_id" name="tahun_ajaran_id" x-model="ta" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($tahunAjarans as $t)
                                <option value="{{ $t->id }}">{{ $t->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="semester" class="block text-sm font-medium text-teks mb-1">Semester</label>
                        <select id="semester" name="semester" x-model="semester" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="1">Semester 1 (Kelas X)</option>
                            <option value="2">Semester 2 (Kelas X)</option>
                            <option value="3">Semester 3 (Kelas XI)</option>
                            <option value="4">Semester 4 (Kelas XI)</option>
                            <option value="5">Semester 5 (Kelas XII)</option>
                        </select>
                    </div>
                    <div>
                        <span class="block text-sm font-medium text-teks mb-1">Cakupan</span>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 min-h-[44px]">
                            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="cakupan" value="kelas" x-model="cakupan"> Per kelas
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="cakupan" value="jurusan" x-model="cakupan"> Per jurusan
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="cakupan" value="semua" x-model="cakupan"> Semua jurusan
                            </label>
                        </div>
                    </div>
                    <div x-show="cakupan === 'kelas'">
                        <label for="kelas_id" class="block text-sm font-medium text-teks mb-1">Kelas</label>
                        <select id="kelas_id" name="kelas_id" x-model="kelasId" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <template x-if="kelasTersaring.length === 0">
                                <option value="">Belum ada kelas tingkat ini di TA terpilih</option>
                            </template>
                            <template x-for="k in kelasTersaring" :key="k.id">
                                <option :value="k.id" x-text="k.nama + ' (Tingkat ' + k.tingkat + ')'"></option>
                            </template>
                        </select>
                        @error('kelas_id') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div x-show="cakupan === 'jurusan'" x-cloak>
                        <label for="jurusan_id" class="block text-sm font-medium text-teks mb-1">Jurusan</label>
                        <select id="jurusan_id" name="jurusan_id" x-model="jurusanId" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($jurusans as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="cakupan === 'semua'" x-cloak class="flex items-end">
                        <p class="w-full min-h-[44px] flex items-center rounded-[10px] border border-garis bg-kertas px-3 py-2 text-xs text-teks-redup">
                            Mencakup seluruh siswa aktif tingkat ini dari semua jurusan sekaligus.
                        </p>
                    </div>
                </div>

                <div class="mt-4">
                    <x-tombol jenis="sekunder" href="#" x-bind:href="urlTemplate()">
                        Unduh template (.xls)
                    </x-tombol>
                </div>
            </div>

            {{-- Langkah 2 --}}
            <div class="pt-5 border-t border-garis">
                <h2 class="font-judul text-lg font-semibold text-teks mb-3">2. Unggah file Excel</h2>
                <input
                    id="file"
                    name="file"
                    type="file"
                    accept=".xls,.xlsx"
                    required
                    class="block w-full"
                >
                <p class="mt-1.5 text-xs text-teks-redup">Format .xls atau .xlsx, maksimal 5 MB. Jangan ubah baris judul kode mapel.</p>
                @error('file') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
            </div>

            {{-- Langkah 3 --}}
            <div class="pt-5 border-t border-garis space-y-3">
                <h2 class="font-judul text-lg font-semibold text-teks">3. Periksa dan simpan</h2>
                <label class="flex items-center gap-2.5 text-sm text-teks cursor-pointer">
                    <input type="checkbox" name="konfirmasi_timpa" value="1" @checked(old('konfirmasi_timpa') || session('konfirmasi_timpa_info')) class="h-4 w-4">
                    Ya, timpa nilai yang sudah ada jika cakupan ini pernah diimpor sebelumnya
                </label>
                <div>
                    <x-tombol type="submit">Impor nilai</x-tombol>
                </div>
            </div>
        </form>
    </div>

    {{-- Riwayat Import --}}
    <div class="mt-8 rounded-[16px] border border-garis bg-permukaan overflow-hidden">
        <div class="px-5 py-4 border-b border-garis">
            <h2 class="font-judul text-lg font-semibold text-teks">Riwayat impor terakhir</h2>
        </div>
        @if ($riwayat->isEmpty())
            <p class="p-6 text-sm text-teks-redup text-center">Belum ada riwayat impor.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Waktu</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Tipe / Cakupan</th>
                            <th scope="col" class="px-4 py-3 font-semibold">File</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Baris / Error</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Laporan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($riwayat as $b)
                            <tr class="hover:bg-kertas/50">
                                <td class="px-4 py-3 tabular-nums whitespace-nowrap">{{ $b->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-teks">{{ $b->tipe->label() }} · Sem {{ $b->semester }}</div>
                                    <div class="text-xs text-teks-redup">{{ $b->kelas?->nama ?? ($b->jurusan?->kode ? 'Jurusan '.$b->jurusan->kode : ($b->tingkat ? 'Semua jurusan (Tingkat '.$b->tingkat.')' : '—')) }}</div>
                                </td>
                                <td class="px-4 py-3 truncate max-w-[200px]">{{ $b->nama_file }}</td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$b->status->value === 'berhasil' ? 'sukses' : 'gagal'" :teks="$b->status->label()" />
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $b->total_baris }} / {{ $b->total_error }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($b->total_error > 0)
                                        <a href="{{ route('admin.import-nilai.laporan-error', $b) }}" class="text-tinta font-medium hover:underline">Unduh CSV</a>
                                    @else
                                        <span class="text-teks-redup">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
