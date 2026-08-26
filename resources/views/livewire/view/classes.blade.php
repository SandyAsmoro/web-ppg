<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.landing')] #[Title('Daftar Kelas Generus - PPG Kediri Barat')] class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $villageFilter = '';

    #[Url]
    public $groupFilter = '';

    #[Url]
    public $levelFilter = '';

    #[Url]
    public $genderFilter = '';

    // Reset pagination saat melakukan search/filter
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedVillageFilter()
    {
        $this->groupFilter = ''; // Reset kelompok jika desa berubah
        $this->resetPage();
    }
    public function updatedGroupFilter()
    {
        $this->resetPage();
    }
    public function updatedLevelFilter()
    {
        $this->resetPage();
    }
    public function updatedGenderFilter()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->villageFilter = '';
        $this->groupFilter = '';
        $this->levelFilter = '';
        $this->genderFilter = '';
        $this->resetPage();
    }

    // --- Data Source ---

    // Sumber tunggal daftar "kelas" per Jenjang, disamakan dengan skema yang dipakai di
    // form Generus admin (Caberawit: PAUD 1/2 + SD Kelas 1-6, Pra-Remaja: SMP Kelas 7-9,
    // Remaja: SMA Kelas 10-12). Dipakai untuk membangun dropdown filter Jenjang & untuk
    // mem-parsing value "Jenjang:Kelas" di generus_list(). Catatan: halaman ini komponen Volt
    // terpisah dari generus-management admin, jadi daftarnya sengaja diduplikasi di sini --
    // kalau skema kelas berubah lagi di masa depan, ingat untuk update KEDUA tempat.
    #[Computed]
    public function jenjangFilterOptions()
    {
        return [
            'Caberawit' => [
                'PAUD 1' => 'PAUD 1',
                'PAUD 2' => 'PAUD 2',
                'SD Kelas 1' => 'SD Kelas 1',
                'SD Kelas 2' => 'SD Kelas 2',
                'SD Kelas 3' => 'SD Kelas 3',
                'SD Kelas 4' => 'SD Kelas 4',
                'SD Kelas 5' => 'SD Kelas 5',
                'SD Kelas 6' => 'SD Kelas 6',
            ],
            'Pra-Remaja' => [
                'SMP Kelas 7' => 'SMP Kelas 7',
                'SMP Kelas 8' => 'SMP Kelas 8',
                'SMP Kelas 9' => 'SMP Kelas 9',
            ],
            'Remaja' => [
                'SMA Kelas 10' => 'SMA Kelas 10',
                'SMA Kelas 11' => 'SMA Kelas 11',
                'SMA Kelas 12' => 'SMA Kelas 12',
            ],
        ];
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')
            ->distinct()
            ->where('village', '!=', 'Pondok Pesantren') // Hilangkan Pondok Pesantren dari filter Desa
            ->orderBy('village')
            ->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren') // Hilangkan kelompok milik Pondok Pesantren
            ->when($this->villageFilter, function ($q) {
                $q->where('village', $this->villageFilter);
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function generus_list()
    {
        return Generus::with('location')
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            })
            ->when($this->villageFilter, function ($q) {
                $q->whereHas('location', function ($sub) {
                    $sub->where('village', $this->villageFilter);
                });
            })
            ->when($this->groupFilter, function ($q) {
                $q->where('location_id', $this->groupFilter);
            })
            // --- LOGIKA FILTER JENJANG & KELAS ---
            ->when($this->levelFilter, function ($q) {
                // 1. Filter Detail Kelas (mis. "Caberawit:SD Kelas 3", "Pra-Remaja:SMP Kelas 8",
                //    "Remaja:SMA Kelas 11") -- berlaku untuk semua jenjang yang punya kelas,
                //    bukan cuma Caberawit lagi.
                if (str_contains($this->levelFilter, ':')) {
                    [$levelPart, $kelasPart] = explode(':', $this->levelFilter, 2);
                    $q->where('level', $levelPart)->where('caberawit_level', $kelasPart);
                }
                // 2. Filter Pra-Nikah (Gabungan Pra-Nikah & Mahasiswa)
                elseif ($this->levelFilter === 'Pra-Nikah') {
                    $q->whereIn('level', ['Pra-Nikah', 'Mahasiswa']);
                }
                // 3. Filter Jenjang umum (Semua Caberawit / Semua Pra-Remaja / Semua Remaja /
                //    Mahasiswa murni)
                else {
                    $q->where('level', $this->levelFilter);
                }
            })
            ->when($this->genderFilter, function ($q) {
                $q->where('gender', $this->genderFilter);
            })
            ->orderBy('name', 'asc')
            ->paginate(12);
    }
}; ?>

