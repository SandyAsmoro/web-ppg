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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Flux\Flux;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenerusExport;
use App\Events\GenerusCreated;
use App\Events\GenerusUpdated;
use App\Events\GenerusDeleted;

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
    public $caberawit_level = '';
    public $location_id = ''; // Kelompok

    public $is_gun = false;
    public $is_tahfidz = false;

    // Kontak
    public $whatsapp = '';
    public $father_name = ''; // Ganti parent_name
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
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter
    public $search = '';
    public $filterLevel = '';
    public $filterLocation = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterLevel()
    {
        $this->resetPage();
    }
    public function updatedFilterLocation()
    {
        $this->resetPage();
    }

    // --- 2. METHOD EXPORT BARU ---
    public function export()
    {
        $timestamp = date('Y-m-d_H-i');

        return Excel::download(
            new GenerusExport(
                $this->search,
                $this->filterLevel,
                null, // Parameter 3: Village (PJP tidak pakai filter desa manual, set null)
                $this->filterLocation, // Parameter 4: Location ID
                Auth::user(), // Parameter 5: User (WAJIB DITAMBAHKAN)
            ),
            "data_generus_wilayah_{$timestamp}.xlsx",
        );
    }

    // 🌟 Tumpuk ketiga sinyalnya di sini
    #[On('echo:generus-channel,.generus.created')]
    #[On('echo:generus-channel,.generus.updated')]
    #[On('echo:generus-channel,.generus.deleted')]
    public function refreshDataOnGenerusMutation()
    {
        // Aku ganti namanya biar lebih pas
        // Opsional: Alat pelacak untuk tahu event mana yang masuk
        // $this->js('console.log("⚡ Ping! Ada perubahan data (Create/Update/Delete)!");');

        // Memaksa Livewire untuk merender ulang halaman
        unset($this->generuses);
        $this->resetPage();
    }

    // --- SCOPING LOGIC ---

    #[Computed]
    public function allowedLocations()
    {
        $user = Auth::user();

        // Jika PJP Desa: Ambil semua kelompok dalam satu desa yang sama
        if ($user->pjp_level === 'desa') {
            $userVillage = $user->scope_bidang;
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
            ->where(function ($query) use ($user) {
                if ($user->hasRole(['super-admin', 'admin-bidang', 'pembina'])) {
                    return;
                }
                // Logika Scope Desa vs Kelompok
                if ($user->pjp_level === 'desa') {
                    $userVillage = $user->scope_bidang;
                    $query->whereHas('location', function ($q) use ($userVillage) {
                        $q->where('village', $userVillage);
                    });
                } else {
                    $query->where('location_id', $user->location_id);
                }
            })
            // Filter Search
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('father_name', 'like', '%' . $this->search . '%')
                        ->orWhere('mother_name', 'like', '%' . $this->search . '%');
                });
            })
            // <--- BARU: Filter Location (Khusus PJP Desa)
            ->when($this->filterLocation, function ($q) {
                $q->where('location_id', $this->filterLocation);
            })
            // Filter Level
            ->when($this->filterLevel, function ($q) {
                if (str_contains($this->filterLevel, 'Caberawit:')) {
                    $levelPart = explode(':', $this->filterLevel)[1];
                    $q->where('level', 'Caberawit')->where('caberawit_level', $levelPart);
                } else {
                    $q->where('level', $this->filterLevel);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    // --- ACTIONS ---

    public function create()
    {
        $this->resetForm();
        if (Auth::user()->pjp_level === 'kelompok') {
            $this->location_id = Auth::user()->location_id;
        }
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $data = Generus::findOrFail($id);
        $user = Auth::user();

        // Security check for PJP Kelompok
        if ($user->pjp_level === 'kelompok' && $data->location_id != $user->location_id) {
            $this->dispatch('notify', type: 'error', text: 'Anda tidak memiliki akses ke data ini.');
            return;
        }

        $this->editId = $id;
        $this->name = $data->name;
        $this->existingPhoto = $data->photo;
        $this->birth_place = $data->birth_place;
        $this->birth_date = $data->birth_date ? $data->birth_date->format('Y-m-d') : '';
        $this->gender = $data->gender;
        $this->level = $data->level;
        $this->caberawit_level = $data->caberawit_level;
        $this->is_gun = (bool) $data->is_gun;
        $this->is_tahfidz = (bool) $data->is_tahfidz;
        $this->location_id = $data->location_id;

        $this->whatsapp = $data->whatsapp;
        $this->father_name = $data->father_name;
        $this->mother_name = $data->mother_name;
        $this->parent_phone = $data->parent_phone;

        $this->university = $data->university;
        $this->major = $data->major;
        $this->semester = $data->semester;
        $this->origin_group = $data->origin_group;
        $this->current_address = $data->current_address;
        $this->living_with = $data->living_with;
        $this->boarding_owner_whatsapp = $data->boarding_owner_whatsapp;

        broadcast(new GenerusUpdated());

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'birth_place' => 'required|string',
            'birth_date' => 'required|date',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'level' => 'required|string',
            'location_id' => 'required|exists:locations,id',
            'father_name' => 'required|string', // Validasi baru
            'mother_name' => 'required|string',
            'parent_phone' => 'required|string',
            'current_address' => 'required|string', // Wajib untuk semua level
            'photo' => 'nullable|image|max:2048',
        ];

        if ($this->level === 'Caberawit') {
            $rules['caberawit_level'] = 'required|in:PAUD,A,B,C';
        }

        if ($this->level === 'Mahasiswa') {
            $rules['university'] = 'required';
            $rules['major'] = 'required';
            $rules['semester'] = 'required';
            $rules['origin_group'] = 'required';
            $rules['living_with'] = 'required';

            if ($this->living_with === 'Kost') {
                $rules['boarding_owner_whatsapp'] = 'required';
            }
        }

        $this->validate($rules);

        $livingWith = null;
        if ($this->level === 'Mahasiswa') {
            if (in_array($this->living_with, ['Ortu', 'Kost'])) {
                $livingWith = $this->living_with;
            }
        } else {
            // Reset data mahasiswa jika bukan mahasiswa
            $this->university = null;
            $this->major = null;
            $this->semester = null;
            $this->origin_group = null;
            $this->boarding_owner_whatsapp = null;
        }

        $photoPath = $this->existingPhoto;
        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('generus-photos', 'public');
        }

        Generus::updateOrCreate(
            ['id' => $this->editId],
            [
                'name' => Str::title($this->name),
                'photo' => $photoPath,
                'birth_place' => Str::title($this->birth_place),
                'birth_date' => $this->birth_date,
                'gender' => $this->gender,
                'level' => $this->level,
                'caberawit_level' => $this->level === 'Caberawit' ? $this->caberawit_level : null,
                'is_gun' => $this->is_gun,
                'is_tahfidz' => $this->is_tahfidz,
                'location_id' => $this->location_id,
                'whatsapp' => $this->whatsapp,
                'father_name' => Str::title($this->father_name), // Simpan nama ayah
                'mother_name' => Str::title($this->mother_name),
                'parent_phone' => $this->parent_phone,
                'university' => Str::title($this->university),
                'major' => Str::title($this->major),
                'semester' => $this->semester,
                'origin_group' => Str::title($this->origin_group),
                'current_address' => Str::title($this->current_address), // Untuk semua level
                'living_with' => $livingWith,
                'boarding_owner_whatsapp' => $this->boarding_owner_whatsapp,
            ],
        );

        broadcast(new GenerusCreated());

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: $this->editId ? 'Data diperbarui.' : 'Data ditambahkan.');

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function showDetail($id)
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
            if ($data) {
                if ($data->photo) {
                    Storage::disk('public')->delete($data->photo);
                }
                $data->delete();
                $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data dihapus.');
            }
        }
        broadcast(new GenerusDeleted());
        $this->deleteModalOpen = false;
    }

    public function resetForm()
    {
        $this->reset(['name', 'photo', 'existingPhoto', 'birth_place', 'birth_date', 'gender', 'level', 'caberawit_level', 'location_id', 'father_name', 'mother_name', 'parent_phone', 'whatsapp', 'university', 'major', 'semester', 'origin_group', 'current_address', 'living_with', 'boarding_owner_whatsapp', 'editId', 'is_gun', 'is_tahfidz']);
    }
}; ?>

