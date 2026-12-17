<x-layouts.admin title="Siswa">
    <div
        x-data="{
            modalTambah: {{ ($errors->any() && ! $errors->has('file')) ? 'true' : 'false' }},
            modalImpor: {{ $errors->has('file') ? 'true' : 'false' }},
            modalEdit: false,
            editAction: '',
            editNis: '',
            editNisn: '',
            editNama: '',
            editJk: '',
            editJurusan: '',
            editAngkatan: '',
            editStatus: 'aktif',
            bukaEdit(d) {
                this.editAction = d.action;
                this.editNis = d.nis;
                this.editNisn = d.nisn ?? '';
                this.editNama = d.nama;
                this.editJk = d.jenis_kelamin ?? '';
                this.editJurusan = String(d.jurusan_id);
                this.editAngkatan = String(d.angkatan);
                this.editStatus = d.status;
                this.modalEdit = true;
            }
        }"
        @keydown.escape.window="modalTambah = false; modalImpor = false; modalEdit = false"
    >
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Siswa</h1>
                <p class="mt-1 text-sm text-teks-redup">Menambah siswa otomatis membuat akun login dengan username NIS dan kata sandi awal <code class="px-1.5 py-0.5 rounded bg-permukaan border border-garis">siswa123</code>.</p>
            </div>
            <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                <x-tombol type="button" jenis="sekunder" class="flex-1 sm:flex-none" @click="modalImpor = true">
                    Impor Excel
                </x-tombol>
                <x-tombol type="button" class="flex-1 sm:flex-none" @click="modalTambah = true">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M10 4.5v11M4.5 10h11"/></svg>
                    <span>Tambah siswa</span>
                </x-tombol>
            </div>
        </div>

        @if (session('import_siswa_errors'))
            @php $errSiswa = session('import_siswa_errors'); @endphp
            <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
                <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                    <span>Impor siswa dibatalkan. Tidak ada data yang disimpan.</span>
                </h2>
                <ul class="mt-2 space-y-1 text-sm list-disc list-inside max-h-56 overflow-y-auto">
                    @foreach (array_slice($errSiswa, 0, 30) as $err)
                        <li>Baris {{ $err['baris'] }}, kolom "{{ $err['kolom'] }}": {{ $err['alasan'] }}</li>
                    @endforeach
                    @if (count($errSiswa) > 30)
                        <li class="font-semibold">...dan {{ count($errSiswa) - 30 }} masalah lainnya.</li>
                    @endif
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.siswa.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
            <div class="w-full sm:col-span-2 lg:flex-1 lg:min-w-[220px]">
                <label for="f_siswa_cari" class="block text-xs font-medium text-teks-redup mb-1">Cari nama / NIS / NISN</label>
                <input id="f_siswa_cari" type="search" name="cari" value="{{ $cari }}" placeholder="Ketik nama atau NIS..." class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base sm:text-sm">
            </div>
            <div class="w-full lg:w-44">
                <label for="f_siswa_jur" class="block text-xs font-medium text-teks-redup mb-1">Jurusan</label>
                <select id="f_siswa_jur" name="jurusan_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    <option value="">Semua jurusan</option>
                    @foreach ($jurusans as $j)
                        <option value="{{ $j->id }}" @selected(request('jurusan_id') == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full lg:w-36">
                <label for="f_siswa_status" class="block text-xs font-medium text-teks-redup mb-1">Status</label>
                <select id="f_siswa_status" name="status" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                    <option value="">Semua status</option>
                    @foreach ($statusList as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Cari</x-tombol>
        </form>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            @if ($siswas->isEmpty())
                <div class="p-6">
                    <x-keadaan-kosong judul="Belum ada data siswa" keterangan="Tambahkan siswa baru atau impor sekaligus dari Excel.">
                        <div class="flex flex-wrap gap-2">
                            <x-tombol type="button" @click="modalTambah = true">Tambah siswa</x-tombol>
                            <x-tombol type="button" jenis="sekunder" @click="modalImpor = true">Impor Excel</x-tombol>
                        </div>
                    </x-keadaan-kosong>
                </div>
            @else
                {{-- Kartu Mobile --}}
                <div class="md:hidden divide-y divide-garis">
                    @foreach ($siswas as $s)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.cari-siswa.show', $s) }}" class="font-semibold text-sm text-teks hover:text-tinta hover:underline break-words">{{ $s->nama }}</a>
                                    <p class="text-xs text-teks-redup tabular-nums mt-0.5">
                                        NIS {{ $s->nis }} · {{ $s->jurusan->kode }} · Angkatan {{ $s->angkatan }}
                                    </p>
                                </div>
                                <x-badge-status :status="$s->status->value === 'aktif' ? 'aktif' : 'nonaktif'" :teks="$s->status->label()" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-semibold">
                                <a href="{{ route('admin.siswa.transkrip', $s) }}" class="min-h-[36px] px-3 inline-flex items-center rounded-[10px] border border-garis bg-kertas text-tinta hover:bg-garis/40">Transkrip PDF</a>
                                <button
                                    type="button"
                                    @click="bukaEdit({{ Js::from([
                                        'action' => route('admin.siswa.update', $s),
                                        'nis' => $s->nis,
                                        'nisn' => $s->nisn,
                                        'nama' => $s->nama,
                                        'jenis_kelamin' => $s->jenis_kelamin?->value,
                                        'jurusan_id' => $s->jurusan_id,
                                        'angkatan' => $s->angkatan,
                                        'status' => $s->status->value,
                                    ]) }})"
                                    class="min-h-[36px] px-3 inline-flex items-center rounded-[10px] border border-garis bg-permukaan text-teks hover:bg-kertas cursor-pointer"
                                >
                                    Ubah
                                </button>
                                <form method="POST" action="{{ route('admin.siswa.reset-password', $s) }}" class="inline" data-konfirmasi="Reset kata sandi {{ $s->nama }} ke siswa123?" data-konfirmasi-judul="Reset kata sandi siswa" data-konfirmasi-ya="Ya, reset sandi" data-konfirmasi-jenis="utama">
                                    @csrf
                                    <button type="submit" class="min-h-[36px] px-2.5 inline-flex items-center text-tinta hover:underline cursor-pointer">Reset sandi</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tabel Desktop --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">NIS</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Jurusan</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Angkatan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($siswas as $s)
                                <tr class="hover:bg-kertas/50">
                                    <td class="px-4 py-3 font-medium tabular-nums">{{ $s->nis }}</td>
                                    <td class="px-4 py-3 font-semibold text-teks">
                                        <a href="{{ route('admin.cari-siswa.show', $s) }}" class="hover:text-tinta hover:underline">{{ $s->nama }}</a>
                                    </td>
                                    <td class="px-4 py-3">{{ $s->jurusan->kode }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $s->angkatan }}</td>
                                    <td class="px-4 py-3">
                                        <x-badge-status :status="$s->status->value === 'aktif' ? 'aktif' : 'nonaktif'" :teks="$s->status->label()" />
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.siswa.transkrip', $s) }}" class="text-tinta font-medium hover:underline mr-3">Transkrip PDF</a>
                                        <button
                                            type="button"
                                            @click="bukaEdit({{ Js::from([
                                                'action' => route('admin.siswa.update', $s),
                                                'nis' => $s->nis,
                                                'nisn' => $s->nisn,
                                                'nama' => $s->nama,
                                                'jenis_kelamin' => $s->jenis_kelamin?->value,
                                                'jurusan_id' => $s->jurusan_id,
                                                'angkatan' => $s->angkatan,
                                                'status' => $s->status->value,
                                            ]) }})"
                                            class="text-tinta font-medium hover:underline mr-3 cursor-pointer"
                                        >
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('admin.siswa.reset-password', $s) }}" class="inline" data-konfirmasi="Reset kata sandi {{ $s->nama }} ke siswa123?" data-konfirmasi-judul="Reset kata sandi siswa" data-konfirmasi-ya="Ya, reset sandi" data-konfirmasi-jenis="utama">
                                            @csrf
                                            <button type="submit" class="text-tinta font-medium hover:underline cursor-pointer">Reset sandi</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-garis">
                    {{ $siswas->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tambah Siswa --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tambah-siswa">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalTambah = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-tambah-siswa" class="font-judul text-lg font-semibold text-teks">Tambah siswa</h2>
                    <button type="button" @click="modalTambah = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.siswa.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="nis" class="block text-sm font-medium text-teks mb-1">NIS (username login)</label>
                        <input id="nis" name="nis" type="text" inputmode="numeric" value="{{ old('nis') }}" required maxlength="20" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nis') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nisn" class="block text-sm font-medium text-teks mb-1">NISN (opsional)</label>
                        <input id="nisn" name="nisn" type="text" inputmode="numeric" value="{{ old('nisn') }}" maxlength="20" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nisn') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-medium text-teks mb-1">Nama lengkap</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="120" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nama') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jenis_kelamin" class="block text-sm font-medium text-teks mb-1">Jenis kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                                <option value="">—</option>
                                @foreach ($jenisKelaminList as $jk)
                                    <option value="{{ $jk->value }}" @selected(old('jenis_kelamin') === $jk->value)>{{ $jk->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="angkatan" class="block text-sm font-medium text-teks mb-1">Angkatan</label>
                            <input id="angkatan" name="angkatan" type="number" inputmode="numeric" value="{{ old('angkatan', date('Y')) }}" required min="2000" max="2100" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        </div>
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
                        <label for="status" class="block text-sm font-medium text-teks mb-1">Status</label>
                        <select id="status" name="status" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($statusList as $st)
                                <option value="{{ $st->value }}" @selected(old('status', 'aktif') === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTambah = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan siswa</x-tombol>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Impor Siswa --}}
        <div x-show="modalImpor" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-impor-siswa">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalImpor = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-2">
                    <h2 id="judul-impor-siswa" class="font-judul text-lg font-semibold text-teks">Impor siswa dari Excel</h2>
                    <button type="button" @click="modalImpor = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <p class="text-xs text-teks-redup mb-4">Unggah file .xls atau .xlsx. Akun login dibuat otomatis (username = NIS, kata sandi awal <code class="px-1 rounded bg-kertas">siswa123</code>).</p>
                <form method="POST" action="{{ route('admin.siswa.impor') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <x-tombol jenis="sekunder" :href="route('admin.siswa.template')" class="w-full">
                            Unduh template siswa (.xls)
                        </x-tombol>
                    </div>
                    <div>
                        <label for="file_siswa" class="block text-sm font-medium text-teks mb-1">File Excel</label>
                        <input id="file_siswa" name="file" type="file" accept=".xls,.xlsx" required class="block w-full">
                        @error('file') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalImpor = false">Batal</x-tombol>
                        <x-tombol type="submit">Impor siswa</x-tombol>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Ubah Siswa --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-edit-siswa">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalEdit = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-edit-siswa" class="font-judul text-lg font-semibold text-teks">Ubah data siswa</h2>
                    <button type="button" @click="modalEdit = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" :action="editAction" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_nis" class="block text-sm font-medium text-teks mb-1">NIS (username login)</label>
                        <input id="edit_nis" name="nis" type="text" x-model="editNis" required maxlength="20" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div>
                        <label for="edit_nisn" class="block text-sm font-medium text-teks mb-1">NISN (opsional)</label>
                        <input id="edit_nisn" name="nisn" type="text" x-model="editNisn" maxlength="20" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div>
                        <label for="edit_nama" class="block text-sm font-medium text-teks mb-1">Nama lengkap</label>
                        <input id="edit_nama" name="nama" type="text" x-model="editNama" required maxlength="120" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit_jk" class="block text-sm font-medium text-teks mb-1">Jenis kelamin</label>
                            <select id="edit_jk" name="jenis_kelamin" x-model="editJk" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                                <option value="">—</option>
                                @foreach ($jenisKelaminList as $jk)
                                    <option value="{{ $jk->value }}">{{ $jk->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_angkatan" class="block text-sm font-medium text-teks mb-1">Angkatan</label>
                            <input id="edit_angkatan" name="angkatan" type="number" x-model="editAngkatan" required min="2000" max="2100" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        </div>
                    </div>
                    <div>
                        <label for="edit_jurusan" class="block text-sm font-medium text-teks mb-1">Jurusan</label>
                        <select id="edit_jurusan" name="jurusan_id" x-model="editJurusan" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($jurusans as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_status" class="block text-sm font-medium text-teks mb-1">Status</label>
                        <select id="edit_status" name="status" x-model="editStatus" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($statusList as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-teks-redup">Mengubah status selain Aktif otomatis menonaktifkan akun login siswa.</p>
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
