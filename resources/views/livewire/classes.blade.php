<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;

new
#[Layout('components.layouts.landing')]
#[Title('Daftar Kelas Generus - PPG Kediri Barat')]
class extends Component {
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $groupFilter = '';

    #[Url]
    public $levelFilter = '';

    // Reset pagination saat melakukan search/filter
    public function updatedSearch() { $this->resetPage(); }
    public function updatedGroupFilter() { $this->resetPage(); }
    public function updatedLevelFilter() { $this->resetPage(); }

    public function with(): array
    {
        // 1. MOCK DATA: Simulasi Database
        $groups = ['Pulosari', 'Pojok Barat', 'Muning', 'Templek', 'Bujel', 'Brojoguno', 'Mrican', 'Banyakan', 'Pilangbangu', 'Bandar Anyar', 'PPUQ'];
        $levels = ['Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah'];

        $dummyData = collect([]);

        for ($i = 1; $i <= 60; $i++) {
            // Logika Nama
            $name = 'Generus ' . ($i % 2 == 0 ? 'Putri' : 'Putra') . ' ' . $i;

            // Logika Level (Distribusi Merata)
            $levelIndex = $i % 4;

            $dummyData->push([
                'id' => $i,
                'name' => $name,
                'group' => $groups[array_rand($groups)],
                'level' => $levels[$levelIndex],
                // PERUBAHAN DI SINI: Menggunakan UI Avatars (Inisial)
                'photo' => 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&size=128&bold=true&font-size=0.33'
            ]);
        }

        // 2. LOGIC FILTERING
        $filteredData = $dummyData->filter(function ($item) {
            $matchesSearch = $this->search === '' || stripos($item['name'], $this->search) !== false;
            $matchesGroup = $this->groupFilter === '' || $item['group'] === $this->groupFilter;
            $matchesLevel = $this->levelFilter === '' || $item['level'] === $this->levelFilter;

            return $matchesSearch && $matchesGroup && $matchesLevel;
        });

        // 3. PAGINATION
        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = $filteredData->slice(($currentPage - 1) * $perPage, $perPage)->all();
        $paginatedItems = new LengthAwarePaginator($currentItems, $filteredData->count(), $perPage, $currentPage, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);

        return [
            'generus_list' => $paginatedItems,
            'groups_list' => $groups,
            'levels_list' => $levels
        ];
    }
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute top-[20%] left-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Generus</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Daftar Kelas Generus</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Data peserta didik generus yang aktif mengikuti pembinaan di wilayah Kediri Barat.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            {{-- Toolbar: Search & Filters --}}
            <div class="bg-white p-4 rounded-2xl border border-zinc-200 shadow-sm mb-10 flex flex-col lg:flex-row gap-4 justify-between items-center">

                {{-- Search Input --}}
                <div class="relative w-full lg:flex-grow">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                        class="block w-full pl-10 pr-3 py-2.5 border border-zinc-200 rounded-xl leading-5 bg-zinc-50 text-zinc-900 placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary sm:text-sm transition duration-150 ease-in-out"
                        placeholder="Cari nama generus...">
                </div>

                {{-- Filters Wrapper --}}
                <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">

