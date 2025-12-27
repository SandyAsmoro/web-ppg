@php
    // MOCK DATA: Ini simulasi data dari Database.
    // Nanti bisa diganti dengan: $news = \App\Models\Post::latest()->take(3)->get();
    $news = [
        [
            'title' => 'Asrama Liburan Sekolah Generus Karangsono',
            'category' => 'Kurikulum',
            'date' => '22 Des 2025',
            'image' => asset('images/artikel1.jpeg'),
            'excerpt' => 'kegiatan pembinaan selama masa liburan sekolah yang bertujuan mengisi waktu dengan aktivitas positif, edukatif, dan religius. Program ini difokuskan pada peningkatan keimanan, akhlak mulia, kedisiplinan, serta kebersamaan generasi penerus melalui pembelajaran agama, pembiasaan ibadah, dan kegiatan yang membangun 29 karakter.'
        ],
        [
            'title' => 'Pertemuan Generus Tahfidzul Qur\'an Bandar',
            'category' => 'Tahfidz',
            'date' => '19 Des 2025',
            'image' => asset('images/artikel2.jpeg'),
            'excerpt' => 'Kegiatan pembinaan generasi penerus yang berfokus pada peningkatan hafalan Al-Qur’an, pemahaman nilai-nilai Islam, serta pembentukan karakter religius, disiplin, dan berakhlak mulia. Kegiatan ini menjadi wadah silaturahmi, motivasi, dan evaluasi agar Generus terus istiqamah mencintai dan mengamalkan Al-Qur’an dalam kehidupan sehari-hari.'
        ],
        [
            'title' => 'Juara Umum Kejurkot Persinas ASAD Kota Kediri 2025',
            'category' => 'Olahraga & Seni',
            'date' => '30 Nov 2025',
            'image' => asset('images/artikel3.jpeg'),
            'excerpt' => 'Atas izin Allah SWT, Generus Kediri Barat berhasil meraih Juara Umum Kejuaraan Kota Persinas ASAD Kota Kediri Tahun 2025. Prestasi ini menjadi bukti keberhasilan program kerja pembinaan bidang ORSENI dalam membina generasi muda yang sehat, berprestasi, disiplin, dan berakhlak mulia.'
        ]
    ];
@endphp

<section id="news" class="py-24 bg-zinc-50 relative z-10">
    <div class="absolute -bottom-[25%] right-0 w-[500px] h-[500px] bg-zinc-200 rounded-full blur-3xl opacity-50 pointer-events-none -z-10"></div>

    <div class="container mx-auto px-6">

        <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
            <div class="max-w-2xl">
                <span class="text-primary font-semibold tracking-wider uppercase text-sm">Update Terbaru</span>
                <h2 class="text-3xl md:text-4xl font-bold text-zinc-700 mt-2">Artikel Kegiatan</h2>
                <p class="text-zinc-500 mt-4 text-lg">
                    Dapatkan informasi terkini seputar kegiatan PPG Kediri Barat.
                </p>
            </div>

            <a href="{{ route('news.index') }}" class="group flex items-center gap-2 text-zinc-700 font-semibold hover:text-primary transition-colors">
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
                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        <div class="absolute top-4 left-4">
                            <span class="bg-white/90 backdrop-blur-sm text-zinc-700 text-xs font-bold px-3 py-1 rounded-full shadow-sm">
                                {{ $item['category'] }}
                            </span>
                        </div>
                    </div>

                    <div class="flex-1 p-6 flex flex-col">
                        <div class="text-zinc-400 text-sm mb-3 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" /></svg>
                            {{ $item['date'] }}
                        </div>

                        <h3 class="text-xl font-bold text-zinc-700 mb-3 leading-snug group-hover:text-primary transition-colors">
                            <a href="#">
                                {{ $item['title'] }}
                            </a>
                        </h3>

                        <p class="text-zinc-500 text-sm leading-relaxed mb-6 line-clamp-3">
                            {{ $item['excerpt'] }}
                        </p>

                        <div class="mt-auto pt-6 border-t border-zinc-200 flex items-center justify-between">
                            <span class="text-sm font-semibold text-primary group-hover:underline cursor-pointer">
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
