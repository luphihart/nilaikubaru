<x-layouts.admin title="Kurikulum">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Kurikulum per tingkat &amp; jurusan</h1>
        <p class="mt-1 text-sm text-teks-redup">Urutan mapel di sini menentukan urutan tampilan nilai dan kolom template Excel import nilai.</p>
    </div>

    {{-- Filter jurusan & tingkat --}}
    <form method="GET" action="{{ route('admin.kurikulum.index') }}" class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-[1fr_10rem_auto] items-end gap-3">
        <div class="w-full min-w-0">
            <label for="jurusan_id" class="block text-xs font-medium text-teks-redup mb-1">Jurusan</label>
            <select id="jurusan_id" name="jurusan_id" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                @foreach ($jurusans as $j)
                    <option value="{{ $j->id }}" @selected($jurusanId === $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full">
            <label for="tingkat" class="block text-xs font-medium text-teks-redup mb-1">Tingkat</label>
            <select id="tingkat" name="tingkat" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                <option value="10" @selected($tingkat === 10)>Kelas X (10)</option>
                <option value="11" @selected($tingkat === 11)>Kelas XI (11)</option>
                <option value="12" @selected($tingkat === 12)>Kelas XII (12)</option>
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
    </form>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Panel tambah & salin --}}
        <div class="space-y-4">
            <div class="rounded-[16px] border border-garis bg-permukaan p-5">
                <h2 class="font-judul text-lg font-semibold text-teks mb-4">Tambah mapel ke kurikulum</h2>
                @if ($mapelTersedia->isEmpty())
                    <p class="text-sm text-teks-redup">Semua mapel aktif sudah masuk ke kurikulum ini, atau belum ada mapel.</p>
                @else
                    <form method="POST" action="{{ route('admin.kurikulum.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="jurusan_id" value="{{ $jurusanId }}">
                        <input type="hidden" name="tingkat" value="{{ $tingkat }}">
                        <div>
                            <label for="mapel_id" class="block text-sm font-medium text-teks mb-1">Pilih mata pelajaran</label>
                            <select id="mapel_id" name="mapel_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                                @foreach ($mapelTersedia as $m)
                                    <option value="{{ $m->id }}">{{ $m->kode }} — {{ $m->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-tombol type="submit" class="w-full">Tambahkan mapel</x-tombol>
                    </form>
                @endif
            </div>

            <div class="rounded-[16px] border border-garis bg-permukaan p-5">
                <h2 class="font-judul text-lg font-semibold text-teks mb-2">Salin dari jurusan/tingkat lain</h2>
                <p class="text-xs text-teks-redup mb-4">Mapel yang sudah ada di kurikulum ini akan dilewati otomatis.</p>
                <form method="POST" action="{{ route('admin.kurikulum.salin') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="target_jurusan_id" value="{{ $jurusanId }}">
                    <input type="hidden" name="target_tingkat" value="{{ $tingkat }}">
                    <div>
                        <label for="sumber_jurusan_id" class="block text-sm font-medium text-teks mb-1">Jurusan sumber</label>
                        <select id="sumber_jurusan_id" name="sumber_jurusan_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            @foreach ($jurusans as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sumber_tingkat" class="block text-sm font-medium text-teks mb-1">Tingkat sumber</label>
                        <select id="sumber_tingkat" name="sumber_tingkat" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                            <option value="10">Kelas X (10)</option>
                            <option value="11">Kelas XI (11)</option>
                            <option value="12">Kelas XII (12)</option>
                        </select>
                    </div>
                    <x-tombol type="submit" jenis="sekunder" class="w-full">Salin kurikulum</x-tombol>
                </form>
            </div>
        </div>

        {{-- Daftar urutan mapel --}}
        <div class="lg:col-span-2 rounded-[16px] border border-garis bg-permukaan overflow-hidden">
            @if ($kurikulumList->isEmpty())
                <div class="p-6">
                    <x-keadaan-kosong
                        judul="Belum ada mapel di kurikulum ini"
                        keterangan="Tambahkan mata pelajaran satu per satu atau salin dari jurusan/tingkat lain."
                    />
                </div>
            @else
                <div class="divide-y divide-garis">
                    @foreach ($kurikulumList as $idx => $item)
                        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 px-4 py-3.5 hover:bg-kertas/50">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-kunyit-lembut text-teks font-judul font-bold text-sm tabular-nums">
                                    {{ $item->urutan }}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-semibold text-teks truncate">{{ $item->mapel->nama }}</div>
                                    <div class="text-xs text-teks-redup">{{ $item->mapel->kode }}{{ $item->mapel->kelompok ? ' · '.$item->mapel->kelompok : '' }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST" action="{{ route('admin.kurikulum.geser', $item) }}">
                                    @csrf
                                    <input type="hidden" name="arah" value="naik">
                                    <button type="submit" @disabled($idx === 0) aria-label="Naikkan urutan" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-[10px] border border-garis bg-permukaan text-teks hover:bg-kertas disabled:opacity-30 cursor-pointer">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 15.5v-11m-4.5 4.5L10 4.5 14.5 9"/></svg>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.kurikulum.geser', $item) }}">
                                    @csrf
                                    <input type="hidden" name="arah" value="turun">
                                    <button type="submit" @disabled($idx === $kurikulumList->count() - 1) aria-label="Turunkan urutan" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-[10px] border border-garis bg-permukaan text-teks hover:bg-kertas disabled:opacity-30 cursor-pointer">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 4.5v11m-4.5-4.5L10 15.5 14.5 11"/></svg>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.kurikulum.destroy', $item) }}" data-konfirmasi="Hapus {{ $item->mapel->nama }} dari kurikulum ini?" data-konfirmasi-judul="Hapus mapel dari kurikulum" data-konfirmasi-ya="Ya, hapus" data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[40px] px-3 rounded-[10px] text-sm font-medium text-bahaya hover:bg-bahaya-lembut cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
