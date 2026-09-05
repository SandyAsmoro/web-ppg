<?php

use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenerusExport;

new #[Layout('components.layouts.app')] #[Title('Data Generus')] class extends Component {
    use WithPagination;

    // UI State
    public $viewModalOpen = false;
    public $viewId = null;

    // Filter Table (array, dipakai untuk tree filter multi-select <x-filter-dropdown> --
    // disamakan dengan pola generus-management.blade.php milik super-admin)
    public $search = '';
    public $filterLevels = [];
    public $filterVillages = [];
    public $filterLocations = [];

    // --- LIFECYCLE HOOKS FOR FILTER ---
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterLevels()
    {
        $this->resetPage();
    }
    public function updatedFilterVillages()
    {
        $this->resetPage();
    }
    public function updatedFilterLocations()
    {
        $this->resetPage();
    }

    public function applyFilters()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'filterLevels', 'filterVillages', 'filterLocations']);
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters()
    {
        return filled($this->search) || !empty($this->filterLevels) || !empty($this->filterVillages) || !empty($this->filterLocations);
    }

    #[Computed]
    public function activeFilterCount()
    {
        return count($this->filterLevels) + count($this->filterVillages) + count($this->filterLocations);
    }

    // --- ACTIONS ---

    // 1. Export Excel
    public function export()
    {
        $timestamp = date('Y-m-d_H-i');

        // Diperbaiki: sebelumnya dikirim sebagai string tunggal (filterLevel/filterVillage/
        // filterLocation), padahal GenerusExport (sama dengan yang dipakai super-admin di
        // generus-management.blade.php) menerima array. Sekarang filter tree di halaman ini
        // juga sudah array, jadi otomatis cocok.
        return Excel::download(new GenerusExport($this->search, $this->filterLevels, $this->filterVillages, $this->filterLocations, Auth::user()), "data_generus_{$timestamp}.xlsx");
    }

    #[On('echo:generus-channel,.generus.created')]
    #[On('echo:generus-channel,.generus.updated')]
    #[On('echo:generus-channel,.generus.deleted')]
    public function refreshDataOnGenerusMutation()
    {
        // viewData sekarang murni #[Computed] dari $viewId (lihat showDetail()). Kalau modal
        // sedang terbuka tapi datanya sudah tidak ada (dihapus admin lain), tutup modalnya.
        if ($this->viewModalOpen && !$this->viewData) {
            $this->viewModalOpen = false;
            $this->viewId = null;
            $this->dispatch('notify', type: 'info', title: 'Informasi', message: 'Data ini baru saja dihapus oleh admin lain.');
        }

        unset($this->generus);
        $this->resetPage();
    }

    // 2. View Detail
    // Diperbaiki: sebelumnya method ini melakukan `$this->viewData = Generus::...findOrFail($id)`,
    // padahal `viewData` adalah method #[Computed] (lihat di bawah) -- menimpanya langsung
    // bikin nilainya "macet" ke snapshot saat itu dan tidak lagi reaktif terhadap $viewId,
    // sehingga pengecekan `!$this->viewData` di refreshDataOnGenerusMutation() di atas jadi
    // tidak bisa diandalkan. Method openViewModal() yang sudah benar pun ternyata tidak pernah
    // dipanggil dari Blade (kode mati) -- sekarang digabung jadi satu method showDetail() yang
    // benar, sesuai pola yang dipanggil di Blade.
    public function showDetail($id)
    {
        $this->viewId = $id;
        $this->viewModalOpen = true;
    }

    // --- COMPUTED PROPERTIES (Untuk Dropdown Filter) ---

    #[Computed]
    public function viewData()
    {
        if (!$this->viewId) {
            return null;
        }

        // Menggunakan find() biasa (bukan findOrFail), akan me-return null jika data tidak
        // ada, sehingga tidak akan menyebabkan error 404 -- ditangani oleh
        // refreshDataOnGenerusMutation() di atas kalau datanya terhapus saat modal terbuka.
        return Generus::with('location')->find($this->viewId);
    }

    #[Computed]
    public function jenjangOptions()
    {
        // Sumber kelas per Jenjang (skema baru: Caberawit PAUD 1/2 + SD Kelas 1-6, Pra-Remaja
        // SMP Kelas 7-9, Remaja SMA Kelas 10-12). Halaman ini komponen Volt terpisah dari
        // generus-management.blade.php milik super-admin (tidak berbagi kode PHP), jadi
        // daftarnya sengaja diduplikasi di sini -- kalau skema kelas berubah lagi, ingat update
        // KEDUA tempat (juga classes.blade.php di halaman publik).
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
            'Pra-Nikah' => [],
            'Mahasiswa' => [],
        ];
    }

    // Kolom DB tempat "kelas" tiap Jenjang disimpan. Caberawit, Pra-Remaja, dan Remaja
    // semuanya memakai kolom caberawit_level yang sama.
    protected function levelSubColumn(string $level): ?string
    {
        return match ($level) {
            'Caberawit', 'Pra-Remaja', 'Remaja' => 'caberawit_level',
            default => null,
        };
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function filterLocationsOption()
    {
        // Selalu muat SEMUA kelompok (tidak di-scope ke filterVillages yang sedang dicentang)
        // -- sesuai §7.8.1: opsi anak tidak boleh bergantung pada state checkbox parent. Di UI,
        // tiap kelompok dikelompokkan di bawah desanya sendiri-sendiri.
        return Location::where('name', '!=', 'Pondok Pesantren')->orderBy('village')->orderBy('name')->get();
    }

    // --- MAIN QUERY ---

    #[Computed]
    public function generus()
    {
        return Generus::query()
            ->with('location')
            // 1. Filter Search
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')->orWhere('parent_name', 'like', '%' . $this->search . '%');
                });
            })
            // 2. Filter Jenjang (multi-select; format "Jenjang:Kelas" untuk kelas spesifik,
            //    berlaku untuk Caberawit, Pra-Remaja, dan Remaja -- bukan cuma Caberawit lagi)
            ->when(!empty($this->filterLevels), function ($query) {
                $query->where(function ($q) {
                    foreach ($this->filterLevels as $lvl) {
                        if (str_contains($lvl, ':')) {
                            [$level, $sub] = explode(':', $lvl, 2);
                            $column = $this->levelSubColumn($level);
                            $q->orWhere(function ($x) use ($level, $column, $sub) {
                                $x->where('level', $level);
                                if ($column) {
                                    $x->where($column, $sub);
                                }
                            });
                        } else {
                            $q->orWhere('level', $lvl);
                        }
                    }
                });
            })
            // 3 & 4. Filter Desa + Kelompok (digabung satu selector, relasinya OR):
            //   - Desa dicentang    -> ambil SEMUA generus di desa tsb (semua kelompoknya).
            //   - Kelompok dicentang -> ambil generus kelompok spesifik itu saja.
            ->when(!empty($this->filterVillages) || !empty($this->filterLocations), function ($query) {
                $query->where(function ($q) {
                    if (!empty($this->filterVillages)) {
                        $q->orWhereHas('location', fn ($loc) => $loc->whereIn('village', $this->filterVillages));
                    }
                    if (!empty($this->filterLocations)) {
                        $q->orWhereIn('location_id', $this->filterLocations);
                    }
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Data Generus</flux:heading>
            <flux:subheading>Monitoring data generus Kediri Barat.</flux:subheading>
        </div>

        {{-- BUTTON GROUP (HANYA EXPORT) --}}
        <div class="flex flex-row gap-2 w-full md:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 md:flex-none justify-center">
                Export Excel
            </flux:button>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="relative w-full sm:flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, orang tua..."
                class="w-full rounded-lg border border-zinc-200 bg-white pl-9 pr-3 py-2 text-base text-zinc-900 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
        </div>

        <x-filter-dropdown
            label="Filter"
            :active="$this->hasActiveFilters"
            :count="$this->activeFilterCount"
            apply-action="applyFilters"
            reset-action="resetFilters"
            panel-class="w-full sm:w-80"
        >
            <x-filter-dropdown.group heading="Jenjang">
                <div x-data="{ openLevel: null }" class="space-y-0.5">
                    @foreach ($this->jenjangOptions as $level => $kelasList)
                        <div>
                            <div class="flex items-center">
                                <x-filter-dropdown.checkbox value="{{ $level }}" wire:model="filterLevels" class="flex-1 font-medium">
                                    {{ $level }}
                                </x-filter-dropdown.checkbox>

                                @if (count($kelasList))
                                    <button
                                        type="button"
                                        @click="openLevel = (openLevel === @js($level)) ? null : @js($level)"
                                        class="flex size-9 shrink-0 items-center justify-center text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                        aria-label="Lihat kelas di {{ $level }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            class="size-4 transition-transform" :class="openLevel === @js($level) ? 'rotate-180' : ''">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            @if (count($kelasList))
                                <div x-show="openLevel === @js($level)" x-cloak
                                    class="ml-5 space-y-0.5 border-l border-zinc-100 dark:border-zinc-800 pl-2">
                                    @foreach ($kelasList as $kelasValue => $kelasLabel)
                                        <x-filter-dropdown.checkbox
                                            value="{{ $level }}:{{ $kelasValue }}"
                                            wire:model="filterLevels"
                                            x-bind:class="$wire.filterLevels.includes(@js($level)) ? 'opacity-40' : ''"
                                        >
                                            {{ $kelasLabel }}
                                        </x-filter-dropdown.checkbox>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 px-1 text-xs text-zinc-400 dark:text-zinc-500">
                    Centang <span class="font-medium">Jenjang</span> untuk ambil semua kelasnya, atau buka
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="inline size-3 align-[-1px]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                    untuk pilih kelas tertentu saja.
                </p>
            </x-filter-dropdown.group>

            <x-filter-dropdown.group heading="Desa &amp; Kelompok">
                <div x-data="{ openVillage: null }" class="space-y-0.5">
                    @foreach ($this->villages as $village)
                        @php $locsInVillage = $this->filterLocationsOption->where('village', $village); @endphp

                        <div>
                            <div class="flex items-center">
                                <x-filter-dropdown.checkbox value="{{ $village }}" wire:model="filterVillages" class="flex-1 font-medium">
                                    {{ $village }}
                                </x-filter-dropdown.checkbox>

                                @if ($locsInVillage->count())
                                    <button
                                        type="button"
                                        @click="openVillage = (openVillage === @js($village)) ? null : @js($village)"
                                        class="flex size-9 shrink-0 items-center justify-center text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                        aria-label="Lihat kelompok di Desa {{ $village }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            class="size-4 transition-transform" :class="openVillage === @js($village) ? 'rotate-180' : ''">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            @if ($locsInVillage->count())
                                <div x-show="openVillage === @js($village)" x-cloak
                                    class="ml-5 space-y-0.5 border-l border-zinc-100 dark:border-zinc-800 pl-2">
                                    @foreach ($locsInVillage as $loc)
                                        <x-filter-dropdown.checkbox
                                            value="{{ $loc->id }}"
                                            wire:model="filterLocations"
                                            x-bind:class="$wire.filterVillages.includes(@js($village)) ? 'opacity-40' : ''"
                                        >
                                            {{ $loc->name }}
                                        </x-filter-dropdown.checkbox>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 px-1 text-xs text-zinc-400 dark:text-zinc-500">
                    Centang <span class="font-medium">Desa</span> untuk ambil semua kelompoknya, atau buka
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="inline size-3 align-[-1px]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                    untuk pilih kelompok tertentu saja.
                </p>
            </x-filter-dropdown.group>
        </x-filter-dropdown>
    </div>

    <p class="-mt-2 text-sm text-zinc-500 dark:text-zinc-400">
        Menampilkan {{ $this->generus->firstItem() ?? 0 }}–{{ $this->generus->lastItem() ?? 0 }}
        dari {{ $this->generus->total() }} data
    </p>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="max-h-[70vh] overflow-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col class="w-[6%]">    {{-- No --}}
                    <col class="w-[20%]">   {{-- Nama Lengkap --}}
                    <col class="w-[16%]">   {{-- Jenjang & Gender --}}
                    <col class="w-[12%]">   {{-- Lahir --}}
                    <col class="w-[20%]">   {{-- Orang Tua & Kontak --}}
                    <col class="w-[18%]">   {{-- Lokasi --}}
                    <col class="w-[8%]">    {{-- Aksi --}}
                </colgroup>
                <thead class="sticky top-0 z-10 bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium">No</th>
                        <th class="px-6 py-4 font-medium">Nama Lengkap</th>
                        <th class="px-6 py-4 font-medium">Jenjang & Gender</th>
                        <th class="px-6 py-4 font-medium">Lahir</th>
                        <th class="px-6 py-4 font-medium">Orang Tua & Kontak</th>
                        <th class="px-6 py-4 font-medium">Lokasi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus as $item)
                        <tr wire:key="generus-row-{{ $item->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->generus->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full bg-zinc-100">
                                        @if ($item->photo)
                                            <img class="h-full w-full object-cover"
                                                src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}">
                                        @else
                                            <div
                                                class="flex h-full w-full items-center justify-center bg-zinc-200 text-zinc-400">
                                                <flux:icon.user class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate"
                                            title="{{ Str::title($item->name) }}">{{ Str::title($item->name) }}</span>
                                        @if ($item->level === 'Mahasiswa' && $item->university)
                                            <span class="text-[10px] text-zinc-500 truncate" title="{{ $item->university }}">{{ $item->university }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                        @if ($item->caberawit_level)
                                            <span class="text-xs text-zinc-500">({{ $item->caberawit_level }})</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                                        @if ($item->is_gun)
                                            <flux:badge size="xs" color="amber">GUN</flux:badge>
                                        @endif
                                        @if ($item->is_tahfidz)
                                            <flux:badge size="xs" color="green">Tahfidz</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-zinc-600 dark:text-zinc-400 truncate" title="{{ Str::title($item->birth_place ?? '-') }}">
                                    {{ Str::title($item->birth_place ?? '-') }}
                                </div>
                                <div class="text-xs text-zinc-500">
                                    {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate" title="{{ Str::title($item->parent_name ?? '-') }}">
                                    {{ Str::title($item->parent_name ?? '-') }}</div>
                                <div class="text-xs text-zinc-500">WA Ortu: {{ $item->parent_phone ?? '-' }}</div>
                                @if ($item->whatsapp)
                                    <div class="text-xs text-primary">WA Anak: {{ $item->whatsapp }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-zinc-600 dark:text-zinc-400 truncate" title="{{ Str::title($item->location->name ?? '-') }}">
                                    {{ Str::title($item->location->name ?? '-') }}
                                </div>
                                <div class="text-xs text-zinc-500 truncate" title="{{ Str::title($item->location->village ?? '-') }}">
                                    {{ Str::title($item->location->village ?? '-') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end">
                                    <x-action-dropdown label="Aksi untuk {{ Str::title($item->name) }}">
                                        <x-action-dropdown.item icon="eye" wire:click="showDetail({{ $item->id }})">
                                            Lihat Detail
                                        </x-action-dropdown.item>
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.users class="size-8 text-zinc-300" />
                                    <p>Belum ada data generus.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD MOBILE --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->generus as $item)
            <div wire:key="generus-card-{{ $item->id }}"
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800 p-4">
                {{-- Header: Identity --}}
                <div class="flex items-start justify-between gap-4 pr-8">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="shrink-0 size-12 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-6" />
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-zinc-900 truncate dark:text-zinc-100" title="{{ Str::title($item->name) }}">
                                {{ Str::title($item->name) }}
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span
                                    class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                                    {{ $item->level }}
                                    @if ($item->caberawit_level)
                                        <span class="ml-1">({{ $item->caberawit_level }})</span>
                                    @endif
                                </span>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $this->generus->firstItem() + $loop->index }}
                </span>
                {{-- Badges --}}
                @if ($item->is_gun || $item->is_tahfidz)
                    <div class="flex flex-wrap gap-2 mt-3">
                        @if ($item->is_gun)
                            <flux:badge size="xs" color="amber" icon="star" variant="solid">GUN
                            </flux:badge>
                        @endif
                        @if ($item->is_tahfidz)
                            <flux:badge size="xs" color="green" icon="book-open" variant="solid">Tahfidz
                            </flux:badge>
                        @endif
                    </div>
                @endif
                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm border-y border-zinc-100 dark:border-zinc-800 py-3 my-3">
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs truncate" title="{{ Str::title($item->birth_place ?? '-') }}">
                            {{ Str::title($item->birth_place ?? '-') }}
                        </div>
                        <div class="text-[10px] text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate text-xs" title="{{ Str::title($item->location->name ?? '-') }}">
                            {{ Str::title($item->location->name ?? '-') }}
                        </div>
                        <div class="text-[10px] text-zinc-500 truncate" title="{{ Str::title($item->location->village ?? '-') }}">
                            {{ Str::title($item->location->village ?? '-') }}
                        </div>
                    </div>
                    <div class="col-span-2">
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Orang Tua &
                            Kontak</div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs truncate" title="{{ Str::title($item->parent_name ?? '-') }}">
                                    {{ Str::title($item->parent_name ?? '-') }}</div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone ?? '-' }}
                                </div>
                            </div>
                            @if ($item->whatsapp)
                                <div class="text-right shrink-0">
                                    <div class="text-[10px] text-zinc-400">Generus</div>
                                    <div
                                        class="text-xs font-medium text-emerald-600 dark:text-emerald-400 flex items-center gap-1 justify-end">
                                        {{ $item->whatsapp }} <flux:icon.chat-bubble-left-ellipsis class="size-3" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- Footer: Aksi Bar (§7.2.1 -- icon-only, label kiri, full-bleed) --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="showDetail({{ $item->id }})" size="sm" icon="eye" variant="ghost" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">
        {{ $this->generus->links() }}
    </div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-2xl">
        @if ($this->viewData)
            <div class="flex flex-col h-full">
                {{-- 1. Header: Foto, Nama, Jenjang Utama --}}
                <div class="flex items-start gap-5 pb-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200 shadow-sm">
                        @if ($this->viewData->photo)
                            <img src="{{ Storage::url($this->viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 space-y-1">
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white leading-tight">
                            {{ Str::title($this->viewData->name) }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Badge Gender --}}
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $this->viewData->gender }}
                            </span>

                            {{-- Badge Level --}}
                            <flux:badge color="zinc">{{ $this->viewData->level }}</flux:badge>

                            {{-- Badge Caberawit (Jika Ada) --}}
                            @if ($this->viewData->caberawit_level)
                                <flux:badge color="teal">Kelas: {{ $this->viewData->caberawit_level }}</flux:badge>
                            @endif
                        </div>

                        {{-- Status Khusus --}}
                        <div class="flex gap-2 mt-1">
                            @if ($this->viewData->is_gun)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                    <flux:icon.star class="size-3 mr-1" variant="solid" /> GUN
                                </span>
                            @endif
                            @if ($this->viewData->is_tahfidz)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                    <flux:icon.book-open class="size-3 mr-1" variant="solid" /> Tahfidz
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 2. Content Scrollable --}}
                <div class="flex-1 overflow-y-auto py-6 space-y-8">

                    {{-- Section A: Informasi Dasar & Lokasi --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Tempat & Tanggal Lahir
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ Str::title($this->viewData->birth_place ?? '-') }},
                                {{ $this->viewData->birth_date ? \Carbon\Carbon::parse($this->viewData->birth_date)->format('d F Y') : '-' }}
                            </p>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Lokasi Sambung
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ Str::title($this->viewData->location->name ?? '-') }}
                            </p>
                            <p class="text-xs text-zinc-500">
                                Desa {{ Str::title($this->viewData->location->village ?? '-') }}
                            </p>
                        </div>
                    </div>

                    {{-- Section B: Kontak & Keluarga --}}
                    <div>
                        <h4
                            class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-zinc-100 mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                            <flux:icon.users class="size-4 text-zinc-400" /> Kontak & Keluarga
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Nama Orang Tua / Wali
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ Str::title($this->viewData->parent_name ?? '-') }}
                                </p>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Orang Tua
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.phone class="size-3 text-zinc-400" />
                                    {{ $this->viewData->parent_phone ?? '-' }}
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Pribadi (Generus)
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.chat-bubble-left-ellipsis class="size-3 text-primary" />
                                    {{ $this->viewData->whatsapp ?? '-' }}
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Alamat Tempat Tinggal
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ $this->viewData->current_address ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Section C: Data Akademik (Khusus Mahasiswa) --}}
                    @if ($this->viewData->level === 'Mahasiswa')
                        <div
                            class="bg-zinc-50 dark:bg-zinc-800/50 rounded-xl p-4 border border-zinc-100 dark:border-zinc-700">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-primary mb-4">
                                <flux:icon.academic-cap class="size-4" /> Data Akademik & Domisili
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                                {{-- Kolom Kiri --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Universitas
                                        </span>
                                        <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->university }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Jurusan & Semester
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->major }} <span class="text-zinc-400">•</span> Semester
                                            {{ $this->viewData->semester }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Kelompok Asal
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->origin_group }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Kolom Kanan --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Alamat Domisili Sekarang
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200 leading-relaxed">
                                            {{ $this->viewData->current_address }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Status Tempat Tinggal
                                        </span>
                                        <div class="flex flex-col gap-1">
                                            <flux:badge size="sm" color="zinc">
                                                Tinggal bersama: {{ $this->viewData->living_with }}
                                            </flux:badge>

                                            @if ($this->viewData->living_with === 'Kost' && $this->viewData->boarding_owner_whatsapp)
                                                <span class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                                    <flux:icon.phone class="size-3" /> WA Pemilik:
                                                    {{ $this->viewData->boarding_owner_whatsapp }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                {{-- 3. Footer --}}
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

</div>
