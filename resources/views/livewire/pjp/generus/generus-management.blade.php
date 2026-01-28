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
use Illuminate\Support\Str;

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

    #[Computed]
    public function allowedLocations()
    {
        $user = Auth::user();

        // Jika PJP Desa: Ambil semua kelompok dalam satu desa yang sama
        if ($user->pjp_level === 'desa') {
            // [PERBAIKAN] Ambil nama desa dari scope_bidang, bukan location->village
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
                // 1. Jika Super Admin / Pembina / Admin Bidang (Bisa lihat semua atau difilter lain)
                // (Tambahkan logika ini jika role selain PJP juga mengakses halaman ini)
                if ($user->hasRole(['super-admin', 'admin-bidang', 'pembina'])) {
                    // Biarkan lolos (atau sesuaikan filter jika perlu)
                    return;
                }

                // 2. Logika PJP Wilayah
                if ($user->pjp_level === 'desa') {
                    // [PERBAIKAN] Gunakan scope_bidang sebagai kunci Desa
                    $userVillage = $user->scope_bidang;

                    $query->whereHas('location', function ($q) use ($userVillage) {
                        $q->where('village', $userVillage);
                    });
                } else {
                    // PJP Kelompok
                    $query->where('location_id', $user->location_id);
                }
            })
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
        if (Auth::user()->pjp_level === 'kelompok') {
            $this->location_id = Auth::user()->location_id;
        }
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $data = Generus::findOrFail($id);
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

        $this->whatsapp = $data->whatsapp; // Add whatsapp mapping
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
        // 1. Validasi Dasar (Wajib untuk semua)
        $rules = [
            'name' => 'required|string|max:255',
            'birth_place' => 'required|string',
            'birth_date' => 'required|date',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'level' => 'required|string',
            'location_id' => 'required|exists:locations,id',
            'parent_name' => 'required|string',
            'parent_phone' => 'required|string',
            'photo' => 'nullable|image|max:2048',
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

        $livingWith = null;
        if ($this->level === 'Mahasiswa') {
            if (in_array($this->living_with, ['Ortu', 'Kost'])) {
                $livingWith = $this->living_with;
            }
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
                'is_gun' => $this->is_gun,
                'is_tahfidz' => $this->is_tahfidz,
                'location_id' => $this->location_id,
                'whatsapp' => $this->whatsapp,
                'parent_name' => Str::title($this->parent_name),
                'parent_phone' => $this->parent_phone,
                'university' => Str::title($this->university),
                'major' => Str::title($this->major),
                'semester' => $this->semester,
                'origin_group' => Str::title($this->origin_group),
                'current_address' => Str::title($this->current_address),
                'living_with' => $livingWith,
                'boarding_owner_whatsapp' => $this->boarding_owner_whatsapp,
            ],
        );

        Flux::toast(text: $this->editId ? 'Data generus diperbarui.' : 'Data generus ditambahkan.', variant: 'success');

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
        $this->reset(['name', 'photo', 'existingPhoto', 'birth_place', 'birth_date', 'gender', 'level', 'location_id', 'parent_name', 'parent_phone', 'whatsapp', 'university', 'major', 'semester', 'origin_group', 'current_address', 'living_with', 'boarding_owner_whatsapp', 'editId', 'is_gun', 'is_tahfidz']);
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Generus Wilayah</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Mengelola data generus untuk
                @if (Auth::user()->pjp_level === 'desa')
                    {{-- PJP Desa: Ambil dari scope_bidang --}}
                    Desa <span class="font-bold text-primary">{{ Auth::user()->scope_bidang ?? '-' }}</span>
                @elseif (Auth::user()->location)
                    {{-- PJP Kelompok: Ambil dari relasi location --}}
                    Kelompok <span class="font-bold text-primary">{{ Auth::user()->location->name ?? '-' }}</span>
                @else
                    {{-- Fallback untuk Super Admin / Admin Bidang --}}
                    Seluruh Wilayah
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
                <option value="Pra-Remaja">Pra-Remaja</option>
                <option value="Remaja">Remaja</option>
                <option value="Pra-Nikah">Pra-Nikah</option>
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
                        {{-- KOLOM NOMOR --}}
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>

                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Lengkap</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Jenjang & Gender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Lahir
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Orang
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
                            {{-- NOMOR URUT (Paginator Aware) --}}
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">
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
                                    <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                                        {{-- Added Badges for Table --}}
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
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    {{-- BUTTON VIEW --}}
                                    <flux:button wire:click="showDetail({{ $item->id }})" size="sm" icon="eye"
                                        variant="ghost" title="Lihat Detail" />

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
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->generus() as $item)
            <div
                class="relative flex flex-col gap-4 p-5 bg-white border shadow-sm rounded-xl border-zinc-200 dark:bg-zinc-900 dark:border-zinc-700">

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
                                </span>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->generus()->firstItem() + $loop->index }}
                    </span>
                </div>

                {{-- Badges Status Khusus --}}
                @if ($item->is_gun || $item->is_tahfidz)
                    <div class="flex flex-wrap gap-2">
                        @if ($item->is_gun)
                            <div
                                class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold rounded-md bg-amber-50 text-amber-700 border border-amber-100 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800">
                                <flux:icon.star class="size-3" variant="solid" /> GUN
                            </div>
                        @endif
                        @if ($item->is_tahfidz)
                            <div
                                class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800">
                                <flux:icon.book-open class="size-3" variant="solid" /> Tahfidz
                            </div>
                        @endif
                    </div>
                @endif

                <hr class="border-dashed border-zinc-200 dark:border-zinc-700">

                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm">
                    <div>
                        <div class="mb-1 text-xs text-zinc-400 uppercase tracking-wide">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300">
                            {{ $item->birth_place }}
                        </div>
                        <div class="text-xs text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>

                    <div>
                        <div class="mb-1 text-xs text-zinc-400 uppercase tracking-wide">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate">
                            {{ $item->location->name ?? '-' }}
                        </div>
                        <div class="text-xs text-zinc-500 truncate">
                            {{ $item->location->village ?? '' }}
                        </div>
                    </div>

                    <div class="col-span-2">
                        <div class="mb-1 text-xs text-zinc-400 uppercase tracking-wide">Orang Tua & Kontak</div>
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="font-medium text-zinc-700 dark:text-zinc-300">{{ $item->parent_name }}
                                </div>
                                <div class="text-xs text-zinc-500 flex items-center gap-1">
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

                {{-- Actions --}}
                <div class="grid grid-cols-3 gap-2 mt-2">
                    <button wire:click="showDetail({{ $item->id }})"
                        class="flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold transition-colors border rounded-lg text-zinc-600 border-zinc-200 hover:bg-zinc-50 hover:text-zinc-800 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-200">
                        <flux:icon.eye class="size-4" /> Detail
                    </button>
                    <button wire:click="edit({{ $item->id }})"
                        class="flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold transition-colors border rounded-lg text-amber-600 border-amber-200 bg-amber-50 hover:bg-amber-100 hover:border-amber-300 dark:bg-amber-900/10 dark:text-amber-500 dark:border-amber-800 dark:hover:bg-amber-900/20">
                        <flux:icon.pencil-square class="size-4" /> Edit
                    </button>
                    <button wire:click="confirmDelete({{ $item->id }})"
                        class="flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold transition-colors border rounded-lg text-red-600 border-red-200 bg-red-50 hover:bg-red-100 hover:border-red-300 dark:bg-red-900/10 dark:text-red-500 dark:border-red-800 dark:hover:bg-red-900/20">
                        <flux:icon.trash class="size-4" /> Hapus
                    </button>
                </div>

            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->generus()->links() }}</div>

    {{-- MODAL FORM --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100">
                    {{ $editId ? 'Edit Data Generus' : 'Tambah Data Generus' }}
                </h3>
                <p class="text-sm text-zinc-500">Lengkapi data diri peserta didik.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Foto Profile (Layout Baru Super Admin) --}}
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

                <flux:input wire:model="birth_place" label="Tempat Lahir" required />
                <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" required />

                <flux:select wire:model="gender" label="Jenis Kelamin" placeholder="Pilih..." required>
                    <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                    <flux:select.option value="Perempuan">Perempuan</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="level" label="Jenjang" placeholder="Pilih..." required>
                    <flux:select.option value="Caberawit">Caberawit (PAUD - SD)</flux:select.option>
                    <flux:select.option value="Pra-remaja">Pra-Remaja (SMP)</flux:select.option>
                    <flux:select.option value="Remaja">Remaja (SMA)</flux:select.option>
                    <flux:select.option value="Pra-nikah">Pra-Nikah (Usia Mandiri)</flux:select.option>
                    <flux:select.option value="Mahasiswa">Mahasiswa</flux:select.option>
                </flux:select>

                {{-- Status Khusus (PJP Exclusive) --}}
                <div
                    class="md:col-span-2 flex flex-col gap-3 mt-2 bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Status Khusus
                        (PJP)</label>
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
            </div>

            {{-- Form Khusus Mahasiswa (Updated Layout to Match Super Admin) --}}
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

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DETAIL (VIEW) --}}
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

                    {{-- Section: Status Khusus --}}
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
                                    <span class="block text-xs font-medium text-zinc-400 mb-1">Kampus & Jurusan</span>
                                    <p class="text-zinc-800 dark:text-zinc-200">{{ $viewData->university }}</p>
                                    <p class="text-zinc-500">{{ $viewData->major }} (Smt {{ $viewData->semester }})
                                    </p>
                                </div>

                                <div>
                                    <span class="block text-xs font-medium text-zinc-400 mb-1">Asal Kelompok</span>
                                    <p class="text-zinc-800 dark:text-zinc-200">{{ $viewData->origin_group ?? '-' }}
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