{{-- 1. Tambahkan x-data state di wrapper utama --}}
<div x-data="{ photoModalOpen: false, photoModalSrc: '' }">
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Tambahan style untuk cursor zoom */
        .cursor-zoom-in {
            cursor: zoom-in;
        }

        .cursor-zoom-out {
            cursor: zoom-out;
        }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute top-[20%] right-[20%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Generus</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Daftar Generus</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Database Generus Kediri Barat Jenjang Caberawit, Pra Remaja, Remaja, Usia Mandiri / Pra Nikah &
                Mahasiswa
            </p>
        </div>
    </div>

    {{-- Section Content --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- 1. Filters & Search --}}
            <div class="mb-10 flex flex-col lg:flex-row gap-4 justify-between items-center">
                {{-- Search --}}
                <div class="w-full lg:w-1/3 relative">
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama siswa..."
                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                {{-- Dropdowns --}}
                <div class="w-full lg:w-2/3 flex flex-col md:flex-row gap-3 justify-end">

                    {{-- Filter Desa --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="villageFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary text-sm">
                            <option value="">Semua Desa</option>
                            @foreach ($this->villages as $v)
                                <option value="{{ $v }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelompok --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="groupFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary text-sm">
                            <option value="">Semua Kelompok</option>
                            @foreach ($this->groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Jenjang (UPDATED: sesuai skema kelas baru, berlaku untuk
                         Caberawit, Pra-Remaja, dan Remaja) --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="levelFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary text-sm">
                            <option value="">Semua Jenjang</option>

                            @foreach ($this->jenjangFilterOptions as $level => $kelasList)
                                <optgroup label="{{ $level }}">
                                    <option value="{{ $level }}">Semua {{ $level }}</option>
                                    @foreach ($kelasList as $kelasValue => $kelasLabel)
                                        <option value="{{ $level }}:{{ $kelasValue }}">{{ $level }} - {{ $kelasLabel }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach

                            <optgroup label="Lainnya">
                                <option value="Pra-Nikah">Pra-Nikah (Inc. Mhs)</option>
                                <option value="Mahasiswa">Mahasiswa</option>
                            </optgroup>
                        </select>
                    </div>

                    {{-- Filter Gender --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="genderFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary text-sm">
                            <option value="">Semua Gender</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 2. Grid Data --}}
            @if ($this->generus_list->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($this->generus_list as $item)
                        {{-- CARD DESIGN --}}
                        <div
                            class="bg-white rounded-2xl p-8 border border-zinc-200 shadow-sm hover:shadow-lg hover:border-primary/30 transition-all duration-300 group relative overflow-hidden flex flex-col items-center text-center">

                            {{-- [BARU] Banner Background (LinkedIn Style) --}}
                            {{-- Membedakan warna berdasarkan Gender --}}
                            <div
                                class="absolute top-0 left-0 w-full h-24 {{ $item->gender == 'Laki-laki' ? 'bg-gradient-to-r from-blue-400 to-cyan-300' : 'bg-gradient-to-r from-pink-400 to-rose-300' }}">
                            </div>

                            {{-- Dekorasi Lingkaran Background --}}
                            <div
                                class="absolute -right-8 -top-8 w-32 h-32 bg-white/10 rounded-full transition-colors pointer-events-none">
                            </div>

                            {{-- LOGIKA WARNA JENJANG --}}
                            @php
                                $levelColor = match ($item->level) {
                                    'Caberawit' => 'bg-green-100 text-green-700 border-green-200',
                                    'Pra-Remaja' => 'bg-orange-100 text-orange-700 border-orange-200',
                                    'Remaja' => 'bg-blue-100 text-blue-700 border-blue-200',
                                    'Pra-Nikah' => 'bg-purple-100 text-purple-700 border-purple-200',
                                    'Mahasiswa' => 'bg-cyan-100 text-cyan-700 border-cyan-200',
                                    default => 'bg-zinc-100 text-zinc-700 border-zinc-200',
                                };
                            @endphp

                            {{-- Foto Besar --}}
                            <div class="relative mb-6 flex justify-center w-full z-10">
                                <div class="relative">
                                    {{-- Wrapper Foto --}}
                                    <div class="w-32 h-32 rounded-full border-4 border-white shadow-md overflow-hidden bg-zinc-100 flex items-center justify-center group-hover:scale-105 transition-transform duration-500 {{ $item->photo ? 'cursor-pointer' : '' }}"
                                        @if ($item->photo) @click="photoModalSrc = '{{ Storage::url($item->photo) }}'; photoModalOpen = true" @endif>
                                        @if ($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <div
                                                class="w-full h-full flex items-center justify-center bg-zinc-100 text-zinc-300">
                                                <flux:icon.user class="size-12" />
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Gender Badge --}}
                                    <div class="absolute bottom-1 right-1 w-8 h-8 rounded-full border-2 border-white shadow-sm flex items-center justify-center text-white {{ $item->gender == 'Laki-laki' ? 'bg-blue-500' : 'bg-pink-500' }}"
                                        title="{{ $item->gender }}">
                                        @if ($item->gender == 'Laki-laki')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"
                                                class="w-4 h-4" fill="currentColor">
                                                <path
                                                    d="M384 96C384 78.3 398.3 64 416 64L544 64C561.7 64 576 78.3 576 96L576 224C576 241.7 561.7 256 544 256C526.3 256 512 241.7 512 224L512 173.3L417 268.3C436.5 296.7 448 331 448 368.1C448 465.3 369.2 544.1 272 544.1C174.8 544.1 96 465.2 96 368C96 270.8 174.8 192 272 192C309 192 343.4 203.4 371.8 223L466.8 128L416.1 128C398.4 128 384.1 113.7 384.1 96zM272 480C333.9 480 384 429.9 384 368C384 306.1 333.9 256 272 256C210.1 256 160 306.1 160 368C160 429.9 210.1 480 272 480z" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"
                                                class="w-4 h-4" fill="currentColor">
                                                <path
                                                    d="M208 240C208 178.1 258.1 128 320 128C381.9 128 432 178.1 432 240C432 301.9 381.9 352 320 352C258.1 352 208 301.9 208 240zM351.9 413.1C433.9 398.1 496 326.3 496 240C496 142.8 417.2 64 320 64C222.8 64 144 142.8 144 240C144 326.3 206.1 398.1 288.1 413.1C288 414.1 288 415 288 416L288 480L256 480C238.3 480 224 494.3 224 512C224 529.7 238.3 544 256 544L288 544L288 576C288 593.7 302.3 608 320 608C337.7 608 352 593.7 352 576L352 544L384 544C401.7 544 416 529.7 416 512C416 494.3 401.7 480 384 480L352 480L352 416C352 415 352 414.1 351.9 413.1z" />
                                            </svg>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Nama & Jenjang --}}
                            <div class="relative z-10 w-full mb-4">
                                <h3 class="font-bold text-zinc-800 text-xl leading-tight mb-2 truncate group-hover:text-primary transition-colors"
                                    title="{{ $item->name }}">
                                    {{ $item->name }}
                                </h3>

                                {{-- Badge Jenjang --}}
                                <span
                                    class="inline-block px-3 py-1 rounded-md text-xs font-semibold border {{ $levelColor }}">
                                    {{ $item->level }}
                                    @if ($item->caberawit_level)
                                        ({{ $item->caberawit_level }})
                                    @endif
                                </span>
                            </div>

                            {{-- Info Lokasi (Footer Card) --}}
                            <div
                                class="w-full mt-auto pt-4 border-t border-zinc-100 flex items-center justify-between text-sm text-zinc-500 relative z-10">
                                <div class="flex flex-col items-center w-1/2 border-r border-zinc-100">
                                    <span
                                        class="text-[10px] uppercase font-bold text-zinc-400 tracking-wider">Desa</span>
                                    <span
                                        class="font-medium truncate max-w-full px-2">{{ $item->location->village ?? '-' }}</span>
                                </div>
                                <div class="flex flex-col items-center w-1/2">
                                    <span
                                        class="text-[10px] uppercase font-bold text-zinc-400 tracking-wider">Kelompok</span>
                                    <span
                                        class="font-medium truncate max-w-full px-2">{{ $item->location->name ?? '-' }}</span>
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-12">
                    {{ $this->generus_list->links() }}
                </div>
            @else
                {{-- Empty State --}}
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <div class="w-20 h-20 bg-zinc-100 rounded-full flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-zinc-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-zinc-700">Data Tidak Ditemukan</h3>
                    <p class="text-zinc-500 mt-2 max-w-md">
                        Tidak ada generus yang sesuai dengan kriteria pencarian atau filter yang Anda pilih.
                    </p>

                    {{-- TOMBOL RESET --}}
                    <button wire:click="resetFilters"
                        class="mt-6 px-6 py-2 bg-white border border-zinc-200 text-zinc-600 rounded-lg hover:bg-zinc-50 hover:text-zinc-800 transition font-medium shadow-sm">
                        Reset Filter
                    </button>
                </div>
            @endif

        </div>
    </section>

    {{-- Modal Foto Zoom (Fixed Z-Index & Overlay) --}}
    <template x-teleport="body">
        <div x-show="photoModalOpen" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" @keydown.escape.window="photoModalOpen = false" {{-- PERBAIKAN: z-[9999] agar di atas Navbar (z-50), bg-black/90 untuk overlay gelap pekat --}}
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/90 backdrop-blur-md p-4"
            style="display: none;">

            {{-- Card Container --}}
            <div @click.outside="photoModalOpen = false"
                class="relative w-full min-w-[20rem] max-w-xl aspect-square bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-zinc-200 dark:border-zinc-700">

                {{-- Tombol Close --}}
                <button @click="photoModalOpen = false"
                    class="absolute top-4 right-4 z-50 p-2 bg-white/80 dark:bg-zinc-800/80 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-full text-zinc-500 dark:text-zinc-400 transition-colors backdrop-blur-sm shadow-sm border border-zinc-200 dark:border-zinc-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                {{-- Image Container --}}
                <div x-data="{ zoomed: false }"
                    class="w-full h-full flex items-center justify-center bg-zinc-50 dark:bg-black/50 p-6 overflow-hidden">

                    <img :src="photoModalSrc"
                        :class="zoomed ? 'scale-[1.75] cursor-zoom-out' : 'scale-100 cursor-zoom-in'"
                        @click="zoomed = !zoomed"
                        class="max-w-full max-h-full object-contain transition-transform duration-300 rounded shadow-sm select-none"
                        alt="Foto Generus Besar">
                </div>
            </div>
        </div>
    </template>
</div>
