<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Article;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.landing')] #[Title('Artikel Kegiatan - PPG Kediri Barat')]
class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $category = ''; // Default kosong agar 'Semua' terdeteksi

    // Reset pagination saat filter berubah
    public function updatedSearch() { $this->resetPage(); }
    public function updatedCategory() { $this->resetPage(); }

    // Ambil Kategori Unik dari Database
    #[Computed]
    public function categories()
    {
        return Article::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    // Query Artikel
    #[Computed]
    public function news()
    {
        return Article::query()
            ->when($this->search, function ($q) {
                $q->where(function($sub) {
                    $sub->where('title', 'like', '%' . $this->search . '%')
                        ->orWhere('excerpt', 'like', '%' . $this->search . '%')
                        ->orWhere('author', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->category, function ($q) {
                $q->where('category', $this->category);
            })
            ->orderBy('published_at', 'desc')
            ->paginate(9);
    }

    public function setCategory($cat)
    {
        // Jika diklik kategori yang sama, reset filter (toggle)
        $this->category = ($this->category === $cat) ? '' : $cat;
        $this->resetPage();
    }
}; ?>

<div>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-24 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute top-[20%] right-[30%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Artikel</span>
        </div>
        <div class="relative z-10 max-w-3xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Artikel Kegiatan</h1>
        </div>
    </div>

    {{-- Section Content --}}
    <section class="py-16 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- Search Box --}}
            <div class="max-w-xl mx-auto mb-10 relative">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari artikel..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all bg-white text-zinc-700 placeholder-zinc-400">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            {{-- Filter Kategori --}}
            <div class="relative max-w-4xl mx-auto mb-12">
                {{-- Fade effect indicators --}}
                <div class="absolute left-0 top-0 bottom-0 w-8 bg-gradient-to-r from-zinc-50 to-transparent z-10 pointer-events-none md:hidden"></div>
                <div class="absolute right-0 top-0 bottom-0 w-8 bg-gradient-to-l from-zinc-50 to-transparent z-10 pointer-events-none md:hidden"></div>

                <div class="flex overflow-x-auto gap-3 pb-4 px-4 md:justify-center no-scrollbar snap-x">
                    {{-- Tombol Semua --}}
                    <button wire:click="setCategory('')"
                        class="flex-shrink-0 snap-center px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 {{ $category === '' ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'bg-white text-zinc-500 border border-zinc-200 hover:border-primary hover:text-primary' }}">
                        Semua
                    </button>

                    {{-- Loop Kategori DB --}}
                    @foreach ($this->categories as $cat)
                        <button wire:click="setCategory('{{ $cat }}')"
                            class="flex-shrink-0 snap-center px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 {{ $category === $cat ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'bg-white text-zinc-500 border border-zinc-200 hover:border-primary hover:text-primary' }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Grid Artikel --}}
            @if ($this->news()->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach ($this->news() as $item)
                        <article class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full animate-fade-in-up">

                            {{-- Gambar --}}
                            <div class="relative h-52 overflow-hidden bg-zinc-100">
                                @if($item->image)
                                    <img src="{{ Storage::url($item->image) }}" alt="{{ $item->title }}"
                                        class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                                @else
                                    {{-- Placeholder jika tidak ada gambar --}}
                                    <div class="w-full h-full flex items-center justify-center text-zinc-300 bg-zinc-100">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    </div>
                                @endif

                                <div class="absolute top-4 left-4">
                                    <span class="px-3 py-1 bg-white/90 backdrop-blur-md text-xs font-bold uppercase tracking-wider text-zinc-700 rounded-lg shadow-sm">
                                        {{ $item->category }}
                                    </span>
                                </div>
                            </div>

                            <div class="p-6 flex flex-col flex-grow">
                                <div class="flex items-center gap-3 text-xs text-zinc-400 mb-3">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        {{ $item->published_at->format('d M Y') }}
                                    </span>
                                    <span>•</span>
                                    <span>{{ $item->author }}</span>
                                </div>

                                <h2 class="text-xl font-bold text-zinc-700 mb-3 leading-snug group-hover:text-primary transition-colors">
                                    <a href="{{ route('news.show', $item->slug) }}" wire:navigate>
                                        {{ $item->title }}
                                    </a>
                                </h2>

                                <p class="text-zinc-500 text-sm line-clamp-3 mb-6 flex-grow">
                                    {{ $item->excerpt }}
                                </p>

                                <a href="{{ route('news.show', $item->slug) }}" wire:navigate
                                    class="inline-flex items-center text-sm font-semibold text-primary hover:underline mt-auto">
                                    Baca Selengkapnya
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-12">
                    {{ $this->news()->links() }}
                </div>
            @else
                <div class="text-center py-20">
                    <div class="inline-flex justify-center items-center w-20 h-20 bg-zinc-100 rounded-full text-zinc-400 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <h3 class="text-lg font-bold text-zinc-700">Tidak ada artikel ditemukan</h3>
                    <p class="text-zinc-500">Coba gunakan kata kunci lain atau ubah filter kategori.</p>
                </div>
            @endif

        </div>
    </section>
</div>
