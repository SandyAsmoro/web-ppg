<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use App\Models\Video;

new #[Layout('components.layouts.landing')] #[Title('Video Tutorial - PPG Kediri Barat')] class extends Component {
    #[Url]
    public $search = '';

    // 1. Tambahkan State untuk Category
    #[Url]
    public $category = '';

    // 2. Ambil daftar kategori unik yang ada di database
    #[Computed]
    public function categories()
    {
        // Mengambil kategori unik dari tabel videos
        // Pastikan kolom 'category' ada di tabel videos Anda
        return Video::select('category')->distinct()->whereNotNull('category')->orderBy('category', 'asc')->pluck('category');
    }

    // 3. Update query untuk memfilter berdasarkan search DAN category
    #[Computed]
    public function videos()
    {
        return Video::query()
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('title', 'like', '%' . $this->search . '%')->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->category, function ($q) {
                $q->where('category', $this->category);
            })
            ->orderBy('published_at', 'desc')
            ->paginate(12);
    }

    // 4. Fungsi untuk mengubah kategori saat tombol diklik
    public function setCategory($cat)
    {
        $this->category = $cat;
        // Opsional: Reset search saat ganti kategori agar hasil lebih relevan
        // $this->search = '';
    }
}; ?>

<div>
    {{-- Custom CSS untuk menyembunyikan scrollbar tapi tetap bisa di-scroll --}}
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute bottom-[20%] left-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Media</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Video Pembelajaran</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Kumpulan video panduan, materi pembelajaran, dan 29 Karakter Luhur. <br>
                Temukan wawasan baru melalui konten video yang informatif dan menarik.
            </p>
        </div>
    </div>

    {{-- Section Content --}}
    <section class="py-12 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- Search Bar --}}
            <div class="max-w-xl mx-auto mb-8 relative">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul video..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            {{-- FILTER KATEGORI (HORIZONTAL SCROLL) --}}
            <div class="mb-10 relative">
                <div
                    class="flex overflow-x-auto flex-nowrap gap-3 pb-2 no-scrollbar mask-linear-fade justify-start md:justify-center">

                    {{-- Tombol "Semua" --}}
                    <button wire:click="setCategory('')"
                        class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border
                        {{ $category === ''
                            ? 'bg-primary text-white border-primary shadow-md shadow-primary/20'
                            : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary hover:text-primary' }}">
                        Semua
                    </button>

                    {{-- Loop Kategori dari Database --}}
                    @foreach ($this->categories as $cat)
                        <button wire:click="setCategory('{{ $cat }}')"
                            class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border
                            {{ $category === $cat
                                ? 'bg-primary text-white border-primary shadow-md shadow-primary/20'
                                : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary hover:text-primary' }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>

                <div
                    class="absolute right-0 top-0 h-full w-12 bg-gradient-to-l from-zinc-50 to-transparent pointer-events-none md:hidden">
                </div>
            </div>

            {{-- Grid Video --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @forelse($this->videos() as $video)
                    <div
                        class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:border-primary/50 transition-all duration-300 group flex flex-col h-full animate-fade-in-up">

                        <div class="relative w-full aspect-video bg-black">
                            @php
                                // 1. Bersihkan URL dari spasi
                                $rawUrl = trim($video->url);
                                $videoId = null;

                                // 2. Regex Satu Pintu (Menangkap semua format: shorts, youtu.be, watch?v, embed, m.youtube)
                                // Pola ini mencari 11 karakter ID video setelah pattern tertentu
                                $pattern =
                                    '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i';

                                if (preg_match($pattern, $rawUrl, $matches)) {
                                    $videoId = $matches[1];
                                }
                            @endphp

                            @if ($videoId)
                                {{-- JIKA ID DITEMUKAN: Tampilkan Iframe --}}
                                <iframe src="https://www.youtube.com/embed/{{ $videoId }}"
                                    title="{{ $video->title }}" frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen referrerpolicy="strict-origin-when-cross-origin"
                                    class="absolute top-0 left-0 w-full h-full"></iframe>
                            @else
                                {{-- JIKA LINK RUSAK/ID TIDAK KETEMU: Tampilkan Placeholder Error (Agar tidak error 500/Broken Image) --}}
                                <div
                                    class="absolute inset-0 flex flex-col items-center justify-center bg-zinc-100 text-zinc-400 p-4 text-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="size-10 mb-2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                    </svg>
                                    <span class="text-xs font-medium">Video tidak dapat dimuat.</span>
                                    <span class="text-[10px]">URL tidak valid.</span>
                                </div>
                            @endif
                        </div>

                        <div class="p-6 flex flex-col flex-grow">
                            <div class="flex justify-between items-start mb-3">
                                {{-- Klik kategori di card juga akan memfilter --}}
                                <button wire:click="setCategory('{{ $video->category }}')"
                                    class="inline-block px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-primary/10 text-primary hover:bg-primary hover:text-white transition-colors">
                                    {{ $video->category }}
                                </button>
                                <span class="text-xs text-zinc-400 flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ $video->published_at->format('d M Y') }}
                                </span>
                            </div>

                            <h3
                                class="text-lg font-bold text-zinc-700 mb-2 line-clamp-2 group-hover:text-primary transition-colors">
                                {{ $video->title }}
                            </h3>

                            <p class="text-sm text-zinc-500 line-clamp-3 mb-4 flex-grow">
                                {{ $video->description }}
                            </p>

                            <div class="pt-4 border-t border-zinc-200 mt-auto">
                                <a href="{{ $video->url }}" target="_blank"
                                    class="text-sm font-semibold text-zinc-700 group-hover:text-primary flex items-center gap-2 transition-colors">
                                    Tonton di YouTube
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-20">
                        <div
                            class="inline-flex justify-center items-center w-20 h-20 bg-zinc-100 rounded-full text-zinc-400 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-zinc-700">Tidak ada video ditemukan</h3>
                        <p class="text-zinc-500">
                            @if ($this->category)
                                Tidak ada video di kategori <strong>{{ $this->category }}</strong>.
                                <button wire:click="setCategory('')" class="text-primary hover:underline">Lihat
                                    semua</button>
                            @else
                                Coba gunakan kata kunci lain.
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if (method_exists($this->videos(), 'links'))
                <div class="mt-8 flex justify-center">
                    {{ $this->videos()->links('vendor.pagination.tailwind') }}
                </div>
            @endif

        </div>
    </section>
</div>
