<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.landing')] #[Title('Struktur Pengurus - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Struktur... (Data tetap sama)
    public $structures = [
        'Pembina' => [['name' => 'H. Fiklul Choir', 'role' => 'Pembina Utama', 'group' => 'Banyakan'], ['name' => 'H. Sujud Sugianto', 'role' => 'Pembina', 'group' => 'Pojok'], ['name' => 'H. Achmad Yoesoef, M.A., M.Pd.', 'role' => 'Pembina', 'group' => 'Bandar'], ['name' => 'H. Hasanudin', 'role' => 'Pembina', 'group' => 'Maesan']],
        'Pengurus Harian' => [['name' => 'Seka Agus Setiawan', 'role' => 'Ketua', 'group' => 'Pulosari'], ['name' => 'Adi Nurrohman, S.Pd', 'role' => 'Wakil Ketua', 'group' => 'Pojok Barat'], ['name' => 'H. Yudha Prasetyo, S.E.', 'role' => 'Wakil Ketua', 'group' => 'Muning'], ['name' => 'Maulana Akbar Asy Syidiqie, S.Pd.', 'role' => 'Sekretaris', 'group' => 'Templek'], ['name' => 'Shandy Sadewa Asmoro, S.Kom.', 'role' => 'Sekretaris', 'group' => 'Templek'], ['name' => 'H. Mujianto, S.Sos', 'role' => 'Bendahara', 'group' => 'Bujel'], ['name' => 'Denny Kristanto', 'role' => 'Bendahara', 'group' => 'Brojoguno']],
        'Bidang Kurikulum' => [['name' => 'Afry Aris Setiawan, S.Pd', 'role' => 'Anggota', 'group' => 'Bujel'], ['name' => 'Bagus Nughroho, S.Pd', 'role' => 'Anggota', 'group' => 'Bujel'], ['name' => 'Saiful Bahri, S.Pd', 'role' => 'Anggota', 'group' => 'Bagol 1'], ['name' => 'Nanang Aji Saputro S.P', 'role' => 'Anggota', 'group' => 'Bagol 2'], ['name' => 'Adhar Nurdianto', 'role' => 'Anggota', 'group' => 'Pojok Raya']],
        'Tenaga Pendidik' => [['name' => 'Anas Rofiudin, S.H.', 'role' => 'Anggota', 'group' => 'Brojoguno'], ['name' => 'Reyhan Haisung Aulada A., S.Pd.', 'role' => 'Anggota', 'group' => 'Banyakan'], ['name' => 'Shelly Ayu Adlina', 'role' => 'Anggota', 'group' => 'Pilangbangu'], ['name' => 'Erna F., S.Pd', 'role' => 'Anggota', 'group' => 'Brojoguno']],
        'Penggalang Dana' => [['name' => 'M. Sakri, Aptnh', 'role' => 'Anggota', 'group' => 'Bujel'], ['name' => 'Afin Nasrulloh', 'role' => 'Anggota', 'group' => 'Pojok Barat']],
        'Sarana Prasarana' => [['name' => 'Saiful Arifin', 'role' => 'Anggota', 'group' => 'Pilangbangu'], ['name' => 'Jamaludin Abdul Wahid', 'role' => 'Anggota', 'group' => 'Pojok Barat']],
        'Muda Mudi' => [['name' => 'Budianto, S.Pd', 'role' => 'Anggota', 'group' => 'Brojoguno'], ['name' => 'Dadang Satria', 'role' => 'Anggota', 'group' => 'Muning'], ['name' => 'Hadi Sidiq Kurniawan', 'role' => 'Anggota', 'group' => 'Templek']],
        'Olahraga & Seni' => [['name' => 'Lubis Saputra', 'role' => 'Anggota', 'group' => 'Brojoguno'], ['name' => 'Muslimin', 'role' => 'Anggota', 'group' => 'Mrican'], ['name' => 'Budi Agung Nugroho', 'role' => 'Anggota', 'group' => 'Bagol 1'], ['name' => 'Ryo Dino Fransisko', 'role' => 'Anggota', 'group' => 'Mrican']],
        'Kemandirian' => [['name' => 'Bambang Tri Laksono', 'role' => 'Anggota', 'group' => 'Pojok Barat'], ['name' => 'H. Ahmad Lutfi Said', 'role' => 'Anggota', 'group' => 'Pilangbangu'], ['name' => 'Ariski Bagus Setiawan', 'role' => 'Anggota', 'group' => 'Maesan']],
        'Keputrian' => [['name' => 'Dra. Hj. Wahyuni', 'role' => 'Anggota', 'group' => 'Muning'], ['name' => 'Anis Kristianingsih', 'role' => 'Anggota', 'group' => 'Bandar Anyar'], ['name' => 'Adelia Yudiana Alfauz', 'role' => 'Anggota', 'group' => 'PPUQ'], ['name' => 'Desi Puji Lestari', 'role' => 'Anggota', 'group' => 'Bandar Anyar'], ['name' => 'Anita Dwi Kurmiasari', 'role' => 'Anggota', 'group' => 'Brojoguno']],
        'Bimbingan & Konseling' => [['name' => 'Agung Basuki, S.Pd', 'role' => 'Anggota', 'group' => 'Bandar Anyar'], ['name' => 'Umar Khamdan', 'role' => 'Anggota', 'group' => 'Pojok Barat'], ['name' => 'Dwi Kiswanto', 'role' => 'Anggota', 'group' => 'Mrican'], ['name' => 'Sukowaluyo', 'role' => 'Anggota', 'group' => 'Banyakan'], ['name' => 'Ana Nurfaidah S,Pd', 'role' => 'Anggota', 'group' => 'Pojok Barat'], ['name' => 'Retno Ning Udiarti', 'role' => 'Anggota', 'group' => 'Bandar Lor'], ['name' => 'Titik Hariyani, S.Pd.', 'role' => 'Anggota', 'group' => 'Pojok Barat']],
        'Tahfidz' => [['name' => 'Nanang Amrulloh', 'role' => 'Anggota', 'group' => 'Pojok Utara'], ['name' => 'Ari Yuda', 'role' => 'Anggota', 'group' => 'PPUQ'], ['name' => 'Iskandar', 'role' => 'Anggota', 'group' => 'PPUQ'], ['name' => 'Zainul Fawas', 'role' => 'Anggota', 'group' => 'PPNHA']],
    ];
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
                Menampilkan susunan kepengurusan Penggerak Pembina Generus (PPG) <br class="hidden md:block">
                yang berkhidmat untuk wilayah Daerah Kediri Barat.
            </p>
        </div>
    </div>

    {{-- Background Section Light (F6F6F6) --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            @foreach ($structures as $category => $members)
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
                            <div
                                class="bg-white rounded-2xl p-6 border border-zinc-200 shadow-sm hover:shadow-lg hover:border-primary/30 transition-all duration-300 group relative overflow-hidden">

                                <div
                                    class="absolute -right-6 -top-6 w-24 h-24 bg-primary/5 rounded-full group-hover:bg-primary/10 transition-colors">
                                </div>

                                <div class="relative mb-5">
                                    {{-- Avatar BG: bg-zinc-100 (Secondary BG) --}}
                                    <div
                                        class="w-20 h-20 rounded-full border-4 border-white shadow-md overflow-hidden bg-zinc-100 mx-auto sm:mx-0">
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($member['name']) }}&background=random&color=fff&size=128"
                                            alt="{{ $member['name'] }}" class="w-full h-full object-cover">
                                    </div>
                                </div>

                                <div class="text-center sm:text-left relative z-10">
                                    {{-- Nama: text-zinc-700 --}}
                                    <h3
                                        class="text-lg font-bold text-zinc-700 leading-tight mb-1 group-hover:text-primary transition-colors">
                                        {{ $member['name'] }}
                                    </h3>

                                    <div class="text-sm font-medium text-zinc-500 mb-4">
                                        {{ $member['role'] }}
                                    </div>

                                    {{-- Badge Group: bg-zinc-100 --}}
                                    <div
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-100 border border-zinc-200 text-xs font-semibold text-zinc-600 group-hover:bg-primary group-hover:text-white group-hover:border-primary transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20"
                                            fill="currentColor">
                                            <path fill-rule="evenodd"
                                                d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z"
                                                clip-rule="evenodd" />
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
