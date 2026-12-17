<div
    x-data="{
        buka: false,
        formTarget: null,
        judul: 'Konfirmasi tindakan',
        pesan: '',
        labelYa: 'Ya, lanjutkan',
        jenis: 'bahaya',
        tampilkan(detail) {
            this.formTarget = detail.form;
            this.judul = detail.judul || 'Konfirmasi tindakan';
            this.pesan = detail.pesan || '';
            this.labelYa = detail.labelYa || 'Ya, lanjutkan';
            this.jenis = detail.jenis || 'bahaya';
            this.buka = true;
            this.$nextTick(() => this.$refs.tombolBatal?.focus());
        },
        tutup() {
            this.buka = false;
            this.formTarget = null;
        },
        lanjutkan() {
            const target = this.formTarget;
            this.buka = false;
            this.formTarget = null;
            if (target) {
                target.dataset.terkonfirmasi = '1';
                target.requestSubmit();
            }
        }
    }"
    @konfirmasi-aksi.window="tampilkan($event.detail)"
    @keydown.escape.window="if (buka) tutup()"
    x-show="buka"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="judul-dialog-konfirmasi"
>
    <div
        class="fixed inset-0 bg-teks/45 backdrop-blur-[2px]"
        x-show="buka"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="tutup()"
    ></div>

    <div
        class="relative z-10 w-full max-w-md rounded-[16px] border border-garis bg-permukaan p-5 sm:p-6 shadow-2xl"
        x-show="buka"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
    >
        <div class="flex items-start gap-3">
            <span
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px]"
                :class="jenis === 'bahaya' ? 'bg-bahaya-lembut text-bahaya' : 'bg-tinta/10 text-tinta'"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="judul-dialog-konfirmasi" class="font-judul text-lg font-semibold text-teks" x-text="judul"></h2>
                <p class="mt-1.5 text-sm text-teks-redup leading-relaxed" x-text="pesan"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <x-tombol type="button" jenis="sekunder" x-ref="tombolBatal" @click="tutup()" class="w-full sm:w-auto">
                Batal
            </x-tombol>
            <button
                type="button"
                @click="lanjutkan()"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[42px] px-4 py-2.5 text-sm sm:text-base font-medium rounded-[10px] text-white shadow-xs transition-all duration-150 cursor-pointer active:scale-[0.98] w-full sm:w-auto"
                :class="jenis === 'bahaya' ? 'bg-bahaya hover:bg-bahaya/90' : 'bg-tinta hover:bg-tinta-gelap'"
                x-text="labelYa"
            ></button>
        </div>
    </div>
</div>
