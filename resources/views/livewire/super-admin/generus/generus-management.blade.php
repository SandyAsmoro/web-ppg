<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads; // Import File Uploads
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;

new
#[Layout('components.layouts.app')]
#[Title('Manajemen Data Generus')]
class extends Component {
    use WithPagination, WithFileUploads; // Gunakan Trait File Uploads

    // Form State - Common Fields
    public $name = '';
    public $photo; // Untuk file upload baru
    public $existingPhoto; // Untuk preview foto lama saat edit
    public $birth_place = '';
    public $birth_date = '';
    public $gender = '';
    public $level = '';
    public $parent_name = '';
    public $parent_phone = '';

    public $location_id = '';
    public $selectedVillage = '';

    // Form State - Mahasiswa Fields
    public $university = '';
    public $major = '';
    public $semester = '';
    public $whatsapp = '';
    public $origin_group = '';
    public $current_address = '';
    public $living_with = '';
    // public $parent_whatsapp = '';
    public $boarding_owner_whatsapp = '';

    public $editId = null;
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;

    // Filter Table
    public $search = '';
    public $filterLevel = '';

    public function updatedSearch() { $this->resetPage(); }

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
    public function generus_list()
    {
        return Generus::with('location')
            ->when($this->search, function($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                  ->orWhere('parent_name', 'like', '%'.$this->search.'%');
            })
            ->when($this->filterLevel, function($q) {
                $q->where('level', $this->filterLevel);
            })
            ->orderBy('name', 'asc')
            ->paginate(10);
    }

