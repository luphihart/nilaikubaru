<x-layouts.admin title="Kelas">
    <div
        x-data="{
            modalTambah: {{ ($errors->any() && ! $errors->has('file')) ? 'true' : 'false' }},
            modalImpor: {{ $errors->has('file') ? 'true' : 'false' }},
            taImpor: '{{ $taTerpilih }}',
            modalEdit: false,
            editAction: '',
            editTa: '',
            editJurusan: '',
            editTingkat: '',
            editNama: '',
            editWali: '',
            editWaliUserId: '',
            bukaEdit(data) {
                this.editAction = data.action;
                this.editTa = String(data.tahun_ajaran_id);
                this.editJurusan = String(data.jurusan_id);
                this.editTingkat = String(data.tingkat);
                this.editNama = data.nama;
                this.editWali = data.wali_kelas ?? '';
                this.editWaliUserId = data.wali_kelas_user_id ? String(data.wali_kelas_user_id) : '';
                this.modalEdit = true;
            }
        }"
        @keydown.escape.window="modalTambah = false; modalImpor = false; modalEdit = false"
    >
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Kelas</h1>
                <p class="mt-1 text-sm text-teks-redup">Daftar rombongan belajar per tahun ajaran, jurusan, dan tingkat.</p>
            </div>
            <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                <x-tombol type="button" jenis="sekunder" class="flex-1 sm:flex-none" @click="modalImpor = true">
                    Impor Excel
                </x-tombol>
                <x-tombol type="button" class="flex-1 sm:flex-none" @click="modalTambah = true">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M10 4.5v11M4.5 10h11"/></svg>
                    <span>Tambah kelas</span>
                </x-tombol>
            </div>
        </div>

        @if (session('import_kelas_errors'))
            @php $errKelas = session('import_kelas_errors'); @endphp
            <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
                <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                    <span>Impor kelas dibatalkan. Tidak ada data yang disimpan.</span>
                </h2>
                <ul class="mt-2 space-y-1 text-sm list-disc list-inside max-h-56 overflow-y-auto">
                    @foreach (array_slice($errKelas, 0, 30) as $err)
                        <li>Baris {{ $err['baris'] }}, kolom "{{ $err['kolom'] }}": {{ $err['alasan'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.kelas.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
            <div class="w-full lg:w-44">
                <label for="f_kelas_ta" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
                <select id="f_kelas_ta" name="tahun_ajaran_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    @foreach ($tahunAjarans as $ta)
                        <option value="{{ $ta->id }}" @selected($taTerpilih == $ta->id)>{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full lg:flex-1 lg:min-w-[160px]">
                <label for="f_kelas_jur" class="block text-xs font-medium text-teks-redup mb-1">Jurusan</label>
                <select id="f_kelas_jur" name="jurusan_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    <option value="">Semua jurusan</option>
                    @foreach ($jurusans as $j)
                        <option value="{{ $j->id }}" @selected(request('jurusan_id') == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full lg:w-36">
                <label for="f_kelas_tingkat" class="block text-xs font-medium text-teks-redup mb-1">Tingkat</label>
                <select id="f_kelas_tingkat" name="tingkat" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    <option value="">Semua</option>
                    <option value="10" @selected(request('tingkat') == 10)>Kelas X (10)</option>
                    <option value="11" @selected(request('tingkat') == 11)>Kelas XI (11)</option>
                    <option value="12" @selected(request('tingkat') == 12)>Kelas XII (12)</option>
                </select>
            </div>
            <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
        </form>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            @if ($kelasList->isEmpty())
                <div class="p-6">
                    <x-keadaan-kosong judul="Belum ada kelas" keterangan="Tambahkan kelas untuk tahun ajaran ini atau impor sekaligus dari Excel.">
                        <div class="flex flex-wrap gap-2">
                            <x-tombol type="button" @click="modalTambah = true">Tambah kelas</x-tombol>
                            <x-tombol type="button" jenis="sekunder" @click="modalImpor = true">Impor Excel</x-tombol>
                        </div>
                    </x-keadaan-kosong>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Nama kelas</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Jurusan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Tingkat</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Wali kelas</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Siswa</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($kelasList as $k)
                                <tr class="hover:bg-kertas/50">
                                    <td class="px-4 py-3 font-semibold text-teks">{{ $k->nama }}</td>
                                    <td class="px-4 py-3">{{ $k->jurusan->kode }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $k->tingkat }}</td>
                                    <td class="px-4 py-3 text-teks-redup">
                                        <div>{{ $k->namaWaliKelas() ?? '—' }}</div>
                                        @if ($k->waliKelasUser)
                                            <div class="text-xs text-tinta">{{ $k->waliKelasUser->username }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $k->riwayat_kelas_count }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="bukaEdit({{ Js::from([
                                                'action' => route('admin.kelas.update', $k),
                                                'tahun_ajaran_id' => $k->tahun_ajaran_id,
                                                'jurusan_id' => $k->jurusan_id,
                                                'tingkat' => $k->tingkat,
                                                'nama' => $k->nama,
                                                'wali_kelas' => $k->wali_kelas,
                                                'wali_kelas_user_id' => $k->wali_kelas_user_id,
                                            ]) }})"
                                            class="text-tinta font-medium hover:underline mr-3 cursor-pointer"
                                        >
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('admin.kelas.destroy', $k) }}" class="inline" data-konfirmasi="Hapus kelas {{ $k->nama }}?" data-konfirmasi-judul="Hapus kelas" data-konfirmasi-ya="Ya, hapus" data-konfirmasi-jenis="bahaya">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-bahaya font-medium hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Modal Tambah Kelas --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tambah-kelas">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalTambah = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-tambah-kelas" class="font-judul text-lg font-semibold text-teks">Tambah kelas</h2>
                    <button type="button" @click="modalTambah = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.kelas.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="tahun_ajaran_id" class="block text-sm font-medium text-teks mb-1">Tahun ajaran</label>
                        <select id="tahun_ajaran_id" name="tahun_ajaran_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($tahunAjarans as $ta)
                                <option value="{{ $ta->id }}" @selected(old('tahun_ajaran_id', $taTerpilih) == $ta->id)>{{ $ta->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jurusan_id" class="block text-sm font-medium text-teks mb-1">Jurusan</label>
                        <select id="jurusan_id" name="jurusan_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($jurusans as $j)
                                <option value="{{ $j->id }}" @selected(old('jurusan_id') == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tingkat" class="block text-sm font-medium text-teks mb-1">Tingkat</label>
                        <select id="tingkat" name="tingkat" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="10" @selected(old('tingkat') == 10)>Kelas X (10)</option>
                            <option value="11" @selected(old('tingkat') == 11)>Kelas XI (11)</option>
                            <option value="12" @selected(old('tingkat') == 12)>Kelas XII (12)</option>
                        </select>
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-medium text-teks mb-1">Nama kelas</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="30" placeholder="Mis. X TKJ 1" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nama') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="wali_kelas_user_id" class="block text-sm font-medium text-teks mb-1">Akun wali kelas (opsional)</label>
                        <select id="wali_kelas_user_id" name="wali_kelas_user_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="">— Belum ditautkan —</option>
                            @foreach ($waliKelasUsers as $wk)
                                <option value="{{ $wk->id }}" @selected(old('wali_kelas_user_id') == $wk->id)>{{ $wk->name }} ({{ $wk->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="wali_kelas" class="block text-sm font-medium text-teks mb-1">Nama wali kelas (opsional)</label>
                        <input id="wali_kelas" name="wali_kelas" type="text" value="{{ old('wali_kelas') }}" maxlength="120" placeholder="Otomatis terisi jika akun dipilih" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTambah = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan kelas</x-tombol>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Impor Kelas --}}
        <div x-show="modalImpor" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-impor-kelas">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalImpor = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-2">
                    <h2 id="judul-impor-kelas" class="font-judul text-lg font-semibold text-teks">Impor kelas dari Excel</h2>
                    <button type="button" @click="modalImpor = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <p class="text-xs text-teks-redup mb-4">Unggah file .xls atau .xlsx dengan kolom: Kode Jurusan, Tingkat (10/11/12), Nama Kelas, Wali Kelas.</p>
                <form method="POST" action="{{ route('admin.kelas.impor') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="impor_ta" class="block text-sm font-medium text-teks mb-1">Tahun ajaran</label>
                        <select id="impor_ta" name="tahun_ajaran_id" x-model="taImpor" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($tahunAjarans as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-tombol jenis="sekunder" href="#" x-bind:href="'{{ route('admin.kelas.template') }}?tahun_ajaran_id=' + taImpor" class="w-full">
                            Unduh template kelas (.xls)
                        </x-tombol>
                    </div>
                    <div>
                        <label for="file_kelas" class="block text-sm font-medium text-teks mb-1">File Excel</label>
                        <input id="file_kelas" name="file" type="file" accept=".xls,.xlsx" required class="block w-full">
                        @error('file') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalImpor = false">Batal</x-tombol>
                        <x-tombol type="submit">Impor kelas</x-tombol>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Ubah Kelas --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-edit-kelas">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalEdit = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-edit-kelas" class="font-judul text-lg font-semibold text-teks">Ubah data kelas</h2>
                    <button type="button" @click="modalEdit = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_tahun_ajaran_id" class="block text-sm font-medium text-teks mb-1">Tahun ajaran</label>
                        <select id="edit_tahun_ajaran_id" name="tahun_ajaran_id" x-model="editTa" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($tahunAjarans as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_jurusan_id" class="block text-sm font-medium text-teks mb-1">Jurusan</label>
                        <select id="edit_jurusan_id" name="jurusan_id" x-model="editJurusan" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($jurusans as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_tingkat" class="block text-sm font-medium text-teks mb-1">Tingkat</label>
                        <select id="edit_tingkat" name="tingkat" x-model="editTingkat" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="10">Kelas X (10)</option>
                            <option value="11">Kelas XI (11)</option>
                            <option value="12">Kelas XII (12)</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_nama" class="block text-sm font-medium text-teks mb-1">Nama kelas</label>
                        <input id="edit_nama" name="nama" type="text" x-model="editNama" required maxlength="30" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div>
                        <label for="edit_wali_kelas_user_id" class="block text-sm font-medium text-teks mb-1">Akun wali kelas (opsional)</label>
                        <select id="edit_wali_kelas_user_id" name="wali_kelas_user_id" x-model="editWaliUserId" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="">— Belum ditautkan —</option>
                            @foreach ($waliKelasUsers as $wk)
                                <option value="{{ $wk->id }}">{{ $wk->name }} ({{ $wk->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_wali_kelas" class="block text-sm font-medium text-teks mb-1">Nama wali kelas (opsional)</label>
                        <input id="edit_wali_kelas" name="wali_kelas" type="text" x-model="editWali" maxlength="120" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalEdit = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan perubahan</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
