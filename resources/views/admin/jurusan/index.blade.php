<x-layouts.admin title="Jurusan">
    <div x-data="{ modalTambah: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="modalTambah = false">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Jurusan</h1>
                <p class="mt-1 text-sm text-teks-redup">Kelola kompetensi keahlian / jurusan sekolah.</p>
            </div>
            <x-tombol type="button" class="w-full sm:w-auto" @click="modalTambah = true">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M10 4.5v11M4.5 10h11"/></svg>
                <span>Tambah jurusan</span>
            </x-tombol>
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            @if ($jurusans->isEmpty())
                <div class="p-6">
                    <x-keadaan-kosong judul="Belum ada jurusan" keterangan="Tambahkan kompetensi keahlian / jurusan pertama sekolah Anda.">
                        <x-tombol type="button" @click="modalTambah = true">Tambah jurusan</x-tombol>
                    </x-keadaan-kosong>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Kode</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Nama jurusan</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Siswa</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($jurusans as $jurusan)
                                <tr x-data="{ edit: false }" class="hover:bg-kertas/50">
                                    <td class="px-4 py-3 font-semibold text-tinta">{{ $jurusan->kode }}</td>
                                    <td class="px-4 py-3">
                                        <span x-show="!edit">{{ $jurusan->nama }}</span>
                                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.jurusan.update', $jurusan) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="kode" value="{{ $jurusan->kode }}" required maxlength="10" class="w-20 min-h-[40px] rounded-[10px] border border-garis px-2.5 text-sm">
                                            <input type="text" name="nama" value="{{ $jurusan->nama }}" required maxlength="100" class="flex-1 min-w-[160px] min-h-[40px] rounded-[10px] border border-garis px-2.5 text-sm">
                                            <label class="inline-flex items-center gap-1.5 text-xs">
                                                <input type="hidden" name="is_aktif" value="0">
                                                <input type="checkbox" name="is_aktif" value="1" @checked($jurusan->is_aktif)> Aktif
                                            </label>
                                            <button type="submit" class="min-h-[40px] px-3 rounded-[10px] bg-tinta text-white text-xs font-medium cursor-pointer">Simpan</button>
                                            <button type="button" @click="edit = false" class="min-h-[40px] px-2.5 rounded-[10px] text-xs text-teks-redup hover:bg-kertas cursor-pointer">Batal</button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $jurusan->siswas_count }}</td>
                                    <td class="px-4 py-3">
                                        <x-badge-status :status="$jurusan->is_aktif ? 'aktif' : 'nonaktif'" :teks="$jurusan->is_aktif ? 'Aktif' : 'Nonaktif'" />
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button type="button" @click="edit = !edit" class="text-tinta font-medium hover:underline mr-3 cursor-pointer">Ubah</button>
                                        <form method="POST" action="{{ route('admin.jurusan.destroy', $jurusan) }}" class="inline" data-konfirmasi="Hapus jurusan {{ $jurusan->kode }} ({{ $jurusan->nama }})?" data-konfirmasi-judul="Hapus jurusan" data-konfirmasi-ya="Ya, hapus" data-konfirmasi-jenis="bahaya">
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

        {{-- Modal Tambah Jurusan --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tambah-jurusan">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalTambah = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-tambah-jurusan" class="font-judul text-lg font-semibold text-teks">Tambah jurusan</h2>
                    <button type="button" @click="modalTambah = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.jurusan.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="kode" class="block text-sm font-medium text-teks mb-1">Kode jurusan</label>
                        <input id="kode" name="kode" type="text" value="{{ old('kode') }}" required maxlength="10" placeholder="Mis. TKJ" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('kode') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-medium text-teks mb-1">Nama jurusan</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="100" placeholder="Teknik Komputer dan Jaringan" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nama') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTambah = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan jurusan</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
