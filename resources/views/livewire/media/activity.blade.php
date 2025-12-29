<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use App\Models\ActivityVideo;

new
#[Layout('components.layouts.landing')]
#[Title('Video Kegiatan (Shorts) - PPG Kediri Barat')]
class extends Component {

    // Menyimpan state filter kategori di URL
    #[Url]
    public $category = '';

    // Mengambil daftar kategori unik dari database untuk tombol filter
    #[Computed]
    public function categories()
    {
        return ActivityVideo::select('category')
            ->distinct()
            ->whereNotNull('category')
            ->orderBy('category', 'asc')
            ->pluck('category');
    }

    // Mengambil data video berdasarkan filter
    #[Computed]
    public function shorts()
    {
        return ActivityVideo::query()
            ->when($this->category, function($q) {
                $q->where('category', $this->category);
            })
            ->orderBy('date', 'desc')
            ->get();
    }

    // Fungsi untuk mengubah kategori aktif
    public function setCategory($cat)
    {
        $this->category = $cat;
    }
}; ?>

<div>
    {{-- CSS Utility untuk hide scrollbar --}}
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[10%] right-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Media</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Video Kegiatan</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Cuplikan momen seru dan inspiratif dari berbagai kegiatan generus dalam format video singkat.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-12 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- FILTER KATEGORI (Horizontal Scroll) --}}
            <div class="mb-10 relative">
                <div class="flex overflow-x-auto flex-nowrap gap-3 pb-2 no-scrollbar mask-linear-fade justify-start md:justify-center">

                    {{-- Tombol "Semua" --}}
                    <button
                        wire:click="setCategory('')"
                        class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border
                        {{ $category === ''
                            ? 'bg-zinc-800 text-white border-zinc-800 shadow-lg shadow-zinc-500/20'
                            : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-400 hover:text-zinc-900'
                        }}">
                        Semua
                    </button>

                    {{-- Loop Kategori --}}
                    @foreach($this->categories as $cat)
                        <button
                            wire:click="setCategory('{{ $cat }}')"
                            class="px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 whitespace-nowrap border
                            {{ $category === $cat
                                ? 'bg-zinc-800 text-white border-zinc-800 shadow-lg shadow-zinc-500/20'
                                : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-400 hover:text-zinc-900'
                            }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>

                {{-- Indikator gradasi untuk mobile (opsional) --}}
                <div class="absolute right-0 top-0 h-full w-12 bg-gradient-to-l from-zinc-50 to-transparent pointer-events-none md:hidden"></div>
            </div>

            {{-- Grid Video Shorts --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                @forelse($this->shorts() as $video)
                    {{-- Card --}}
                    <div class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:border-primary/50 transition-all duration-300 group flex flex-col h-full animate-fade-in-up">

                        {{-- Aspect Ratio 9:16 untuk Shorts --}}
                        <div class="relative w-full aspect-[9/16] bg-black">
                            <iframe
                                src="{{ $video->url }}"
                                title="{{ $video->title }}"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                class="absolute top-0 left-0 w-full h-full"
                            ></iframe>

                            {{-- Overlay saat hover --}}
                            <div class="absolute inset-0 pointer-events-none border-b-4 border-primary/0 group-hover:border-primary transition-all duration-300"></div>
                        </div>

                        <div class="p-5 flex flex-col flex-grow">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-xs text-zinc-400 flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ $video->date->format('d M Y') }}
                                </span>
                                {{-- Kategori Badge --}}
                                <button wire:click="setCategory('{{ $video->category }}')" class="text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2 py-0.5 rounded hover:bg-primary hover:text-white transition-colors">
                                    {{ $video->category }}
                                </button>
                            </div>

                            <h3 class="text-base font-bold text-zinc-700 mb-1 line-clamp-2 group-hover:text-primary transition-colors">
                                {{ $video->title }}
                            </h3>

                            <div class="flex items-center gap-1 text-xs text-zinc-500 mt-auto pt-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                {{ number_format($video->views) }} Ditonton
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-20">
                        <div class="inline-flex justify-center items-center w-16 h-16 bg-zinc-100 rounded-full text-zinc-400 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                        </div>
                        <h3 class="text-lg font-bold text-zinc-700">Tidak ada video ditemukan</h3>
                        <p class="text-zinc-500">
                            @if($this->category)
                                Belum ada video untuk kategori <strong>{{ $this->category }}</strong>.
                                <button wire:click="setCategory('')" class="text-primary hover:underline font-semibold ml-1">Lihat semua</button>
                            @else
                                Belum ada data video kegiatan yang diunggah.
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

        </div>
    </section>
</div>
