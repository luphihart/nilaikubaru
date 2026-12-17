<x-layouts.admin title="Tahun Ajaran">
    <div x-data="{ modalTambah: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="modalTambah = false">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Tahun ajaran</h1>
                <p class="mt-1 text-sm text-teks-redup">Hanya satu tahun ajaran yang aktif dalam satu waktu.</p>
            </div>
            <x-tombol type="button" class="w-full sm:w-auto" @click="modalTambah = true">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M10 4.5v11M4.5 10h11"/></svg>
                <span>Tambah tahun ajaran</span>
            </x-tombol>
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Tahun ajaran</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Tahun mulai</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($tahunAjarans as $ta)
                            <tr x-data="{ edit: false }" class="hover:bg-kertas/50">
                                <td class="px-4 py-3 font-semibold text-teks tabular-nums">
                                    <span x-show="!edit">{{ $ta->nama }}</span>
                                    <form x-show="edit" x-cloak method="POST" action="{{ route('admin.tahun-ajaran.update', $ta) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="nama" value="{{ $ta->nama }}" required class="w-28 min-h-[40px] rounded-[10px] border border-garis px-2.5 text-sm">
                                        <input type="number" name="tahun_mulai" value="{{ $ta->tahun_mulai }}" required min="2000" max="2100" class="w-24 min-h-[40px] rounded-[10px] border border-garis px-2.5 text-sm">
                                        <input type="hidden" name="is_aktif" value="{{ $ta->is_aktif ? 1 : 0 }}">
                                        <button type="submit" class="min-h-[40px] px-3 rounded-[10px] bg-tinta text-white text-xs font-medium cursor-pointer">Simpan</button>
                                        <button type="button" @click="edit = false" class="min-h-[40px] px-2.5 rounded-[10px] text-xs text-teks-redup hover:bg-kertas cursor-pointer">Batal</button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $ta->tahun_mulai }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $ta->kelas_count }}</td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$ta->is_aktif ? 'aktif' : 'nonaktif'" :teks="$ta->is_aktif ? 'Aktif' : 'Arsip'" />
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="edit = !edit" class="text-tinta font-medium hover:underline mr-3 cursor-pointer">Ubah</button>
                                    @if (! $ta->is_aktif)
                                        <form method="POST" action="{{ route('admin.tahun-ajaran.aktifkan', $ta) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-sukses font-medium hover:underline cursor-pointer">Aktifkan</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-teks-redup">Sedang aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Tambah Tahun Ajaran --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tambah-ta">
            <div class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]" @click="modalTambah = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 id="judul-tambah-ta" class="font-judul text-lg font-semibold text-teks">Tambah tahun ajaran</h2>
                    <button type="button" @click="modalTambah = false" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-[10px] text-teks-redup hover:bg-kertas cursor-pointer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.tahun-ajaran.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="nama" class="block text-sm font-medium text-teks mb-1">Nama tahun ajaran</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required placeholder="2026/2027" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('nama') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tahun_mulai" class="block text-sm font-medium text-teks mb-1">Tahun mulai</label>
                        <input id="tahun_mulai" name="tahun_mulai" type="number" inputmode="numeric" value="{{ old('tahun_mulai', date('Y')) }}" required min="2000" max="2100" class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base">
                        @error('tahun_mulai') <p class="mt-1 text-sm text-bahaya">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-teks cursor-pointer">
                        <input type="checkbox" name="is_aktif" value="1" class="h-4 w-4">
                        <span>Jadikan tahun ajaran aktif sekarang</span>
                    </label>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <x-tombol type="button" jenis="sekunder" @click="modalTambah = false">Batal</x-tombol>
                        <x-tombol type="submit">Simpan tahun ajaran</x-tombol>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
