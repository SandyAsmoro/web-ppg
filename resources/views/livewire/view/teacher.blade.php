<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Teacher;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.landing')] #[Title('Data Tenaga Pendidik - PPG Kediri Barat')] class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $villageFilter = '';

    #[Url]
    public $groupFilter = '';

    #[Url]
    public $statusFilter = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedVillageFilter() {
        $this->groupFilter = '';
        $this->resetPage();
    }
    public function updatedGroupFilter() { $this->resetPage(); }
    public function updatedStatusFilter() { $this->resetPage(); }

    public function resetFilters()
    {
        $this->reset(['search', 'villageFilter', 'groupFilter', 'statusFilter']);
        $this->resetPage();
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')
            ->distinct()
            ->where('village', '!=', 'Pondok Pesantren')
            ->orderBy('village')
            ->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren')
            ->when($this->villageFilter, function ($q) {
                $q->where('village', $this->villageFilter);
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function teachers()
    {
        return Teacher::with('location')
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
            ->when($this->statusFilter, function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->orderBy('name', 'asc')
            ->paginate(12);
    }
}; ?>

<div x-data="{ photoModalOpen: false, photoModalSrc: '' }">
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .cursor-zoom-in { cursor: zoom-in; }
        .cursor-zoom-out { cursor: zoom-out; }
    </style>

    {{-- Header --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            {{-- Background Blob: Indigo/Violet for Education --}}
            <div class="absolute top-[20%] right-[20%] w-96 h-96 bg-indigo-500 rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-indigo-500/30 text-indigo-100 text-xs font-semibold uppercase tracking-wider bg-indigo-500/20 backdrop-blur-sm">
                SDM Unggul
            </span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Tenaga Pendidik</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Daftar Pengajar, Muballigh, dan Muballighot yang berdedikasi dalam pembinaan generus.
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama pendidik..."
                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                {{-- Dropdowns --}}
                <div class="w-full lg:w-2/3 flex flex-col md:flex-row gap-3 justify-end">
                    {{-- Filter Desa --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="villageFilter" class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            <option value="">Semua Desa</option>
                            @foreach ($this->villages as $v)
                                <option value="{{ $v }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelompok --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="groupFilter" class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            <option value="">Semua Kelompok</option>
                            @foreach ($this->groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Status --}}
                    <div class="w-full md:w-48">
                        <select wire:model.live="statusFilter" class="w-full pl-3 pr-8 py-3 rounded-xl border border-zinc-200 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            <option value="">Semua Status</option>
                            <option value="MT">MT (Muballigh Tugas)</option>
                            <option value="MS">MS (Muballigh Setempat)</option>
                            <option value="Guru Bantu">Guru Bantu</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 2. Grid Data --}}
            @if ($this->teachers->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($this->teachers as $item)
                        {{-- CARD DESIGN --}}
                        <div class="bg-white rounded-2xl p-8 border border-zinc-200 shadow-sm hover:shadow-lg hover:border-indigo-500/30 transition-all duration-300 group relative overflow-hidden flex flex-col items-center text-center">

                            {{-- Banner Background (Based on Status) --}}
                            @php
                                $bannerGradient = match($item->status) {
                                    'MT' => 'bg-gradient-to-r from-blue-400 to-cyan-300',
                                    'MS' => 'bg-gradient-to-r from-emerald-400 to-green-300',
                                    default => 'bg-gradient-to-r from-amber-400 to-orange-300', // Guru Bantu
                                };
                                $statusBadgeColor = match($item->status) {
                                    'MT' => 'bg-blue-100 text-blue-700 border-blue-200',
                                    'MS' => 'bg-green-100 text-green-700 border-green-200',
                                    default => 'bg-amber-100 text-amber-700 border-amber-200',
                                };
                            @endphp

                            <div class="absolute top-0 left-0 w-full h-24 {{ $bannerGradient }}"></div>

                            {{-- Dekorasi Lingkaran Background --}}
                            <div class="absolute -right-8 -top-8 w-32 h-32 bg-white/10 rounded-full transition-colors pointer-events-none"></div>

                            {{-- Foto Besar --}}
                            <div class="relative mb-6 flex justify-center w-full z-10">
                                <div class="relative">
                                    {{-- Wrapper Foto --}}
                                    <div class="w-32 h-32 rounded-full border-4 border-white shadow-md overflow-hidden bg-zinc-100 flex items-center justify-center group-hover:scale-105 transition-transform duration-500 {{ $item->photo ? 'cursor-pointer hover:opacity-90' : '' }}"
                                        @if ($item->photo) @click="photoModalSrc = '{{ Storage::url($item->photo) }}'; photoModalOpen = true" @endif>
                                        @if ($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center bg-zinc-100 text-zinc-300">
                                                <flux:icon.user class="size-12" />
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Nama & Status --}}
                            <div class="relative z-10 w-full mb-4">
                                <h3 class="font-bold text-zinc-800 text-xl leading-tight mb-2 truncate group-hover:text-indigo-600 transition-colors" title="{{ $item->name }}">
                                    {{ $item->name }}
                                </h3>

                                {{-- Badge Status --}}
                                <span class="inline-block px-3 py-1 rounded-md text-xs font-semibold border {{ $statusBadgeColor }}">
                                    {{ $item->status }}
                                </span>

                                {{-- Origin Group (Khusus MT) --}}
                                @if($item->status === 'MT' && $item->origin_group)
                                    <div class="text-[10px] text-zinc-500 mt-2 font-medium">
                                        Asal: {{ $item->origin_group }}
                                    </div>
                                @endif
                            </div>

                            {{-- Info Lokasi (Footer Card) --}}
                            <div class="w-full mt-auto pt-4 border-t border-zinc-100 flex items-center justify-between text-sm text-zinc-500 relative z-10">
                                <div class="flex flex-col items-center w-1/2 border-r border-zinc-100">
                                    <span class="text-[10px] uppercase font-bold text-zinc-400 tracking-wider">Desa</span>
                                    <span class="font-medium truncate max-w-full px-2">{{ $item->location->village ?? '-' }}</span>
                                </div>
                                <div class="flex flex-col items-center w-1/2">
                                    <span class="text-[10px] uppercase font-bold text-zinc-400 tracking-wider">Kelompok</span>
                                    <span class="font-medium truncate max-w-full px-2">{{ $item->location->name ?? '-' }}</span>
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-12">
                    {{ $this->teachers->links() }}
                </div>
            @else
                {{-- Empty State --}}
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <div class="w-20 h-20 bg-zinc-100 rounded-full flex items-center justify-center mb-4">
                        <flux:icon.academic-cap class="size-10 text-zinc-300" />
                    </div>
                    <h3 class="text-lg font-bold text-zinc-700">Data Tidak Ditemukan</h3>
                    <p class="text-zinc-500 mt-2 max-w-md">
                        Tidak ada tenaga pendidik yang sesuai dengan kriteria pencarian atau filter yang Anda pilih.
                    </p>
                    <button wire:click="resetFilters" class="mt-6 px-6 py-2 bg-white border border-zinc-200 text-zinc-600 rounded-lg hover:bg-zinc-50 hover:text-zinc-800 transition font-medium shadow-sm">
                        Reset Filter
                    </button>
                </div>
            @endif
        </div>
    </section>

    {{-- Modal Foto (Menggunakan Style Fix Terakhir) --}}
    <template x-teleport="body">
        <div x-show="photoModalOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @keydown.escape.window="photoModalOpen = false"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/90 backdrop-blur-md p-4"
            style="display: none;">

            <div @click.outside="photoModalOpen = false"
                 class="relative w-full min-w-[20rem] max-w-xl aspect-square bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-zinc-200 dark:border-zinc-700">

                <button @click="photoModalOpen = false"
                    class="absolute top-4 right-4 z-50 p-2 bg-white/80 dark:bg-zinc-800/80 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-full text-zinc-500 dark:text-zinc-400 transition-colors backdrop-blur-sm shadow-sm border border-zinc-200 dark:border-zinc-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div x-data="{ zoomed: false }"
                     class="w-full h-full flex items-center justify-center bg-zinc-50 dark:bg-black/50 p-6 overflow-hidden">
                    <img :src="photoModalSrc"
                        :class="zoomed ? 'scale-[1.75] cursor-zoom-out' : 'scale-100 cursor-zoom-in'"
                        @click="zoomed = !zoomed"
                        class="max-w-full max-h-full object-contain transition-transform duration-300 rounded shadow-sm select-none"
                        alt="Foto Tenaga Pendidik">
                </div>
            </div>
        </div>
    </template>
</div>
