<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Struktur Pengurus - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Struktur ini didesain agar mudah diganti dengan query database nantinya.
    // Format: 'Nama Kategori' => [ Array Anggota ]

    public $structures = [
        'Pengurus Harian' => [
            ['name' => 'Seka Agus Setiawan', 'role' => 'Ketua', 'group' => 'Pulosari'],
            ['name' => 'Adi Nurrohman, S.Pd', 'role' => 'Wakil Ketua', 'group' => 'Pojok Barat'],
            ['name' => 'H. Yudha Prasetyo, S.E.', 'role' => 'Wakil Ketua', 'group' => 'Muning'],
            ['name' => 'Maulana Akbar Asy Syidiqie, S.Pd.', 'role' => 'Sekretaris', 'group' => 'Templek'],
            ['name' => 'Shandy Sadewa Asmoro, S.Kom.', 'role' => 'Sekretaris', 'group' => 'Templek'],
            ['name' => 'H. Mujianto, S.Sos', 'role' => 'Bendahara', 'group' => 'Bujel'],
            ['name' => 'Denny Kristanto', 'role' => 'Bendahara', 'group' => 'Brojoguno'],
        ],
        'Bidang Kurikulum' => [
            ['name' => 'Afry Aris Setiawan, S.Pd', 'role' => 'Anggota', 'group' => 'Bujel'],
            ['name' => 'Bagus Nughroho, S.Pd', 'role' => 'Anggota', 'group' => 'Bujel'],
            ['name' => 'Saiful Bahri, S.Pd', 'role' => 'Anggota', 'group' => 'Bagol 1'],
            ['name' => 'Nanang Aji Saputro S.P', 'role' => 'Anggota', 'group' => 'Bagol 2'],
            ['name' => 'Adhar Nurdianto', 'role' => 'Anggota', 'group' => 'Pojok Raya'],
        ],
        'Tenaga Pendidik' => [
            ['name' => 'Anas Rofiudin, SH', 'role' => 'Anggota', 'group' => 'Brojoguno'],
            ['name' => 'Reyhan Haisung Aulada A., S.Pd.', 'role' => 'Anggota', 'group' => 'Banyakan'],
            ['name' => 'Shelly Ayu Adlina', 'role' => 'Anggota', 'group' => 'Pilangbangu'],
            ['name' => 'Erna F. S.Pd', 'role' => 'Anggota', 'group' => 'Brojoguno'],
        ],
        'Penggalang Dana & Sarana' => [
            ['name' => 'M. Sakri, Aptnh', 'role' => 'Penggalang Dana', 'group' => 'Bujel'],
            ['name' => 'Afin Nasrulloh', 'role' => 'Penggalang Dana', 'group' => 'Pojok Barat'],
            ['name' => 'Saiful Arifin', 'role' => 'Sarana Prasarana', 'group' => 'Pilangbangu'],
            ['name' => 'Jamaludin Abdul Wahid', 'role' => 'Sarana Prasarana', 'group' => 'Pojok Barat'],
        ],
        'Kemandirian & Muda Mudi' => [
            ['name' => 'Budianto, S.Pd', 'role' => 'Muda Mudi', 'group' => 'Brojoguno'],
            ['name' => 'Dadang Satria', 'role' => 'Muda Mudi', 'group' => 'Muning'],
            ['name' => 'Hadi Sidiq Kurniawan', 'role' => 'Muda Mudi', 'group' => 'Templek'],
            ['name' => 'Budi Agung Nugroho', 'role' => 'Kemandirian', 'group' => 'Bagol 1'],
            ['name' => 'Ryo Dino Fransisko', 'role' => 'Kemandirian', 'group' => 'Mrican'],
            ['name' => 'Bambang Tri Laksono', 'role' => 'Kemandirian', 'group' => 'Pojok Barat'],
            ['name' => 'H. Ahmad Lutfi Said', 'role' => 'Kemandirian', 'group' => 'Pilangbangu'],
            ['name' => 'Ariski Bagus Setiawan', 'role' => 'Kemandirian', 'group' => 'Maesan'],
        ],
        'Olahraga & Seni' => [
            ['name' => 'Lubis Saputra', 'role' => 'Anggota', 'group' => 'Brojoguno'],
            ['name' => 'Muslimin', 'role' => 'Anggota', 'group' => 'Mrican'],
        ],
        'Keputrian' => [
            ['name' => 'Dra. Hj. Wahyuni', 'role' => 'Anggota', 'group' => 'Muning'],
            ['name' => 'Anis Kristianingsih', 'role' => 'Anggota', 'group' => 'Bandar Anyar'],
            ['name' => 'Adelia Yudiana Alfauz', 'role' => 'Anggota', 'group' => 'PPUQ'],
            ['name' => 'Desi Puji Lestari', 'role' => 'Anggota', 'group' => 'Bandar Anyar'],
            ['name' => 'Anita Dwi Kurmiasari', 'role' => 'Anggota', 'group' => 'Brojoguno'],
        ],
        'Bimbingan & Konseling' => [
            ['name' => 'Agung Basuki, S.Pd', 'role' => 'Anggota', 'group' => 'Bandar Anyar'],
            ['name' => 'Umar Khamdan', 'role' => 'Anggota', 'group' => 'Pojok Barat'],
            ['name' => 'Dwi Kiswanto (Pol)', 'role' => 'Anggota', 'group' => 'Mrican'],
            ['name' => 'Sukowaluyo', 'role' => 'Anggota', 'group' => 'Banyakan'],
            ['name' => 'Ana Nurfaidah S,Pd', 'role' => 'Anggota', 'group' => 'Pojok Barat'],
            ['name' => 'Retno Ning Udiarti', 'role' => 'Anggota', 'group' => 'Bandar Lor'],
            ['name' => 'Titik Hariyani, S.Pd.', 'role' => 'Anggota', 'group' => 'Pojok Barat'],
        ],
        'Tahfidz' => [
            ['name' => 'Nanang Amrulloh', 'role' => 'Anggota', 'group' => 'Pojok Utara'],
            ['name' => 'Ari Yuda', 'role' => 'Anggota', 'group' => 'PPUQ'],
            ['name' => 'Iskandar', 'role' => 'Anggota', 'group' => 'PPUQ'],
            ['name' => 'Zainul Fawas', 'role' => 'Anggota', 'group' => 'PPNHA'],
        ]
    ];
}; ?>

