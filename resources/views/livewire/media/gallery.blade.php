<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Galeri Kegiatan - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Daftar Foto Kegiatan
    public $gallery = [
        [
            'title' => 'Festival Anak Sholeh 2024',
            'category' => 'kegiatan',
            'image' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?q=80&w=1000&auto=format&fit=crop',
            'date' => '12 Januari 2024'
        ],
        [
            'title' => 'Pengajian Akbar Daerah',
            'category' => 'pengajian',
            'image' => 'https://images.unsplash.com/photo-1609599006353-e629aaabfeae?q=80&w=1000&auto=format&fit=crop',
            'date' => '20 Februari 2024'
        ],
        [
            'title' => 'Bakti Sosial Pembagian Sembako',
            'category' => 'sosial',
            'image' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?q=80&w=1000&auto=format&fit=crop',
            'date' => '15 Maret 2024'
        ],
        [
            'title' => 'Keakraban Muda Mudi di Pantai',
            'category' => 'kegiatan',
            'image' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?q=80&w=1000&auto=format&fit=crop',
            'date' => '05 April 2024'
        ],
        [
            'title' => 'Gotong Royong Kebersihan Masjid',
            'category' => 'sosial',
            'image' => 'https://images.unsplash.com/photo-1584620583861-61d61d6e9773?q=80&w=1000&auto=format&fit=crop',
            'date' => '10 Mei 2024'
        ],
        [
            'title' => 'Musyawarah Daerah PPG',
            'category' => 'kegiatan',
            'image' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?q=80&w=1000&auto=format&fit=crop',
            'date' => '25 Juni 2024'
        ],
        [
            'title' => 'Asrama Al-Quran Liburan Sekolah',
            'category' => 'pengajian',
            'image' => 'https://images.unsplash.com/photo-1507434965515-61970f2bd7c6?q=80&w=1000&auto=format&fit=crop',
            'date' => '01 Juli 2024'
        ],
        [
            'title' => 'Pertandingan Futsal Persahabatan',
            'category' => 'kegiatan',
            'image' => 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?q=80&w=1000&auto=format&fit=crop',
            'date' => '17 Agustus 2024'
        ],
    ];
}; ?>

<div>
    <div class="relative bg-[#0B1120] pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[10%] left-[30%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <span class="text-primary font-semibold tracking-wider uppercase text-sm mb-4 block">Media</span>
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Galeri Kegiatan</h1>
            <p class="text-zinc-400 text-lg leading-relaxed max-w-2xl mx-auto">
                Rekam jejak momen kebersamaan dan kegiatan positif generus Kediri Barat.
            </p>
        </div>
    </div>

    <section class="py-20 bg-zinc-50 min-h-screen" x-data="{ filter: 'all' }">
        <div class="container mx-auto px-6">

            <div class="flex flex-wrap justify-center gap-4 mb-12">
                <button @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-primary text-white border-primary' : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'"
                    class="px-6 py-2 rounded-full border font-medium transition-all duration-300">
                    Semua
                </button>
                <button @click="filter = 'kegiatan'"
                    :class="filter === 'kegiatan' ? 'bg-primary text-white border-primary' : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'"
                    class="px-6 py-2 rounded-full border font-medium transition-all duration-300">
                    Kegiatan
                </button>
                <button @click="filter = 'pengajian'"
                    :class="filter === 'pengajian' ? 'bg-primary text-white border-primary' : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'"
                    class="px-6 py-2 rounded-full border font-medium transition-all duration-300">
                    Pengajian
                </button>
                <button @click="filter = 'sosial'"
                    :class="filter === 'sosial' ? 'bg-primary text-white border-primary' : 'bg-white text-zinc-500 border-zinc-200 hover:border-primary hover:text-primary'"
                    class="px-6 py-2 rounded-full border font-medium transition-all duration-300">
                    Sosial
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($gallery as $item)
                    <div x-show="filter === 'all' || filter === '{{ $item['category'] }}'"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 scale-90"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="group relative overflow-hidden rounded-2xl bg-white shadow-sm hover:shadow-xl transition-all duration-500">

                        <div class="aspect-[4/3] overflow-hidden">
                            <img src="{{ $item['image'] }}"
                                 alt="{{ $item['title'] }}"
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                        </div>

                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex flex-col justify-end p-6">
                            <span class="inline-block px-2 py-1 bg-primary text-white text-[10px] font-bold uppercase tracking-wider rounded w-fit mb-2">
                                {{ $item['category'] }}
                            </span>
                            <h3 class="text-white font-bold text-lg leading-tight mb-1">{{ $item['title'] }}</h3>
                            <p class="text-zinc-300 text-xs">{{ $item['date'] }}</p>
                        </div>

                        <div class="p-4 md:hidden">
                            <h3 class="font-bold text-zinc-900">{{ $item['title'] }}</h3>
                            <p class="text-sm text-zinc-500">{{ $item['date'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div x-show="$el.previousElementSibling.children.length === 0" style="display: none;" class="text-center py-20">
                <p class="text-zinc-400">Belum ada dokumentasi untuk kategori ini.</p>
            </div>

        </div>
    </section>
</div>
