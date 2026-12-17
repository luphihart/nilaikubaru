<x-layouts.guest title="Ganti Kata Sandi">
    <div class="rounded-[20px] border border-garis bg-permukaan p-6 sm:p-8">
        <div class="mb-6">
            <div class="flex items-center gap-2.5 mb-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-tinta text-kunyit">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V7a4 4 0 018 0v4"/></svg>
                </div>
                <span class="text-xs font-semibold text-teks-redup">Keamanan akun</span>
            </div>
            <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Ganti kata sandi</h1>
            <p class="mt-1.5 text-sm text-teks-redup leading-relaxed">
                Halo, <span class="font-semibold text-teks">{{ auth()->user()->name }}</span>.
                @if (auth()->user()->must_change_password)
                    Demi keamanan, ganti kata sandi awal sebelum menggunakan aplikasi.
                @else
                    Masukkan kata sandi saat ini dan kata sandi baru minimal 8 karakter.
                @endif
            </p>
        </div>

        <x-toast />

        <form method="POST" action="{{ route('password.ganti.simpan') }}" class="space-y-4">
            @csrf

            <div x-data="{ lihat: false }">
                <label for="password_lama" class="block text-sm font-medium text-teks mb-1.5">Kata sandi saat ini</label>
                <div class="relative">
                    <input
                        id="password_lama"
                        name="password_lama"
                        :type="lihat ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        class="w-full min-h-[48px] rounded-[10px] border border-garis bg-permukaan pl-3.5 pr-12 text-base text-teks"
                    >
                    <button
                        type="button"
                        @click="lihat = !lihat"
                        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        class="absolute inset-y-0 right-0 flex items-center justify-center w-12 text-teks-redup hover:text-teks cursor-pointer"
                    >
                        <svg x-show="!lihat" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="lihat" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.87c6 0 9.75 7.13 9.75 7.13a18.2 18.2 0 01-3.16 4.19M6.61 6.61A17.7 17.7 0 002.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 004.12-.88"/></svg>
                    </button>
                </div>
                @error('password_lama')
                    <p class="mt-1.5 text-sm text-bahaya">{{ $message }}</p>
                @enderror
            </div>

            <div x-data="{ lihat: false }">
                <label for="password" class="block text-sm font-medium text-teks mb-1.5">Kata sandi baru</label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="lihat ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="w-full min-h-[48px] rounded-[10px] border border-garis bg-permukaan pl-3.5 pr-12 text-base text-teks placeholder:text-teks-redup/60"
                    >
                    <button
                        type="button"
                        @click="lihat = !lihat"
                        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        class="absolute inset-y-0 right-0 flex items-center justify-center w-12 text-teks-redup hover:text-teks cursor-pointer"
                    >
                        <svg x-show="!lihat" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="lihat" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.87c6 0 9.75 7.13 9.75 7.13a18.2 18.2 0 01-3.16 4.19M6.61 6.61A17.7 17.7 0 002.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 004.12-.88"/></svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-sm text-bahaya">{{ $message }}</p>
                @enderror
            </div>

            <div x-data="{ lihat: false }">
                <label for="password_confirmation" class="block text-sm font-medium text-teks mb-1.5">Ulangi kata sandi baru</label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="lihat ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="w-full min-h-[48px] rounded-[10px] border border-garis bg-permukaan pl-3.5 pr-12 text-base text-teks"
                    >
                    <button
                        type="button"
                        @click="lihat = !lihat"
                        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        class="absolute inset-y-0 right-0 flex items-center justify-center w-12 text-teks-redup hover:text-teks cursor-pointer"
                    >
                        <svg x-show="!lihat" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="lihat" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.87c6 0 9.75 7.13 9.75 7.13a18.2 18.2 0 01-3.16 4.19M6.61 6.61A17.7 17.7 0 002.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 004.12-.88"/></svg>
                    </button>
                </div>
            </div>

            <x-tombol type="submit" class="w-full min-h-[48px]">
                Simpan kata sandi
            </x-tombol>
        </form>

        <div class="mt-5 pt-4 border-t border-garis flex items-center justify-between text-sm">
            <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="min-h-[44px] inline-flex items-center gap-1.5 text-tinta font-medium hover:underline">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.5 10h-11m4.5-4.5L4.5 10 9 14.5"/></svg>
                <span>Kembali</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-[44px] inline-flex items-center text-bahaya hover:underline font-medium cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
