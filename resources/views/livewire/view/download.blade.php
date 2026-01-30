<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use App\Models\Document;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.landing')] #[Title('Download Area - PPG Kediri Barat')]
class extends Component {

    #[Url]
    public $search = '';

    #[Url]
    public $category = '';

    // Ambil daftar kategori unik dari dokumen yang sudah dipublish
    #[Computed]
    public function categories()
    {
        return Document::where('status', 'published')
            ->select('category')
            ->distinct()
            ->orderBy('category', 'asc')
            ->pluck('category');
    }

    // Perbaikan: Hapus duplikasi #[Computed] di sini
    #[Computed]
    public function files()
    {
        return Document::where('status', 'published')
            ->when($this->search, function($q) {
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            ->when($this->category, function($q) {
                $q->where('category', $this->category);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(12);
    }

    public function setCategory($cat)
    {
        // Toggle kategori: jika diklik kategori yang sama, reset jadi ''
        $this->category = ($this->category === $cat) ? '' : $cat;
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
            <div class="absolute bottom-[20%] left-[40%] w-96 h-96 bg-green-500 rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Dokumen</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Download Area</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                {{-- Unduh berbagai dokumen resmi, formulir, panduan, dan materi pembelajaran untuk kebutuhan organisasi --}}
                Unduh berbagai dokumen, formulir, panduan, dan lain lain materi pembelajaran untuk kebutuhan pembinaan generus
            </p>
        </div>
    </div>

    {{-- Section Content --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- 1. Search Bar --}}
            <div class="max-w-xl mx-auto mb-8 relative">
                <input
                    wire:model.live.debounce.300ms="search"
                    type="text"
                    placeholder="Cari nama dokumen..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            {{-- 2. Filter Kategori (Horizontal Scroll) --}}
            <div class="mb-12 relative max-w-4xl mx-auto">
                <div class="flex overflow-x-auto gap-3 pb-4 px-4 md:justify-center no-scrollbar snap-x">
                    {{-- Tombol Semua --}}
                    <button
                        wire:click="setCategory('')"
                        class="flex-shrink-0 snap-center px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 border
                        {{ $category === ''
                            ? 'bg-primary text-white border-primary shadow-lg shadow-primary/30'
                            : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'
                        }}">
                        Semua
                    </button>

                    {{-- Loop Kategori DB --}}
                    @foreach ($this->categories as $cat)
                        <button
                            wire:click="setCategory('{{ $cat }}')"
                            class="flex-shrink-0 snap-center px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 border
                            {{ $category === $cat
                                ? 'bg-primary text-white border-primary shadow-lg shadow-primary/30'
                                : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'
                            }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- 3. Grid File dengan @forelse --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($this->files() as $file)
                    <div class="bg-white p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full animate-fade-in-up">
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center
                                {{ $file->file_type == 'pdf'
                                    ? 'bg-red-100 text-red-600'
                                    : ($file->file_type == 'xlsx' || $file->file_type == 'xls'
                                        ? 'bg-green-100 text-green-600'
                                        : ($file->file_type == 'docx' || $file->file_type == 'doc'
                                            ? 'bg-blue-100 text-blue-600'
                                            : 'bg-zinc-100 text-zinc-600')) }}">

                                {{-- Icon Logic --}}
                                @if ($file->file_type == 'pdf')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                @elseif(in_array($file->file_type, ['xlsx', 'xls', 'csv']))
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif(in_array($file->file_type, ['docx', 'doc']))
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                @endif
                            </div>

                            <span class="text-xs font-bold uppercase text-zinc-400 bg-zinc-100 px-2 py-1 rounded">
                                {{ $file->file_type }}
                            </span>
                        </div>

                        <div class="mb-2">
                            <span class="text-xs font-semibold text-primary mb-1 block">{{ $file->category }}</span>
                            <h3 class="text-lg font-bold text-zinc-700 leading-snug group-hover:text-primary transition-colors line-clamp-2">
                                {{ $file->title }}
                            </h3>
                        </div>

                        <div class="mt-auto pt-4 border-t border-zinc-200 flex items-center justify-between text-sm text-zinc-500">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                {{ $file->created_at->format('d M Y') }}
                            </span>
                            <span>{{ $file->file_size }}</span>
                        </div>

                        <a href="{{ route('download.file', $file->id) }}" target="_blank"
                            class="mt-4 w-full block text-center bg-zinc-100 hover:bg-primary hover:text-white text-zinc-700 font-semibold py-2 rounded-lg transition-all duration-300 border border-zinc-200 hover:border-primary">
                            Download
                        </a>
                    </div>

                @empty
                    {{-- State Kosong: Hanya muncul jika files kosong --}}
                    <div class="col-span-full text-center py-20">
                        <div class="inline-flex justify-center items-center w-20 h-20 bg-zinc-100 rounded-full text-zinc-400 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <h3 class="text-lg font-bold text-zinc-700">Dokumen tidak ditemukan</h3>
                        <p class="text-zinc-500">
                            @if($this->category)
                                Tidak ada dokumen di kategori <strong>{{ $this->category }}</strong>.
                            @elseif($this->search)
                                Tidak ada dokumen yang cocok dengan kata kunci "<strong>{{ $this->search }}</strong>".
                            @else
                                Belum ada dokumen yang diunggah.
                            @endif
                        </p>
                        @if($this->category || $this->search)
                            <button wire:click="$set('category', ''); $set('search', '');" class="mt-4 px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-primary/90 transition">
                                Reset Filter
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if (method_exists($this->files(), 'links'))
                <div class="mt-8 flex justify-center">
                    {{ $this->files()->links('vendor.pagination.tailwind') }}
                </div>
            @endif

        </div>
    </section>
</div>
