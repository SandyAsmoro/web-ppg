<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Article;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.landing')] class extends Component {
    public $slug;
    public $article;
    public $relatedNews = [];

    public function mount($slug)
    {
        $this->slug = $slug;

        // Ambil data dari Database berdasarkan slug
        $this->article = Article::where('slug', $slug)->firstOrFail();

        // Ambil artikel lain secara acak (2 item) selain artikel ini
        $this->relatedNews = Article::where('id', '!=', $this->article->id)->inRandomOrder()->take(2)->get();
    }

    // Set Judul Halaman Dinamis
    public function rendering($view)
    {
        $view->title($this->article->title . ' - PPG Kediri Barat');
    }
}; ?>

<div>
    {{-- Scroll Progress --}}
    <div class="fixed top-0 left-0 w-full h-1 z-50 bg-zinc-200">
        <div class="h-full bg-primary" style="width: 0%" id="scroll-progress"></div>
    </div>

    {{-- Hero Section (Background Image Header) --}}
    <div class="relative w-full h-[60vh] min-h-[400px] bg-zinc-800">

        @if ($this->article->image)
            <img src="{{ Storage::url($this->article->image) }}" class="w-full h-full object-cover opacity-60">
        @else
            {{-- Fallback jika tidak ada gambar --}}
            <div class="w-full h-full flex items-center justify-center opacity-30">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        @endif

        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-transparent"></div>

        <div class="absolute bottom-0 left-0 w-full p-6 md:p-12 pb-16">
            <div class="container mx-auto max-w-4xl">
                <div class="flex items-center gap-2 text-zinc-300 text-sm mb-4">
                    <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                    <span>/</span>
                    <a href="{{ route('news.index') }}" class="hover:text-white">Artikel</a>
                    <span>/</span>
                    <span
                        class="text-primary truncate max-w-[150px] md:max-w-none">{{ $this->article->category }}</span>
                </div>

                <h1 class="text-3xl md:text-5xl font-bold text-white mb-6 leading-tight">
                    {{ $this->article->title }}
                </h1>

                <div class="flex items-center gap-6 text-zinc-300 text-sm font-medium">
                    <div class="flex items-center gap-2">
                        <div
                            class="w-8 h-8 rounded-full bg-primary/20 flex items-center justify-center text-primary border border-primary/50">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        {{ $this->article->author }}
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        {{ $this->article->published_at->format('d M Y') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-6 max-w-6xl -mt-10 relative z-10 grid grid-cols-1 lg:grid-cols-3 gap-12 pb-20">

        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl p-8 md:p-12 shadow-xl border border-zinc-200">

                {{-- TAMBAHAN: Gambar Artikel di Atas Teks --}}
                @if ($this->article->image)
                    <figure
                        class="mb-8 rounded-xl overflow-hidden shadow-sm border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
                        {{-- Gambar Utama --}}
                        <img src="{{ Storage::url($this->article->image) }}" alt="{{ $this->article->title }}"
                            class="w-full h-auto object-cover">

                        {{-- Caption Style Baru (Footer Bar) --}}
                        @if ($this->article->image_caption)
                            <figcaption
                                class="w-full bg-zinc-50 dark:bg-zinc-800/50 border-t border-zinc-200 dark:border-zinc-700 px-4 py-3 flex items-center justify-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                                {{-- Icon Camera --}}
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-4 shrink-0 opacity-70">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                                </svg>

                                {{-- Teks Caption --}}
                                <span class="italic">{{ $this->article->image_caption }}</span>
                            </figcaption>
                        @endif
                    </figure>
                @endif

                {{-- Content Body --}}
                <article
                    class="prose prose-lg prose-zinc max-w-none prose-headings:font-bold prose-headings:text-zinc-700 prose-p:text-zinc-600 prose-a:text-primary hover:prose-a:text-primary-dark prose-img:rounded-xl">
                    {!! $this->article->content !!}
                </article>
            </div>
        </div>

        <div class="lg:col-span-1 space-y-8">

            {{-- Sidebar Search --}}
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-zinc-200">
                <h3 class="text-lg font-bold text-zinc-700 mb-4">Cari Artikel</h3>
                <form action="{{ route('news.index') }}" method="GET">
                    <div class="relative">
                        <input type="text" name="search" placeholder="Kata kunci..."
                            class="w-full px-4 py-3 bg-zinc-50 border border-zinc-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:bg-white transition text-zinc-700">
                        <button type="submit"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-primary">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Related News --}}
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-zinc-200">
                <h3 class="text-lg font-bold text-zinc-700 mb-6 flex items-center gap-2">
                    <span class="w-1 h-6 bg-primary rounded-full"></span>
                    Artikel Lainnya
                </h3>
                <div class="space-y-6">
                    @forelse($relatedNews as $item)
                        <div class="group">
                            <a href="{{ route('news.show', $item->slug) }}" wire:navigate class="flex gap-4">
                                <div class="w-20 h-20 rounded-lg overflow-hidden flex-shrink-0 bg-zinc-100">
                                    @if ($item->image)
                                        <img src="{{ Storage::url($item->image) }}" alt="Thumb"
                                            class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-zinc-300">
                                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <span
                                        class="text-[10px] font-bold text-primary uppercase tracking-wide">{{ $item->category }}</span>
                                    <h4
                                        class="text-sm font-bold text-zinc-700 leading-snug group-hover:text-primary transition-colors mt-1 line-clamp-2">
                                        {{ $item->title }}
                                    </h4>
                                    <span
                                        class="text-xs text-zinc-400 mt-2 block">{{ $item->published_at->format('d M Y') }}</span>
                                </div>
                            </a>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-400">Belum ada artikel lainnya.</p>
                    @endforelse
                </div>
                <a href="{{ route('news.index') }}" wire:navigate
                    class="block w-full text-center mt-6 text-sm font-bold text-primary hover:underline">Lihat Semua
                    Artikel &rarr;</a>
            </div>

        </div>
    </div>

    <script>
        window.onscroll = function() {
            let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            let scrolled = (winScroll / height) * 100;
            document.getElementById("scroll-progress").style.width = scrolled + "%";
        };

        document.addEventListener("DOMContentLoaded", () => {
            // Cari semua gambar di dalam artikel
            const images = document.querySelectorAll('article img');

            images.forEach(img => {
                // Cek apakah gambar punya atribut 'title' yang berisi teks
                const captionText = img.getAttribute('title');

                if (captionText) {
                    // 1. Buat elemen <figure> (pembungkus)
                    const figure = document.createElement('figure');
                    figure.className = "my-8"; // Margin vertikal

                    // 2. Buat elemen <figcaption> (teks caption)
                    const figcaption = document.createElement('figcaption');
                    figcaption.innerText = captionText;
                    // Styling caption agar mirip contoh (abu-abu, kecil, italic, di tengah)
                    figcaption.className = "text-center text-sm text-zinc-500 italic mt-2";

                    // 3. Masukkan gambar ke dalam figure, lalu caption di bawahnya
                    img.parentNode.insertBefore(figure, img);
                    figure.appendChild(img);
                    figure.appendChild(figcaption);
                }
            });
        });
    </script>
</div>
