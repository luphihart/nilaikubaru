<x-layouts.guest title="Masuk" :wide="true">
    <div class="rounded-[20px] border border-garis/90 bg-permukaan overflow-hidden grid lg:grid-cols-12 shadow-lg">
        {{-- Panel Kiri: Identitas & Ringkasan (tampil penuh di desktop, ringkas di HP) --}}
        <div class="lg:col-span-5 bg-tinta text-white pola-grid-tinta p-6 sm:p-8 lg:p-9 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3">
                    @if ($pengaturanSekolah->logoUrl())
                        <img src="{{ $pengaturanSekolah->logoUrl() }}" alt="Logo {{ $pengaturanSekolah->nama_sekolah }}" class="h-11 w-11 rounded-[10px] bg-white p-1 object-contain shrink-0">
                    @else
                        <div class="flex h-11 w-11 items-center justify-center rounded-[10px] bg-kunyit text-teks font-judul text-xl font-bold shrink-0">
                            N
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="font-judul text-lg font-bold leading-tight">Nilaiku</p>
                        <p class="text-xs text-white/85 font-medium leading-tight mt-0.5">{{ $pengaturanSekolah->nama_sekolah }}</p>
                    </div>
                </div>

                <div class="mt-6 lg:mt-10">
                    <div class="h-1 w-10 rounded-full bg-kunyit mb-4" aria-hidden="true"></div>
                    <h2 class="font-judul text-2xl sm:text-[26px] font-bold leading-snug">
                        Papan nilai &amp; peringkat yang transparan.
                    </h2>
                    <p class="mt-2.5 text-sm text-white/80 leading-relaxed">
                        Pantau perkembangan nilai semester 1–6, posisi peringkat kelas dan jurusan, serta pendaftaran eligible SNBP secara mandiri.
                    </p>
                </div>
            </div>

            <ul class="hidden lg:block mt-10 space-y-3 pt-6 border-t border-white/15 text-sm text-white/85">
                <li class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-kunyit">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.5 3.5L15 7"/></svg>
                    </span>
                    <span>Nilai mapel semester 1–5 &amp; nilai PKL</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-kunyit">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.5 3.5L15 7"/></svg>
                    </span>
                    <span>Peringkat kelas &amp; paralel jurusan otomatis</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-kunyit">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.5 3.5L15 7"/></svg>
                    </span>
                    <span>Pendaftaran eligible SNBP mandiri &amp; adil</span>
                </li>
            </ul>
        </div>

        {{-- Panel Kanan: Formulir Masuk --}}
        <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <h1 class="font-judul text-2xl sm:text-3xl font-bold text-teks">Masuk ke akun</h1>
                <p class="mt-1 text-sm text-teks-redup">Masukkan username dan kata sandi Anda untuk melanjutkan.</p>
            </div>

            <x-toast />

            <form method="POST" action="{{ route('login.proses') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-medium text-teks mb-1.5">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan NIS atau username"
                        class="w-full min-h-[48px] rounded-[10px] border border-garis bg-permukaan px-3.5 text-base text-teks placeholder:text-teks-redup/60"
                    >
                    @error('username')
                        <p class="mt-1.5 text-sm text-bahaya">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ lihat: false }">
                    <label for="password" class="block text-sm font-medium text-teks mb-1.5">Kata sandi</label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            :type="lihat ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full min-h-[48px] rounded-[10px] border border-garis bg-permukaan pl-3.5 pr-12 text-base text-teks placeholder:text-teks-redup/60"
                        >
                        <button
                            type="button"
                            @click="lihat = !lihat"
                            :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="absolute inset-y-0 right-0 flex items-center justify-center w-12 text-teks-redup hover:text-teks cursor-pointer"
                        >
                            <svg x-show="!lihat" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="lihat" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.87c6 0 9.75 7.13 9.75 7.13a18.2 18.2 0 01-3.16 4.19M6.61 6.61A17.7 17.7 0 002.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 004.12-.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-sm text-bahaya">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <label for="remember" class="inline-flex items-center gap-2 text-sm text-teks-redup cursor-pointer">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            class="h-4 w-4 rounded border-garis text-tinta"
                        >
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <div class="pt-1">
                    <x-tombol type="submit" class="w-full min-h-[48px]">
                        <span>Masuk</span>
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5"/></svg>
                    </x-tombol>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-garis flex flex-wrap items-center justify-between gap-2 text-xs text-teks-redup leading-relaxed">
                <p>Lupa kata sandi atau akun belum aktif? Hubungi admin sekolah untuk bantuan reset kata sandi.</p>
                <span class="font-medium text-teks-redup/80 tabular-nums shrink-0">Nilaiku v{{ config('app.version') }}</span>
            </div>
        </div>
    </div>
</x-layouts.guest>
