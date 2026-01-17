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

new #[Layout('components.layouts.landing')] #[Title('Daftar Generus Unggulan (GUN) - PPG Kediri Barat')] class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $villageFilter = '';

    #[Url]
    public $groupFilter = '';

    #[Url]
    public $levelFilter = '';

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

    public function resetFilters()
    {
        $this->search = '';
        $this->villageFilter = '';
        $this->groupFilter = '';
        $this->levelFilter = '';
        $this->resetPage();
    }

    // --- Data Source ---

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        return Location::query()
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
            ->where('is_gun', true) // FILTER KHUSUS GUN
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
            ->when($this->levelFilter, function ($q) {
                $q->where('level', $this->levelFilter);
            })
            ->orderBy('name', 'asc')
            ->paginate(12);
    }
}; ?>

<div>
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            {{-- Background Blob: Amber for GUN --}}
            <div
                class="absolute top-[20%] right-[20%] w-96 h-96 bg-amber-500 rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-amber-500/30 text-amber-100 text-xs font-semibold uppercase tracking-wider bg-amber-500/20 backdrop-blur-sm">
                Generus Unggulan
            </span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Generus Unggulan (GUN)</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Daftar Generus Unggulan yang memiliki prestasi dan dedikasi tinggi di PPG Kediri Barat.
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama generus..."
                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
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
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm">
                            <option value="">Semua Desa</option>
                            @foreach ($this->villages as $v)
                                <option value="{{ $v }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelompok --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="groupFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm">
                            <option value="">Semua Kelompok</option>
                            @foreach ($this->groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Jenjang --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="levelFilter"
                            class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-500 text-sm">
                            <option value="">Semua Jenjang</option>
                            <option value="Caberawit">Caberawit</option>
                            <option value="Pra-Remaja">Pra-Remaja</option>
                            <option value="Remaja">Remaja</option>
                            <option value="Pra-Nikah">Pra-Nikah</option>
                            <option value="Mahasiswa">Mahasiswa</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 2. Grid Data --}}
            @if ($this->generus_list->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($this->generus_list as $item)
                        <div
                            class="bg-white rounded-2xl border border-zinc-200 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group overflow-hidden flex flex-col items-center text-center">

                            {{-- LOGIKA WARNA JENJANG --}}
                            @php
                                $levelColor = match ($item->level) {
                                    'Caberawit' => 'bg-green-100 text-green-700 border-green-200',
                                    'Pra-Remaja' => 'bg-orange-100 text-orange-700 border-orange-200',
                                    'Remaja' => 'bg-blue-100 text-blue-700 border-blue-200',
                                    'Pra-Nikah' => 'bg-purple-100 text-purple-700 border-purple-200',
                                    default => 'bg-zinc-100 text-zinc-700 border-zinc-200',
                                };
                            @endphp

                            {{-- Banner Header Gradient (BEDA WARNA LAKI vs PEREMPUAN) --}}
                            <div class="w-full h-20 bg-gradient-to-r transition-colors duration-500
                                {{ $item->gender == 'Laki-laki'
                                    ? 'from-amber-500 to-orange-400 group-hover:from-amber-600 group-hover:to-orange-500'
                                    : 'from-rose-500 to-pink-500 group-hover:from-rose-600 group-hover:to-pink-600' }}">
                            </div>

                            {{-- Foto Besar --}}
                            <div class="-mt-10 mb-3 relative">
                                <div
                                    class="w-20 h-20 rounded-full bg-white border-4 border-white shadow-md overflow-hidden relative group-hover:scale-105 transition-transform duration-500">
                                    @if ($item->photo)
                                        <img src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}"
                                            class="w-full h-full object-cover">
                                    @else
                                        <div
                                            class="w-full h-full flex items-center justify-center bg-zinc-100 text-zinc-300">
                                            <flux:icon.user class="size-8" />
                                        </div>
                                    @endif
                                </div>

                                {{-- Icon GUN Badge (WARNA MENGIKUTI GENDER) --}}
                                <div class="absolute bottom-0 right-0 w-6 h-6 rounded-full border-2 border-white shadow-sm flex items-center justify-center text-white
                                    {{ $item->gender == 'Laki-laki' ? 'bg-amber-500' : 'bg-rose-500' }}"
                                    title="GUN">
                                    <flux:icon.star class="size-3.5" variant="solid" />
                                </div>
                            </div>

                            {{-- Nama & Jenjang --}}
                            <div class="px-4 pb-2 w-full">
                                <h3 class="font-bold text-zinc-800 text-lg mb-1 truncate transition-colors
                                    {{ $item->gender == 'Laki-laki' ? 'group-hover:text-amber-600' : 'group-hover:text-rose-600' }}">
                                    {{ $item->name }}
                                </h3>

                                {{-- Badge Jenjang --}}
                                <span
                                    class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold border {{ $levelColor }}">
                                    {{ $item->level }}
                                </span>
                            </div>

                            {{-- Info Lokasi --}}
                            <div
                                class="mt-auto w-full bg-zinc-50 border-t border-zinc-100 p-3 grid grid-cols-2 gap-2 text-sm">
                                <div class="text-center border-r border-zinc-200">
                                    <span
                                        class="block text-[10px] text-zinc-400 uppercase font-bold tracking-wider">Desa</span>
                                    <span
                                        class="text-zinc-700 font-medium truncate px-1 block">{{ $item->location->village ?? '-' }}</span>
                                </div>
                                <div class="text-center">
                                    <span
                                        class="block text-[10px] text-zinc-400 uppercase font-bold tracking-wider">Kelompok</span>
                                    <span
                                        class="text-zinc-700 font-medium truncate px-1 block">{{ $item->location->name ?? '-' }}</span>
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
                        Tidak ada generus GUN yang sesuai dengan kriteria pencarian atau filter yang Anda pilih.
                    </p>

                    <button wire:click="resetFilters"
                        class="mt-6 px-6 py-2 bg-white border border-zinc-200 text-zinc-600 rounded-lg hover:bg-zinc-50 hover:text-zinc-800 transition font-medium shadow-sm">
                        Reset Filter
                    </button>
                </div>
            @endif

        </div>
    </section>
</div>
