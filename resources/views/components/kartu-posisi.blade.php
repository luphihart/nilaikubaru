@props([
    'judul' => 'Peringkat',
    'peringkat' => null,
    'total' => 0,
    'rataRata' => null,
    'selisih' => null,
    'belumLengkap' => false,
])

@php
    $tigaBesar = ! $belumLengkap && $peringkat !== null && $peringkat >= 1 && $peringkat <= 3;
    $latar = $tigaBesar
        ? 'bg-gradient-to-br from-kunyit-lembut/85 via-kunyit-lembut/40 to-permukaan border-kunyit/60 shadow-sm'
        : 'bg-permukaan border-garis';
@endphp

<div {{ $attributes->merge(['class' => "rounded-[20px] border p-5 sm:p-6 transition-all duration-200 {$latar}"]) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-medium text-teks-redup">{{ $judul }}</p>
        @if ($tigaBesar)
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-kunyit text-teks leading-none">
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.2 3.68a1 1 0 00.95.69h3.87c.97 0 1.37 1.24.59 1.81l-3.13 2.27a1 1 0 00-.36 1.12l1.2 3.68c.3.92-.76 1.69-1.54 1.12l-3.13-2.27a1 1 0 00-1.18 0l-3.13 2.27c-.78.57-1.84-.2-1.54-1.12l1.2-3.68a1 1 0 00-.36-1.12L2.44 9.11c-.78-.57-.38-1.81.59-1.81H6.9a1 1 0 00.95-.69l1.2-3.68z"/></svg>
                <span>3 besar</span>
            </span>
        @elseif ($belumLengkap)
            <x-badge-status status="belum_lengkap" teks="Nilai belum lengkap" />
        @endif
    </div>

    @if ($belumLengkap || $peringkat === null)
        <div class="mt-4">
            <p class="font-judul text-4xl font-bold text-teks-redup tabular-nums">—</p>
            <p class="mt-2 text-xs text-teks-redup leading-relaxed">Peringkat akan tampil setelah seluruh nilai mapel semester ini lengkap.</p>
        </div>
    @else
        <div
            class="mt-4 flex items-baseline gap-3.5"
            x-data="{
                target: {{ (int) $peringkat }},
                tampil: {{ (int) $peringkat }},
                init() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || this.target <= 1) return;
                    this.tampil = 1;
                    const langkah = Math.max(1, Math.ceil(this.target / 12));
                    const timer = setInterval(() => {
                        this.tampil = Math.min(this.target, this.tampil + langkah);
                        if (this.tampil >= this.target) clearInterval(timer);
                    }, 22);
                }
            }"
        >
            <div>
                <div class="font-judul text-[52px] sm:text-[68px] leading-none font-bold text-tinta tabular-nums" x-text="tampil">
                    {{ $peringkat }}
                </div>
                <div class="mt-2.5 h-1 w-11 rounded-full bg-kunyit" aria-hidden="true"></div>
            </div>
            <p class="text-sm sm:text-base text-teks-redup tabular-nums">
                dari <span class="font-semibold text-teks">{{ $total }}</span> siswa
            </p>
        </div>

        @if ($rataRata !== null || $selisih !== null)
            <div class="mt-5 pt-3.5 border-t border-garis/80 flex flex-wrap items-center justify-between gap-2 text-sm">
                @if ($rataRata !== null)
                    <span class="text-teks-redup tabular-nums">
                        Rata-rata <strong class="text-teks font-semibold">{{ number_format((float) $rataRata, 2, ',', '.') }}</strong>
                    </span>
                @endif

                @if ($selisih !== null)
                    @if ($selisih > 0)
                        <span class="inline-flex items-center gap-1 font-semibold text-sukses">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 4a.75.75 0 01.53.22l4.5 4.5a.75.75 0 11-1.06 1.06l-3.22-3.22v8.69a.75.75 0 01-1.5 0V6.56L6.03 9.78a.75.75 0 01-1.06-1.06l4.5-4.5A.75.75 0 0110 4z" clip-rule="evenodd"/></svg>
                            <span>naik {{ $selisih }}</span>
                        </span>
                    @elseif ($selisih < 0)
                        <span class="inline-flex items-center gap-1 font-semibold text-peringatan">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 16a.75.75 0 01-.53-.22l-4.5-4.5a.75.75 0 111.06-1.06l3.22 3.22V4.75a.75.75 0 011.5 0v8.69l3.22-3.22a.75.75 0 111.06 1.06l-4.5 4.5A.75.75 0 0110 16z" clip-rule="evenodd"/></svg>
                            <span>turun {{ abs($selisih) }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 font-medium text-teks-redup">
                            <span class="h-1.5 w-1.5 rounded-full bg-teks-redup" aria-hidden="true"></span>
                            <span>tetap</span>
                        </span>
                    @endif
                @endif
            </div>
        @endif
    @endif
</div>
