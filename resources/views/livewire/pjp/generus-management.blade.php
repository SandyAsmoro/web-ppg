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
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Data Generus Wilayah')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $gender = '';
    public $level = '';
    public $location_id = ''; // Kelompok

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
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter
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

    // --- SCOPING LOGIC ---

    // Ambil daftar lokasi yang diizinkan untuk PJP ini
    #[Computed]
    public function allowedLocations()
    {
        $user = Auth::user();

        // Jika PJP Desa: Ambil semua kelompok dalam satu desa yang sama
        if ($user->pjp_level === 'desa') {
            $userVillage = $user->location->village ?? null;
            return Location::where('village', $userVillage)->orderBy('name')->get();
        }

        // Jika PJP Kelompok: Hanya ambil kelompoknya sendiri
        return Location::where('id', $user->location_id)->get();
    }

    #[Computed]
    public function generus()
    {
        $user = Auth::user();

        return Generus::query()
            ->with('location')
            // LOGIKA FILTER PJP
            ->where(function ($query) use ($user) {
                if ($user->pjp_level === 'desa') {
                    // Filter berdasarkan Nama Desa (Village) dari user yang login
                    $userVillage = $user->location->village ?? '';
                    $query->whereHas('location', function ($q) use ($userVillage) {
                        $q->where('village', $userVillage);
                    });
                } else {
                    // Filter berdasarkan ID Kelompok spesifik
                    $query->where('location_id', $user->location_id);
                }
            })
            // LOGIKA SEARCH STANDARD
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')->orWhere('parent_name', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterLevel, function ($q) {
                $q->where('level', $this->filterLevel);
            })
            ->orderBy('name', 'asc')
            ->paginate(10);
    }

    // --- ACTIONS ---

    public function create()
    {
        $this->resetForm();

        // Auto-select location jika PJP Kelompok (karena cuma punya 1 akses)
        if (Auth::user()->pjp_level === 'kelompok') {
            $this->location_id = Auth::user()->location_id;
        }

        $this->modalOpen = true;
    }

    public function edit($id)
    {
        // Pastikan user hanya bisa edit data yang ada di scopenya
        $data = Generus::findOrFail($id);

        // Security Check Manual (Opsional, query sudah membatasi view tapi ini untuk direct access)
        $user = Auth::user();
        if ($user->pjp_level === 'kelompok' && $data->location_id != $user->location_id) {
            Flux::toast(text: 'Anda tidak memiliki akses ke data ini.', variant: 'danger');
            return;
        }

        $this->editId = $id;
        $this->name = $data->name;
        $this->existingPhoto = $data->photo;
        $this->birth_place = $data->birth_place;
        $this->birth_date = $data->birth_date ? $data->birth_date->format('Y-m-d') : '';
        $this->gender = $data->gender;
        $this->level = $data->level;
        $this->is_gun = (bool) $data->is_gun;
        $this->is_tahfidz = (bool) $data->is_tahfidz;
        $this->location_id = $data->location_id;

        $this->parent_name = $data->parent_name;
        $this->parent_phone = $data->parent_phone;

        $this->university = $data->university;
        $this->major = $data->major;
        $this->semester = $data->semester;
        $this->origin_group = $data->origin_group;
        $this->current_address = $data->current_address;
        $this->living_with = $data->living_with;
        $this->boarding_owner_whatsapp = $data->boarding_owner_whatsapp;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        // Validasi
        $rules = [
            'name' => 'required|string|max:255',
            'birth_place' => 'required|string',
            'birth_date' => 'required|date',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'level' => 'required|string',
            'location_id' => 'required|exists:locations,id',
            'photo' => 'nullable|image|max:2048',
            'living_with' => 'nullable|string|max:50',
        ];

        // Validasi tambahan jika mahasiswa
        if ($this->level === 'Mahasiswa') {
            $rules['university'] = 'required';
            $rules['major'] = 'required';
        }

        $this->validate($rules);

        // Normalisasi living_with agar hanya 'Ortu', 'Kost', atau null
        $livingWith = null;
        if ($this->level === 'Mahasiswa') {
            if (in_array($this->living_with, ['Ortu', 'Kost'])) {
                $livingWith = $this->living_with;
            }
        }

        // Handle File Upload
        $photoPath = $this->existingPhoto;
        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('generus-photos', 'public');
        }

        // Simpan Data
        Generus::updateOrCreate(
            ['id' => $this->editId],
            [
                'name' => $this->name,
                'photo' => $photoPath,
                'birth_place' => $this->birth_place,
                'birth_date' => $this->birth_date,
                'gender' => $this->gender,
                'level' => $this->level,
                'is_gun' => $this->is_gun,
                'is_tahfidz' => $this->is_tahfidz,
                'location_id' => $this->location_id,
                'parent_name' => $this->parent_name,
                'parent_phone' => $this->parent_phone,
                'university' => $this->university,
                'major' => $this->major,
                'semester' => $this->semester,
                'origin_group' => $this->origin_group,
                'current_address' => $this->current_address,
                'living_with' => $livingWith,
                'boarding_owner_whatsapp' => $this->boarding_owner_whatsapp,
            ],
        );

        Flux::toast(text: $this->editId ? 'Data generus diperbarui.' : 'Data generus ditambahkan.', variant: 'success');

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function view($id)
    {
        $this->viewData = Generus::with('location')->findOrFail($id);
        $this->viewModalOpen = true;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        if ($this->deleteId) {
            $data = Generus::find($this->deleteId);
            if ($data && $data->photo) {
                Storage::disk('public')->delete($data->photo);
            }
            $data->delete();
            Flux::toast(text: 'Data dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
    }

    public function resetForm()
    {
        $this->reset(['name', 'photo', 'existingPhoto', 'birth_place', 'birth_date', 'gender', 'level', 'location_id', 'parent_name', 'parent_phone', 'university', 'major', 'semester', 'origin_group', 'current_address', 'living_with', 'boarding_owner_whatsapp', 'editId']);
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Generus Wilayah</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Mengelola data generus untuk
                @if (Auth::user()->pjp_level === 'desa')
                    Desa <span class="font-bold text-primary">{{ Auth::user()->location->village ?? '-' }}</span>
                @else
                    Kelompok <span class="font-bold text-primary">{{ Auth::user()->location->name ?? '-' }}</span>
                @endif
            </p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Generus
        </flux:button>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama..."
            class="w-full md:w-80" />
        <div class="w-full md:w-48">
            <select wire:model.live="filterLevel"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Jenjang</option>
                <option value="Caberawit">Caberawit</option>
                <option value="Pra-remaja">Pra-remaja</option>
                <option value="Remaja">Remaja</option>
                <option value="Pra-nikah">Pra-nikah</option>
                <option value="Mahasiswa">Mahasiswa</option>
            </select>
        </div>
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase w-16">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase">Nama Lengkap</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase">Jenjang</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase">Kelompok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase">Orang Tua</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus() as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->generus()->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="size-10 rounded-full overflow-hidden bg-zinc-200">
                                        @if ($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <div
                                                class="w-full h-full flex items-center justify-center text-zinc-500 font-bold text-xs">
                                                {{ substr($item->name, 0, 2) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100">
                                            {{ $item->name }}</div>
                                        <div class="text-xs text-zinc-500">{{ $item->gender }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1 items-start">
                                    <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>

                                    {{-- [ADD] Badge Indikator --}}
                                    <div class="flex gap-1">
                                        @if ($item->is_gun)
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                                GUN
                                            </span>
                                        @endif
                                        @if ($item->is_tahfidz)
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                                Tahfidz
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $item->location->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                <div>{{ $item->parent_name }}</div>
                                <div class="text-xs text-zinc-400">{{ $item->parent_phone }}</div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="view({{ $item->id }})" size="sm" icon="eye"
                                        variant="ghost" />
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-500" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-zinc-500">Data tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD MOBILE --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->generus() as $item)
            <div
                class="relative bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $this->generus()->firstItem() + $loop->index }}
                </span>
                <div class="flex items-center gap-3">
                    <div class="size-12 rounded-full overflow-hidden bg-zinc-200">
                        @if ($item->photo)
                            <img src="{{ Storage::url($item->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-zinc-500 font-bold">
                                {{ substr($item->name, 0, 2) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <div class="font-bold text-zinc-900 dark:text-zinc-100">{{ $item->name }}</div>
                        <div class="text-xs text-zinc-500">{{ $item->location->name ?? '-' }}</div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                    <span class="text-xs bg-zinc-100 dark:bg-zinc-800 px-2 py-1 rounded">{{ $item->gender }}</span>

                    @if ($item->is_gun)
                        <span
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-200">GUN</span>
                    @endif
                    @if ($item->is_tahfidz)
                        <span
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-200">Tahfidz</span>
                    @endif
                </div>
                <div class="flex gap-2 mt-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="view({{ $item->id }})"
                        class="flex-1 py-2 bg-zinc-50 text-zinc-600 rounded-lg text-xs font-bold border">Detail</button>
                    <button wire:click="edit({{ $item->id }})"
                        class="flex-1 py-2 bg-zinc-100 text-zinc-700 rounded-lg text-xs font-bold">Edit</button>
                    <button wire:click="confirmDelete({{ $item->id }})"
                        class="flex-1 py-2 bg-red-50 text-red-600 rounded-lg text-xs font-bold">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->generus()->links() }}</div>

    {{-- MODAL FORM --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                {{ $editId ? 'Edit Data' : 'Tambah Generus Baru' }}
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Foto --}}
                <div class="md:col-span-2 flex items-center gap-4">
                    <div
                        class="size-16 rounded-full overflow-hidden bg-zinc-100 border flex items-center justify-center">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                        @elseif ($existingPhoto)
                            <img src="{{ Storage::url($existingPhoto) }}" class="w-full h-full object-cover">
                        @else
                            <flux:icon.user class="size-8 text-zinc-300" />
                        @endif
                    </div>
                    <input type="file" wire:model="photo"
                        class="text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 hover:file:bg-zinc-200" />
                </div>

                {{-- Data Dasar --}}
                <flux:input wire:model="name" label="Nama Lengkap" required />

                {{-- SELECT KELOMPOK (SCOPE PJP) --}}
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok</label>
                    <select wire:model="location_id"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 disabled:text-zinc-500"
                        @if (Auth::user()->pjp_level === 'kelompok') disabled @endif required>
                        <option value="">Pilih Kelompok</option>
                        @foreach ($this->allowedLocations() as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    @if (Auth::user()->pjp_level === 'kelompok')
                        <p class="text-[10px] text-zinc-400 mt-1">Anda hanya dapat menambahkan data pada kelompok Anda.
                        </p>
                    @endif
                </div>

                <flux:input wire:model="birth_place" label="Tempat Lahir" />
                <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" />

                <flux:select wire:model="gender" label="Jenis Kelamin" placeholder="Pilih...">
                       <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                       <flux:select.option value="Perempuan">Perempuan</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="level" label="Jenjang" placeholder="Pilih...">
                    <flux:select.option value="Caberawit">Caberawit</flux:select.option>
                    <flux:select.option value="Pra-remaja">Pra-remaja</flux:select.option>
                    <flux:select.option value="Remaja">Remaja</flux:select.option>
                    <flux:select.option value="Pra-nikah">Pra-nikah</flux:select.option>
                    <flux:select.option value="Mahasiswa">Mahasiswa</flux:select.option>
                </flux:select>

                <div class="flex flex-col gap-3 mt-2">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Status Khusus</label>
                    <div class="flex gap-4">
                        <flux:checkbox wire:model="is_gun" label="GUN" />
                        <flux:checkbox wire:model="is_tahfidz" label="Tahfidz" />
                    </div>
                </div>
            </div>

            {{-- Form Khusus Mahasiswa --}}
            @if ($level === 'Mahasiswa')
                <div
                    class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl space-y-4 border border-blue-100 dark:border-blue-800">
                    <h3 class="text-sm font-bold text-blue-800 dark:text-blue-300">Data Mahasiswa</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <flux:input wire:model="university" label="Universitas / Kampus" placeholder="Nama Kampus" />
                        <flux:input wire:model="major" label="Jurusan" />
                        <flux:input wire:model="semester" label="Semester" placeholder="Contoh: 5" />
                        <flux:input wire:model="origin_group" label="Kelompok Asal (Sambung)" />
                        <flux:input wire:model="current_address" label="Alamat Kos / Tempat Tinggal"
                            class="md:col-span-2" />
                        <flux:input wire:model="living_with" label="Tinggal Bersama"
                            placeholder="Orang Tua / Saudara / Kos" />
                        <flux:input wire:model="boarding_owner_whatsapp" label="No. WA Pemilik Kos" />
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-zinc-100 dark:border-zinc-800">
                <flux:input wire:model="parent_name" label="Nama Orang Tua (Ayah / Ibu)" />
                <flux:input wire:model="parent_phone" label="No. WA Orang Tua" />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
        @if ($viewData)
            <div class="space-y-6">
                <div class="flex items-center gap-4 border-b border-zinc-100 dark:border-zinc-800 pb-4">
                    <div class="size-16 rounded-full overflow-hidden bg-zinc-100">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div
                                class="w-full h-full flex items-center justify-center text-zinc-400 font-bold text-xl">
                                {{ substr($viewData->name, 0, 2) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewData->name }}</h2>
                        <flux:badge size="sm" color="zinc">{{ $viewData->level }}</flux:badge>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-xs text-zinc-500 uppercase">Kelompok</span>
                        <div class="font-medium">{{ $viewData->location->name ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-xs text-zinc-500 uppercase">TTL</span>
                        <div class="font-medium">{{ $viewData->birth_place }},
                            {{ $viewData->birth_date ? $viewData->birth_date->format('d M Y') : '-' }}</div>
                    </div>
                    <div>
                        <span class="text-xs text-zinc-500 uppercase">Orang Tua</span>
                        <div class="font-medium">{{ $viewData->parent_name }}</div>
                        <div class="text-xs text-zinc-400">{{ $viewData->parent_phone }}</div>
                    </div>
                    <div>
                        <span class="text-xs text-zinc-500 uppercase">Status</span>
                        <div class="flex gap-2 mt-1">
                            @if (!$viewData->is_gun && !$viewData->is_tahfidz)
                                <span class="text-zinc-400">-</span>
                            @endif
                            @if ($viewData->is_gun)
                                <flux:badge size="sm" color="amber">Guru Ngaji (GUN)</flux:badge>
                            @endif
                            @if ($viewData->is_tahfidz)
                                <flux:badge size="sm" color="green">Tahfidz</flux:badge>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($viewData->level === 'Mahasiswa')
                    <div class="p-3 bg-zinc-50 dark:bg-zinc-800 rounded-lg space-y-2 text-sm">
                        <div class="font-bold border-b pb-1 mb-2">Info Akademik</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><span class="text-xs text-zinc-500">Kampus:</span> {{ $viewData->university }}</div>
                            <div><span class="text-xs text-zinc-500">Jurusan:</span> {{ $viewData->major }}</div>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end">
                    <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data?</h3>
            <p class="text-sm text-zinc-500">Data akan dihapus permanen.</p>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled"
                    class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
