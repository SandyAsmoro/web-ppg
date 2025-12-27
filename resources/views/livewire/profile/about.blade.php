<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Tentang Kami - PPG Kediri Barat')]
class extends Component {
    // Logic tambahan bisa ditambahkan di sini
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute top-[-10%] right-[-5%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>
        
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Tentang PPG Kediri Barat</h1>
            {{-- Text: zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Mengenal lebih dekat peran dan dedikasi kami dalam membina generasi penerus yang unggul dan berkarakter.
            </p>
        </div>
    </div>

    <section class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="flex flex-col lg:flex-row gap-16 items-start">

                <div class="w-full lg:w-1/2">
                    {{-- Heading: zinc-700 --}}
                    <h2 class="text-3xl font-bold text-zinc-700 mb-6">Siapa Kami?</h2>
                    <div class="prose prose-lg text-zinc-500 space-y-6 text-justify">
                        <p>
                            <strong class="text-zinc-700">Penggerak Pembina Generus (PPG) Kediri Barat</strong> adalah sebuah organisasi kemasyarakatan yang berfokus pada pembinaan karakter dan pendidikan generasi muda, mulai dari usia dini hingga pra-nikah.
                        </p>
                        <p>
                            Berdiri dengan semangat untuk menciptakan insan yang profesional religius, kami berkomitmen memfasilitasi pendidikan non-formal yang berbasis pada nilai-nilai luhur, kemandirian, dan budi pekerti yang baik.
                        </p>
                        <p>
                            Wilayah kerja kami mencakup area Kediri Barat, di mana kami menaungi berbagai kegiatan pembinaan seperti majelis taklim, kelas keterampilan, olahraga, dan kegiatan sosial kemasyarakatan lainnya.
                        </p>
                    </div>

                    <div class="mt-10 p-6 bg-primary/5 border-l-4 border-primary rounded-r-xl">
                        <p class="text-zinc-700 italic font-medium">
                            "Membangun generasi bukan hanya soal kecerdasan intelektual, tetapi juga tentang membentuk hati yang bersih dan perilaku yang mulia."
                        </p>
                    </div>
                </div>

                <div class="w-full lg:w-1/2">
                    <div class="relative rounded-2xl overflow-hidden shadow-2xl border-4 border-white">
                        <img
                            src="https://images.unsplash.com/photo-1531545514256-b1400bc00f31?q=80&w=1974&auto=format&fit=crop"
                            alt="Kegiatan PPG"
                            class="w-full h-auto object-cover hover:scale-105 transition-transform duration-700"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent flex items-end p-8">
                            <div class="text-white">
                                <h3 class="font-bold text-xl">Kebersamaan & Kemandirian</h3>
                                <p class="text-sm opacity-90">Salah satu kegiatan pembinaan remaja.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- Section Values: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 border-t border-zinc-200">
        <div class="container mx-auto px-6 text-center">
            <h2 class="text-3xl font-bold text-zinc-700 mb-12">Nilai Utama Kami</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                {{-- Card: Border zinc-200 --}}
                <div class="bg-white p-8 rounded-xl shadow-sm border border-zinc-200">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-lg flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    </div>
                    <h3 class="font-bold text-lg mb-2 text-zinc-700">Berilmu</h3>
                    <p class="text-sm text-zinc-500">Mengutamakan keilmuan agama dan umum sebagai dasar kehidupan.</p>
                </div>
                <div class="bg-white p-8 rounded-xl shadow-sm border border-zinc-200">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-lg flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" /></svg>
                    </div>
                    <h3 class="font-bold text-lg mb-2 text-zinc-700">Berakhlakul Karimah</h3>
                    <p class="text-sm text-zinc-500">Membentuk karakter sopan santun, rukun, kompak, dan kerjasama yang baik.</p>
                </div>
                <div class="bg-white p-8 rounded-xl shadow-sm border border-zinc-200">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-lg flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </div>
                    <h3 class="font-bold text-lg mb-2 text-zinc-700">Mandiri</h3>
                    <p class="text-sm text-zinc-500">Mencetak individu yang mampu berdiri di atas kaki sendiri dan bermanfaat.</p>
                </div>
            </div>
        </div>
    </section>
</div>
