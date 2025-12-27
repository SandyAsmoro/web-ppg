<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
class extends Component {
    public $slug;
    public $article;
    public $relatedNews = [];

    // DATA YANG SAMA (Untuk simulasi DB)
    private function getDatabase() {
        return [
            [
                'title' => 'Musyawarah Daerah PPG Kediri Barat 2025 Sukses Digelar',
                'slug'  => 'musyawarah-daerah-ppg-2025',
                'category' => 'Kegiatan',
                'author' => 'Admin Pusat',
                'date' => '12 Desember 2025',
                'image' => 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?q=80&w=1000&auto=format&fit=crop',
                'content' => '<p>Kediri - Ribuan peserta memadati lokasi musyawarah daerah untuk menentukan arah kebijakan organisasi lima tahun ke depan. Acara ini dihadiri oleh tokoh masyarakat dan perwakilan dari setiap PAC. Suasana berlangsung khidmat dan penuh kekeluargaan.</p><p>Dalam sambutannya, Ketua PPG menekankan pentingnya sinergi dan kemandirian dalam menghadapi tantangan zaman. "Kita harus siap beradaptasi tanpa kehilangan jati diri sebagai generus yang faham agama," ujarnya.</p><h4>Hasil Keputusan</h4><p>Musyawarah ini menghasilkan beberapa keputusan strategis, di antaranya peningkatan mutu pendidikan TPQ dan digitalisasi sistem administrasi.</p>'
            ],
            [
                'title' => 'Prestasi Membanggakan Santri Cabe Rawit di Tingkat Provinsi',
                'slug'  => 'prestasi-santri-cabe-rawit',
                'category' => 'Prestasi',
                'author' => 'Bidang Pendidikan',
                'date' => '10 November 2025',
                'image' => 'https://images.unsplash.com/photo-1544928147-79a774562149?q=80&w=1000&auto=format&fit=crop',
                'content' => '<p>Alhamdulillah, ananda Fulan berhasil menyabet juara 1 lomba Tahfidz Quran kategori usia dini pada ajang FASI tingkat Provinsi Jawa Timur. Prestasi ini menjadi bukti keberhasilan kurikulum pembinaan yang diterapkan di tingkat PAC.</p>'
            ],
            // ... (Data dummy lainnya disederhanakan agar code tidak terlalu panjang)
            [
                'title' => 'Pentingnya Peran Orang Tua dalam Pembinaan Generus',
                'slug'  => 'peran-orang-tua-pembinaan',
                'category' => 'Opini',
                'author' => 'Ustadz Pembina',
                'date' => '05 Oktober 2025',
                'image' => 'https://images.unsplash.com/photo-1491438590914-bc09fcaaf77a?q=80&w=1000&auto=format&fit=crop',
                'content' => '<p>Pendidikan anak tidak bisa sepenuhnya diserahkan kepada guru mengaji. Orang tua memegang peranan vital sebagai madrasah pertama bagi anak-anak mereka.</p>'
            ],
        ];
    }

    public function mount($slug)
    {
        $this->slug = $slug;
        $allNews = $this->getDatabase();

        // Cari artikel berdasarkan slug
        $key = array_search($slug, array_column($allNews, 'slug'));

        if ($key === false) {
            abort(404); // Tampilkan 404 jika slug tidak ditemukan
        }

        $this->article = $allNews[$key];

        // Ambil rekomendasi berita (acak 2 berita selain yang sedang dibuka)
        $others = array_filter($allNews, fn($item) => $item['slug'] !== $slug);
        shuffle($others);
        $this->relatedNews = array_slice($others, 0, 2);
    }

    // Set Judul Halaman Dinamis
    public function rendering($view)
    {
        $view->title($this->article['title'] . ' - PPG Kediri Barat');
    }
}; ?>

