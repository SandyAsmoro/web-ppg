<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.landing')] #[Title('Struktur Pengurus - PPG Kediri Barat')]
class extends Component {
    public function structures()
    {
        return \App\Models\Structure::query()
            // Urutkan kategori sesuai urutan paten baku
            ->orderByRaw("
                CASE category
                    WHEN 'Pembina' THEN 1
                    WHEN 'Pengurus Harian' THEN 2
                    WHEN 'Bidang Kurikulum' THEN 3
                    WHEN 'Tenaga Pendidik' THEN 4
                    WHEN 'Penggalang Dana' THEN 5
                    WHEN 'Sarana Prasarana' THEN 6
                    WHEN 'Muda Mudi' THEN 7
                    WHEN 'Olahraga & Seni' THEN 8
                    WHEN 'Kemandirian' THEN 9
                    WHEN 'Keputrian' THEN 10
                    WHEN 'Bimbingan & Konseling' THEN 11
                    WHEN 'Tahfidz' THEN 12
                    ELSE 13
                END
            ")
            // Urutkan jabatan (role) sesuai urutan paten baku di dalam masing-masing kategori
            ->orderByRaw("
                CASE role
                    WHEN 'Pembina' THEN 1
                    WHEN 'Ketua' THEN 2
                    WHEN 'Wakil Ketua' THEN 3
                    WHEN 'Sekretaris' THEN 4
                    WHEN 'Bendahara' THEN 5
                    WHEN 'Koor. Bidang' THEN 6
                    WHEN 'Anggota' THEN 7
                    ELSE 8
                END
            ")
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('category');
    }
}; ?>

<div>
    {{-- Menggunakan bg-zinc-700 (Brand Dark) --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute bottom-[-10%] left-[-5%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Susunan Pengurus</h1>
            {{-- Menggunakan text-zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Menampilkan Database Pengurus Harian dan Pengurus Bidang Penggerak Pembina Generus (PPG) Daerah Kediri Barat
            </p>
        </div>
    </div>

    {{-- Background Section Light (F6F6F6) --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            @foreach ($this->structures() as $category => $members)
                <div class="mb-12 last:mb-0">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="h-8 w-1.5 bg-primary rounded-full"></div>
                        {{-- Judul Kategori: text-zinc-700 --}}
                        <h2 class="text-2xl font-bold text-zinc-700">{{ $category }}</h2>
                        <div class="flex-grow h-px bg-zinc-200"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        @foreach ($members as $member)
                            {{-- Card: Border-zinc-200 --}}
                            <div class="bg-white rounded-2xl p-8 border border-zinc-200 shadow-sm hover:shadow-lg hover:border-primary/30 transition-all duration-300 group relative overflow-hidden flex flex-col items-center">
                                <div class="absolute -right-8 -top-8 w-32 h-32 bg-primary/5 rounded-full group-hover:bg-primary/10 transition-colors"></div>
                                <div class="relative mb-6 flex justify-center w-full">
                                    <div class="w-50 h-50 rounded-full border-4 border-white shadow-md overflow-hidden bg-zinc-100 flex items-center justify-center">
                                        <img src="{{ $member->photo_url }}" alt="Foto {{ $member->name }}" class="w-full h-full object-cover">
                                    </div>
                                </div>
                                <div class="text-center relative z-10 w-full">
                                    <h3 class="text-xl font-bold text-zinc-700 leading-tight mb-1 group-hover:text-primary transition-colors">
                                        {{ $member->name }}
                                    </h3>
                                    <div class="text-base font-medium text-zinc-500 mb-4">
                                        {{ $member->role }}
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-100 border border-zinc-200 text-sm font-semibold text-zinc-600 group-hover:bg-primary group-hover:text-white group-hover:border-primary transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                                        </svg>
                                        {{ $member->group }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

        </div>
    </section>
</div>
