<x-layouts.admin title="Audit Log">
    <div class="mb-6">
        <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Audit log</h1>
        <p class="mt-1 text-sm text-teks-redup">Rekam jejak aktivitas seluruh pengguna (Admin, Guru BK, Wali Kelas, dan Siswa): login, perubahan nilai, laporan siswa, pendaftaran SNBP, hingga unduh transkrip. Log tidak dapat diubah atau dihapus.</p>
    </div>

    <form method="GET" action="{{ route('admin.audit-log.index') }}" class="mb-5 rounded-[16px] border border-garis bg-permukaan p-4 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
        <div class="w-full lg:w-44">
            <label for="audit_role" class="block text-xs font-medium text-teks-redup mb-1">Peran pelaku</label>
            <select id="audit_role" name="role" onchange="this.form.submit()" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                <option value="">Semua peran</option>
                @foreach ($roleList as $r)
                    <option value="{{ $r->value }}" @selected($roleFilter === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-56">
            <label for="audit_aksi" class="block text-xs font-medium text-teks-redup mb-1">Jenis aktivitas</label>
            <select id="audit_aksi" name="aksi" class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
                <option value="">Semua aktivitas</option>
                @foreach ($daftarAksi as $a)
                    <option value="{{ $a }}" @selected($aksiFilter === $a)>{{ \App\Models\AuditLog::labelAksi($a) }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:col-span-2 lg:flex-1 lg:min-w-[180px]">
            <label for="audit_q" class="block text-xs font-medium text-teks-redup mb-1">Cari nama / username pelaku</label>
            <input id="audit_q" type="search" name="q" value="{{ $cari }}" placeholder="Nama atau NIS / username..." class="w-full min-h-[44px] rounded-[10px] border border-garis bg-permukaan px-3 text-base sm:text-sm">
        </div>
        <x-tombol type="submit" jenis="sekunder" class="w-full sm:w-auto">Tampilkan</x-tombol>
        @if ($aksiFilter !== '' || $roleFilter !== '' || $cari !== '')
            <x-tombol jenis="teks" class="w-full sm:w-auto" :href="route('admin.audit-log.index')">Reset</x-tombol>
        @endif
    </form>

    <div class="rounded-[16px] border border-garis bg-permukaan overflow-hidden">
        @if ($logs->isEmpty())
            <div class="p-6"><x-keadaan-kosong judul="Belum ada catatan audit" keterangan="Aktivitas penting admin akan tercatat otomatis di sini." /></div>
        @else
            {{-- Tampilan Kartu Mobile (< md) --}}
            <div class="md:hidden divide-y divide-garis">
                @foreach ($logs as $log)
                    @php
                        $badge = $log->badgeAksi();
                        $detail = $log->daftarDetail();
                    @endphp
                    <div class="p-4 space-y-2" x-data="{ buka: false }">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $badge['kelas'] }}">
                                {{ $badge['label'] }}
                            </span>
                            <span class="text-xs text-teks-redup tabular-nums">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>

                        <p class="text-sm font-semibold text-teks leading-snug">{{ $log->ringkasan() }}</p>

                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-teks-redup">
                            <span>Oleh <strong class="text-teks font-medium">{{ $log->user?->name ?? 'Sistem' }}</strong></span>
                            @if ($log->user?->role)
                                <span class="px-2 py-0.5 rounded-full bg-kertas border border-garis text-[11px] font-semibold text-tinta">{{ $log->user->role->label() }}</span>
                            @endif
                            <span>·</span>
                            <span class="tabular-nums">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                        </div>

                        @if (! empty($detail))
                            <div class="pt-1">
                                <button type="button" @click="buka = !buka" class="text-xs font-semibold text-tinta hover:underline cursor-pointer">
                                    <span x-show="!buka">Lihat rincian perubahan ({{ count($detail) }})</span>
                                    <span x-show="buka" x-cloak>Tutup rincian</span>
                                </button>
                                <div x-show="buka" x-cloak class="mt-2 rounded-[10px] border border-garis bg-kertas p-3 space-y-2 text-xs">
                                    @foreach ($detail as $item)
                                        <div class="space-y-0.5">
                                            <div class="font-semibold text-teks-redup">{{ $item['label'] }}</div>
                                            @if ($item['lama'] !== null && $item['baru'] !== null)
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="px-1.5 py-0.5 rounded bg-bahaya-lembut text-bahaya line-through">{{ $item['lama'] }}</span>
                                                    <span class="text-teks-redup">→</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-sukses-lembut text-sukses font-medium">{{ $item['baru'] }}</span>
                                                </div>
                                            @elseif ($item['baru'] !== null)
                                                <div class="text-teks font-medium">{{ $item['baru'] }}</div>
                                            @else
                                                <div class="text-bahaya">{{ $item['lama'] }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Tampilan Tabel Desktop (>= md) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-kertas text-teks-redup border-b border-garis">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Waktu</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Aktivitas</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Pelaku</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($logs as $log)
                            @php
                                $badge = $log->badgeAksi();
                                $detail = $log->daftarDetail();
                            @endphp
                            <tr class="hover:bg-kertas/50 align-top" x-data="{ buka: false }">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-sm font-medium text-teks tabular-nums">{{ $log->created_at?->format('d/m/Y H:i') }}</div>
                                    <div class="text-xs text-teks-redup">{{ $log->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $badge['kelas'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                        <span class="text-xs text-teks-redup">{{ $log->labelTarget() }}</span>
                                    </div>
                                    <p class="font-medium text-teks leading-snug">{{ $log->ringkasan() }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-medium text-teks">{{ $log->user?->name ?? 'Sistem' }}</span>
                                        @if ($log->user?->role)
                                            <span class="px-2 py-0.5 rounded-full bg-kertas border border-garis text-[11px] font-semibold text-tinta">{{ $log->user->role->label() }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-teks-redup mt-0.5">
                                        {{ $log->user?->username ?? '—' }}
                                        @if ($log->ip_address)
                                            · <span class="tabular-nums">{{ $log->ip_address }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if (! empty($detail))
                                        <button type="button" @click="buka = !buka" class="text-xs font-semibold text-tinta hover:underline cursor-pointer whitespace-nowrap">
                                            <span x-show="!buka">Lihat rincian ({{ count($detail) }})</span>
                                            <span x-show="buka" x-cloak>Tutup rincian</span>
                                        </button>
                                        <div x-show="buka" x-cloak class="mt-2 rounded-[10px] border border-garis bg-kertas p-3 space-y-1.5 text-xs max-w-md">
                                            @foreach ($detail as $item)
                                                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                                    <span class="font-semibold text-teks-redup">{{ $item['label'] }}:</span>
                                                    @if ($item['lama'] !== null && $item['baru'] !== null)
                                                        <span class="px-1.5 py-0.5 rounded bg-bahaya-lembut text-bahaya line-through">{{ $item['lama'] }}</span>
                                                        <span class="text-teks-redup">→</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-sukses-lembut text-sukses font-medium">{{ $item['baru'] }}</span>
                                                    @elseif ($item['baru'] !== null)
                                                        <span class="text-teks font-medium">{{ $item['baru'] }}</span>
                                                    @else
                                                        <span class="text-bahaya">{{ $item['lama'] }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-teks-redup">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-garis">{{ $logs->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
