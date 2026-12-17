<x-layouts.admin title="Nilai Siswa Pindahan">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Lengkapi nilai siswa pindahan</h1>
        <p class="mt-1 text-sm text-teks-redup">Siswa pindahan wajib melengkapi nilai mulai dari semester 1 agar memenuhi syarat peringkat SNBP. Nilai disimpan tanpa mengubah peringkat kelas tahun ajaran lampau.</p>
    </div>

    <form method="GET" action="{{ route('admin.nilai.pindahan') }}" class="mb-6 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
        <div class="w-full sm:col-span-2 lg:flex-1 lg:min-w-[220px]">
            <label for="pind_siswa" class="block text-xs font-medium text-teks-redup mb-1">Pilih siswa</label>
            <select id="pind_siswa" name="siswa_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                <option value="">-- Pilih siswa --</option>
                @foreach ($siswas as $s)
                    <option value="{{ $s->id }}" @selected($siswaTerpilih?->id === $s->id)>{{ $s->nama }} (NIS {{ $s->nis }} · {{ $s->jurusan->kode }})</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-44">
            <label for="pind_ta" class="block text-xs font-medium text-teks-redup mb-1">Tahun ajaran</label>
            <select id="pind_ta" name="tahun_ajaran_id" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taId === $t->id)>{{ $t->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-40">
            <label for="pind_sem" class="block text-xs font-medium text-teks-redup mb-1">Semester</label>
            <select id="pind_sem" name="semester" required class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base">
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected($semester === $i)>Semester {{ $i }}</option>
                @endfor
            </select>
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan mapel</x-tombol>
    </form>

    @if ($siswaTerpilih && $mapelList->isNotEmpty())
        <div class="rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6">
            <h2 class="font-judul text-lg font-semibold text-teks mb-4">
                Input nilai {{ $siswaTerpilih->nama }} · Semester {{ $semester }}
            </h2>

            <form method="POST" action="{{ route('admin.nilai.pindahan.simpan') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="siswa_id" value="{{ $siswaTerpilih->id }}">
                <input type="hidden" name="tahun_ajaran_id" value="{{ $taId }}">
                <input type="hidden" name="semester" value="{{ $semester }}">

                <div class="grid sm:grid-cols-2 gap-4">
                    @foreach ($mapelList as $mk)
                        <div>
                            <label for="m_{{ $mk->mapel_id }}" class="block text-sm font-medium text-teks mb-1">
                                {{ $mk->mapel->nama }} <span class="text-xs text-teks-redup">({{ $mk->mapel->kode }})</span>
                            </label>
                            <input
                                id="m_{{ $mk->mapel_id }}"
                                name="nilai[{{ $mk->mapel_id }}]"
                                type="text"
                                inputmode="decimal"
                                value="{{ old('nilai.'.$mk->mapel_id, $nilaiEksisting[$mk->mapel_id] ?? '') }}"
                                required
                                placeholder="0–100"
                                class="w-full min-h-[44px] rounded-[10px] border border-garis px-3 text-base tabular-nums"
                            >
                        </div>
                    @endforeach
                </div>

                <div class="pt-3">
                    <x-tombol type="submit">Simpan nilai pindahan</x-tombol>
                </div>
            </form>
        </div>
    @elseif ($siswaTerpilih)
        <x-keadaan-kosong judul="Kurikulum belum diatur" keterangan="Atur kurikulum tingkat terkait untuk jurusan {{ $siswaTerpilih->jurusan->kode }} terlebih dahulu." />
    @endif
</x-layouts.admin>