<div class="flex flex-col gap-4 md:gap-6">
    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Generus Wilayah</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Mengelola data generus untuk
                @if (Auth::user()->pjp_level === 'desa')
                    Desa <span class="font-bold text-primary">{{ Auth::user()->scope_bidang ?? '-' }}</span>
                @elseif (Auth::user()->location)
                    Kelompok <span class="font-bold text-primary">{{ Auth::user()->location->name ?? '-' }}</span>
                @else
                    Seluruh Wilayah
                @endif
            </p>
        </div>
        {{-- 3. TOMBOL EXPORT & TAMBAH (Layout Baru: Sebelah-sebelahan di HP) --}}
        <div class="flex flex-row gap-2 w-full md:w-auto">

            {{-- Tombol Export --}}
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 md:flex-none justify-center">
                Export
            </flux:button>

            {{-- Tombol Tambah --}}
            <flux:button wire:click="create" variant="primary" icon="plus"
                class="flex-1 md:flex-none justify-center">
                Tambah Generus
            </flux:button>
        </div>
    </div>

    {{-- FILTER --}}
    <div
        class="flex flex-col md:flex-row gap-3 md:gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        {{-- Search Bar (Lebar tetap 80 pada desktop) --}}
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama..."
            class="w-full md:w-80" />

        {{-- Wrapper Dropdown (Ubah w-full menjadi md:w-auto agar rapat ke kiri) --}}
        <div class="flex flex-col sm:flex-row gap-3 md:gap-4 w-full md:w-auto">

            {{-- Filter Kelompok (HANYA MUNCUL JIKA PJP DESA) --}}
            @if (Auth::user()->pjp_level === 'desa')
                {{-- Ubah width container menjadi md:w-56 (cukup lebar tapi tidak full) --}}
                <div class="w-full md:w-56">
                    <select wire:model.live="filterLocation"
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base sm:text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                        <option value="">Semua Kelompok</option>
                        @foreach ($this->allowedLocations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Filter Jenjang --}}
            {{-- Ubah width container menjadi md:w-56 --}}
            <div class="w-full md:w-56">
                <select wire:model.live="filterLevel"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base sm:text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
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
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col class="w-[8%] lg:w-[6%]">                  {{-- No --}}
                    <col class="w-[40%] lg:w-[24%]">                {{-- Nama Lengkap --}}
                    <col class="w-[24%] lg:w-[14%]">                {{-- Jenjang & Gender --}}
                    <col class="hidden lg:table-column lg:w-[12%]"> {{-- Lahir: baru muncul di lg+ --}}
                    <col class="hidden lg:table-column lg:w-[20%]"> {{-- Orang Tua & Kontak: baru muncul di lg+ --}}
                    <col class="w-[16%] lg:w-[14%]">                {{-- Lokasi --}}
                    <col class="w-[12%] lg:w-[10%]">                {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Lengkap</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Jenjang & Gender</th>
                        <th class="hidden lg:table-cell px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Lahir
                        </th>
                        <th class="hidden lg:table-cell px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Orang
                            Tua & Kontak</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Lokasi</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 text-sm text-zinc-500">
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
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">GUN</span>
                                        @endif
                                        @if ($item->is_tahfidz)
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Tahfidz</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="hidden lg:table-cell px-6 py-4">
                                <div class="text-sm text-zinc-600 dark:text-zinc-400 truncate">
                                    {{ $item->birth_place }}
                                </div>
                                <div class="text-xs text-zinc-500 whitespace-nowrap">
                                    {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                                </div>
                            </td>
                            <td class="hidden lg:table-cell px-6 py-4">
                                <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                    {{ collect([$item->father_name, $item->mother_name])->filter()->join(' & ') ?:'-' }}
                                </div>
                                <div class="text-xs text-zinc-500 truncate">WA Ortu: {{ $item->parent_phone ?? '-' }}</div>
                                @if ($item->whatsapp)
                                    <div class="text-xs text-primary truncate">WA Generus: {{ $item->whatsapp }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="text-sm text-zinc-600 dark:text-zinc-400 truncate block">{{ $item->location->name ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                        icon="eye" variant="ghost" title="Lihat Detail" />
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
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
    <div class="md:hidden grid grid-cols-1 gap-3">
        @foreach ($this->generus as $item)
            <div
                class="relative flex flex-col gap-4 p-4 bg-white border shadow-sm rounded-xl border-zinc-200 dark:bg-zinc-900 dark:border-zinc-700">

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
                                <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                    {{-- Nomor Urut --}}
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->generus->firstItem() + $loop->index }}
                    </span>
                </div>

                {{-- Badges Status Khusus --}}
                @if ($item->is_gun || $item->is_tahfidz)
                    <div class="flex flex-wrap gap-2 -mt-1">
                        @if ($item->is_gun)
                            <flux:badge size="sm" color="amber" icon="star" variant="solid">GUN
                            </flux:badge>
                        @endif
                        @if ($item->is_tahfidz)
                            <flux:badge size="sm" color="green" icon="book-open" variant="solid">Tahfidz
                            </flux:badge>
                        @endif
                    </div>
                @endif

                <hr class="border-dashed border-zinc-200 dark:border-zinc-700">

                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm">
                    {{-- Lahir --}}
                    <div>
                        <div class="mb-1 text-[10px] uppercase tracking-wide font-bold text-zinc-400">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                            {{ $item->birth_place }}
                        </div>
                        <div class="text-[10px] text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>

                    {{-- Lokasi --}}
                    <div>
                        <div class="mb-1 text-[10px] uppercase tracking-wide font-bold text-zinc-400">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate text-xs">
                            {{ $item->location->name ?? '-' }}
                        </div>
                        <div class="text-[10px] text-zinc-500 truncate">
                            {{ $item->location->village ?? '' }}
                        </div>
                    </div>

                    {{-- Orang Tua & Kontak --}}
                    <div class="col-span-2">
                        <div class="flex items-start justify-between">
                            {{-- Kiri: Ortu --}}
                            <div>
                                <div class="mb-1 text-[10px] uppercase tracking-wide font-bold text-zinc-400">Orang Tua
                                    & Kontak</div>
                                <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                                    {{-- {{ $item->parent_name }} --}}
                                    {{ collect([$item->father_name, $item->mother_name])->filter()->join(' & ') ?:'-' }}
                                </div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone ?? '-' }}
                                </div>
                            </div>

                            {{-- Kanan: Generus --}}
                            @if ($item->whatsapp)
                                <div class="text-right">
                                    <div class="mb-1 text-[10px] text-zinc-400">Generus</div>
                                    <div
                                        class="text-xs font-bold text-emerald-600 dark:text-emerald-400 flex items-center justify-end gap-1">
                                        {{ $item->whatsapp }} <flux:icon.chat-bubble-left-ellipsis class="size-3" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Data Akademik (Jika Mahasiswa) --}}
                    @if ($item->level === 'Mahasiswa' && $item->university)
                        <div
                            class="col-span-2 p-3 mt-1 rounded-lg bg-zinc-50 border border-zinc-100 dark:bg-zinc-800/50 dark:border-zinc-700/50">
                            <div class="flex items-center gap-2 mb-2">
                                <flux:icon.academic-cap class="size-4 text-zinc-400" />
                                <span class="text-xs font-bold text-zinc-600 dark:text-zinc-300">Data Akademik</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <div class="text-[10px] text-zinc-400">Kampus</div>
                                    <div class="text-xs font-medium text-zinc-700 dark:text-zinc-200 truncate">
                                        {{ $item->university }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-zinc-400">Jurusan</div>
                                    <div class="text-xs font-medium text-zinc-700 dark:text-zinc-200 truncate">
                                        {{ $item->major }}</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Action Footer (Desain Baru: Ikon) --}}
                <div class="flex items-center justify-between pt-2 mt-2 border-t border-zinc-100 dark:border-zinc-800">
                    <span class="text-[10px] font-bold text-zinc-300 uppercase tracking-wider">Aksi</span>
                    <div class="flex items-center gap-2">
                        <button wire:click="showDetail({{ $item->id }})"
                            class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-zinc-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                            <flux:icon.eye class="size-5" />
                        </button>
                        <button wire:click="edit({{ $item->id }})"
                            class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-zinc-400 hover:text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors">
                            <flux:icon.pencil-square class="size-5" />
                        </button>
                        <button wire:click="confirmDelete({{ $item->id }})"
                            class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            <flux:icon.trash class="size-5" />
                        </button>
                    </div>
                </div>

            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->generus->links() }}</div>

    {{-- MODAL FORM --}}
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

                {{-- SELECT KELOMPOK (SCOPE PJP) --}}
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok</label>
                    <select wire:model="location_id"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base sm:text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 disabled:text-zinc-500"
                        @if (Auth::user()->pjp_level === 'kelompok') disabled @endif required>
                        <option value="">Pilih Kelompok</option>
                        @foreach ($this->allowedLocations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    @if (Auth::user()->pjp_level === 'kelompok')
                        <p class="text-[10px] text-zinc-400 mt-1">Anda hanya dapat menambahkan data pada kelompok Anda.
                        </p>
                    @endif
                </div>

                <flux:input wire:model="birth_place" label="Tempat Lahir" required />
                <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" required />

                {{-- FIXED: Added Opening Flux Select and Level --}}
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

                {{-- KHUSUS CABERAWIT (ADDED) --}}
                @if ($level === 'Caberawit')
                    <div
                        class="md:col-span-2 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 animate-in fade-in slide-in-from-top-2 duration-300">
                        <flux:select wire:model="caberawit_level" label="Kelas Caberawit"
                            placeholder="Pilih kelas..." required>
                            <flux:select.option value="PAUD">PAUD</flux:select.option>
                            <flux:select.option value="A">A</flux:select.option>
                            <flux:select.option value="B">B</flux:select.option>
                            <flux:select.option value="C">C</flux:select.option>
                        </flux:select>
                    </div>
                @endif

                {{-- Status Khusus (ADDED) --}}
                <div
                    class="md:col-span-2 flex flex-col gap-3 mt-2 bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Status Khusus</label>
                    <div class="flex gap-4">
                        <flux:checkbox wire:model="is_gun" label="GUN" />
                        <flux:checkbox wire:model="is_tahfidz" label="Tahfidz" />
                    </div>
                </div>

                <div class="md:col-span-2 space-y-4 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                    <h4 class="text-sm font-bold text-zinc-700 dark:text-zinc-300">Kontak & Orang Tua</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <flux:input wire:model="father_name" label="Nama Ayah" placeholder="Nama Ayah" required />
                        <flux:input wire:model="mother_name" label="Nama Ibu" placeholder="Nama Ibu" required />
                        <flux:input wire:model="parent_phone" label="No. WA Orang Tua"
                            placeholder="Contoh: 0812XXXXXXXX" type="tel" required />
                        <flux:input wire:model="whatsapp" label="No. WA Generus (Jika ada)"
                            placeholder="Contoh: 0857XXXXXXXX" type="tel" />
                    </div>
                </div>

                {{-- Alamat (UNTUK SEMUA LEVEL) --}}
                <div class="md:col-span-2">
                    <flux:input wire:model="current_address" label="Alamat Tempat Tinggal"
                        placeholder="Alamat lengkap tempat tinggal saat ini" required />
                </div>
            </div>

            {{-- Form Khusus Mahasiswa --}}
            @if ($level === 'Mahasiswa')
                <div
                    class="md:col-span-2 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                    <div class="flex items-center gap-2 mb-2 pb-2 border-b border-zinc-200 dark:border-zinc-700">
                        <flux:icon.academic-cap class="size-4 text-primary" />
                        <h4 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Data Akademik & Tempat Tinggal
                        </h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <flux:input wire:model="university" label="Kampus / Universitas"
                                placeholder="Nama Kampus" required />
                        </div>
                        <flux:input wire:model="major" label="Jurusan" placeholder="Jurusan" required />
                        <flux:input wire:model="semester" label="Semester" placeholder="Angka (1-14)" type="number"
                            required />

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

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DETAIL (VIEW) --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-80 max-w-2xl">
        @if ($viewData)
            <div class="flex flex-col h-full">
                {{-- 1. Header: Foto, Nama, Jenjang Utama --}}
                <div class="flex items-start gap-5 pb-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200 shadow-sm">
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
                            <flux:badge color="zinc">{{ $viewData->level }}</flux:badge>

                            {{-- Badge Caberawit (Jika Ada) --}}
                            @if ($viewData->level === 'Caberawit' && $viewData->caberawit_level)
                                <flux:badge color="teal">Kelas: {{ $viewData->caberawit_level }}</flux:badge>
                            @endif
                        </div>

                        {{-- Status Khusus --}}
                        <div class="flex gap-2 mt-1">
                            @if ($viewData->is_gun)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                    <flux:icon.star class="size-3 mr-1" variant="solid" /> GUN
                                </span>
                            @endif
                            @if ($viewData->is_tahfidz)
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
                                    {{ collect([$viewData->father_name, $viewData->mother_name])->filter()->join(' & ') ?:'-' }}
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
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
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