                    {{-- Filter Tingkatan (Level) --}}
                    <div class="w-full sm:w-48">
                        <select wire:model.live="levelFilter"
                            class="block w-full pl-3 pr-10 py-2.5 text-base border-zinc-200 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm rounded-xl bg-zinc-50 text-zinc-700 cursor-pointer">
                            <option value="">Semua Tingkatan</option>
                            @foreach($levels_list as $level)
                                <option value="{{ $level }}">{{ $level }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelompok --}}
                    <div class="w-full sm:w-48">
                        <select wire:model.live="groupFilter"
                            class="block w-full pl-3 pr-10 py-2.5 text-base border-zinc-200 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm rounded-xl bg-zinc-50 text-zinc-700 cursor-pointer">
                            <option value="">Semua Kelompok</option>
                            @foreach($groups_list as $group)
                                <option value="{{ $group }}">{{ $group }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Loading State --}}
            <div wire:loading.class="opacity-50 pointer-events-none" class="transition-opacity duration-300">

                @if($generus_list->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 mb-12">
                        @foreach($generus_list as $student)
                            {{-- Card Generus --}}
                            <div class="bg-white rounded-2xl overflow-hidden border border-zinc-200 shadow-sm hover:shadow-xl hover:border-primary/30 transition-all duration-300 group flex flex-col items-center text-center p-6 relative">

                                {{-- Background Pattern Top --}}
                                <div class="absolute top-0 left-0 w-full h-20 bg-gradient-to-b from-zinc-50 to-transparent"></div>

                                {{-- Photo (Inisial) --}}
                                <div class="relative w-28 h-28 mb-4">
                                    <div class="absolute inset-0 bg-primary/10 rounded-full animate-pulse group-hover:hidden"></div>
                                    <img src="{{ $student['photo'] }}"
                                         alt="{{ $student['name'] }}"
                                         class="w-full h-full object-cover rounded-full border-4 border-white shadow-md group-hover:scale-105 transition-transform duration-300 relative z-10">

                                    {{-- Level Badge --}}
                                    <span class="absolute bottom-0 right-0 bg-white p-1 rounded-full shadow-sm z-20 border border-zinc-100" title="{{ $student['level'] }}">
                                        @if($student['level'] == 'Caberawit')
                                            <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" /></svg>
                                            </div>
                                        @elseif($student['level'] == 'Pra-Remaja')
                                            <div class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z" /></svg>
                                            </div>
                                        @elseif($student['level'] == 'Remaja')
                                            <div class="w-6 h-6 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" /></svg>
                                            </div>
                                        @elseif($student['level'] == 'Pra-Nikah')
                                            <div class="w-6 h-6 rounded-full bg-pink-100 flex items-center justify-center text-pink-600">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        @endif
                                    </span>
                                </div>

                                {{-- Name & Group --}}
                                <h3 class="text-lg font-bold text-zinc-700 mb-1 group-hover:text-primary transition-colors">
                                    {{ $student['name'] }}
                                </h3>

                                <div class="flex flex-wrap justify-center gap-2 mb-4">
                                    {{-- Group Badge --}}
                                    <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-zinc-100 border border-zinc-200 text-[10px] font-semibold text-zinc-500 uppercase tracking-wide">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                                        </svg>
                                        {{ $student['group'] }}
                                    </div>

                                    {{-- Level Text Badge --}}
                                    <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border text-[10px] font-semibold uppercase tracking-wide
                                        @if($student['level'] == 'Caberawit') bg-green-50 border-green-200 text-green-700
                                        @elseif($student['level'] == 'Pra-Remaja') bg-blue-50 border-blue-200 text-blue-700
                                        @elseif($student['level'] == 'Remaja') bg-purple-50 border-purple-200 text-purple-700
                                        @elseif($student['level'] == 'Pra-Nikah') bg-pink-50 border-pink-200 text-pink-700
                                        @endif">
                                        {{ $student['level'] }}
                                    </div>
                                </div>

                                {{-- Action Button --}}
                                {{-- <button class="mt-auto w-full py-2 rounded-lg bg-zinc-50 text-zinc-600 text-xs font-bold border border-zinc-200 hover:bg-primary hover:text-white hover:border-primary transition-colors">
                                    Lihat Profil Lengkap
                                </button> --}}

                            </div>
                        @endforeach
                    </div>

                    {{-- Pagination Links --}}
                    <div class="mt-8">
                        {{ $generus_list->links() }}
                    </div>

                @else
                    {{-- Empty State --}}
                    <div class="flex flex-col items-center justify-center py-20 text-center">
                        <div class="w-20 h-20 bg-zinc-100 rounded-full flex items-center justify-center mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-zinc-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-zinc-700">Data Tidak Ditemukan</h3>
                        <p class="text-zinc-500 mt-2 max-w-md">
                            Tidak ada generus yang sesuai dengan kriteria pencarian atau filter yang Anda pilih.
                        </p>
                        <button wire:click="$set('search', ''); $set('groupFilter', ''); $set('levelFilter', '');"
                            class="mt-6 px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-primary-dark transition">
                            Reset Filter
                        </button>
                    </div>
                @endif

            </div>
        </div>
    </section>
</div>
