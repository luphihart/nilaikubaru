<x-layouts.admin title="Nilai PKL (Semester 6)">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Nilai PKL (Semester 6)</h1>
        <p class="mt-1 text-sm text-teks-redup">Satu angka akhir skala 0–100 khusus kelas XII. Nilai PKL tidak masuk perhitungan peringkat SNBP.</p>
    </div>

    @if (session('import_errors'))
        @php $errorsList = session('import_errors'); @endphp
        <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
            <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                <span>Impor PKL dibatalkan. Tidak ada nilai yang disimpan.</span>
            </h2>
            <ul class="mt-2 space-y-1 text-sm list-disc list-inside">
                @foreach (array_slice($errorsList, 0, 30) as $err)
                    <li>Baris {{ $err['baris'] ?? '-' }}, {{ $err['kolom'] ?? '-' }}: {{ $err['alasan'] ?? '-' }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('konfirmasi_timpa_info'))
        <div class="mb-6 rounded-[16px] border border-peringatan/40 bg-peringatan-lembut p-4 text-peringatan text-sm">
            Nilai PKL untuk sebagian siswa sudah ada. Centang kotak konfirmasi timpa lalu unggah ulang untuk menimpa.
        </div>
    @endif

    @php $terkunci = $kunciSem6?->is_terkunci ?? false; @endphp
    @if ($taTerpilih)
        <div class="mb-6 rounded-[16px] border {{ $terkunci ? 'border-peringatan/40 bg-peringatan-lembut' : 'border-garis bg-permukaan' }} p-4 flex flex-wrap items-center justify-between gap-3" x-data="{ bukaModal: false }">
            <div class="flex items-center gap-2.5">
                <span class="font-judul font-semibold text-teks">Status Semester 6 (PKL):</span>
                <x-badge-status :status="$terkunci ? 'peringatan' : 'sukses'" :teks="$terkunci ? 'Terkunci' : 'Terbuka'" />
            </div>
            @if (! $terkunci)
                <form method="POST" action="{{ route('admin.nilai.kunci') }}" data-konfirmasi="Kunci nilai PKL semester 6? Impor PKL akan dinonaktifkan sampai kunci dibuka kembali." data-konfirmasi-judul="Kunci nilai PKL semester 6" data-konfirmasi-ya="Ya, kunci semester 6" data-konfirmasi-jenis="utama">
                    @csrf
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                    <input type="hidden" name="semester" value="6">
                    <x-tombol type="submit" jenis="sekunder">Kunci semester 6</x-tombol>
                </form>
            @else
                <div class="w-full sm:w-auto">
                    <x-tombol jenis="sekunder" class="w-full sm:w-auto" @click="bukaModal = !bukaModal">Buka kunci</x-tombol>
                    <form x-show="bukaModal" x-cloak method="POST" action="{{ route('admin.nilai.buka-kunci') }}" class="mt-2 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilih }}">
                        <input type="hidden" name="semester" value="6">
                        <input type="text" name="alasan" required placeholder="Alasan membuka kunci" class="w-full sm:w-auto min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                        <x-tombol type="submit" jenis="bahaya" class="w-full sm:w-auto">Buka</x-tombol>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <div
        class="mb-6 rounded-[16px] border border-garis bg-permukaan p-5"
        x-data="{
            ta: '{{ old('tahun_ajaran_id', $taTerpilih) }}',
            cakupan: '{{ old('cakupan', 'kelas') }}',
            kelasId: '{{ old('kelas_id', '') }}',
            jurusanId: '{{ old('jurusan_id', $jurusans->first()?->id) }}',
            semuaKelasXii: {{ Js::from($kelasXii->map(fn ($k) => [
                'id' => (string) $k->id,
                'ta' => (string) $k->tahun_ajaran_id,
                'nama' => $k->nama,
            ])->values()) }},
            get kelasTersaring() {
                return this.semuaKelasXii.filter(k => k.ta === String(this.ta));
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
            },
            urlTemplate() {
                const params = new URLSearchParams({
                    tahun_ajaran_id: this.ta,
                    cakupan: this.cakupan,
                    kelas_id: this.cakupan === 'kelas' ? this.kelasId : '',
                    jurusan_id: this.cakupan === 'jurusan' ? this.jurusanId : '',
                });
                return '{{ route('admin.nilai-pkl.template') }}?' + params.toString();
            }
        }"
    >
        <h2 class="font-judul text-lg font-semibold text-teks mb-4">Impor nilai PKL kelas XII</h2>
        <form method="POST" action="{{ route('admin.nilai-pkl.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label for="pkl_ta" class="block text-sm font-medium text-teks mb-1">Tahun ajaran</label>
                    <select id="pkl_ta" name="tahun_ajaran_id" x-model="ta" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                        @foreach ($tahunAjarans as $t)
                            <option value="{{ $t->id }}">{{ $t->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span class="block text-sm font-medium text-teks mb-1">Cakupan</span>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 min-h-[44px]">
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer"><input type="radio" name="cakupan" value="kelas" x-model="cakupan"> Per kelas XII</label>
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer"><input type="radio" name="cakupan" value="jurusan" x-model="cakupan"> Per jurusan</label>
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer"><input type="radio" name="cakupan" value="semua" x-model="cakupan"> Semua jurusan</label>
                    </div>
                </div>
                <div x-show="cakupan === 'kelas'">
                    <label for="pkl_kelas" class="block text-sm font-medium text-teks mb-1">Kelas XII</label>
                    <select id="pkl_kelas" name="kelas_id" x-model="kelasId" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                        <template x-if="kelasTersaring.length === 0">
                            <option value="">Belum ada kelas XII di TA terpilih</option>
                        </template>
                        <template x-for="k in kelasTersaring" :key="k.id">
                            <option :value="k.id" x-text="k.nama"></option>
                        </template>
                    </select>
                </div>
                <div x-show="cakupan === 'jurusan'" x-cloak>
                    <label for="pkl_jurusan" class="block text-sm font-medium text-teks mb-1">Jurusan</label>
                    <select id="pkl_jurusan" name="jurusan_id" x-model="jurusanId" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                        @foreach ($jurusans as $j)
                            <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="cakupan === 'semua'" x-cloak class="flex items-end">
                    <p class="w-full min-h-[44px] flex items-center rounded-[10px] border border-garis bg-kertas px-3 py-2 text-xs text-teks-redup">
                        Mencakup seluruh siswa kelas XII aktif dari semua jurusan sekaligus.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <x-tombol jenis="sekunder" href="#" x-bind:href="urlTemplate()">Unduh template PKL (.xls)</x-tombol>
                <input type="file" name="file" accept=".xls,.xlsx" required class="block max-w-full">
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="konfirmasi_timpa" value="1" @checked(session('konfirmasi_timpa_info')) class="h-4 w-4">
                Ya, timpa nilai PKL yang sudah ada
            </label>

            <x-tombol type="submit" :disabled="$terkunci">Impor nilai PKL</x-tombol>
        </form>
    </div>

    <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
        @if ($daftarPkl->isEmpty())
            <div class="p-6"><x-keadaan-kosong judul="Belum ada nilai PKL" keterangan="Unduh template PKL kelas XII, isi nilai, lalu unggah." /></div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">NIS</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Jurusan</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Tempat PKL</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($daftarPkl as $p)
                            <tr class="hover:bg-kertas/50">
                                <td class="px-4 py-3 tabular-nums">{{ $p->siswa->nis }}</td>
                                <td class="px-4 py-3 font-semibold text-teks">{{ $p->siswa->nama }}</td>
                                <td class="px-4 py-3">{{ $p->siswa->jurusan->kode }}</td>
                                <td class="px-4 py-3 text-teks-redup">{{ $p->tempat_pkl ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ number_format((float) $p->nilai, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-garis">{{ $daftarPkl->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
