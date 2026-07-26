<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Pjp;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PjpExport;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Data PJP')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $whatsapp = '';
    public $location_id = '';
    public $status = 'PJP Kelompok';
    public $selectedVillageForm = '';

    // UI State
    public $editId = null;
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;

    // View Modal State
    public $viewModalOpen = false;
    public $viewData = null;

    // Access Control
    public $canManage = false;

    // Filter State
    public $search = '';
    public $filterVillages = [];
    public $filterLocations = [];

    public function mount()
    {
        $user = Auth::user();
        $this->canManage = false;

        if ($user->hasRole('super-admin') || ($user->hasRole('pjp-wilayah') && str_contains($user->pjp_level, 'desa'))) {
            $this->canManage = true;
        } else {
            $this->canManage = false;
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function applyFilters()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->filterVillages = [];
        $this->filterLocations = [];
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters()
    {
        return !empty($this->filterVillages) || !empty($this->filterLocations);
    }

    #[Computed]
    public function activeFilterCount()
    {
        return count($this->filterVillages) + count($this->filterLocations);
    }

    // --- Data Source ---

    #[Computed]
    public function villages()
    {
        // [UPDATE] Filter Pondok Pesantren agar tidak muncul di Dropdown Filter
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function filterLocationsOption()
    {
        // [UPDATE] Filter Pondok Pesantren agar tidak muncul di Dropdown Filter
        // Wajib unscoped (semua opsi) agar checkbox anak selalu tersedia
        // walau parent (Desa) belum diterapkan (deferred, lihat §7.8.1).
        return Location::query()->where('village', '!=', 'Pondok Pesantren')->orderBy('name')->get();
    }

    #[Computed]
    public function formGroups()
    {
        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren')
            // Filter berdasarkan desa yang dipilih di FORM, bukan filter tabel
            ->when($this->selectedVillageForm, function ($q) {
                $q->where('village', $this->selectedVillageForm);
            })
            ->orderBy('name')
            ->get();
    }

    // Lifecycle hook: Berjalan saat variabel $status berubah
    public function updatedStatus($value)
    {
        $user = Auth::user();

        if ($value === 'PJP Desa') {
            if ($user->hasRole('pjp-wilayah')) {
                // Cari salah satu record yang kolom village-nya cocok dengan scope_bidang
                $desa = Location::where('village', $user->scope_bidang)->first();
                $this->location_id = $desa ? $desa->id : '';
            } else {
                $this->location_id = '';
            }
        } else {
            $this->location_id = '';
        }
    }

    #[Computed]
    public function locations()
    {
        $user = Auth::user();

        // --- LOGIKA SUPER ADMIN ---
        if ($user->hasRole('super-admin')) {
            if ($this->status === 'PJP Desa') {
                return Location::query()
                    ->selectRaw('MIN(id) as id, village as name') // Gunakan village sebagai nama yang tampil
                    ->where('village', '!=', 'Pondok Pesantren')
                    ->groupBy('village')
                    ->orderBy('village')
                    ->get();
            }
            return Location::query()->where('village', '!=', 'Pondok Pesantren')->orderBy('name')->get();
        }

        // --- LOGIKA PJP WILAYAH (Contoh: Bandar) ---
        if ($user->hasRole('pjp-wilayah')) {
            if ($this->status === 'PJP Desa') {
                // Mengambil 1 record saja dari tabel locations yang village-nya = scope_bidang user
                // Kita alias-kan 'village' sebagai 'name' agar bisa terbaca di view @foreach($loc->name)
                return Location::query()->selectRaw('MIN(id) as id, village as name')->where('village', $user->scope_bidang)->groupBy('village')->get();
            }

            if ($this->status === 'PJP Kelompok') {
                // Ambil semua kelompok (nama kelompok) yang ada di desa tersebut
                return Location::query()->where('village', $user->scope_bidang)->orderBy('name')->get();
            }
        }

        return [];
    }

    #[Computed]
    public function pjps()
    {
        return Pjp::query()
            ->select('pjps.*')
            ->join('locations', 'pjps.location_id', '=', 'locations.id')
            ->with('location')
            ->when($this->search, function ($q) {
                $q->where('pjps.name', 'like', '%' . $this->search . '%');
            })
            ->when(!empty($this->filterVillages) || !empty($this->filterLocations), function ($query) {
                $query->where(function ($q) {
                    if (!empty($this->filterVillages)) {
                        $q->orWhereIn('locations.village', $this->filterVillages);
                    }
                    if (!empty($this->filterLocations)) {
                        $q->orWhereIn('pjps.location_id', $this->filterLocations);
                    }
                });
            })
            // [OPSIONAL] Jika data di tabel juga ingin di-exclude:
            // ->where('locations.village', '!=', 'Pondok Pesantren')
            ->orderByRaw("CASE WHEN pjps.status = 'PJP Desa' THEN 1 ELSE 2 END")
            ->orderBy('locations.village', 'asc')
            ->orderBy('locations.name', 'asc')
            ->paginate(10);
    }

    // --- Actions ---

    public function showDetail($id)
    {
        $this->viewData = Pjp::with('location')->find($id);
        if ($this->viewData) {
            $this->viewModalOpen = true;
        }
    }

    public function create()
    {
        if (!$this->canManage) {
            return;
        }
        $this->reset(['name', 'photo', 'birth_place', 'birth_date', 'whatsapp', 'location_id', 'editId', 'existingPhoto', 'status']);
        $this->status = 'PJP Kelompok';
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        if (!$this->canManage) {
            return;
        }

        $pjp = Pjp::findOrFail($id);
        $this->editId = $id;
        $this->name = $pjp->name;
        $this->birth_place = $pjp->birth_place;
        $this->birth_date = $pjp->birth_date ? $pjp->birth_date->format('Y-m-d') : '';
        $this->whatsapp = $pjp->whatsapp;
        $this->location_id = $pjp->location_id;
        $this->status = $pjp->status;
        $this->existingPhoto = $pjp->photo;
        $this->photo = null;

        if ($pjp->location) {
            $this->selectedVillageForm = $pjp->location->village;
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        if (!$this->canManage) {
            abort(403, 'Akses Ditolak');
        }

        $rules = [
            'name' => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
            'whatsapp' => 'nullable|string|max:20',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:PJP Desa,PJP Kelompok',
        ];

        $this->validate($rules);

        $formattedWhatsapp = $this->whatsapp;
        if ($formattedWhatsapp) {
            $formattedWhatsapp = preg_replace('/[^0-9]/', '', $formattedWhatsapp);
            if (substr($formattedWhatsapp, 0, 1) === '0') {
                $formattedWhatsapp = '62' . substr($formattedWhatsapp, 1);
            }
        }

        $data = [
            'name' => $this->name,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date ?: null,
            'whatsapp' => $formattedWhatsapp,
            'location_id' => $this->location_id,
            'status' => $this->status,
        ];

        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $data['photo'] = $this->photo->store('pjps-photos', 'public');
        }

        if ($this->editId) {
            Pjp::where('id', $this->editId)->update($data);
            Flux::toast(text: 'Data PJP diperbarui.', variant: 'success');
        } else {
            Pjp::create($data);
            Flux::toast(text: 'PJP berhasil ditambahkan.', variant: 'success');
        }

        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        if (!$this->canManage) {
            return;
        }
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        if (!$this->canManage) {
            abort(403);
        }

        $pjp = Pjp::findOrFail($this->deleteId);
        if ($pjp->photo) {
            Storage::disk('public')->delete($pjp->photo);
        }
        $pjp->delete();

        Flux::toast(text: 'Data dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }

    public function export()
    {
        return Excel::download(new PjpExport(), 'data_pjp_' . date('Y-m-d_His') . '.xlsx');
    }
}; ?>

<div class="flex flex-col gap-4 md:gap-6 lg:gap-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data PJP</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola data Penanggung Jawab Program (Desa & Kelompok).</p>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 sm:flex-none justify-center">
                Export
            </flux:button>
            @if ($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus"
                    class="flex-1 sm:flex-none justify-center">
                    Tambah Data
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col sm:flex-row gap-3 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        <div class="relative w-full sm:flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" />
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama PJP..."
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
            <x-filter-dropdown.group heading="Desa & Kelompok">
                <div x-data="{ openVillage: null }" class="space-y-0.5">
                    @foreach ($this->villages as $village)
                        @php $locsInVillage = $this->filterLocationsOption->where('village', $village); @endphp
                        <div>
                            <div class="flex items-center">
                                <x-filter-dropdown.checkbox value="{{ $village }}" wire:model="filterVillages" class="flex-1 font-medium">
                                    {{ $village }}
                                </x-filter-dropdown.checkbox>

                                @if ($locsInVillage->count())
                                    <button type="button"
                                        @click="openVillage = (openVillage === @js($village)) ? null : @js($village)"
                                        class="flex size-9 shrink-0 items-center justify-center text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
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
                                        <x-filter-dropdown.checkbox value="{{ $loc->id }}" wire:model="filterLocations"
                                            x-bind:class="$wire.filterVillages.includes(@js($village)) ? 'opacity-40' : ''">
                                            {{ $loc->name }}
                                        </x-filter-dropdown.checkbox>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-filter-dropdown.group>
        </x-filter-dropdown>
    </div>

    @php
        $groupedPjps = $this->pjps->getCollection()->groupBy(function ($item) {
            if ($item->status === 'PJP Desa') {
                return 'PJP Tingkat Desa';
            }
            return 'Desa ' . ($item->location->village ?? 'Lainnya');
        });
    @endphp

    {{-- Table (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col class="w-[7%] lg:w-[6%]">                {{-- No --}}
                    <col class="w-[35%] lg:w-[30%]">              {{-- Nama Lengkap: kolom utama --}}
                    <col class="hidden lg:table-column lg:w-[14%]"> {{-- Status: disembunyikan di tablet, tampil di lg+ --}}
                    <col class="w-[20%] lg:w-[18%]">              {{-- Kontak --}}
                    <col class="w-[24%] lg:w-[20%]">              {{-- Lokasi --}}
                    <col class="w-[14%] lg:w-[12%]">              {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">
                            No</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Lengkap</th>
                        <th class="hidden lg:table-cell px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">
                            Kontak</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">
                            Lokasi</th>
                        <th class="px-6 py-4 text-end font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @php $nomor = $this->pjps->firstItem() ?? 1; @endphp

                    @forelse ($groupedPjps as $groupKey => $items)
                        <tr class="bg-zinc-100/80 dark:bg-zinc-800/80 border-y border-zinc-200 dark:border-zinc-700">
                            <td colspan="6"
                                class="px-6 py-2 text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                                {{ $groupKey }}
                            </td>
                        </tr>

                        @foreach ($items as $item)
                            <tr wire:key="row-{{ $item->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">{{ $nomor++ }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            class="shrink-0 size-10 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200">
                                            @if ($item->photo)
                                                <img src="{{ Storage::url($item->photo) }}"
                                                    class="object-cover size-full">
                                            @else
                                                <div class="flex items-center justify-center size-full text-zinc-300">
                                                    <flux:icon.user class="size-5" />
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-medium text-zinc-900 dark:text-zinc-100 truncate"
                                                title="{{ $item->name }}">
                                                {{ $item->name }}</div>
                                            <div class="text-xs text-zinc-500 truncate"
                                                title="{{ $item->birth_place ?? '-' }}, {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}">
                                                {{ $item->birth_place ?? '-' }},
                                                {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden lg:table-cell px-6 py-4 whitespace-nowrap">
                                    @php
                                        $statusColor = match ($item->status) {
                                            'PJP Desa' => 'sky',
                                            'PJP Kelompok' => 'zinc',
                                            default => 'zinc',
                                        };
                                    @endphp
                                    <flux:badge color="{{ $statusColor }}" size="sm">{{ $item->status }}
                                    </flux:badge>
                                </td>
                                <td class="px-6 py-4 text-sm truncate">
                                    @if ($item->whatsapp)
                                        <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
                                            title="{{ $item->whatsapp }}"
                                            class="text-emerald-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1 font-medium">
                                            <flux:icon.phone class="size-3 shrink-0" /> {{ $item->whatsapp }}
                                        </a>
                                    @else
                                        <span class="text-zinc-400 text-xs italic">Tidak ada</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400 truncate">
                                    @if ($item->status === 'PJP Desa')
                                        {{-- Jika PJP Desa: Hanya tampilkan Desa --}}
                                        <div class="font-medium truncate" title="{{ $item->location->village ?? '-' }}">
                                            {{ $item->location->village ?? '-' }}</div>
                                    @else
                                        {{-- Jika PJP Kelompok: Tampilkan Kelompok & Desa --}}
                                        <div class="font-medium truncate" title="{{ $item->location->name ?? '-' }}">
                                            {{ $item->location->name ?? '-' }}</div>
                                        <div class="text-xs text-zinc-500 truncate" title="{{ $item->location->village ?? '-' }}">
                                            {{ $item->location->village ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-end whitespace-nowrap">
                                    <x-action-dropdown align="end">
                                        <x-action-dropdown.item icon="eye" wire:click="showDetail({{ $item->id }})">
                                            {{ __('Lihat Detail') }}
                                        </x-action-dropdown.item>

                                        @if ($canManage)
                                            <x-action-dropdown.item icon="pencil" wire:click="edit({{ $item->id }})">
                                                {{ __('Edit') }}
                                            </x-action-dropdown.item>
                                            <x-action-dropdown.item icon="trash" variant="danger"
                                                wire:click="confirmDelete({{ $item->id }})">
                                                {{ __('Hapus') }}
                                            </x-action-dropdown.item>
                                        @endif
                                    </x-action-dropdown>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center gap-2 text-zinc-500">
                                    <flux:icon.users class="size-8 text-zinc-300" />
                                    <p>Belum ada data PJP.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($groupedPjps as $groupKey => $items)
            <div class="px-2 pt-2 pb-1">
                <span
                    class="text-xs font-bold text-zinc-500 uppercase tracking-wider bg-zinc-100 dark:bg-zinc-800 px-3 py-1 rounded-full">
                    {{ $groupKey }}
                </span>
            </div>

            @foreach ($items as $item)
                <div wire:key="card-{{ $item->id }}"
                    class="relative flex flex-col p-4 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 shadow-sm">

                    {{-- Index/nomor urut, absolute top-right --}}
                    <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->pjps->firstItem() + $loop->index ?? 1 }}
                    </span>

                    {{-- Header: foto + nama + status --}}
                    <div class="flex items-center gap-3 pr-8">
                        <div
                            class="size-12 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200 shrink-0">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-6" />
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate"
                                title="{{ $item->name }}">{{ $item->name }}</h3>
                            @php
                                $statusColor = match ($item->status) {
                                    'PJP Desa' => 'sky',
                                    'PJP Kelompok' => 'zinc',
                                    default => 'zinc',
                                };
                            @endphp
                            <flux:badge color="{{ $statusColor }}" size="sm" class="mt-1">
                                {{ $item->status }}</flux:badge>
                        </div>
                    </div>

                    {{-- Body: key-value rows --}}
                    <div class="space-y-2 text-xs text-zinc-600 dark:text-zinc-400 border-y border-zinc-100 dark:border-zinc-800 py-3 my-3">
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400 shrink-0">Lokasi</span>
                            <div class="font-bold text-right min-w-0">
                                @if ($item->status === 'PJP Desa')
                                    {{-- Jika PJP Desa --}}
                                    <div class="truncate" title="{{ $item->location->village ?? '-' }}">
                                        {{ $item->location->village ?? '-' }}</div>
                                @else
                                    {{-- Jika PJP Kelompok --}}
                                    <div class="truncate" title="{{ $item->location->name ?? '-' }}">
                                        {{ $item->location->name ?? '-' }}</div>
                                    <div class="text-zinc-400 truncate" title="{{ $item->location->village ?? '-' }}">
                                        ({{ $item->location->village ?? '-' }})</div>
                                @endif
                            </div>
                        </div>
                        <div class="flex justify-between items-baseline gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400 shrink-0">Whatsapp</span>
                            @if ($item->whatsapp)
                                <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
                                    title="{{ $item->whatsapp }}"
                                    class="text-emerald-600 font-bold hover:underline flex items-center gap-1 truncate">
                                    <flux:icon.phone class="size-3 shrink-0" /> {{ $item->whatsapp }}
                                </a>
                            @else
                                <span>-</span>
                            @endif
                        </div>
                    </div>

                    {{-- Footer: Aksi Bar --}}
                    <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                        <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                        <div class="flex items-center gap-1">
                            <flux:button wire:click="showDetail({{ $item->id }})" size="sm" icon="eye"
                                variant="ghost" />

                            @if ($canManage)
                                <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />
                                <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm" icon="trash"
                                    variant="danger" />
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="mt-2">{{ $this->pjps->links() }}</div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-80 max-w-2xl">
        <div class="space-y-6 relative">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Detail Data PJP</h2>
                    <p class="text-sm text-zinc-500">Informasi lengkap penanggung jawab program.</p>
                </div>
            </div>

            @if ($viewData)
                <div class="flex flex-col items-center gap-4 text-center">
                    <div
                        class="w-20 h-20 rounded-full overflow-hidden bg-zinc-100 border-4 border-white shadow-md ring-1 ring-zinc-200">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="object-cover size-full">
                        @else
                            <div class="flex items-center justify-center size-full text-zinc-300">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewData->name }}</h3>
                        @php
                            $statusColor = match ($viewData->status) {
                                'PJP Desa' => 'sky',
                                'PJP Kelompok' => 'zinc',
                                default => 'zinc',
                            };
                        @endphp
                        <flux:badge color="{{ $statusColor }}" class="mt-2">{{ $viewData->status }}</flux:badge>
                    </div>
                </div>

                <div
                    class="grid gap-4 mt-6 p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-zinc-100 dark:border-zinc-700/50">
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Tempat Lahir</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->birth_place ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Tanggal Lahir</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->birth_date ? $viewData->birth_date->format('d F Y') : '-' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">No. Whatsapp</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">
                            @if ($viewData->whatsapp)
                                <a href="https://wa.me/{{ $viewData->whatsapp }}" target="_blank"
                                    class="text-emerald-600 hover:underline inline-flex items-center gap-1">
                                    :
                                    <flux:icon.phone class="size-3" /> {{ $viewData->whatsapp }}
                                </a>
                            @else
                                : -
                            @endif
                        </span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Lokasi</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->location->name ?? '-' }} ({{ $viewData->location->village ?? '-' }})</span>
                    </div>
                </div>
            @endif

            <div class="flex justify-end pt-4">
                <flux:button wire:click="$set('viewModalOpen', false)" variant="primary">Tutup</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal Form --}}
    @if ($canManage)
        <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">
                        {{ $editId ? 'Edit Data PJP' : 'Tambah Data PJP' }}</h2>
                </div>

                <div class="flex items-center gap-4">
                    <div class="shrink-0 size-16 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" class="object-cover size-full">
                        @elseif ($existingPhoto)
                            <img src="{{ Storage::url($existingPhoto) }}" class="object-cover size-full">
                        @else
                            <div class="flex items-center justify-center size-full text-zinc-300">
                                <flux:icon.camera class="size-6" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Foto
                            Profil</label>
                        <input type="file" wire:model="photo"
                            class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        @error('photo')
                            <span class="text-red-500 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Nama Lengkap" required />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Status</label>
                        <flux:select wire:model.live="status" placeholder="Pilih Status">
                            {{-- Ganti flux:option menjadi flux:select.option --}}
                            <flux:select.option value="PJP Desa">PJP Desa</flux:select.option>
                            <flux:select.option value="PJP Kelompok">PJP Kelompok</flux:select.option>
                        </flux:select>
                    </div>

                    <flux:input wire:model="whatsapp" label="No. Whatsapp" placeholder="08xxxxxxxxxx"
                        type="tel" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota Lahir" />
                    <flux:input wire:model="birth_date" type="date" label="Tanggal Lahir" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok /
                        Desa</label>
                    <flux:select wire:model="location_id" placeholder="Pilih Lokasi">
                        @foreach ($this->locations as $loc)
                            <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    @error('location_id')
                        <span class="text-red-500 text-xs">Wajib dipilih</span>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <flux:icon.exclamation-triangle class="size-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data?</h3>
                        <p class="text-sm text-zinc-500">Data akan dihapus permanen.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                    <flux:button wire:click="destroy" variant="danger">Hapus</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
