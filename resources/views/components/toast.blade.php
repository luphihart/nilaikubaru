@if (session('sukses') || session('error') || session('info'))
    @php
        $tipe = session('error') ? 'error' : (session('info') ? 'info' : 'sukses');
        $pesan = session('error') ?? session('info') ?? session('sukses');
        $gaya = match ($tipe) {
            'error' => 'bg-bahaya-lembut text-bahaya border-bahaya/30',
            'info' => 'bg-info-lembut text-info border-info/30',
            default => 'bg-sukses-lembut text-sukses border-sukses/30',
        };
    @endphp
    <div
        x-data="{ tampil: true }"
        x-show="tampil"
        x-init="setTimeout(() => tampil = false, 4500)"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="status"
        aria-live="polite"
        class="fixed top-16 sm:top-5 inset-x-4 sm:inset-x-auto sm:right-5 sm:w-full sm:max-w-md z-50 flex items-start justify-between gap-3 rounded-[16px] border px-4 py-3.5 text-sm font-medium shadow-lg {{ $gaya }}"
    >
        <div class="flex items-start gap-2.5 min-w-0">
            @if ($tipe === 'error')
                <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M7.5 7.5l5 5m0-5l-5 5"/></svg>
            @elseif ($tipe === 'info')
                <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" d="M10 9v4.5m0-7h.01"/></svg>
            @else
                <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.8 10.2l2.2 2.3 4.3-4.6"/></svg>
            @endif
            <span class="leading-relaxed">{{ $pesan }}</span>
        </div>
        <button
            type="button"
            @click="tampil = false"
            aria-label="Tutup pemberitahuan"
            class="min-h-[36px] min-w-[36px] -mr-1.5 -mt-1 inline-flex items-center justify-center rounded-[10px] opacity-75 hover:opacity-100 cursor-pointer shrink-0"
        >
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l8 8m0-8l-8 8"/></svg>
        </button>
    </div>
@endif
