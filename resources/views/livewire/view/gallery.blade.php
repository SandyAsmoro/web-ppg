<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\Gallery;

use Livewire\Attributes\Url;

new #[Layout('components.layouts.landing')] #[Title('Galeri Kegiatan - PPG Kediri Barat')] class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    public $filter = 'all';

    public function setFilter($category)
    {
        $this->filter = $category;
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        // Query Dasar
        $query = Gallery::with('images')->orderBy('date', 'desc')->orderBy('created_at', 'desc');

        // Terapkan Filter
        if ($this->filter !== 'all') {
            $query->where('category', $this->filter);
        }

        // Terapkan Search
        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        // Hitung total item per kategori
        $counts = [
            'all' => Gallery::count(),
            'kegiatan' => Gallery::where('category', 'kegiatan')->count(),
            'pengajian' => Gallery::where('category', 'pengajian')->count(),
            'sosial' => Gallery::where('category', 'sosial')->count(),
        ];

        return [
            'galleries' => $query->paginate(12),
            'counts' => $counts,
        ];
    }
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute bottom-[10%] left-[30%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Media</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Galeri Kegiatan</h1>
            {{-- Text: zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Galeri visual yang merekam jejak kebersamaan serta semangat <br class="hidden md:block">
                dalam setiap kegiatan positif generus Kediri Barat.
            </p>
        </div>
    </div>

    {{-- Gallery Grid Section: bg-zinc-50 --}}
    <section class="py-12 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- Search Bar --}}
            <div class="max-w-xl mx-auto mb-8 relative">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama galeri..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            {{-- Filter Buttons: Border zinc-200 --}}
            <div class="mb-10 relative">
                <div
                    class="flex overflow-x-auto flex-nowrap gap-3 pb-2 no-scrollbar mask-linear-fade justify-start md:justify-center">
                    @foreach (['all' => 'Semua', 'kegiatan' => 'Kegiatan', 'pengajian' => 'Pengajian', 'sosial' => 'Sosial'] as $key => $label)
                        <button wire:click="setFilter('{{ $key }}')"
                            class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border
                        {{ $filter === $key
                            ? 'bg-primary text-white border-primary shadow-md shadow-blue-500/20'
                            : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary hover:text-primary' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div wire:loading.class="opacity-50 pointer-events-none" class="transition-opacity duration-300">

                @if ($galleries->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-12">
                        @foreach ($galleries as $item)
                            {{-- Card: Border zinc-200 --}}
                            <div wire:key="gallery-item-{{ $item->id }}"
                                class="group relative overflow-hidden rounded-2xl bg-white shadow-sm hover:shadow-xl transition-all duration-500 border border-zinc-200"
                                x-data="{ activeSlide: 0, totalSlides: {{ $item->images->count() }} }">

                                {{-- Image Area --}}
                                {{-- PERBAIKAN 1: Tambahkan wire:ignore di sini --}}
                                <div wire:ignore class="relative aspect-[4/3] overflow-hidden bg-zinc-200">
                                    @if ($item->images->count() > 0)
                                        @foreach ($item->images as $index => $img)
                                            <img src="{{ Storage::url($img->image_path) }}" alt="{{ $item->title }}"
                                                x-show="activeSlide === {{ $index }}"
                                                x-transition:enter="transition ease-out duration-500"
                                                x-transition:enter-start="opacity-0 transform scale-105"
                                                x-transition:enter-end="opacity-100 transform scale-100"
                                                x-transition:leave="transition ease-in duration-300 absolute"
                                                x-transition:leave-start="opacity-100"
                                                x-transition:leave-end="opacity-0"
                                                class="w-full h-full object-cover absolute inset-0">
                                        @endforeach

                                        @if ($item->images->count() > 1)
                                            {{-- PERBAIKAN 2: Ubah z-20 menjadi z-30 pada tombol navigasi --}}
                                            <button
                                                @click.stop="activeSlide = (activeSlide === 0 ? totalSlides - 1 : activeSlide - 1)"
                                                class="absolute left-2 top-1/2 -translate-y-1/2 bg-black/30 hover:bg-black/50 text-white p-1.5 rounded-full backdrop-blur-sm opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-30">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                                                    class="size-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M15.75 19.5 8.25 12l7.5-7.5" />
                                                </svg>
                                            </button>

                                            {{-- PERBAIKAN 2: Ubah z-20 menjadi z-30 pada tombol navigasi --}}
                                            <button
                                                @click.stop="activeSlide = (activeSlide === totalSlides - 1 ? 0 : activeSlide + 1)"
                                                class="absolute right-2 top-1/2 -translate-y-1/2 bg-black/30 hover:bg-black/50 text-white p-1.5 rounded-full backdrop-blur-sm opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-30">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                                                    class="size-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                                </svg>
                                            </button>

                                            {{-- PERBAIKAN 2: Ubah z-20 menjadi z-30 pada indikator --}}
                                            <div
                                                class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-30">
                                                @foreach ($item->images as $index => $img)
                                                    <div class="h-1.5 rounded-full transition-all duration-300 shadow-sm"
                                                        :class="activeSlide === {{ $index }} ? 'w-4 bg-white' :
                                                            'w-1.5 bg-white/50'">
                                                    </div>
                                                @endforeach
                                            </div>

                                            <div
                                                class="absolute top-3 right-3 bg-black/40 p-1 rounded-md backdrop-blur-sm z-30">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                    fill="currentColor" class="size-4 text-white/90">
                                                    <path fill-rule="evenodd"
                                                        d="M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909.47.47a.75.75 0 1 1-1.06 1.06L6.53 8.091a.75.75 0 0 0-1.06 0l-2.97 2.97ZM12 7a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        @endif
                                    @else
                                        {{-- Placeholder Image --}}
                                        <div
                                            class="w-full h-full flex items-center justify-center bg-zinc-100 text-zinc-300">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="size-10">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                            </svg>
                                        </div>
                                    @endif

                                    {{-- Overlay Gradient --}}
                                    <div
                                        class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10 pointer-events-none">
                                    </div>

                                    {{-- Text Container (Tetap z-20, jadi tombol z-30 akan ada di atasnya) --}}
                                    <div
                                        class="absolute bottom-0 left-0 right-0 p-6 translate-y-4 group-hover:translate-y-0 opacity-0 group-hover:opacity-100 transition-all duration-300 z-20 flex flex-col justify-end">
                                        <span
                                            class="inline-block px-2 py-1 bg-primary text-white text-[10px] font-bold uppercase tracking-wider rounded w-fit mb-2">{{ $item->category }}</span>
                                        <h3 class="text-white font-bold text-lg leading-tight mb-1">{{ $item->title }}
                                        </h3>
                                        <p class="text-zinc-300 text-xs">{{ $item->date->format('d F Y') }}</p>
                                    </div>
                                </div>

                                {{-- Content Mobile: Border zinc-200 --}}
                                <div class="p-4 md:hidden border-t border-zinc-200">
                                    <div class="flex items-center justify-between mb-1">
                                        <span
                                            class="text-[10px] font-bold uppercase tracking-wider text-primary bg-blue-50 px-2 py-0.5 rounded">{{ $item->category }}</span>
                                        <span class="text-xs text-zinc-400">{{ $item->date->format('d M Y') }}</span>
                                    </div>
                                    {{-- Title: zinc-700 --}}
                                    <h3 class="font-bold text-zinc-700 leading-tight">{{ $item->title }}</h3>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $galleries->links() }}
                    </div>
                @else
                    {{-- Empty State --}}
                    <div class="text-center py-20 bg-zinc-50 rounded-2xl border border-dashed border-zinc-200">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zinc-100 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor" class="size-8 text-zinc-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                            </svg>
                        </div>
                        <p class="text-zinc-500 text-lg">
                            @if ($search)
                                Tidak ada galeri yang cocok dengan kata kunci "<strong>{{ $search }}</strong>".
                            @else
                                Belum ada dokumentasi untuk kategori
                                <strong>{{ $filter == 'all' ? 'ini' : ucfirst($filter) }}</strong>.
                            @endif
                        </p>
                        @if ($filter !== 'all' || $search)
                            <button wire:click="$set('filter', 'all'); $set('search', '');"
                                class="mt-4 text-primary hover:underline text-sm">Reset Filter</button>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </section>
</div>
