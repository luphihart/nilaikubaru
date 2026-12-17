<x-layouts.admin title="Pengguna">
    <div
        x-data="{
            modalTambah: {{ ($errors->any() && ! $errors->has('file')) ? 'true' : 'false' }},
            modalImpor: {{ $errors->has('file') ? 'true' : 'false' }},
        }"
        @keydown.escape.window="modalTambah = false; modalImpor = false"
    >
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Pengguna</h1>
                <p class="mt-1 text-sm text-teks-redup">Kelola akun Admin, Guru BK, Wali Kelas, dan Siswa. Kata sandi awal: Admin (<code class="px-1 rounded bg-permukaan border border-garis">admin123</code>), Guru BK / Wali Kelas (<code class="px-1 rounded bg-permukaan border border-garis">guru123</code>), Siswa (<code class="px-1 rounded bg-permukaan border border-garis">siswa123</code>).</p>
            </div>
            <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                <x-tombol type="button" jenis="sekunder" class="flex-1 sm:flex-none" @click="modalImpor = true">
                    Impor Excel
                </x-tombol>
                <x-tombol type="button" class="flex-1 sm:flex-none" @click="modalTambah = true">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M10 4.5v11M4.5 10h11"/></svg>
                    <span>Tambah akun</span>
                </x-tombol>
            </div>
        </div>

        @if (session('import_pengguna_errors'))
            @php $errPengguna = session('import_pengguna_errors'); @endphp
            <div class="mb-6 rounded-[16px] border border-bahaya/40 bg-bahaya-lembut p-5 text-bahaya" role="alert">
                <h2 class="font-judul text-base sm:text-lg font-bold flex items-center gap-2">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
                    <span>Impor pengguna dibatalkan. Tidak ada akun yang disimpan.</span>
                </h2>
                <ul class="mt-2 space-y-1 text-sm list-disc list-inside max-h-56 overflow-y-auto">
                    @foreach (array_slice($errPengguna, 0, 30) as $err)
                        <li>Baris {{ $err['baris'] }}, kolom "{{ $err['kolom'] }}": {{ $err['alasan'] }}</li>
                    @endforeach
                    @if (count($errPengguna) > 30)
                        <li class="font-semibold">...dan {{ count($errPengguna) - 30 }} masalah lainnya.</li>
                    @endif
                </ul>
            </div>
        @endif

        <div class="mb-4 flex flex-wrap gap-2">
            <a href="{{ route('admin.pengguna.index') }}" class="min-h-[44px] px-4 inline-flex items-center rounded-full text-sm font-medium transition {{ $roleFilter === '' ? 'bg-tinta text-white' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}">Semua</a>
            @foreach ($roles as $r)
                <a href="{{ route('admin.pengguna.index', ['role' => $r->value]) }}" class="min-h-[44px] px-4 inline-flex items-center rounded-full text-sm font-medium transition {{ $roleFilter === $r->value ? 'bg-tinta text-white' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}">{{ $r->label() }}</a>
            @endforeach
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Username</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Role</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($users as $u)
                            <tr class="hover:bg-kertas/50">
                                <td class="px-4 py-3 font-semibold text-teks">{{ $u->name }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $u->username }}</td>
                                <td class="px-4 py-3">{{ $u->role->label() }}</td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$u->is_active ? 'aktif' : 'nonaktif'" :teks="$u->is_active ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <form method="POST" action="{{ route('admin.pengguna.reset-password', $u) }}" class="inline" data-konfirmasi="Reset kata sandi {{ $u->name }} ke kata sandi awal ({{ $u->role->defaultPassword() }})?" data-konfirmasi-judul="Reset kata sandi" data-konfirmasi-ya="Ya, reset sandi" data-konfirmasi-jenis="utama">
                                        @csrf
                                        <button type="submit" class="text-tinta font-medium hover:underline cursor-pointer">Reset sandi</button>
                                    </form>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.pengguna.toggle-aktif', $u) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="{{ $u->is_active ? 'text-bahaya' : 'text-sukses' }} font-medium hover:underline cursor-pointer">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-garis">
                {{ $users->links() }}
            </div>
        </div>

        {{-- Modal Tambah Akun --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tambah-pengguna">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalTambah = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-tambah-pengguna" class="font-judul text-lg font-semibold text-teks">Tambah akun Admin / BK / Wali Kelas</h2>
                    <button type="button" @click="modalTambah = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.pengguna.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="block text-sm font-medium text-teks mb-1">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="120" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('name') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="username" class="block text-sm font-medium text-teks mb-1">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required maxlength="50" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('username') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-teks mb-1">Email (opsional)</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('email') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="role" class="block text-sm font-medium text-teks mb-1">Role</label>
                        <select id="role" name="role" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="wali_kelas" @selected(old('role') === 'wali_kelas')>Wali Kelas (cek nilai kelas ampu)</option>
                            <option value="bk" @selected(old('role') === 'bk')>Guru BK (hanya baca)</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        </select>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTambah = false">Batal</x-tombol>
                        <x-tombol type="submit">Buat akun</x-tombol>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Impor Pengguna --}}
        <div x-show="modalImpor" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-impor-pengguna">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalImpor = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-2">
                    <h2 id="judul-impor-pengguna" class="font-judul text-lg font-semibold text-teks">Impor pengguna dari Excel</h2>
                    <button type="button" @click="modalImpor = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <p class="text-xs text-teks-redup mb-4">Unggah file .xls atau .xlsx untuk membuat akun Admin, Guru BK, atau Wali Kelas sekaligus.</p>
                <form method="POST" action="{{ route('admin.pengguna.impor') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <x-tombol jenis="sekunder" :href="route('admin.pengguna.template')" class="w-full">
                            Unduh template pengguna (.xls)
                        </x-tombol>
                    </div>
                    <div>
                        <label for="file_pengguna" class="block text-sm font-medium text-teks mb-1">File Excel</label>
                        <input id="file_pengguna" name="file" type="file" accept=".xls,.xlsx" required class="block w-full">
                        @error('file') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalImpor = false">Batal</x-tombol>
                        <x-tombol type="submit">Impor pengguna</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