    public function create()
    {
        $this->reset([
            'name', 'photo', 'existingPhoto', 'birth_place', 'birth_date', 'gender', 'level',
            'parent_name', 'parent_phone', 'location_id', 'selectedVillage', 'editId',
            'university', 'major', 'semester', 'whatsapp', 'origin_group', 'current_address',
            'living_with', 'boarding_owner_whatsapp'
        ]);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $data = Generus::with('location')->findOrFail($id);
        $this->editId = $id;
        $this->name = $data->name;
        $this->existingPhoto = $data->photo;
        $this->photo = null;
        $this->birth_place = $data->birth_place;
        $this->birth_date = $data->birth_date ? $data->birth_date->format('Y-m-d') : '';
        $this->gender = $data->gender;
        $this->level = $data->level;
        $this->parent_name = $data->parent_name;
        $this->parent_phone = $data->parent_phone;
        $this->location_id = $data->location_id;
        $this->selectedVillage = $data->location->village;

        // Load Mahasiswa fields if applicable
        if ($this->level === 'Mahasiswa') {
            $this->university = $data->university ?? '';
            $this->major = $data->major ?? '';
            $this->semester = $data->semester ?? '';
            $this->whatsapp = $data->whatsapp ?? '';
            $this->origin_group = $data->origin_group ?? '';
            $this->current_address = $data->current_address ?? '';
            $this->living_with = $data->living_with ?? '';
            // $this->parent_whatsapp = $data->parent_whatsapp ?? '';
            $this->boarding_owner_whatsapp = $data->boarding_owner_whatsapp ?? '';
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        // Validation rules berdasarkan level
        $rules = [
            'name' => 'required|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'birth_date' => 'nullable|date',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'level' => 'required|in:Caberawit,Pra-Remaja,Remaja,Pra-Nikah,Mahasiswa',
        ];

        if ($this->level === 'Mahasiswa') {
            $rules = array_merge($rules, [
                'birth_place' => 'required|string|max:100',
                'university' => 'required|string|max:255',
                'major' => 'required|string|max:255',
                'semester' => 'required|string|max:50',
                'whatsapp' => 'required|numeric',
                'origin_group' => 'required|string|max:255',
                'current_address' => 'required|string',
                'living_with' => 'required|in:Ortu,Kost',
                // 'parent_whatsapp' => 'required|numeric',
                'boarding_owner_whatsapp' => 'nullable|numeric',
            ]);
        } else {
            $rules = array_merge($rules, [
                'birth_place' => 'nullable|string|max:100',
                'parent_name' => 'nullable|string|max:255',
                'parent_phone' => 'nullable|numeric',
                'location_id' => 'required|exists:locations,id',
                'selectedVillage' => 'required',
            ]);
        }

        $this->validate($rules);

        // Handle Photo Upload
        $photoPath = $this->existingPhoto;
        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('generus-photos', 'public');
        }

        if ($this->level === 'Mahasiswa') {
            Generus::updateOrCreate(
                ['id' => $this->editId],
                [
                    'name' => $this->name,
                    'photo' => $photoPath,
                    'birth_place' => $this->birth_place,
                    'birth_date' => $this->birth_date ?: null,
                    'gender' => $this->gender,
                    'level' => $this->level,
                    'university' => $this->university,
                    'major' => $this->major,
                    'semester' => $this->semester,
                    'whatsapp' => $this->whatsapp,
                    'origin_group' => $this->origin_group,
                    'current_address' => $this->current_address,
                    'living_with' => $this->living_with,
                    // 'parent_whatsapp' => $this->parent_whatsapp,
                    'boarding_owner_whatsapp' => $this->boarding_owner_whatsapp,
                    'parent_name' => null,
                    'parent_phone' => null,
                    'location_id' => null,
                ]
            );
        } else {
            Generus::updateOrCreate(
                ['id' => $this->editId],
                [
                    'name' => $this->name,
                    'photo' => $photoPath,
                    'birth_place' => $this->birth_place,
                    'birth_date' => $this->birth_date ?: null,
                    'gender' => $this->gender,
                    'level' => $this->level,
                    'parent_name' => $this->parent_name,
                    'parent_phone' => $this->parent_phone,
                    'location_id' => $this->location_id,
                    'university' => null,
                    'major' => null,
                    'semester' => null,
                    'whatsapp' => null,
                    'origin_group' => null,
                    'current_address' => null,
                    'living_with' => null,
                    // 'parent_whatsapp' => null,
                    'boarding_owner_whatsapp' => null,
                ]
            );
        }

        Flux::toast(text: $this->editId ? 'Data Generus diperbarui.' : 'Generus baru ditambahkan.', variant: 'success');
        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $generus = Generus::find($this->deleteId);
        if ($generus->photo) {
            Storage::disk('public')->delete($generus->photo);
        }
        $generus->delete();

        Flux::toast(text: 'Data berhasil dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Generus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola data siswa ajar (Generus) PPG Kediri Barat.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Generus</flux:button>
    </div>

    {{-- Filter --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama / ortu..." class="w-full md:w-80" />

        <div class="w-full md:w-48">
            <select wire:model.live="filterLevel" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Jenjang</option>
                <option value="Caberawit">Caberawit</option>
                <option value="Pra-Remaja">Pra-Remaja</option>
                <option value="Remaja">Remaja</option>
                <option value="Pra-Nikah">Pra-Nikah</option>
                <option value="Mahasiswa">Mahasiswa</option>
            </select>
        </div>
    </div>

    {{-- Table --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Generus</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Jenjang & Gender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Wali & Kontak</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Kelompok</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->generus_list as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-zinc-200 flex-shrink-0 overflow-hidden">
                                        @if($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-zinc-400">
                                                <flux:icon.user class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $item->name }}</div>
                                        <div class="text-xs text-zinc-500">
                                            {{ $item->birth_place }}, {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                <div class="text-xs text-zinc-500 mt-1">{{ $item->gender }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-medium text-zinc-700 dark:text-zinc-300">{{ $item->parent_name ?? '-' }}</div>
                                @if($item->parent_phone)
                                    <div class="text-xs text-primary flex items-center gap-1">
                                        <flux:icon.phone class="size-3" /> {{ $item->parent_phone }}
                                    </div>
                                @else
                                    <div class="text-xs text-zinc-400">-</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $item->location->name ?? '-' }} <br>
                                <span class="text-xs text-zinc-400">{{ $item->location->village ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm" icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Card Mobile (Tampilkan Semua Data) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->generus_list as $item)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">

                {{-- Header: Foto, Nama, Jenjang, Gender --}}
                <div class="flex items-start gap-4">
                    {{-- Foto --}}
                    <div class="w-14 h-14 rounded-full bg-zinc-100 border border-zinc-200 overflow-hidden flex-shrink-0">
                        @if($item->photo)
                            <img src="{{ Storage::url($item->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-7" />
                            </div>
                        @endif
                    </div>

                    {{-- Identitas Utama --}}
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100 truncate">{{ $item->name }}</h3>
                        <div class="flex flex-wrap gap-2 mt-1">
                            <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                            <span class="px-2 py-0.5 text-xs font-medium rounded-md bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                                {{ $item->gender }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Detail Informasi Lengkap --}}
                <div class="space-y-3 pt-3 mt-1 border-t border-dashed border-zinc-200 dark:border-zinc-700 text-sm">

                    {{-- TTL --}}
                    <div class="grid grid-cols-[24px_1fr] gap-2">
                        <div class="flex items-center justify-center w-6 h-6 rounded bg-blue-50 text-blue-600">
                            <flux:icon.calendar class="size-3.5" />
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-zinc-400">Tempat, Tanggal Lahir</span>
                            <span class="text-zinc-700 dark:text-zinc-300">
                                {{ $item->birth_place ? $item->birth_place . ', ' : '' }}
                                {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}
                            </span>
                        </div>
                    </div>

                    {{-- Orang Tua & Kontak --}}
                    <div class="grid grid-cols-[24px_1fr] gap-2">
                        <div class="flex items-center justify-center w-6 h-6 rounded bg-green-50 text-green-600">
                            <flux:icon.user-group class="size-3.5" />
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-zinc-400">Orang Tua / Wali</span>
                            <div class="text-zinc-700 dark:text-zinc-300 font-medium">{{ $item->parent_name ?? '-' }}</div>
                            @if($item->parent_phone)
                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $item->parent_phone)) }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-primary hover:underline mt-0.5">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone }}
                                </a>
                            @else
                                <span class="text-xs text-zinc-400 italic">Tidak ada no. hp</span>
                            @endif
                        </div>
                    </div>

                    {{-- Lokasi Sambung --}}
                    <div class="grid grid-cols-[24px_1fr] gap-2">
                        <div class="flex items-center justify-center w-6 h-6 rounded bg-orange-50 text-orange-600">
                            <flux:icon.map-pin class="size-3.5" />
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-zinc-400">Lokasi Sambung</span>
                            <span class="text-zinc-700 dark:text-zinc-300">
                                {{ $item->location->name ?? '-' }}
                            </span>
                            <span class="text-xs text-zinc-500 block">
                                Desa {{ $item->location->village ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="grid grid-cols-2 gap-3 mt-2">
                    <button wire:click="edit({{ $item->id }})" class="flex items-center justify-center gap-2 py-2.5 bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 rounded-lg text-xs font-bold transition-colors">
                        <flux:icon.pencil-square class="size-4" /> Edit
                    </button>
                    <button wire:click="confirmDelete({{ $item->id }})" class="flex items-center justify-center gap-2 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs font-bold transition-colors">
                        <flux:icon.trash class="size-4" /> Hapus
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $this->generus_list->links() }}
    </div>

    {{-- MODAL FORM --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Data Generus' : 'Tambah Generus Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Lengkapi biodata generus.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Kiri: Foto --}}
                <div class="col-span-1 md:col-span-2 flex items-center gap-4">
                    <div class="w-20 h-20 rounded-full bg-zinc-100 border border-zinc-200 overflow-hidden flex-shrink-0 relative">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                        @elseif($existingPhoto)
                            <img src="{{ Storage::url($existingPhoto) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex items-center justify-center w-full h-full text-zinc-400">
                                <flux:icon.photo class="size-8" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Foto Profil</label>
                        <input type="file" wire:model="photo" class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition cursor-pointer" accept="image/*" />
                        @error('photo') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Kolom 1 --}}
                <div class="space-y-4">
                    <flux:input wire:model="name" label="Nama Lengkap" placeholder="Nama Generus" required />

                    <div class="grid grid-cols-2 gap-2">
                        <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota" />
                        <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Jenis Kelamin</label>
                        <select wire:model="gender" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                            <option value="">Pilih...</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                        @error('gender') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Kolom 2 --}}
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Jenjang</label>
                        <select wire:model="level" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                            <option value="">Pilih...</option>
                            <option value="Caberawit">Caberawit</option>
                            <option value="Pra-Remaja">Pra-Remaja</option>
                            <option value="Remaja">Remaja</option>
                            <option value="Pra-Nikah">Pra-Nikah</option>
                            <option value="Mahasiswa">Mahasiswa</option>
                        </select>
                        @error('level') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    @if ($level !== 'Mahasiswa')
                        <flux:input wire:model="parent_name" label="Nama Orang Tua / Wali" placeholder="Nama Ayah" />

                        <flux:input wire:model="parent_phone" label="No. Telpon Orang Tua / Wali" placeholder="08..." type="tel" />
                    @endif
                </div>
            </div>

            {{-- Area Lokasi (Tampilkan hanya untuk non-Mahasiswa) --}}
            @if ($level !== 'Mahasiswa')
            <div class="p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-zinc-100 dark:border-zinc-700 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih Desa</label>
                    <select wire:model.live="selectedVillage" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                        <option value="">-- Pilih Desa --</option>
                        @foreach($this->villages as $village)
                            <option value="{{ $village }}">{{ $village }}</option>
                        @endforeach
                    </select>
                    @error('selectedVillage') <span class="text-red-500 text-xs">Desa wajib dipilih.</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih Kelompok</label>
                    <select wire:model="location_id" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm dark:bg-zinc-900 dark:text-white dark:border-zinc-700"
                        {{ empty($this->selectedVillage) ? 'disabled' : '' }}>
                        <option value="">-- Pilih Kelompok --</option>
                        @foreach($this->filteredLocations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    @error('location_id') <span class="text-red-500 text-xs">Kelompok wajib dipilih.</span> @enderror
                </div>
            </div>
            @endif

            {{-- Fields Mahasiswa SELALU MUNCUL --}}
            <div class="space-y-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                <h3 class="font-semibold text-zinc-900 dark:text-white mb-4">Data Mahasiswa</h3>


                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="university" label="Universitas" placeholder="Nama Universitas" />
                    <flux:input wire:model="major" label="Jurusan" placeholder="Jurusan" />
                    <flux:input wire:model="semester" label="Semester" placeholder="1, 2, 3, dst" type="number" />
                </div>

                <flux:input wire:model="origin_group" label="Asal Sambung (Klp, Desa, Daerah)" placeholder="Contoh: Kelompok A, Desa X, Daerah Y" />

                <flux:textarea wire:model="current_address" label="Alamat Domisili Sekarang" placeholder="Alamat lengkap" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Tinggal Bersama</label>
                        <select wire:model="living_with" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                            <option value="">Pilih...</option>
                            <option value="Ortu">Orang Tua</option>
                            <option value="Kost">Kost</option>
                        </select>
                        @error('living_with') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <flux:input wire:model="boarding_owner_whatsapp" label="No. Telpon Pemilik Kost" placeholder="08..." type="tel" />
                </div>

                {{-- @if ($living_with === 'Kost')
                @endif --}}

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
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
