@php
    use App\Models\Article;
    use Illuminate\Support\Facades\Storage;

    // Ambil 3 artikel terbaru dari database berdasarkan tanggal terbit
    $news = Article::orderBy('published_at', 'desc')->take(3)->get();
@endphp

<section id="news" class="py-24 bg-zinc-50 relative z-10">
    {{-- Decorative Blob --}}
    <div class="absolute -bottom-[25%] right-0 w-[500px] h-[500px] bg-zinc-200 rounded-full blur-3xl opacity-50 pointer-events-none -z-10"></div>

    <div class="container mx-auto px-6">

        {{-- Section Header --}}
        <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
            <div class="max-w-2xl">
                <span class="text-primary font-semibold tracking-wider uppercase text-sm">Update Terbaru</span>
                <h2 class="text-3xl md:text-4xl font-bold text-zinc-700 mt-2">Artikel Kegiatan</h2>
                <p class="text-zinc-500 mt-4 text-lg">
                    Dapatkan informasi terkini seputar kegiatan PPG Kediri Barat.
                </p>
            </div>

            <a href="{{ route('news.index') }}" wire:navigate class="group flex items-center gap-2 text-zinc-700 font-semibold hover:text-primary transition-colors">
                Lihat Semua Artikel
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 transition-transform group-hover:translate-x-1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Grid Articles --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($news as $item)
                {{-- Card Structure (Disamakan dengan halaman Index) --}}
                <article class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full">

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
                        {{-- Meta Data --}}
                        <div class="flex items-center gap-3 text-xs text-zinc-400 mb-3">
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                {{ $item->published_at->format('d M Y') }}
                            </span>
                            <span>•</span>
                            <span>{{ $item->author }}</span>
                        </div>

                        {{-- Title --}}
                        <h3 class="text-xl font-bold text-zinc-700 mb-3 leading-snug group-hover:text-primary transition-colors">
                            <a href="{{ route('news.show', $item->slug) }}" wire:navigate>
                                {{ $item->title }}
                            </a>
                        </h3>

                        {{-- Excerpt --}}
                        <p class="text-zinc-500 text-sm line-clamp-3 mb-6 flex-grow">
                            {{ $item->excerpt }}
                        </p>

                        {{-- Button Read More --}}
                        <a href="{{ route('news.show', $item->slug) }}" wire:navigate
                            class="inline-flex items-center text-sm font-semibold text-primary hover:underline mt-auto">
                            Baca Selengkapnya
                            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-12">
                    <p class="text-zinc-400">Belum ada artikel terbaru.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>
