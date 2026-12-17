@props(['suggestUrl'])

<div
    x-data="{
        buka: false,
        q: '',
        hasil: [],
        memuat: false,
        timer: null,
        bukaModal() {
            this.buka = true;
            this.$nextTick(() => this.$refs.inputCari?.focus());
        },
        cari() {
            clearTimeout(this.timer);
            const teks = this.q.trim();
            if (teks.length < 2) {
                this.hasil = [];
                this.memuat = false;
                return;
            }
            this.memuat = true;
            this.timer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ $suggestUrl }}?q=' + encodeURIComponent(teks), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.hasil = data.items || [];
                    }
                } catch (e) {
                    this.hasil = [];
                } finally {
                    this.memuat = false;
                }
            }, 220);
        }
    }"
    @buka-cari-siswa.window="bukaModal()"
    @keydown.window="if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); bukaModal(); }"
    @keydown.escape.window="buka = false"
>
    <div
        x-show="buka"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center pt-14 sm:pt-20 px-4 bg-teks/50 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-label="Pencarian siswa cepat"
    >
        <div @click.outside="buka = false" class="w-full max-w-xl rounded-[16px] border border-garis bg-permukaan shadow-2xl overflow-hidden">
            <div class="flex items-center gap-3 px-4 py-3 border-b border-garis">
                <svg class="h-5 w-5 text-teks-redup shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input
                    x-ref="inputCari"
                    type="search"
                    x-model="q"
                    @input="cari()"
                    placeholder="Ketik nama siswa, NIS, atau NISN (min. 2 karakter)..."
                    class="flex-1 min-h-[40px] bg-transparent border-0 focus:outline-none focus:ring-0 text-base sm:text-sm text-teks"
                >
                <button type="button" @click="buka = false" aria-label="Tutup pencarian" class="h-8 w-8 rounded-[10px] inline-flex items-center justify-center text-teks-redup hover:bg-kertas cursor-pointer">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="max-h-[60vh] overflow-y-auto divide-y divide-garis">
                <template x-if="memuat">
                    <div class="px-5 py-8 text-center text-sm text-teks-redup">Mencari siswa...</div>
                </template>

                <template x-if="!memuat && q.trim().length < 2">
                    <div class="px-5 py-8 text-center text-xs text-teks-redup">
                        Cari siswa berdasarkan nama, NIS, atau NISN untuk langsung melihat profil nilai semester 1–6, peringkat, status SNBP, dan unduh transkrip PDF.
                    </div>
                </template>

                <template x-if="!memuat && q.trim().length >= 2 && hasil.length === 0">
                    <div class="px-5 py-8 text-center text-sm text-teks-redup">
                        Tidak ditemukan siswa yang cocok dengan "<span class="font-semibold text-teks" x-text="q.trim()"></span>".
                    </div>
                </template>

                <template x-for="item in hasil" :key="item.id">
                    <div class="px-4 py-3 hover:bg-kertas/60 flex items-center justify-between gap-3">
                        <a :href="item.url" class="flex-1 min-w-0">
                            <p class="font-semibold text-sm text-teks truncate" x-text="item.nama"></p>
                            <p class="text-xs text-teks-redup tabular-nums truncate">
                                <span x-text="item.nis"></span>
                                · <span x-text="item.kelas"></span>
                                · <span x-text="item.jurusan"></span>
                                · <span x-text="item.status"></span>
                            </p>
                        </a>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="item.transkrip_url" class="min-h-[34px] px-2.5 inline-flex items-center rounded-[10px] border border-garis bg-permukaan text-xs font-semibold text-tinta hover:bg-kertas">
                                PDF
                            </a>
                            <a :href="item.url" class="min-h-[34px] px-2.5 inline-flex items-center rounded-[10px] bg-tinta text-xs font-semibold text-white hover:bg-tinta-gelap">
                                Profil
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
