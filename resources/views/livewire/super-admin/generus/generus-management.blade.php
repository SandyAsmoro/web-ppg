<?php

use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenerusExport;
use App\Events\GenerusCreated;
use App\Events\GenerusUpdated;
use App\Events\GenerusDeleted;

new #[Layout('components.layouts.app')] #[Title('Manajemen Data Generus')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State - Common Fields
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $gender = '';
    public $level = '';
    public $caberawit_level = '';
    public $location_id = '';
    public $selectedVillage = '';

    // Status Khusus (Added)
    public $is_gun = false;
    public $is_tahfidz = false;

    // Kontak
    public $whatsapp = '';
    public $father_name = ''; // Menggantikan parent_name
    public $mother_name = '';
    public $parent_phone = '';

    // Data Mahasiswa
    public $university = '';
    public $major = '';
    public $semester = '';
    public $origin_group = '';
    public $current_address = '';
    public $living_with = '';
    public $boarding_owner_whatsapp = '';

    // UI State
    public $editId = null;
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $deleteName = '';
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter Table
    public $search = '';
    public $filterLevel = '';
    public $filterGender = '';
    public $filterVillage = '';
    public $filterLocation = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterLevel()
    {
        $this->resetPage();
    }

    public function updatedFilterGender()
    {
        $this->resetPage();
    }

    public function updatedFilterVillage()
    {
        $this->filterLocation = '';
        $this->resetPage();
    }

    public function updatedFilterLocation()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'filterLevel', 'filterGender', 'filterVillage', 'filterLocation']);
        $this->resetPage();
    }

    public function updatedSelectedVillage()
    {
        if (!$this->editId) {
            $this->location_id = '';
        }
    }

    public function export()
    {
        $timestamp = date('Y-m-d_H-i');

        return Excel::download(
            new GenerusExport(
                $this->search,
                $this->filterLevel,
                $this->filterVillage,
                $this->filterLocation,
                Auth::user(), // <--- TAMBAHKAN INI (Parameter ke-5)
                $this->filterGender, // <--- Parameter ke-6, sesuaikan constructor GenerusExport
            ),
            "data_generus_{$timestamp}.xlsx",
        );
    }

    public function create()
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    // METHOD VIEW DETAIL
    public function showDetail($id)
    {
        $this->viewData = Generus::with('location')->findOrFail($id);
        $this->viewModalOpen = true;
    }

    // 🌟 Tumpuk ketiga sinyalnya di sini
    #[On('echo:generus-channel,.generus.created')]
    #[On('echo:generus-channel,.generus.updated')]
    #[On('echo:generus-channel,.generus.deleted')]
    public function refreshDataOnGenerusMutation() // Aku ganti namanya biar lebih pas
    {
        // Opsional: Alat pelacak untuk tahu event mana yang masuk
        // $this->js('console.log("⚡ Ping! Ada perubahan data (Create/Update/Delete)!");');

        // Memaksa Livewire untuk merender ulang halaman
        unset($this->generuses);
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters()
    {
        return filled($this->search) || filled($this->filterLevel) || filled($this->filterGender) || filled($this->filterVillage) || filled($this->filterLocation);
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')
            ->distinct()
            ->where('village', '!=', 'Pondok Pesantren') // <--- TAMBAHKAN INI
            ->orderBy('village')
            ->pluck('village');
    }

    #[Computed]
    public function filteredLocations()
    {
        if (empty($this->selectedVillage)) {
            return [];
        }
        return Location::where('village', $this->selectedVillage)->orderBy('name')->get();
    }

    #[Computed]
    public function filterLocationsOption()
    {
        if (empty($this->filterVillage)) {
            return [];
        }

        return Location::where('village', $this->filterVillage)
            ->where('name', '!=', 'Pondok Pesantren') // <--- TAMBAHKAN INI
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function generus()
    {
        return Generus::query()
            ->with('location')
            // 1. Filter Search
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('father_name', 'like', '%' . $this->search . '%')
                      ->orWhere('mother_name', 'like', '%' . $this->search . '%');
                });
            })
            // 2. Filter Level
            ->when($this->filterLevel, function ($query) {
                if (str_contains($this->filterLevel, 'Caberawit:')) {
                    $levelPart = explode(':', $this->filterLevel)[1];
                    $query->where('level', 'Caberawit')->where('caberawit_level', $levelPart);
                } else {
                    $query->where('level', $this->filterLevel);
                }
            })
            // 3. Filter Gender
            ->when($this->filterGender, function ($query) {
                $query->where('gender', $this->filterGender);
            })
            // 4. Filter Desa
            ->when($this->filterVillage, function ($query) {
                $query->whereHas('location', function ($q) {
                    $q->where('village', $this->filterVillage);
                });
            })
            // 5. Filter Kelompok
            ->when($this->filterLocation, function ($query) {
                $query->where('location_id', $this->filterLocation);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    public function save()
    {
        // 1. Validasi Dasar (Wajib untuk semua)
        $rules = [
            'name' => 'required',
            'birth_place' => 'required',
            'birth_date' => 'required|date',
            'gender' => 'required',
            'level' => 'required',
            'location_id' => 'required',
            'father_name' => 'required', // Ganti parent_name jadi father_name (Wajib isi minimal Ayah)
            'mother_name' => 'required', // Wajib isi minimal Ibu
            'parent_phone' => 'required',
            'current_address' => 'required', // Wajib untuk semua level
            'photo' => 'nullable|image|max:2048',
        ];

        // 2. Validasi Khusus Mahasiswa
        if ($this->level === 'Mahasiswa') {
            $rules['university'] = 'required';
            $rules['major'] = 'required';
            $rules['semester'] = 'required';
            $rules['origin_group'] = 'required';
            $rules['living_with'] = 'required';

            // 3. Validasi Khusus Anak Kost
            if ($this->living_with === 'Kost') {
                $rules['boarding_owner_whatsapp'] = 'required';
            }
        }

        $this->validate($rules);

        $data = [
            'name' => Str::title($this->name),
            'birth_place' => Str::title($this->birth_place),
            'birth_date' => $this->birth_date ? $this->birth_date : null,
            'gender' => $this->gender,
            'level' => $this->level,
            'caberawit_level' => $this->level === 'Caberawit' ? $this->caberawit_level : null,
            'whatsapp' => $this->whatsapp,
            'father_name' => Str::title($this->father_name), // Simpan nama ayah
            'mother_name' => Str::title($this->mother_name),
            'parent_phone' => $this->parent_phone,
            'location_id' => $this->location_id,
            'is_gun' => $this->is_gun, // Added
            'is_tahfidz' => $this->is_tahfidz, // Added
            'current_address' => Str::title($this->current_address), // Untuk semua level
        ];

        if ($this->level === 'Mahasiswa') {
            $data['university'] = Str::title($this->university);
            $data['major'] = Str::title($this->major);
            $data['semester'] = $this->semester;
            $data['origin_group'] = Str::title($this->origin_group);
            $data['living_with'] = in_array($this->living_with, ['Ortu', 'Kost']) ? $this->living_with : null;
            $data['boarding_owner_whatsapp'] = $this->living_with === 'Kost' ? $this->boarding_owner_whatsapp : null;
        } else {
            $data['university'] = null;
            $data['major'] = null;
            $data['semester'] = null;
            $data['origin_group'] = null;
            $data['living_with'] = null;
            $data['boarding_owner_whatsapp'] = null;
        }

        if ($this->photo) {
            $path = $this->photo->store('photos', 'public');
            $data['photo'] = $path;
        }

        if ($this->editId) {
            $generus = Generus::find($this->editId);
            if ($this->photo && $generus->photo) {
                Storage::disk('public')->delete($generus->photo);
            }
            $generus->update($data);

            // 🌟 Panggil Event UPDATE di sini
            broadcast(new GenerusUpdated());

            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus diperbarui.');
        } else {
            Generus::create($data);

            // 🌟 Panggil Event CREATE di sini
            broadcast(new GenerusCreated());

            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus ditambahkan.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
        $this->viewModalOpen = false;
        $this->editId = $id;
        $generus = Generus::findOrFail($id);

        $this->name = $generus->name;
        $this->existingPhoto = $generus->photo;
        $this->birth_place = $generus->birth_place;
        $this->birth_date = $generus->birth_date ? $generus->birth_date->format('Y-m-d') : '';
        $this->gender = $generus->gender;
        $this->level = $generus->level;
        $this->caberawit_level = $generus->caberawit_level;
        $this->whatsapp = $generus->whatsapp;
        $this->father_name = $generus->father_name;
        $this->mother_name = $generus->mother_name;
        $this->parent_phone = $generus->parent_phone;

        $this->is_gun = (bool) $generus->is_gun; // Added
        $this->is_tahfidz = (bool) $generus->is_tahfidz; // Added

        if ($generus->location) {
            $this->selectedVillage = $generus->location->village;
            $this->location_id = $generus->location_id;
        }

        $this->university = $generus->university;
        $this->major = $generus->major;
        $this->semester = $generus->semester;
        $this->origin_group = $generus->origin_group;
        $this->current_address = $generus->current_address;
        $this->living_with = $generus->living_with;
        $this->boarding_owner_whatsapp = $generus->boarding_owner_whatsapp;

        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $generus = Generus::find($id);
        $this->deleteId = $id;
        $this->deleteName = $generus->name ?? '';
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $generus = Generus::findOrFail($this->deleteId);
        if ($generus->photo) {
            Storage::disk('public')->delete($generus->photo);
        }
        $generus->delete();

        broadcast(new GenerusDeleted());

        $this->deleteModalOpen = false;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data dihapus.');
    }

    public function resetForm()
    {
        $this->editId = null;
        $this->name = '';
        $this->photo = null;
        $this->existingPhoto = null;
        $this->birth_place = '';
        $this->birth_date = '';
        $this->gender = '';
        $this->level = '';
        $this->caberawit_level = '';
        $this->whatsapp = '';
        $this->father_name = '';
        $this->mother_name = '';
        $this->parent_phone = '';
        $this->location_id = '';
        $this->selectedVillage = '';
        $this->is_gun = false; // Added
        $this->is_tahfidz = false; // Added

        $this->university = '';
        $this->major = '';
        $this->semester = '';
        $this->origin_group = '';
        $this->current_address = '';
        $this->living_with = '';
        $this->boarding_owner_whatsapp = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 md:gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-700 dark:text-zinc-100">Manajemen Data Generus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola data generus Kediri Barat.</p>
        </div>

        {{-- BUTTON GROUP --}}
        <div class="flex gap-2 w-full sm:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 sm:flex-none justify-center" wire:loading.attr="disabled" wire:target="export">
                <span wire:loading.remove wire:target="export">Export</span>
                <span wire:loading wire:target="export">Mengekspor...</span>
            </flux:button>
            <flux:button wire:click="create" variant="primary" icon="plus"
                class="flex-1 sm:flex-none justify-center">
                Tambah Data
            </flux:button>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div x-data="{ filterOpen: false }"
        class="flex flex-col md:flex-row gap-3 md:gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama, orang tua..." class="w-full md:flex-1" />

        {{-- ===== TABLET (md–lg): filter digabung dalam 1 trigger, kontrol tetap terpisah di dalam panel ===== --}}
        <div class="relative hidden md:block lg:hidden" @click.outside="filterOpen = false">
            <button type="button" @click="filterOpen = !filterOpen"
                class="w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-200 shadow-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 transition">
                <flux:icon.funnel class="size-4" />
                <span>Filter</span>
                @if ($this->hasActiveFilters)
                    <span
                        class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-primary text-white text-xs font-semibold leading-none">
                        {{ collect([$filterVillage, $filterLocation, $filterLevel, $filterGender])->filter()->count() }}
                    </span>
                @endif
                <flux:icon.chevron-down class="size-4 transition-transform"
                    x-bind:class="filterOpen ? 'rotate-180' : ''" />
            </button>

            <div x-show="filterOpen" x-cloak x-transition.opacity.duration.150ms
                class="absolute right-0 top-full z-30 mt-2 w-80 space-y-4 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 shadow-lg">

                <div class="flex items-center justify-between border-b border-zinc-100 dark:border-zinc-800 pb-2">
                    <h4 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Filter Data</h4>
                    @if ($this->hasActiveFilters)
                        <flux:button wire:click="resetFilters" variant="ghost" size="sm" icon="x-mark">
                            Reset
                        </flux:button>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Desa</label>
                    <select wire:model.live="filterVillage"
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                        <option value="">Semua Desa</option>
                        @foreach ($this->villages as $village)
                            <option value="{{ $village }}">{{ $village }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Kelompok</label>
                    <select wire:model.live="filterLocation"
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 dark:disabled:bg-zinc-800 disabled:text-zinc-500 dark:disabled:text-zinc-400"
                        @if (empty($filterVillage)) disabled @endif>
                        <option value="">Semua Kelompok</option>
                        @foreach ($this->filterLocationsOption as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Jenjang</label>
                    <select wire:model.live="filterLevel"
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                        <option value="">Semua Jenjang</option>
                        <optgroup label="Caberawit">
                            <option value="Caberawit">Semua Caberawit</option>
                            <option value="Caberawit:PAUD">Caberawit - PAUD</option>
                            <option value="Caberawit:A">Caberawit - Kelas A</option>
                            <option value="Caberawit:B">Caberawit - Kelas B</option>
                            <option value="Caberawit:C">Caberawit - Kelas C</option>
                        </optgroup>
                        <optgroup label="Lainnya">
                            <option value="Pra-Remaja">Pra-Remaja</option>
                            <option value="Remaja">Remaja</option>
                            <option value="Pra-Nikah">Pra-Nikah</option>
                            <option value="Mahasiswa">Mahasiswa</option>
                        </optgroup>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Jenis Kelamin</label>
                    <select wire:model.live="filterGender"
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                        <option value="">Semua Jenis Kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ===== MOBILE (< md): tetap stacked penuh, semua kontrol langsung terlihat ===== --}}
        <div class="flex flex-col gap-3 w-full md:hidden">
            <select wire:model.live="filterVillage"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Desa</option>
                @foreach ($this->villages as $village)
                    <option value="{{ $village }}">{{ $village }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterLocation"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 dark:disabled:bg-zinc-800 disabled:text-zinc-500 dark:disabled:text-zinc-400"
                @if (empty($filterVillage)) disabled @endif>
                <option value="">Semua Kelompok</option>
                @foreach ($this->filterLocationsOption as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterLevel"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Jenjang</option>
                <optgroup label="Caberawit">
                    <option value="Caberawit">Semua Caberawit</option>
                    <option value="Caberawit:PAUD">Caberawit - PAUD</option>
                    <option value="Caberawit:A">Caberawit - Kelas A</option>
                    <option value="Caberawit:B">Caberawit - Kelas B</option>
                    <option value="Caberawit:C">Caberawit - Kelas C</option>
                </optgroup>
                <optgroup label="Lainnya">
                    <option value="Pra-Remaja">Pra-Remaja</option>
                    <option value="Remaja">Remaja</option>
                    <option value="Pra-Nikah">Pra-Nikah</option>
                    <option value="Mahasiswa">Mahasiswa</option>
                </optgroup>
            </select>

            <select wire:model.live="filterGender"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Jenis Kelamin</option>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
            </select>

            @if ($this->hasActiveFilters)
                <flux:button wire:click="resetFilters" variant="ghost" icon="x-mark" class="w-full justify-center">
                    Reset Filter
                </flux:button>
            @endif
        </div>

        {{-- ===== DESKTOP (lg ke atas): tetap inline terpisah seperti semula ===== --}}
        <div class="hidden lg:flex lg:flex-row gap-3 lg:gap-4 lg:w-auto">
            <div class="lg:w-56 lg:flex-none">
                <select wire:model.live="filterVillage"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">Semua Desa</option>
                    @foreach ($this->villages as $village)
                        <option value="{{ $village }}">{{ $village }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:w-56 lg:flex-none">
                <select wire:model.live="filterLocation"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 dark:disabled:bg-zinc-800 disabled:text-zinc-500 dark:disabled:text-zinc-400"
                    @if (empty($filterVillage)) disabled @endif>
                    <option value="">Semua Kelompok</option>
                    @foreach ($this->filterLocationsOption as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:w-56 lg:flex-none">
                <select wire:model.live="filterLevel"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">Semua Jenjang</option>
                    <optgroup label="Caberawit">
                        <option value="Caberawit">Semua Caberawit</option>
                        <option value="Caberawit:PAUD">Caberawit - PAUD</option>
                        <option value="Caberawit:A">Caberawit - Kelas A</option>
                        <option value="Caberawit:B">Caberawit - Kelas B</option>
                        <option value="Caberawit:C">Caberawit - Kelas C</option>
                    </optgroup>
                    <optgroup label="Lainnya">
                        <option value="Pra-Remaja">Pra-Remaja</option>
                        <option value="Remaja">Remaja</option>
                        <option value="Pra-Nikah">Pra-Nikah</option>
                        <option value="Mahasiswa">Mahasiswa</option>
                    </optgroup>
                </select>
            </div>

            <div class="lg:w-44 lg:flex-none">
                <select wire:model.live="filterGender"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">Semua Jenis Kelamin</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>

            @if ($this->hasActiveFilters)
                <flux:button wire:click="resetFilters" variant="ghost" icon="x-mark"
                    class="lg:w-auto justify-center shrink-0">
                    Reset Filter
                </flux:button>
            @endif
        </div>
    </div>

    {{-- RINGKASAN HASIL --}}
    <p class="text-xs text-zinc-500 dark:text-zinc-400 -mt-2 md:-mt-4">
        @if ($this->generus->total() > 0)
            Menampilkan {{ $this->generus->firstItem() }}–{{ $this->generus->lastItem() }} dari
            {{ $this->generus->total() }} data
            @if ($this->hasActiveFilters)
                <span class="text-primary font-medium">(hasil filter)</span>
            @endif
        @endif
    </p>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col style="width: 6%">   {{-- No --}}
                    <col style="width: 32%">  {{-- Nama Lengkap: kolom utama --}}
                    <col style="width: 24%">  {{-- Jenjang & Gender --}}
                    <col style="width: 24%">  {{-- Lokasi --}}
                    <col style="width: 14%">  {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium">No</th>
                        <th class="px-6 py-4 font-medium">Nama Lengkap</th>
                        <th class="px-6 py-4 font-medium">Jenjang & Gender</th>
                        <th class="px-6 py-4 font-medium">Lokasi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->generus->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                        @if ($item->photo)
                                            <img class="h-full w-full object-cover"
                                                src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}">
                                        @else
                                            <div
                                                class="flex h-full w-full items-center justify-center bg-zinc-200 dark:bg-zinc-700 text-zinc-400 dark:text-zinc-500">
                                                <flux:icon.user class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span
                                            class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $item->name }}</span>
                                        @if ($item->level === 'Mahasiswa' && $item->university)
                                            <span class="text-[10px] text-zinc-500 truncate">{{ $item->university }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                        @if ($item->level === 'Caberawit')
                                            <span
                                                class="text-xs text-zinc-500">({{ $item->caberawit_level ?? '-' }})</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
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
                                <span
                                    class="text-sm text-zinc-600 dark:text-zinc-400 truncate block">{{ $item->location->name ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                        icon="eye" variant="ghost" title="Lihat Detail"
                                        class="text-zinc-500 hover:text-blue-600" />

                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600" />

                                    <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.users class="size-8 text-zinc-300 dark:text-zinc-700" />
                                    @if ($this->hasActiveFilters)
                                        <p>Tidak ada generus yang cocok dengan pencarian/filter ini.</p>
                                        <flux:button wire:click="resetFilters" size="sm" variant="ghost">
                                            Reset Filter
                                        </flux:button>
                                    @else
                                        <p>Belum ada data generus.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD MOBILE --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->generus as $item)
            <div
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800 p-4">
                {{-- Header: Identity --}}
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 size-10 rounded-full overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-5" />
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="font-bold text-zinc-900 line-clamp-1 dark:text-zinc-100">{{ $item->name }}
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span
                                    class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                                    {{ $item->level }}
                                    @if ($item->level === 'Caberawit')
                                        <span class="ml-1">({{ $item->caberawit_level ?? '-' }})</span>
                                    @endif
                                </span>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->generus->firstItem() + $loop->index }}
                    </span>
                </div>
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
                <hr class="border-dashed border-zinc-200 dark:border-zinc-700 my-4">
                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm mb-3">
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                            {{ $item->birth_place }}
                        </div>
                        <div class="text-[10px] text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate text-xs">
                            {{ $item->location->name ?? '-' }}
                        </div>
                        <div class="text-[10px] text-zinc-500 truncate">
                            {{ $item->location->village ?? '' }}
                        </div>
                    </div>
                    <div class="col-span-2">
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Orang Tua &
                            Kontak</div>
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                                    {{ collect([$item->father_name, $item->mother_name])->filter()->join(' & ') ?: '-' }}</div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone ?? '-' }}
                                </div>
                            </div>
                            @if ($item->whatsapp)
                                <div class="text-right">
                                    <div class="text-[10px] text-zinc-400">Generus</div>
                                    <div
                                        class="text-xs font-medium text-green-600 dark:text-green-400 flex items-center gap-1 justify-end">
                                        {{ $item->whatsapp }} <flux:icon.chat-bubble-left-ellipsis class="size-3" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- Footer Aksi Bar (pola standar §7.2.1) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="showDetail({{ $item->id }})" size="sm" icon="eye"
                            variant="ghost" title="Detail" />
                        <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                            variant="ghost" title="Edit" />
                        <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm" icon="trash"
                            variant="danger" title="Hapus" />
                    </div>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-2 py-12 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
                <flux:icon.users class="size-8 text-zinc-300 dark:text-zinc-700" />
                @if ($this->hasActiveFilters)
                    <p class="text-sm text-zinc-500 text-center px-4">Tidak ada generus yang cocok dengan pencarian/filter ini.</p>
                    <flux:button wire:click="resetFilters" size="sm" variant="ghost">
                        Reset Filter
                    </flux:button>
                @else
                    <p class="text-sm text-zinc-500">Belum ada data generus.</p>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-2">
        {{ $this->generus->links() }}
    </div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-80 max-w-2xl">
        @if ($viewData)
            <div class="flex flex-col h-full">
                {{-- 1. Header: Foto, Nama, Jenjang Utama --}}
                <div class="flex items-start gap-5 pb-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden shrink-0 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 space-y-1">
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white leading-tight">
                            {{ $viewData->name }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Badge Gender --}}
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $viewData->gender }}
                            </span>

                            {{-- Badge Level --}}
                            <flux:badge size="sm" color="zinc">{{ $viewData->level }}</flux:badge>

                            {{-- Badge Caberawit (Jika Ada) --}}
                            @if ($viewData->level === 'Caberawit' && $viewData->caberawit_level)
                                <flux:badge size="sm" color="sky">Kelas: {{ $viewData->caberawit_level }}</flux:badge>
                            @endif
                        </div>

                        {{-- Status Khusus --}}
                        <div class="flex gap-2 mt-1">
                            @if ($viewData->is_gun)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800">
                                    <flux:icon.star class="size-3 mr-1" variant="solid" /> GUN
                                </span>
                            @endif
                            @if ($viewData->is_tahfidz)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 border border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800">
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
                                {{ $viewData->birth_place ?? '-' }},
                                {{ $viewData->birth_date ? \Carbon\Carbon::parse($viewData->birth_date)->format('d F Y') : '-' }}
                            </p>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Lokasi Sambung
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ $viewData->location->name ?? '-' }}
                            </p>
                            <p class="text-xs text-zinc-500">
                                Desa {{ $viewData->location->village ?? '-' }}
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
                                    {{ collect([$viewData->father_name, $viewData->mother_name])->filter()->join(' & ') ?: '-' }}
                                </p>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Orang Tua
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.phone class="size-3 text-zinc-400" />
                                    {{ $viewData->parent_phone ?? '-' }}
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Pribadi (Generus)
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.chat-bubble-left-ellipsis class="size-3 text-primary" />
                                    {{ $viewData->whatsapp ?? '-' }}
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Alamat Tempat Tinggal
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ $viewData->current_address ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Section C: Data Akademik (Khusus Mahasiswa) --}}
                    @if ($viewData->level === 'Mahasiswa')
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
                                            {{ $viewData->university }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Jurusan & Semester
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $viewData->major }} <span class="text-zinc-400">•</span> Semester
                                            {{ $viewData->semester }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Kelompok Asal
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $viewData->origin_group }}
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
                                            {{ $viewData->current_address }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Status Tempat Tinggal
                                        </span>
                                        <div class="flex flex-col gap-1">
                                            <flux:badge size="sm" color="zinc">
                                                Tinggal bersama: {{ $viewData->living_with }}
                                            </flux:badge>

                                            @if ($viewData->living_with === 'Kost' && $viewData->boarding_owner_whatsapp)
                                                <span class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                                    <flux:icon.phone class="size-3" /> WA Pemilik:
                                                    {{ $viewData->boarding_owner_whatsapp }}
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
                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)" variant="ghost">Tutup</flux:button>
                    <flux:button wire:click="edit({{ $viewData->id }})" variant="primary" icon="pencil-square">
                        Edit Data
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- MODAL CREATE / EDIT --}}
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="save" novalidate class="space-y-6">
            <div>
                <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100">
                    {{ $editId ? 'Edit Data Generus' : 'Tambah Data Generus' }}
                </h3>
                <p class="text-sm text-zinc-500">Lengkapi data diri peserta didik.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Foto Profile --}}
                <div class="md:col-span-2 flex items-center gap-4">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden shrink-0 border border-zinc-200 dark:border-zinc-700">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                        @elseif($existingPhoto)
                            <img src="{{ Storage::url($existingPhoto) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.photo class="size-8" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <flux:input type="file" wire:model="photo" label="Foto Profil" accept="image/*" />
                        <span class="text-xs text-zinc-400">Max 2MB. (JPG, PNG)</span>
                        <flux:error name="photo" />
                    </div>
                </div>

                {{-- Data Diri Dasar --}}
                <div class="md:col-span-2">
                    <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: Ahmad Fulan" required />
                </div>

                <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota lahir" required />
                <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" required />

                <flux:select wire:model="gender" label="Jenis Kelamin" placeholder="Pilih..." required>
                    <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                    <flux:select.option value="Perempuan">Perempuan</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="level" label="Jenjang" placeholder="Pilih jenjang..." required>
                    <flux:select.option value="Caberawit">Caberawit (PAUD - SD)</flux:select.option>
                    <flux:select.option value="Pra-Remaja">Pra-Remaja (SMP)</flux:select.option>
                    <flux:select.option value="Remaja">Remaja (SMA)</flux:select.option>
                    <flux:select.option value="Pra-Nikah">Pra-Nikah (Usia Mandiri)</flux:select.option>
                    <flux:select.option value="Mahasiswa">Mahasiswa</flux:select.option>
                </flux:select>

                {{-- KHUSUS CABERAWIT --}}
                @if ($level === 'Caberawit')
                    <div
                        class="md:col-span-2 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                        <div class="flex items-center gap-2 mb-2 pb-2 border-b border-zinc-200 dark:border-zinc-700">
                            <flux:icon.academic-cap class="size-4 text-primary" />
                            <h4 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Keterangan Kelas Caberawit
                            </h4>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <flux:select wire:model="caberawit_level" label="Kelas Caberawit"
                                    placeholder="Pilih kelas..." required>
                                    <flux:select.option value="PAUD">PAUD</flux:select.option>
                                    <flux:select.option value="A">A</flux:select.option>
                                    <flux:select.option value="B">B</flux:select.option>
                                    <flux:select.option value="C">C</flux:select.option>
                                </flux:select>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Status Khusus (Checkbox Added) --}}
                <div
                    class="md:col-span-2 flex flex-col gap-3 mt-2 bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Status Khusus</label>
                    <div class="flex gap-4">
                        <flux:checkbox wire:model="is_gun" label="GUN" />
                        <flux:checkbox wire:model="is_tahfidz" label="Tahfidz" />
                    </div>
                </div>

                {{-- Kontak --}}
                <div class="md:col-span-2 space-y-4 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                    <h4 class="text-sm font-bold text-zinc-700 dark:text-zinc-300">Kontak & Orang Tua</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <flux:input wire:model="father_name" label="Nama Ayah" placeholder="Nama Ayah" required />
                        <flux:input wire:model="mother_name" label="Nama Ibu" placeholder="Nama Ibu" required />
                        <flux:input wire:model="parent_phone" label="No. WA Orang Tua" placeholder="Contoh: 0812XXXXXXXX" required />
                        <flux:input wire:model="whatsapp" label="No. WA Generus (Jika ada)" placeholder="Contoh: 0857XXXXXXXX" />
                    </div>
                </div>

                {{-- Alamat (UNTUK SEMUA LEVEL) --}}
                <div class="md:col-span-2">
                    <flux:input wire:model="current_address" label="Alamat Tempat Tinggal"
                        placeholder="Alamat lengkap tempat tinggal saat ini" required />
                </div>

                {{-- KHUSUS MAHASISWA --}}
                @if ($level === 'Mahasiswa')
                    <div
                        class="md:col-span-2 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                        <div class="flex items-center gap-2 mb-2 pb-2 border-b border-zinc-200 dark:border-zinc-700">
                            <flux:icon.academic-cap class="size-4 text-primary" />
                            <h4 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Data Akademik & Tempat
                                Tinggal</h4>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <flux:input wire:model="university" label="Kampus / Universitas"
                                    placeholder="Nama Kampus" required />
                            </div>
                            <flux:input wire:model="major" label="Jurusan" placeholder="Jurusan" required />
                            <flux:input wire:model="semester" label="Semester" placeholder="Angka (1-14)"
                                type="number" required />

                            <div class="md:col-span-2 border-t border-zinc-200 dark:border-zinc-700 pt-2 mt-2"></div>

                            <flux:select wire:model.live="living_with" label="Tinggal Bersama" placeholder="Pilih..."
                                required>
                                <flux:select.option value="Ortu">Orang Tua (Ortu)</flux:select.option>
                                <flux:select.option value="Kost">Kost</flux:select.option>
                            </flux:select>

                            <flux:input wire:model="origin_group" label="Kelompok Asal (Sambung)"
                                placeholder="Asal kelompok & Desa" required />

                            @if ($living_with === 'Kost')
                                <flux:input wire:model="boarding_owner_whatsapp" label="No. WA Pemilik Kost"
                                    placeholder="08..." type="tel" required />
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Lokasi / Kelompok --}}
                <div
                    class="md:col-span-2 space-y-3 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <h4 class="text-sm font-bold text-zinc-700 dark:text-zinc-300">Penempatan Kelompok (Dalam Daerah)
                    </h4>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih
                                Desa</label>
                            <select wire:model.live="selectedVillage"
                                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                                <option value="">-- Pilih Desa --</option>
                                @foreach ($this->villages as $village)
                                    <option value="{{ $village }}">{{ $village }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih
                                Kelompok</label>
                            <select wire:model="location_id"
                                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                                @if (empty($selectedVillage)) disabled @endif required>
                                <option value="">-- Pilih Kelompok --</option>
                                @foreach ($this->filteredLocations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @error('location_id')
                        <span class="text-red-500 text-xs">Kelompok wajib dipilih.</span>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="outline"
                    wire:loading.attr="disabled" wire:target="save">
                    Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data?</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        Data <strong class="text-zinc-700 dark:text-zinc-300">{{ $deleteName }}</strong> akan dihapus permanen dan tidak dapat dikembalikan.
                    </p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="outline"
                    wire:loading.attr="disabled" wire:target="destroy">Batal</flux:button>
                <flux:button wire:click="destroy" variant="danger"
                    wire:loading.attr="disabled" wire:target="destroy">
                    <span wire:loading.remove wire:target="destroy">Hapus</span>
                    <span wire:loading wire:target="destroy">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
