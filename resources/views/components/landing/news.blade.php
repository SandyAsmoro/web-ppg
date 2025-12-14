@php
    // MOCK DATA: Ini simulasi data dari Database.
    // Nanti bisa diganti dengan: $news = \App\Models\Post::latest()->take(3)->get();
    $news = [
        [
            'title' => 'Meluncurkan Fitur Analytics Baru untuk Bisnis',
            'category' => 'Product Update',
            'date' => '12 Des 2024',
            'image' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?q=80&w=800&auto=format&fit=crop',
            'excerpt' => 'Pantau performa bisnis Anda secara real-time dengan dashboard analitik terbaru kami yang lebih canggih.'
        ],
        [
            'title' => 'Tips Mengoptimalkan Keamanan Data Perusahaan',
            'category' => 'Security',
            'date' => '10 Des 2024',
            'image' => 'https://images.unsplash.com/photo-1563986768609-322da13575f3?q=80&w=800&auto=format&fit=crop',
            'excerpt' => 'Pelajari langkah-langkah krusial untuk melindungi aset digital Anda dari ancaman siber yang semakin marak.'
        ],
        [
            'title' => 'Kolaborasi Strategis dengan Mitra Teknologi Global',
            'category' => 'Company News',
            'date' => '05 Des 2024',
            'image' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?q=80&w=800&auto=format&fit=crop',
            'excerpt' => 'Kami bangga mengumumkan kemitraan baru untuk memperluas jangkauan layanan cloud computing di Asia.'
        ]
    ];
@endphp

<section id="news" class="py-24 bg-zinc-50">
    <div class="container mx-auto px-6">

        <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
            <div class="max-w-2xl">
                <span class="text-blue-600 font-semibold tracking-wider uppercase text-sm">Update Terbaru</span>
                <h2 class="text-3xl md:text-4xl font-bold text-zinc-900 mt-2">Wawasan & Berita</h2>
                <p class="text-zinc-500 mt-4 text-lg">
                    Dapatkan informasi terkini seputar teknologi, panduan bisnis, dan update dari tim kami.
                </p>
            </div>

            <a href="#" class="group flex items-center gap-2 text-zinc-900 font-semibold hover:text-blue-600 transition-colors">
                Lihat Semua Artikel
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 transition-transform group-hover:translate-x-1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($news as $item)
                <article class="flex flex-col bg-white rounded-2xl border border-zinc-200 overflow-hidden hover:shadow-xl hover:shadow-zinc-200/50 transition-all duration-300 group">

                    <div class="relative h-56 overflow-hidden">
                        <img
                            src="{{ $item['image'] }}"
                            alt="{{ $item['title'] }}"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        >
                        <div class="absolute top-4 left-4">
                            <span class="bg-white/90 backdrop-blur-sm text-zinc-800 text-xs font-bold px-3 py-1 rounded-full shadow-sm">
                                {{ $item['category'] }}
                            </span>
                        </div>
                    </div>

                    <div class="flex-1 p-6 flex flex-col">
                        <div class="text-zinc-400 text-sm mb-3 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" />
                            </svg>
                            {{ $item['date'] }}
                        </div>

                        <h3 class="text-xl font-bold text-zinc-900 mb-3 leading-snug group-hover:text-blue-600 transition-colors">
                            <a href="#">
                                {{ $item['title'] }}
                            </a>
                        </h3>

                        <p class="text-zinc-500 text-sm leading-relaxed mb-6 line-clamp-3">
                            {{ $item['excerpt'] }}
                        </p>

                        <div class="mt-auto pt-6 border-t border-zinc-100 flex items-center justify-between">
                            <span class="text-sm font-semibold text-blue-600 group-hover:underline cursor-pointer">
                                Baca Selengkapnya
                            </span>
                            <div class="w-8 h-8 rounded-full bg-zinc-100 flex items-center justify-center text-xs font-bold text-zinc-400">
                                AD
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

    </div>
</section>