<div>
    {{-- Scroll Progress: bg-zinc-200 --}}
    <div class="fixed top-0 left-0 w-full h-1 z-50 bg-zinc-200">
        <div class="h-full bg-primary" style="width: 0%" id="scroll-progress"></div>
    </div>

    <div class="relative w-full h-[60vh] min-h-[400px]">
        <img src="{{ $this->article['image'] }}" alt="{{ $this->article['title'] }}" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-transparent"></div>

        <div class="absolute bottom-0 left-0 w-full p-6 md:p-12 pb-16">
            <div class="container mx-auto max-w-4xl">
                <div class="flex items-center gap-2 text-zinc-300 text-sm mb-4">
                    <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                    <span>/</span>
                    <a href="{{ route('news.index') }}" class="hover:text-white">Berita</a>
                    <span>/</span>
                    <span class="text-primary truncate max-w-[150px] md:max-w-none">{{ $this->article['category'] }}</span>
                </div>

                <h1 class="text-3xl md:text-5xl font-bold text-white mb-6 leading-tight">
                    {{ $this->article['title'] }}
                </h1>

                <div class="flex items-center gap-6 text-zinc-300 text-sm font-medium">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-primary/20 flex items-center justify-center text-primary border border-primary/50">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        {{ $this->article['author'] }}
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        {{ $this->article['date'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-6 max-w-6xl -mt-10 relative z-10 grid grid-cols-1 lg:grid-cols-3 gap-12 pb-20">

        <div class="lg:col-span-2">
            {{-- Content Container: Border zinc-200 --}}
            <div class="bg-white rounded-2xl p-8 md:p-12 shadow-xl border border-zinc-200">
                {{-- Typography: headings text-zinc-700, body text-zinc-600 (Primary Blue Dark) --}}
                <article class="prose prose-lg prose-zinc max-w-none prose-headings:font-bold prose-headings:text-zinc-700 prose-p:text-zinc-600 prose-a:text-primary hover:prose-a:text-primary-dark prose-img:rounded-xl">
                    {!! $this->article['content'] !!}
                </article>

                <div class="mt-12 pt-8 border-t border-zinc-200">
                    <h3 class="text-sm font-bold text-zinc-700 uppercase mb-4">Bagikan Artikel</h3>
                    <div class="flex gap-3">
                        <button class="px-4 py-2 bg-[#1877F2] text-white rounded-lg text-sm font-medium hover:opacity-90 transition">Facebook</button>
                        <button class="px-4 py-2 bg-[#1DA1F2] text-white rounded-lg text-sm font-medium hover:opacity-90 transition">Twitter</button>
                        <button class="px-4 py-2 bg-[#25D366] text-white rounded-lg text-sm font-medium hover:opacity-90 transition">WhatsApp</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-1 space-y-8">

            {{-- Sidebar Search: Border zinc-200 --}}
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-zinc-200">
                <h3 class="text-lg font-bold text-zinc-700 mb-4">Cari Berita</h3>
                <form action="{{ route('news.index') }}" method="GET">
                    <div class="relative">
                        <input type="text" name="search" placeholder="Kata kunci..." class="w-full px-4 py-3 bg-zinc-50 border border-zinc-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:bg-white transition text-zinc-700">
                        <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-primary">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-lg border border-zinc-200">
                <h3 class="text-lg font-bold text-zinc-700 mb-6 flex items-center gap-2">
                    <span class="w-1 h-6 bg-primary rounded-full"></span>
                    Berita Lainnya
                </h3>
                <div class="space-y-6">
                    @foreach($relatedNews as $item)
                        <div class="group">
                            <a href="{{ route('news.show', $item['slug']) }}" wire:navigate class="flex gap-4">
                                <div class="w-20 h-20 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="{{ $item['image'] }}" alt="Thumb" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-primary uppercase tracking-wide">{{ $item['category'] }}</span>
                                    {{-- Title: text-zinc-700 --}}
                                    <h4 class="text-sm font-bold text-zinc-700 leading-snug group-hover:text-primary transition-colors mt-1 line-clamp-2">
                                        {{ $item['title'] }}
                                    </h4>
                                    <span class="text-xs text-zinc-400 mt-2 block">{{ $item['date'] }}</span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('news.index') }}" wire:navigate class="block w-full text-center mt-6 text-sm font-bold text-primary hover:underline">Lihat Semua Berita &rarr;</a>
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
    </script>
</div>
