<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.landing')] #[Title('Program Kerja - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Program Kerja
    public $programs = [
        'Kesekretariatan' => [
            [
                'title' => 'Pengajian Rutin Cabe Rawit',
                'desc' => 'Pembinaan intensif untuk usia PAUD hingga SD dengan materi bacaan, tulisan, dan hafalan.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
            [
                'title' => 'Festival Anak Sholeh (FAS)',
                'desc' => 'Ajang perlombaan dan kreativitas santri untuk mengevaluasi hasil pembinaan tahunan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Ujian Munaqosoh',
                'desc' => 'Evaluasi kenaikan tingkat santri TPQ secara serentak di seluruh PAC.',
                'type' => 'Semester',
                'color' => 'bg-purple-100 text-purple-700',
            ],
        ],
        'Kurikulum' => [
            [
                'title' => 'Pengajian Rutin Cabe Rawit',
                'desc' => 'Pembinaan intensif untuk usia PAUD hingga SD dengan materi bacaan, tulisan, dan hafalan.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
            [
                'title' => 'Festival Anak Sholeh (FAS)',
                'desc' => 'Ajang perlombaan dan kreativitas santri untuk mengevaluasi hasil pembinaan tahunan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Ujian Munaqosoh',
                'desc' => 'Evaluasi kenaikan tingkat santri TPQ secara serentak di seluruh PAC.',
                'type' => 'Semester',
                'color' => 'bg-purple-100 text-purple-700',
            ],
        ],
        'Tenaga Pendidik' => [
            [
                'title' => 'Keakraban Alam Terbuka',
                'desc' => 'Kegiatan camping dan outbound untuk mempererat kerukunan dan kekompakan remaja.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Seminar Pranikah',
                'desc' => 'Pembekalan wawasan pernikahan bagi remaja usia nikah agar siap membina rumah tangga.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
            [
                'title' => 'Olahraga Bersama (Futsal/Badminton)',
                'desc' => 'Wadah penyaluran hobi dan kesehatan jasmani remaja putra dan putri.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
        ],
        'Penggalang Dana' => [
            [
                'title' => 'Keakraban Alam Terbuka',
                'desc' => 'Kegiatan camping dan outbound untuk mempererat kerukunan dan kekompakan remaja.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Seminar Pranikah',
                'desc' => 'Pembekalan wawasan pernikahan bagi remaja usia nikah agar siap membina rumah tangga.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
            [
                'title' => 'Olahraga Bersama (Futsal/Badminton)',
                'desc' => 'Wadah penyaluran hobi dan kesehatan jasmani remaja putra dan putri.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
        ],
        'Sarana Prasarana' => [
            [
                'title' => 'Keakraban Alam Terbuka',
                'desc' => 'Kegiatan camping dan outbound untuk mempererat kerukunan dan kekompakan remaja.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Seminar Pranikah',
                'desc' => 'Pembekalan wawasan pernikahan bagi remaja usia nikah agar siap membina rumah tangga.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
            [
                'title' => 'Olahraga Bersama (Futsal/Badminton)',
                'desc' => 'Wadah penyaluran hobi dan kesehatan jasmani remaja putra dan putri.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
        ],
        'Muda Mudi' => [
            [
                'title' => 'Perawatan Gedung Sekretariat',
                'desc' => 'Pemeliharaan fasilitas gedung pusat kegiatan agar tetap layak dan nyaman digunakan.',
                'type' => 'Rutin',
                'color' => 'bg-green-100 text-green-700',
            ],
            [
                'title' => 'Pengadaan Multimedia',
                'desc' => 'Upgrade peralatan audio visual untuk mendukung kegiatan hybrid dan dokumentasi.',
                'type' => 'Proyek',
                'color' => 'bg-red-100 text-red-700',
            ],
        ],
        'Olahraga & Seni' => [
            [
                'title' => 'Bakti Sosial & Santunan',
                'desc' => 'Penyaluran bantuan sembako kepada dhuafa dan masyarakat sekitar yang membutuhkan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Kerja Bakti Lingkungan',
                'desc' => 'Partisipasi aktif generus dalam menjaga kebersihan lingkungan desa/kelurahan setempat.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
        ],
        'Kemandirian' => [
            [
                'title' => 'Bakti Sosial & Santunan',
                'desc' => 'Penyaluran bantuan sembako kepada dhuafa dan masyarakat sekitar yang membutuhkan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Kerja Bakti Lingkungan',
                'desc' => 'Partisipasi aktif generus dalam menjaga kebersihan lingkungan desa/kelurahan setempat.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
        ],
        'Keputrian' => [
            [
                'title' => 'Bakti Sosial & Santunan',
                'desc' => 'Penyaluran bantuan sembako kepada dhuafa dan masyarakat sekitar yang membutuhkan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Kerja Bakti Lingkungan',
                'desc' => 'Partisipasi aktif generus dalam menjaga kebersihan lingkungan desa/kelurahan setempat.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
        ],
        'Bimbingan & Konseling' => [
            [
                'title' => 'Bakti Sosial & Santunan',
                'desc' => 'Penyaluran bantuan sembako kepada dhuafa dan masyarakat sekitar yang membutuhkan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Kerja Bakti Lingkungan',
                'desc' => 'Partisipasi aktif generus dalam menjaga kebersihan lingkungan desa/kelurahan setempat.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
        ],
        'Tahfidz' => [
            [
                'title' => 'Bakti Sosial & Santunan',
                'desc' => 'Penyaluran bantuan sembako kepada dhuafa dan masyarakat sekitar yang membutuhkan.',
                'type' => 'Tahunan',
                'color' => 'bg-blue-100 text-blue-700',
            ],
            [
                'title' => 'Kerja Bakti Lingkungan',
                'desc' => 'Partisipasi aktif generus dalam menjaga kebersihan lingkungan desa/kelurahan setempat.',
                'type' => 'Insidental',
                'color' => 'bg-orange-100 text-orange-700',
            ],
        ],
    ];
};
?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute bottom-[20%] right-[20%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Program Kerja</h1>
            {{-- Text: zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Garis besar kegiatan yang dirancang untuk mencapai visi organisasi dalam satu periode kepengurusan.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">

                <div class="lg:col-span-3">
                    <div class="sticky top-24 space-y-2">
                        {{-- Heading Sidebar: zinc-700 --}}
                        <h3 class="text-lg font-bold text-zinc-700 mb-4 px-4">Bidang Program</h3>
                        @foreach (array_keys($programs) as $key)
                            {{-- Link Sidebar: border-zinc-200 --}}
                            <a href="#{{ Str::slug($key) }}"
                                class="block px-4 py-3 rounded-lg text-zinc-500 hover:bg-white hover:text-primary hover:shadow-sm transition-all text-sm font-medium border border-transparent hover:border-zinc-200">
                                {{ $key }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-9 space-y-16">
                    @foreach ($programs as $category => $items)
                        <div id="{{ Str::slug($category) }}" class="scroll-mt-28">
                            <div class="flex items-center gap-4 mb-6">
                                <div class="w-2 h-8 bg-primary rounded-full"></div>
                                {{-- Heading Category: zinc-700 --}}
                                <h2 class="text-2xl font-bold text-zinc-700">{{ $category }}</h2>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach ($items as $item)
                                    {{-- Card: border-zinc-200 --}}
                                    <div
                                        class="bg-white p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-md hover:border-primary/30 transition-all group">
                                        <div class="flex justify-between items-start mb-4">
                                            {{-- Icon BG: bg-zinc-100 --}}
                                            <div
                                                class="w-10 h-10 rounded-lg bg-zinc-100 flex items-center justify-center text-zinc-400 group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                                </svg>
                                            </div>
                                            <span
                                                class="px-2.5 py-1 rounded-md text-xs font-bold uppercase {{ $item['color'] }}">
                                                {{ $item['type'] }}
                                            </span>
                                        </div>

                                        {{-- Title: zinc-700 --}}
                                        <h3
                                            class="text-lg font-bold text-zinc-700 mb-2 group-hover:text-primary transition-colors">
                                            {{ $item['title'] }}
                                        </h3>
                                        <p class="text-zinc-500 text-sm leading-relaxed">
                                            {{ $item['desc'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>
    </section>
</div>