<div>
    <div class="relative bg-[#0B1120] pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[-10%] left-[-5%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <span class="text-primary font-semibold tracking-wider uppercase text-sm mb-4 block">Profile</span>
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Susunan Pengurus PPG</h1>
            <p class="text-zinc-400 text-lg leading-relaxed max-w-2xl mx-auto">
                Penggerak Pembina Generus (PPG) Daerah Kediri Barat
            </p>
        </div>
    </div>

    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            @foreach($structures as $category => $members)
                <div class="mb-12 last:mb-0">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="h-8 w-1.5 bg-primary rounded-full"></div>
                        <h2 class="text-2xl font-bold text-zinc-800">{{ $category }}</h2>
                        <div class="flex-grow h-px bg-zinc-200"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        @foreach($members as $member)
                            <div class="bg-white rounded-2xl p-6 border border-zinc-100 shadow-sm hover:shadow-lg hover:border-primary/30 transition-all duration-300 group relative overflow-hidden">

                                <div class="absolute -right-6 -top-6 w-24 h-24 bg-primary/5 rounded-full group-hover:bg-primary/10 transition-colors"></div>

                                <div class="relative mb-5">
                                    <div class="w-20 h-20 rounded-full border-4 border-white shadow-md overflow-hidden bg-zinc-100 mx-auto sm:mx-0">
                                        {{-- Catatan: Untuk nama yang tidak memiliki foto asli, saya menggunakan layanan ui-avatars.com yang secara otomatis membuat inisial nama mereka. Nanti saat backend siap, Anda tinggal mengganti src img-nya. --}}
                                        <img
                                            src="https://ui-avatars.com/api/?name={{ urlencode($member['name']) }}&background=random&color=fff&size=128"
                                            alt="{{ $member['name'] }}"
                                            class="w-full h-full object-cover"
                                        >
                                    </div>
                                </div>

                                <div class="text-center sm:text-left relative z-10">
                                    <h3 class="text-lg font-bold text-zinc-900 leading-tight mb-1 group-hover:text-primary transition-colors">
                                        {{ $member['name'] }}
                                    </h3>

                                    <div class="text-sm font-medium text-zinc-500 mb-4">
                                        {{ $member['role'] }}
                                    </div>

                                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-600 group-hover:bg-primary group-hover:text-white group-hover:border-primary transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                                        </svg>
                                        {{ $member['group'] }}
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
