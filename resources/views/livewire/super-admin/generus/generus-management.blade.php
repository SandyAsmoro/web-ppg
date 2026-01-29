<?php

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
    public $parent_name = '';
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

    // STATE UNTUK VIEW DETAIL
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter Table
    public $search = '';
    public $filterLevel = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterLevel()
    {
        $this->resetPage();
    }

    public function updatedSelectedVillage()
    {
        if (!$this->editId) {
            $this->location_id = '';
        }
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

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->orderBy('village')->pluck('village');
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
    public function generus()
    {
        return Generus::query()
            ->with('location')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')->orWhere('parent_name', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterLevel, function ($query) {
                if (str_contains($this->filterLevel, 'Caberawit:')) {
                    $levelPart = explode(':', $this->filterLevel)[1];
                    $query->where('level', 'Caberawit')->where('caberawit_level', $levelPart);
                } else {
                    $query->where('level', $this->filterLevel);
                }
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
            'parent_name' => 'required',
            'parent_phone' => 'required',
        ];

        // 2. Validasi Khusus Mahasiswa
        if ($this->level === 'Mahasiswa') {
            $rules['university'] = 'required';
            $rules['major'] = 'required';
            $rules['semester'] = 'required';
            $rules['origin_group'] = 'required';
            $rules['current_address'] = 'required';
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
            'parent_name' => Str::title($this->parent_name),
            'parent_phone' => $this->parent_phone,
            'location_id' => $this->location_id,
            'is_gun' => $this->is_gun, // Added
            'is_tahfidz' => $this->is_tahfidz, // Added
        ];

        if ($this->level === 'Mahasiswa') {
            $data['university'] = Str::title($this->university);
            $data['major'] = Str::title($this->major);
            $data['semester'] = $this->semester;
            $data['origin_group'] = Str::title($this->origin_group);
            $data['current_address'] = Str::title($this->current_address);
            $data['living_with'] = in_array($this->living_with, ['Ortu', 'Kost']) ? $this->living_with : null;
            $data['boarding_owner_whatsapp'] = $this->living_with === 'Kost' ? $this->boarding_owner_whatsapp : null;
        } else {
            $data['university'] = null;
            $data['major'] = null;
            $data['semester'] = null;
            $data['origin_group'] = null;
            $data['current_address'] = null;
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
            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus diperbarui.');
        } else {
            Generus::create($data);
            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus ditambahkan.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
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
        $this->parent_name = $generus->parent_name;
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
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $generus = Generus::findOrFail($this->deleteId);
        if ($generus->photo) {
            Storage::disk('public')->delete($generus->photo);
        }
        $generus->delete();

        $this->deleteModalOpen = false;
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
        $this->parent_name = '';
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

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Manajemen Data Generus</flux:heading>
            <flux:subheading>Kelola data peserta didik (Caberawit, Remaja, Mahasiswa, dll).</flux:subheading>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Data</span>
        </flux:button>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama, orang tua..." class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterLevel"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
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
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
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
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->generus->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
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
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $item->name }}</span>
                                        @if ($item->level === 'Mahasiswa' && $item->university)
                                            <span class="text-[10px] text-zinc-500">{{ $item->university }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                        @if ($item->level === 'Caberawit')
                                            <span
                                                class="text-xs text-zinc-500">({{ $item->caberawit_level ?? '-' }})</span>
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
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                {{-- kolom ini dihapus, info caberawit_level sudah di samping badge jenjang --}}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $item->birth_place }}
                                </div>
                                <div class="text-xs text-zinc-500">
                                    {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $item->parent_name }}</div>
                                <div class="text-xs text-zinc-500">WA Ortu: {{ $item->parent_phone ?? '-' }}</div>
                                @if ($item->whatsapp)
                                    <div class="text-xs text-primary">WA Anak: {{ $item->whatsapp }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="text-sm text-zinc-600 dark:text-zinc-400">{{ $item->location->name ?? '-' }}</span>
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
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">
                {{-- Header: Identity --}}
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 size-12 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-6" />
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
                                    {{ $item->parent_name }}</div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone ?? '-' }}
                                </div>
                            </div>
                            @if ($item->whatsapp)
                                <div class="text-right">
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
                {{-- Footer Action Bar --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-4">
                        <button wire:click="showDetail({{ $item->id }})"
                            class="text-zinc-500 hover:text-blue-600" title="Detail">
                            <flux:icon icon="eye" class="size-5" />
                        </button>
                        <button wire:click="edit({{ $item->id }})" class="text-zinc-500 hover:text-blue-600"
                            title="Edit">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>
                        <button wire:click="confirmDelete({{ $item->id }})"
                            class="text-red-500 hover:text-red-600" title="Hapus">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">
        {{ $this->generus->links() }}
    </div>

    {{-- MODAL VIEW DETAIL (Tidak Ada Perubahan Signifikan pada Logic) --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-2xl">
        @if ($viewData)
            <div class="flex flex-col gap-6">
                {{-- Header Modal View --}}
                <div class="flex items-center gap-4 pb-4 border-b border-zinc-200 dark:border-zinc-700">
                    <div
                        class="relative w-16 h-16 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-8" />
                            </div>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewData->name }}</h3>
                        <div class="flex items-center gap-2 mt-1">
                            <flux:badge color="zinc">{{ $viewData->level }}</flux:badge>
                            <span class="text-sm text-zinc-500">{{ $viewData->gender }}</span>
                        </div>
                    </div>
                </div>

                {{-- Detail Content --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8 text-sm">

                    {{-- Section: Data Diri --}}
                    <div>
                        <span class="block text-xs font-medium text-zinc-400 uppercase tracking-wider mb-1">Tempat,
                            Tanggal Lahir</span>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                            {{ $viewData->birth_place ?? '-' }},
                            {{ $viewData->birth_date ? \Carbon\Carbon::parse($viewData->birth_date)->format('d F Y') : '-' }}
                        </p>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-zinc-400 uppercase tracking-wider mb-1">Lokasi
                            Kelompok</span>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                            {{ $viewData->location->name ?? '-' }} <span
                                class="text-zinc-400 text-xs font-normal">({{ $viewData->location->village ?? '' }})</span>
                        </p>
                    </div>

                    {{-- Section: Status Khusus (Added) --}}
                    <div>
                        <span class="block text-xs font-medium text-zinc-400 uppercase tracking-wider mb-1">Status
                            Khusus</span>
                        <div class="flex gap-2">
                            @if (!$viewData->is_gun && !$viewData->is_tahfidz)
                                <span class="text-zinc-400 font-medium">-</span>
                            @endif
                            @if ($viewData->is_gun)
                                <flux:badge size="sm" color="amber">GUN</flux:badge>
                            @endif
                            @if ($viewData->is_tahfidz)
                                <flux:badge size="sm" color="green">Tahfidz</flux:badge>
                            @endif
                        </div>
                    </div>

                    {{-- Section: Kontak & Ortu --}}
                    <div>
                        <span class="block text-xs font-medium text-zinc-400 uppercase tracking-wider mb-1">Data Orang
                            Tua</span>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium">{{ $viewData->parent_name }}</p>
                        <p class="text-zinc-500 flex items-center gap-1 mt-0.5">
                            <flux:icon.phone class="size-3" /> {{ $viewData->parent_phone ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-zinc-400 uppercase tracking-wider mb-1">Kontak
                            Pribadi</span>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium flex items-center gap-1">
                            <flux:icon.phone class="size-3 text-primary" /> {{ $viewData->whatsapp ?? '-' }}
                        </p>
                    </div>

                    {{-- Section: Akademik (Hanya Jika Mahasiswa) --}}
                    @if ($viewData->level === 'Mahasiswa')
                        <div class="col-span-1 md:col-span-2 pt-4 border-t border-zinc-100 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <flux:icon.academic-cap class="size-4 text-primary" />
                                <h4 class="font-bold text-zinc-900 dark:text-zinc-100">Informasi Akademik & Tempat
                                    Tinggal</h4>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-8">
                                <div>
                                    <span class="block text-xs font-medium text-zinc-400 mb-1">Kampus &
                                        Jurusan</span>
                                    <p class="text-zinc-800 dark:text-zinc-200">{{ $viewData->university }}</p>
                                    <p class="text-zinc-500">{{ $viewData->major }} (Smt
                                        {{ $viewData->semester }})
                                    </p>
                                </div>

                                <div>
                                    <span class="block text-xs font-medium text-zinc-400 mb-1">Asal Kelompok</span>
                                    <p class="text-zinc-800 dark:text-zinc-200">
                                        {{ $viewData->origin_group ?? '-' }}
                                    </p>
                                </div>

                                <div class="col-span-1 md:col-span-2">
                                    <span class="block text-xs font-medium text-zinc-400 mb-1">Alamat Domisili</span>
                                    <p class="text-zinc-800 dark:text-zinc-200">
                                        {{ $viewData->current_address ?? '-' }}</p>
                                    <div class="mt-1 flex items-center gap-2">
                                        <flux:badge size="sm" color="zinc">Tinggal:
                                            {{ $viewData->living_with ?? '-' }}</flux:badge>
                                        @if ($viewData->living_with === 'Kost' && $viewData->boarding_owner_whatsapp)
                                            <span class="text-xs text-zinc-500">(WA Pemilik:
                                                {{ $viewData->boarding_owner_whatsapp }})</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                {{-- Footer Modal View --}}
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- MODAL CREATE / EDIT --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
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
                        class="relative w-20 h-20 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200">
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
                        <flux:input wire:model="whatsapp" label="No. WA Generus (Jika ada)" placeholder="08..."
                            type="tel" />
                        <div class="hidden md:block"></div>

                        <flux:input wire:model="parent_name" label="Nama Orang Tua" placeholder="Nama Ayah/Wali"
                            required />
                        <flux:input wire:model="parent_phone" label="No. WA Orang Tua" placeholder="08..."
                            type="tel" required />
                    </div>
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

                            <div class="md:col-span-2">
                                <flux:input wire:model="current_address" label="Alamat Domisili Sekarang"
                                    placeholder="Alamat kos/kontrakan lengkap" required />
                            </div>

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
                                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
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
                                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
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
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data?</h3>
                    <p class="text-sm text-zinc-500">Data akan dihapus permanen.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white">
                    Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
