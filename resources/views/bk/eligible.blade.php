<x-layouts.bk title="Daftar Eligible SNBP">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Daftar eligible SNBP</h1>
            <p class="mt-1 text-sm text-teks-redup">Pemantauan daftar eligible dan cadangan per jurusan (hanya baca).</p>
        </div>

        <form method="GET" action="{{ route('bk.eligible.index') }}" class="w-full sm:w-auto">
            <select name="tahun_ajaran_id" aria-label="Pilih tahun ajaran" onchange="this.form.submit()" class="w-full sm:w-auto min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                @foreach ($tahunAjarans as $t)
                    <option value="{{ $t->id }}" @selected($taTerpilih == $t->id)>TA {{ $t->nama }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if (! $dibuka)
        <x-keadaan-kosong
            judul="Modul SNBP belum dibuka"
            keterangan="Daftar pendaftaran SNBP akan tampil di sini setelah admin mengaktifkan modul SNBP."
        />
    @else
        <div class="mb-4 flex flex-wrap items-center gap-2">
            @foreach ($jurusans as $j)
                <a href="{{ route('bk.eligible.index', ['tahun_ajaran_id' => $taTerpilih, 'jurusan_id' => $j->id]) }}" class="min-h-[40px] px-4 inline-flex items-center rounded-full text-sm font-semibold transition {{ $jurusanTerpilih === $j->id ? 'bg-tinta text-white shadow-xs' : 'bg-permukaan border border-garis text-teks hover:bg-kertas' }}">
                    {{ $j->kode }}
                </a>
            @endforeach
        </div>

        <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden" x-data="{ buktiModal: null }">
            <div class="px-5 py-4 border-b border-garis flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-sm text-teks-redup">
                    Kuota: <strong class="text-teks tabular-nums">{{ $kuota }}</strong> ·
                    Pendaftar aktif: <strong class="text-teks tabular-nums">{{ $daftarEligible->count() }}</strong> ·
                    Status periode: <strong class="text-teks">{{ $setting->status->label() }}</strong>
                </p>
                <div class="flex flex-wrap gap-2 w-full sm:w-auto shrink-0">
                    <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('bk.eligible.ekspor', ['tahun_ajaran_id' => $taTerpilih, 'jurusan_id' => $jurusanTerpilih])">
                        Ekspor Excel
                    </x-tombol>
                    <x-tombol jenis="sekunder" class="flex-1 sm:flex-none" :href="route('bk.eligible.ekspor-pdss', ['tahun_ajaran_id' => $taTerpilih, 'jurusan_id' => $jurusanTerpilih])">
                        Ekspor PDSS (.xlsx)
                    </x-tombol>
                </div>
            </div>

            @if ($daftarEligible->isEmpty())
                <div class="p-6"><x-keadaan-kosong judul="Belum ada pendaftar di jurusan ini" keterangan="Siswa kelas XII yang mendaftar akan tampil otomatis di sini." /></div>
            @else
                {{-- Tampilan kartu mobile --}}
                <div class="md:hidden divide-y divide-garis">
                    @foreach ($daftarEligible as $row)
                        @php
                            $buktiUrl = $row['prestasi_bukti_url'] ?? null;
                            $isPdf = $buktiUrl && str_ends_with(strtolower((string) parse_url($buktiUrl, PHP_URL_PATH)), '.pdf');
                            $modalPayload = $buktiUrl ? [
                                'nama' => $row['nama'],
                                'prestasi' => $row['prestasi_nama'],
                                'tingkat' => $row['prestasi_tingkat']?->label() ?? '—',
                                'url' => $buktiUrl,
                                'isPdf' => $isPdf,
                            ] : null;
                        @endphp
                        @if ($kuota > 0 && $row['urutan'] === $kuota + 1)
                            <div class="bg-peringatan-lembut/60 px-4 py-2 text-xs font-semibold text-peringatan text-center">
                                ── Batas kuota ({{ $kuota }} siswa) · Cadangan ──
                            </div>
                        @endif
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-9 w-9 shrink-0 rounded-full inline-flex items-center justify-center font-judul text-sm font-bold tabular-nums {{ $row['status']->value === 'eligible' ? 'bg-sukses-lembut text-sukses' : 'bg-kertas border border-garis text-tinta' }}">
                                        #{{ $row['urutan'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-teks leading-snug break-words">{{ $row['nama'] }}</p>
                                        <p class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }} · {{ $row['kelas_nama'] }} · Rank 1–5: {{ $row['rank_jurusan'] ? '#'.$row['rank_jurusan'] : '—' }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" />
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-2">
                                <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Rata 1–5</div>
                                    <div class="text-xs font-semibold text-teks tabular-nums mt-1">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</div>
                                </div>
                                <div class="rounded-[10px] bg-kertas/50 border border-garis/60 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Poin</div>
                                    <div class="text-xs font-semibold tabular-nums mt-1 {{ $row['poin_prestasi'] > 0 ? 'text-sukses' : 'text-teks-redup' }}">
                                        {{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}
                                    </div>
                                </div>
                                <div class="rounded-[10px] bg-kertas/80 border border-garis/70 px-2.5 py-2 text-center">
                                    <div class="text-[11px] text-teks-redup">Skor akhir</div>
                                    <div class="font-judul text-sm font-bold text-tinta tabular-nums mt-0.5">{{ number_format($row['skor_akhir'], 2, ',', '.') }}</div>
                                </div>
                            </div>

                            @if ($row['punya_prestasi'])
                                <div class="mt-3 rounded-[10px] border border-garis bg-kertas/50 p-3 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-tinta/10 text-tinta text-[11px] font-semibold">
                                            {{ $row['prestasi_tingkat']?->label() ?? '—' }}
                                        </span>
                                        @if ($row['prestasi_status'])
                                            <x-badge-status
                                                :status="$row['prestasi_status']->badgeStatus()"
                                                :teks="$row['prestasi_status']->label()"
                                            />
                                        @endif
                                    </div>
                                    <p class="text-xs font-semibold text-teks leading-snug">{{ $row['prestasi_nama'] }}</p>
                                    @if ($modalPayload)
                                        <button type="button" @click="buktiModal = @js($modalPayload)" class="inline-flex items-center gap-1 min-h-[36px] text-xs font-semibold text-tinta hover:underline cursor-pointer">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>Lihat bukti sertifikat</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Tabel desktop --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-kertas text-teks-redup border-b border-garis">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Urutan</th>
                                <th scope="col" class="px-4 py-3 font-semibold sticky left-0 z-10 bg-kertas shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">Siswa</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rata-rata 1–5</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Prestasi</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Poin</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Skor Akhir</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Rank 1–5</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarEligible as $row)
                                @php
                                    $buktiUrl = $row['prestasi_bukti_url'] ?? null;
                                    $isPdf = $buktiUrl && str_ends_with(strtolower((string) parse_url($buktiUrl, PHP_URL_PATH)), '.pdf');
                                    $modalPayload = $buktiUrl ? [
                                        'nama' => $row['nama'],
                                        'prestasi' => $row['prestasi_nama'],
                                        'tingkat' => $row['prestasi_tingkat']?->label() ?? '—',
                                        'url' => $buktiUrl,
                                        'isPdf' => $isPdf,
                                    ] : null;
                                @endphp
                                @if ($kuota > 0 && $row['urutan'] === $kuota + 1)
                                    <tr class="bg-peringatan-lembut/60">
                                        <td colspan="9" class="px-4 py-2 text-xs font-semibold text-peringatan text-center">
                                            ── Batas kuota ({{ $kuota }} siswa) · Cadangan ──
                                        </td>
                                    </tr>
                                @endif
                                <tr class="hover:bg-kertas/50 align-top">
                                    <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums">{{ $row['urutan'] }}</td>
                                    <td class="px-4 py-3 sticky left-0 z-10 bg-permukaan max-w-[160px] sm:max-w-[240px] shadow-[2px_0_4px_-2px_rgba(22,36,42,0.08)]">
                                        <div class="flex items-center gap-2.5">
                                            <span class="hidden sm:flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-judul font-bold {{ $row['status']->value === 'eligible' ? 'bg-sukses-lembut text-sukses' : 'bg-kertas text-tinta border border-garis' }}">
                                                {{ strtoupper(substr($row['nama'], 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-teks truncate" title="{{ $row['nama'] }}">{{ $row['nama'] }}</div>
                                                <div class="text-xs text-teks-redup tabular-nums">{{ $row['nis'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $row['kelas_nama'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['rata_rata_snbp'], 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 min-w-[180px]">
                                        @if ($row['punya_prestasi'])
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <span class="px-2 py-0.5 rounded-full bg-tinta/10 text-tinta text-[11px] font-semibold">
                                                        {{ $row['prestasi_tingkat']?->label() ?? '—' }}
                                                    </span>
                                                    @if ($row['prestasi_status'])
                                                        <x-badge-status
                                                            :status="$row['prestasi_status']->badgeStatus()"
                                                            :teks="$row['prestasi_status']->label()"
                                                        />
                                                    @endif
                                                </div>
                                                <p class="text-xs font-semibold text-teks leading-snug">{{ $row['prestasi_nama'] }}</p>
                                                @if ($modalPayload)
                                                    <button type="button" @click="buktiModal = @js($modalPayload)" class="inline-flex items-center gap-1 text-xs font-semibold text-tinta hover:underline cursor-pointer">
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                                        <span>Lihat bukti</span>
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-teks-redup">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap {{ $row['poin_prestasi'] > 0 ? 'font-semibold text-sukses' : 'text-teks-redup' }}">
                                        {{ $row['poin_prestasi'] > 0 ? '+'.number_format($row['poin_prestasi'], 2, ',', '.') : '0' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-judul font-bold text-tinta tabular-nums whitespace-nowrap">{{ number_format($row['skor_akhir'], 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $row['rank_jurusan'] ?? '—' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-badge-status :status="$row['status']->value" :teks="$row['status']->label()" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Modal Pratinjau Bukti Sertifikat (Hanya Baca) --}}
            <div
                x-show="buktiModal !== null"
                x-cloak
                x-transition.opacity
                @keydown.escape.window="buktiModal = null"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-teks/50 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
            >
                <div @click.outside="buktiModal = null" class="w-full max-w-3xl max-h-[90vh] flex flex-col rounded-[16px] border border-garis bg-permukaan shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-garis flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-judul text-base font-bold text-teks truncate" x-text="buktiModal?.nama"></h3>
                            <p class="text-xs text-teks-redup mt-0.5">
                                <span class="font-semibold text-tinta" x-text="buktiModal?.tingkat"></span>
                                · <span x-text="buktiModal?.prestasi"></span>
                            </p>
                        </div>
                        <button type="button" @click="buktiModal = null" aria-label="Tutup pratinjau" class="h-9 w-9 shrink-0 rounded-[10px] inline-flex items-center justify-center text-teks-redup hover:bg-kertas hover:text-teks cursor-pointer">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="flex-1 overflow-auto bg-kertas p-4 flex items-center justify-center min-h-[300px]">
                        <template x-if="buktiModal && buktiModal.isPdf">
                            <iframe :src="buktiModal.url" class="w-full h-[65vh] rounded-[10px] border border-garis bg-white" title="Pratinjau sertifikat PDF"></iframe>
                        </template>
                        <template x-if="buktiModal && !buktiModal.isPdf">
                            <img :src="buktiModal.url" :alt="'Sertifikat ' + buktiModal.nama" class="max-h-[65vh] w-auto rounded-[10px] border border-garis object-contain bg-white">
                        </template>
                    </div>
                    <div class="px-5 py-3 border-t border-garis bg-permukaan flex flex-wrap items-center justify-between gap-2">
                        <a :href="buktiModal?.url" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-tinta hover:underline">
                            Buka berkas di tab baru
                        </a>
                        <x-tombol type="button" jenis="sekunder" @click="buktiModal = null">Tutup</x-tombol>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-layouts.bk>
