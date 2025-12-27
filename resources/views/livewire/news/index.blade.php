<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

new #[Layout('components.layouts.landing')] #[Title('Berita & Artikel - PPG Kediri Barat')] class extends Component {
    // State untuk Search & Filter
    #[Url]
    public $search = '';

    #[Url]
    public $category = 'Semua';

    // MOCK DATA
    public function news()
    {
        return [
            [
                'title' => 'Musyawarah Daerah PPG Kediri Barat 2025 Sukses Digelar',
                'slug' => 'musyawarah-daerah-ppg-2025',
                'category' => 'Kegiatan',
                'author' => 'Admin Pusat',
                'date' => '12 Desember 2025',
                'image' => 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Ribuan peserta memadati lokasi musyawarah daerah untuk menentukan arah kebijakan organisasi lima tahun ke depan.',
            ],
            [
                'title' => 'Prestasi Membanggakan Santri Cabe Rawit di Tingkat Provinsi',
                'slug' => 'prestasi-santri-cabe-rawit',
                'category' => 'Prestasi',
                'author' => 'Bidang Pendidikan',
                'date' => '10 November 2025',
                'image' => 'https://images.unsplash.com/photo-1544928147-79a774562149?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Ananda Fulan berhasil menyabet juara 1 lomba Tahfidz Quran kategori usia dini.',
            ],
            [
                'title' => 'Pentingnya Peran Orang Tua dalam Pembinaan Generus',
                'slug' => 'peran-orang-tua-pembinaan',
                'category' => 'Opini',
                'author' => 'Ustadz Pembina',
                'date' => '05 Oktober 2025',
                'image' => 'https://images.unsplash.com/photo-1491438590914-bc09fcaaf77a?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Sinergi antara pengurus, pendidik, dan orang tua adalah kunci keberhasilan mencetak generasi unggul.',
            ],
            [
                'title' => 'Bakti Sosial: PPG Berbagi untuk Masyarakat Sekitar',
                'slug' => 'ppg-berbagi-bakti-sosial',
                'category' => 'Kegiatan',
                'author' => 'Humas',
                'date' => '20 Agustus 2025',
                'image' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Pembagian 500 paket sembako dilaksanakan serentak di 5 PAC wilayah Kediri Barat.',
            ],
            [
                'title' => 'Tips Menjaga Kesehatan Santri di Musim Pancaroba',
                'slug' => 'tips-kesehatan-santri',
                'category' => 'Opini',
                'author' => 'Tim Kesehatan',
                'date' => '15 Juli 2025',
                'image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Berikut adalah langkah-langkah praktis agar anak didik tetap fit mengikuti kegiatan belajar mengajar.',
            ],
            [
                'title' => 'Workshop Digital Marketing untuk Pemuda PPG',
                'slug' => 'workshop-digital-marketing',
                'category' => 'Kemandirian',
                'author' => 'Tim Kemandirian',
                'date' => '01 Juni 2025',
                'image' => 'https://images.unsplash.com/photo-1557804506-669a67965ba0?q=80&w=1000&auto=format&fit=crop',
                'excerpt' => 'Membangun jiwa entrepreneurship muda mudi melalui pemanfaatan teknologi digital.',
            ],
        ];
    }

    // Logic Filter
    public function with(): array
    {
        $allNews = $this->news();

        if ($this->category !== 'Semua') {
            $allNews = array_filter($allNews, fn($item) => $item['category'] === $this->category);
        }

        if (!empty($this->search)) {
            $allNews = array_filter($allNews, function ($item) {
                return str_contains(strtolower($item['title']), strtolower($this->search)) || str_contains(strtolower($item['excerpt']), strtolower($this->search));
            });
        }

        return [
            'filteredNews' => $allNews,
            'categories' => ['Semua', 'Kegiatan', 'Prestasi', 'Opini', 'Kemandirian', 'Sosial', 'Teknologi'], // Tambah dummy kategori biar slider kelihatan
        ];
    }

    public function setCategory($cat)
    {
        $this->category = $cat;
        $this->search = '';
    }
}; ?>

<div>
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-24 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute top-[20%] right-[30%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Berita</span>
        </div>
        <div class="relative z-10 max-w-3xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Berita & Artikel</h1>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-16 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            <div class="max-w-xl mx-auto mb-10 relative">
                {{-- Input: border-zinc-200 --}}
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari berita..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all bg-white text-zinc-700 placeholder-zinc-400">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <div class="relative max-w-4xl mx-auto mb-12">
                <div
                    class="absolute left-0 top-0 bottom-0 w-8 bg-gradient-to-r from-zinc-50 to-transparent z-10 pointer-events-none md:hidden">
                </div>
                <div
                    class="absolute right-0 top-0 bottom-0 w-8 bg-gradient-to-l from-zinc-50 to-transparent z-10 pointer-events-none md:hidden">
                </div>

                {{-- Filter: border-zinc-200 --}}
                <div class="flex overflow-x-auto gap-3 pb-4 px-4 md:justify-center no-scrollbar snap-x">
                    @foreach ($categories as $cat)
                        <button wire:click="setCategory('{{ $cat }}')"
                            class="flex-shrink-0 snap-center px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 {{ $category === $cat ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'bg-white text-zinc-500 border border-zinc-200 hover:border-primary hover:text-primary' }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if (count($filteredNews) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach ($filteredNews as $item)
                        {{-- Card: Border zinc-200 --}}
                        <article
                            class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full">
                            <div class="relative h-52 overflow-hidden">
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}"
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                                <div class="absolute top-4 left-4">
                                    <span
                                        class="px-3 py-1 bg-white/90 backdrop-blur-md text-xs font-bold uppercase tracking-wider text-zinc-700 rounded-lg shadow-sm">
                                        {{ $item['category'] }}
                                    </span>
                                </div>
                            </div>

                            <div class="p-6 flex flex-col flex-grow">
                                <div class="flex items-center gap-3 text-xs text-zinc-400 mb-3">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                            </path>
                                        </svg>
                                        {{ $item['date'] }}
                                    </span>
                                    <span>•</span>
                                    <span>{{ $item['author'] }}</span>
                                </div>

                                {{-- Heading: text-zinc-700 --}}
                                <h2
                                    class="text-xl font-bold text-zinc-700 mb-3 leading-snug group-hover:text-primary transition-colors">
                                    <a href="{{ route('news.show', $item['slug']) }}" wire:navigate>
                                        {{ $item['title'] }}
                                    </a>
                                </h2>

                                <p class="text-zinc-500 text-sm line-clamp-3 mb-6 flex-grow">
                                    {{ $item['excerpt'] }}
                                </p>

                                <a href="{{ route('news.show', $item['slug']) }}" wire:navigate
                                    class="inline-flex items-center text-sm font-semibold text-primary hover:underline mt-auto">
                                    Baca Selengkapnya
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="text-center py-20">
                    <div
                        class="inline-flex justify-center items-center w-20 h-20 bg-zinc-100 rounded-full text-zinc-400 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    {{-- Heading: text-zinc-700 --}}
                    <h3 class="text-lg font-bold text-zinc-700">Tidak ada berita ditemukan</h3>
                    <p class="text-zinc-500">Coba gunakan kata kunci lain atau ubah filter kategori.</p>
                </div>
            @endif

        </div>
    </section>
</div>
