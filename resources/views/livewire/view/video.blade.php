<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use App\Models\Video;

new
#[Layout('components.layouts.landing')]
#[Title('Video Tutorial - PPG Kediri Barat')]
class extends Component {

    #[Url]
    public $search = '';

    #[Url]
    public $category = '';

    #[Computed]
    public function categories()
    {
        return Video::select('category')
            ->distinct()
            ->whereNotNull('category')
            ->orderBy('category', 'asc')
            ->pluck('category');
    }

    #[Computed]
    public function videos()
    {
        return Video::query()
            ->when($this->search, function($q) {
                $q->where(function($sub) {
                    $sub->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('description', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->category, function($q) {
                $q->where('category', $this->category);
            })
            ->orderBy('published_at', 'desc')
            ->paginate(12);
    }

    public function setCategory($cat)
    {
        $this->category = $cat;
    }
}; ?>

<div>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[20%] left-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Media</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Video Pembelajaran</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Kumpulan video panduan, materi pembelajaran, dan 29 Karakter Luhur.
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
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            {{-- Filter Kategori --}}
            <div class="mb-10 relative">
                <div class="flex overflow-x-auto flex-nowrap gap-3 pb-2 no-scrollbar mask-linear-fade justify-start md:justify-center">
                    <button wire:click="setCategory('')" class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border {{ $category === '' ? 'bg-primary text-white border-primary shadow-md shadow-primary/20' : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary hover:text-primary' }}">Semua</button>
                    @foreach($this->categories as $cat)
                        <button wire:click="setCategory('{{ $cat }}')" class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border {{ $category === $cat ? 'bg-primary text-white border-primary shadow-md shadow-primary/20' : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary hover:text-primary' }}">{{ $cat }}</button>
                    @endforeach
                </div>
            </div>

            {{-- GRID VIDEO OPTIMIZED --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @forelse($this->videos() as $video)
                    <div class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:border-primary/50 transition-all duration-300 group flex flex-col h-full animate-fade-in-up">

                        {{-- CONTAINER VIDEO DENGAN ALPINE.JS --}}
                        {{-- x-data: playing=false artinya default menampilkan gambar --}}
                        <div x-data="{ playing: false }" class="relative w-full aspect-video bg-black group cursor-pointer overflow-hidden">
                            @php
                                $rawUrl = trim($video->url);
                                $videoId = null;
                                // Regex yang sudah diperbaiki untuk menangkap ID
                                $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i';
                                if (preg_match($pattern, $rawUrl, $matches)) {
                                    $videoId = $matches[1];
                                }
                            @endphp

                            @if($videoId)
                                {{-- 1. STATE BELUM DIPUTAR (TAMPILKAN GAMBAR THUMBNAIL) --}}
                                <div x-show="!playing" @click="playing = true" class="absolute inset-0 z-10 flex items-center justify-center">
                                    {{-- Thumbnail Gambar dari Server YouTube (High Quality) --}}
                                    <img src="https://i.ytimg.com/vi/{{ $videoId }}/hqdefault.jpg"
                                         class="absolute inset-0 w-full h-full object-cover opacity-90 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500"
                                         alt="{{ $video->title }}" loading="lazy">

                                    {{-- Tombol Play Custom --}}
                                    <div class="relative z-20 w-14 h-14 bg-red-600 rounded-full flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white ml-1" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                    </div>
                                    <div class="absolute inset-0 bg-black/10 group-hover:bg-transparent transition-colors"></div>
                                </div>

                                {{-- 2. STATE DIPUTAR (LOAD IFRAME ASLI) --}}
                                {{-- Menggunakan <template> agar iframe TIDAK DI-RENDER browser sebelum diklik --}}
                                <template x-if="playing">
                                    <iframe
                                        src="https://www.youtube.com/embed/{{ $videoId }}?autoplay=1"
                                        title="{{ $video->title }}"
                                        frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowfullscreen
                                        class="absolute top-0 left-0 w-full h-full"
                                    ></iframe>
                                </template>
                            @else
                                {{-- Fallback Error --}}
                                <div class="absolute inset-0 flex flex-col items-center justify-center bg-zinc-100 text-zinc-400">
                                    <span class="text-xs">Video tidak valid</span>
                                </div>
                            @endif
                        </div>

                        <div class="p-6 flex flex-col flex-grow">
                            <div class="flex justify-between items-start mb-3">
                                <button wire:click="setCategory('{{ $video->category }}')" class="inline-block px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-primary/10 text-primary hover:bg-primary hover:text-white transition-colors">
                                    {{ $video->category }}
                                </button>
                                <span class="text-xs text-zinc-400">
                                    {{ $video->published_at->format('d M Y') }}
                                </span>
                            </div>
                            <h3 class="text-lg font-bold text-zinc-700 mb-2 line-clamp-2 group-hover:text-primary transition-colors">
                                {{ $video->title }}
                            </h3>
                            <p class="text-sm text-zinc-500 line-clamp-3 mb-4 flex-grow">
                                {{ $video->description }}
                            </p>
                            <div class="pt-4 border-t border-zinc-200 mt-auto">
                                <a href="{{ $video->url }}" target="_blank" class="text-sm font-semibold text-zinc-700 group-hover:text-primary flex items-center gap-2">
                                    Buka di YouTube
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-20 text-zinc-500">
                        Tidak ada video ditemukan.
                    </div>
                @endforelse
            </div>

            @if (method_exists($this->videos(), 'links'))
                <div class="mt-8 flex justify-center">
                    {{ $this->videos()->links('vendor.pagination.tailwind') }}
                </div>
            @endif

        </div>
    </section>
</div>
