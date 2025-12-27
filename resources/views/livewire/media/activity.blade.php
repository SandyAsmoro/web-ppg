<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Video Kegiatan (Shorts) - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Youtube Shorts
    // Pastikan URL menggunakan format embed: https://www.youtube.com/embed/{VIDEO_ID}
    public $shorts = [
        [
            'title' => 'Keseruan Outbound Cabe Rawit 2024',
            'date' => '12 Des 2024',
            'url' => 'https://www.youtube.com/embed/x2YBYgY5Mvk', // Ganti ID
            'views' => '1.2K',
        ],
        [
            'title' => 'Highlight Festival Anak Sholeh',
            'date' => '10 Nov 2024',
            'url' => 'https://youtube.com/embed/IE8SlGdlpsk?si=cSoaLM-RNo1n13y1', // Ganti ID
            'views' => '850',
        ],
        [
            'title' => 'Gotong Royong Kebersihan Masjid',
            'date' => '05 Okt 2024',
            'url' => 'https://www.youtube.com/embed/shorts_id_3', // Ganti ID
            'views' => '2.1K',
        ],
        [
            'title' => 'Persiapan Pengajian Akbar',
            'date' => '20 Sep 2024',
            'url' => 'https://www.youtube.com/embed/shorts_id_4', // Ganti ID
            'views' => '3.4K',
        ],
         [
            'title' => 'Suasana Pondok Ramadhan',
            'date' => '15 Apr 2024',
            'url' => 'https://www.youtube.com/embed/shorts_id_5', // Ganti ID
            'views' => '5.6K',
        ],
    ];
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[10%] right-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Media</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Video Kegiatan</h1>
            {{-- Text: zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Cuplikan momen seru dan inspiratif dari berbagai kegiatan generus dalam format video singkat.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- Grid disesuaikan untuk format Vertical (Shorts) --}}
            {{-- Menggunakan lebih banyak kolom (up to 4 atau 5) karena card lebih ramping --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                @foreach($shorts as $video)
                    {{-- Card: border-zinc-200 --}}
                    <div class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:border-primary/50 transition-all duration-300 group flex flex-col">

                        {{-- Aspect Ratio 9:16 untuk Shorts --}}
                        <div class="relative w-full aspect-[9/16] bg-black">
                            <iframe
                                src="{{ $video['url'] }}"
                                title="{{ $video['title'] }}"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                class="absolute top-0 left-0 w-full h-full"
                            ></iframe>

                            {{-- Overlay Gradient untuk teks di atas video (Opsional style TikTok/Reels) --}}
                            <div class="absolute inset-0 pointer-events-none border-b-4 border-primary/0 group-hover:border-primary transition-all duration-300"></div>
                        </div>

                        <div class="p-5">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-xs text-zinc-400 flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ $video['date'] }}
                                </span>
                                <span class="text-xs font-semibold text-primary bg-primary/5 px-2 py-0.5 rounded-full">
                                    Shorts
                                </span>
                            </div>

                            {{-- Title: zinc-700 --}}
                            <h3 class="text-base font-bold text-zinc-700 mb-1 line-clamp-2 group-hover:text-primary transition-colors">
                                {{ $video['title'] }}
                            </h3>

                            <div class="flex items-center gap-1 text-xs text-zinc-500 mt-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                {{ $video['views'] }} Ditonton
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </section>
</div>
