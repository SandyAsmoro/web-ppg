<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Video Tutorial - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Daftar Video
    // 'url' harus berupa link embed (contoh: https://www.youtube.com/embed/ID_VIDEO)
    // Nanti di backend, Anda bisa membuat fungsi helper untuk mengubah link 'watch' menjadi 'embed' otomatis.

    public $videos = [
        [
            'title' => 'Tutorial Manajemen Kelas Cabe Rawit',
            'category' => 'Metode Mengajar',
            'date' => '10 Jan 2024',
            'url' => 'https://www.youtube.com/embed/K-1VopKTRIY?si=3emPWH4-awK_KN18',
            'desc' => 'Teknik mengondisikan kelas agar santri usia dini tetap fokus dan semangat belajar.'
        ],
        [
            'title' => 'Cara Input Data Santri di Website',
            'category' => 'Teknis',
            'date' => '05 Feb 2024',
            'url' => 'https://www.youtube.com/embed/LXb3EKWsInQ',
            'desc' => 'Panduan lengkap bagi sekretaris kelompok untuk memperbarui database santri.'
        ],
        [
            'title' => 'Strategi Pembinaan Remaja (Muda-Mudi)',
            'category' => 'Pembinaan',
            'date' => '20 Mar 2024',
            'url' => 'https://www.youtube.com/embed/tgbNymZ7vqY',
            'desc' => 'Sharing session mengenai pendekatan persuasif dalam membina generasi muda.'
        ],
        [
            'title' => 'Dokumentasi Festival Anak Sholeh 2023',
            'category' => 'Arsip Kegiatan',
            'date' => '15 Apr 2024',
            'url' => 'https://www.youtube.com/embed/9xwazD5SyVg',
            'desc' => 'Highlight keseruan lomba dan penampilan santri pada FAS tahun lalu.'
        ],
        [
            'title' => 'Panduan Laporan Keuangan Masjid',
            'category' => 'Administrasi',
            'date' => '01 Mei 2024',
            'url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'desc' => 'Cara mudah menyusun laporan arus kas yang transparan dan akuntabel.'
        ],
    ];
}; ?>

<div>
    <div class="relative bg-[#0B1120] pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[20%] left-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <span class="text-primary font-semibold tracking-wider uppercase text-sm mb-4 block">Media</span>
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Video Tutorial</h1>
            <p class="text-zinc-400 text-lg leading-relaxed max-w-2xl mx-auto">
                Kumpulan video panduan, materi pembelajaran, dan dokumentasi kegiatan untuk menunjang pembinaan.
            </p>
        </div>
    </div>

    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            <div class="flex justify-between items-center mb-10">
                <h2 class="text-2xl font-bold text-zinc-900">Materi Terbaru</h2>
                <div class="hidden md:block">
                    <input type="text" placeholder="Cari video..." class="px-4 py-2 border border-zinc-200 rounded-lg text-sm focus:outline-none focus:border-primary/30 focus:ring-1 focus:ring-primary/30 bg-white">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($videos as $video)
                    <div class="bg-white rounded-2xl overflow-hidden border border-zinc-100 shadow-sm hover:shadow-xl hover:border-primary/50 transition-all duration-300 group flex flex-col h-full">

                        <div class="relative w-full aspect-video bg-black">
                            <iframe
                                src="{{ $video['url'] }}"
                                title="{{ $video['title'] }}"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                class="absolute top-0 left-0 w-full h-full"
                            ></iframe>
                        </div>

                        <div class="p-6 flex flex-col flex-grow">
                            <div class="flex justify-between items-start mb-3">
                                <span class="inline-block px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-primary/10 text-primary">
                                    {{ $video['category'] }}
                                </span>
                                <span class="text-xs text-zinc-400 flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    {{ $video['date'] }}
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-zinc-900 mb-2 line-clamp-2 group-hover:text-primary transition-colors">
                                {{ $video['title'] }}
                            </h3>

                            <p class="text-sm text-zinc-500 line-clamp-3 mb-4 flex-grow">
                                {{ $video['desc'] }}
                            </p>

                            <div class="pt-4 border-t border-zinc-100 mt-auto">
                                <button class="text-sm font-semibold text-zinc-900 group-hover:text-primary flex items-center gap-2 transition-colors">
                                    Tonton Video
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </section>
</div>
