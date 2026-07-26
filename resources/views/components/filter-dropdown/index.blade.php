@props([
    'label' => 'Filter',
    'active' => false,
    'count' => null,
    'applyAction' => 'applyFilters',
    'resetAction' => 'resetFilters',
    'align' => 'end',
    'panelClass' => 'w-72',
])

{{--
    Komponen dropdown filter generik (tanpa Flux).
    - Klik trigger -> buka panel berisi $slot (isi: <x-filter-dropdown.group> + <x-filter-dropdown.checkbox>).
    - Semua checkbox di dalam panel bersifat "deferred" (wire:model biasa, tanpa .live), jadi
      tidak ada request per-klik. Baru dikirim & di-apply sekaligus lewat $applyAction, dipicu saat:
        a) tombol "Terapkan Filter" diklik, atau
        b) panel ditutup lewat klik di luar / tombol Escape (meniru perilaku x-on:close Flux dropdown).
    - Tombol "Reset Filter" memanggil $resetAction dan menutup panel tanpa memicu $applyAction lagi.
--}}
<div
    x-data="{ open: false }"
    @keydown.escape.window="if (open) { open = false; $wire.{{ $applyAction }}() }"
    @click.outside="if (open) { open = false; $wire.{{ $applyAction }}() }"
    class="relative"
>
    <button
        type="button"
        @click="open = !open"
        class="min-h-11 w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-200 shadow-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 transition"
    >
        {{-- icon: funnel --}}
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4 shrink-0">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5l-6.5 7.6v5.4l-3.5 1.75v-7.15l-6.5-7.6z" />
        </svg>

        <span>{{ $label }}</span>

        @if ($active)
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-primary text-white text-xs font-semibold leading-none">
                {{ $count }}
            </span>
        @endif

        {{-- icon: chevron-down --}}
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            class="size-4 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute {{ $align === 'end' ? 'right-0' : 'left-0' }} top-full z-30 mt-2 {{ $panelClass }} max-w-[90vw] rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-lg"
        style="display: none;"
    >
        <div class="flex items-center justify-between border-b border-zinc-100 dark:border-zinc-800 px-4 py-3">
            <h4 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Filter Data</h4>

            @if ($active)
                <button
                    type="button"
                    wire:click="{{ $resetAction }}"
                    @click="open = false"
                    class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    Reset Filter
                </button>
            @endif
        </div>

        <div class="max-h-[60vh] overflow-y-auto px-4 py-2">
            {{ $slot }}
        </div>

        <div class="border-t border-zinc-100 dark:border-zinc-800 px-4 py-3">
            <button
                type="button"
                wire:click="{{ $applyAction }}"
                @click="open = false"
                class="min-h-11 w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                Terapkan Filter
            </button>
        </div>
    </div>
</div>
