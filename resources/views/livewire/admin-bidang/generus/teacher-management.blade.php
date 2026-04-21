<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Teacher;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TeacherExport;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Data Tenaga Pendidik')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $whatsapp = '';
    public $location_id = '';
    public $status = 'MT';
    public $origin_group = ''; // [BARU] Variabel Asal Kelompok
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
    public $villageFilter = '';
    public $groupFilter = '';

    public function mount()
    {
        $user = Auth::user();
        $this->canManage = false;

        // --- ATURAN HAK AKSES ---
        if ($user->hasRole('super-admin')) {
            $this->canManage = true;
        } elseif ($user->hasRole('admin-bidang') && $user->scope_bidang === 'Tenaga Pendidik') {
            $this->canManage = true;
        } elseif ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') {
            $this->canManage = true;
        } elseif ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            // PJP kelompok bisa manage, dan location_id langsung dikunci ke lokasi miliknya
            $this->canManage = true;
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedVillageFilter()
    {
        $this->groupFilter = '';
        $this->resetPage();
    }

    // --- Data Source ---

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        $user = Auth::user();

        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren')
            ->when($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa', function ($q) use ($user) {
                // PJP Desa: hanya tampilkan kelompok di desanya sendiri
                $q->where('village', $user->scope_bidang);
            })
            ->when(!($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') && $this->villageFilter, function ($q) {
                // Role lainnya: gunakan villageFilter
                $q->where('village', $this->villageFilter);
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function locations()
    {
        $user = Auth::user();
        $query = Location::query()->where('village', '!=', 'Pondok Pesantren');

        if ($user->hasRole('super-admin') || $user->hasRole('admin-bidang')) {
            return $query->orderBy('village')->orderBy('name')->get();
        }

        // PJP desa: tampilkan semua kelompok di desanya
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') {
            return $query->where('village', $user->scope_bidang)->orderBy('name')->get();
        }

        // PJP kelompok: hanya lokasi miliknya sendiri (single item)
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            return $query->where('id', $user->location_id)->get();
        }

        return collect();
    }

    #[Computed]
    public function teachers()
    {
        $user = Auth::user();

        return Teacher::query()
            ->select('teachers.*')
            ->join('locations', 'teachers.location_id', '=', 'locations.id')
            ->with('location')
            ->when($this->search, function ($q) {
                $q->where('teachers.name', 'like', '%' . $this->search . '%');
            })
            ->when($this->villageFilter, function ($q) {
                $q->where('locations.village', $this->villageFilter);
            })
            ->when($this->groupFilter, function ($q) {
                $q->where('teachers.location_id', $this->groupFilter);
            })
            // Filter berdasarkan role dan scope user
            ->when($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa', function ($q) use ($user) {
                // PJP desa: hanya lihat tenaga pendidik dari kelompok di desanya
                $q->where('locations.village', $user->scope_bidang);
            })
            ->when($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok', function ($q) use ($user) {
                // PJP kelompok: hanya lihat tenaga pendidik dari kelompok miliknya
                $q->where('teachers.location_id', $user->location_id);
            })
            ->orderBy('locations.village', 'asc')
            ->orderBy('locations.name', 'asc')
            ->orderBy('teachers.name', 'asc')
            ->paginate(10);
    }

    // --- Actions ---

    public function showDetail($id)
    {
        $this->viewData = Teacher::with('location')->find($id);
        if ($this->viewData) {
            $this->viewModalOpen = true;
        }
    }

    public function create()
    {
        if (!$this->canManage) {
            return;
        }
        $this->reset(['name', 'photo', 'birth_place', 'birth_date', 'whatsapp', 'location_id', 'editId', 'existingPhoto', 'status', 'origin_group']);
        $this->status = 'MT';

        // PJP kelompok: kunci location_id otomatis ke lokasi miliknya
        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = $user->location_id;
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        if (!$this->canManage) {
            return;
        }

        $teacher = Teacher::findOrFail($id);
        $this->editId = $id;
        $this->name = $teacher->name;
        $this->birth_place = $teacher->birth_place;
        $this->birth_date = $teacher->birth_date ? $teacher->birth_date->format('Y-m-d') : '';
        $this->whatsapp = $teacher->whatsapp;
        $this->status = $teacher->status;
        $this->origin_group = $teacher->origin_group;
        $this->existingPhoto = $teacher->photo;
        $this->photo = null;

        // PJP kelompok: paksa location_id ke lokasi miliknya, abaikan nilai di data teacher
        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = $user->location_id;
        } else {
            $this->location_id = $teacher->location_id;
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        if (!$this->canManage) {
            abort(403);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
            'whatsapp' => 'nullable|string|max:20',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:MT,MS,Guru Bantu',
            'origin_group' => 'nullable|string|max:255', // [BARU] Validasi
        ];

        $this->validate($rules);

        $formattedWhatsapp = $this->whatsapp;
        if ($formattedWhatsapp) {
            $formattedWhatsapp = preg_replace('/[^0-9]/', '', $formattedWhatsapp);
            if (substr($formattedWhatsapp, 0, 1) === '0') {
                $formattedWhatsapp = '62' . substr($formattedWhatsapp, 1);
            }
        }

        // PJP kelompok: selalu paksa location_id ke lokasi miliknya, tidak bisa diubah via form
        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = $user->location_id;
        }

        $data = [
            'name' => $this->name,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date ?: null,
            'whatsapp' => $formattedWhatsapp,
            'location_id' => $this->location_id,
            'status' => $this->status,
            // [BARU] Simpan origin_group hanya jika status MT
            'origin_group' => $this->status === 'MT' ? $this->origin_group : null,
        ];

        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $data['photo'] = $this->photo->store('teachers-photos', 'public');
        }

        if ($this->editId) {
            Teacher::where('id', $this->editId)->update($data);
            Flux::toast(text: 'Data Tenaga Pendidik diperbarui.', variant: 'success');
        } else {
            Teacher::create($data);
            Flux::toast(text: 'Tenaga Pendidik berhasil ditambahkan.', variant: 'success');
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
        $teacher = Teacher::findOrFail($this->deleteId);
        if ($teacher->photo) {
            Storage::disk('public')->delete($teacher->photo);
        }
        $teacher->delete();
        Flux::toast(text: 'Data dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }

    public function export()
    {
        return Excel::download(new TeacherExport(), 'data_guru_' . date('Y-m-d_His') . '.xlsx');
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Tenaga Pendidik</h1>
            <flux:subheading>Kelola data Guru, Muballigh/ot, dan Asisten.</flux:subheading>
        </div>
        <div class="flex flex-row gap-2 w-full md:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 md:flex-none justify-center">
                Export
            </flux:button>

            {{-- TOMBOL CRUD: CREATE (Hanya jika canManage) --}}
            @if ($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus"
                    class="flex-1 md:flex-none justify-center">
                    Tambah Data
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    @php
        $user = Auth::user();
        $isPjpKelompok = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok';
        $isPjpDesa = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa';
    @endphp

    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama..."
            class="w-full {{ $isPjpKelompok ? 'md:w-full' : 'md:w-80' }}" />

        {{-- Filter Desa (Hilangkan untuk PJP Desa dan PJP Kelompok) --}}
        @if (!$isPjpDesa && !$isPjpKelompok)
            <div class="w-full md:w-48">
                <select wire:model.live="villageFilter"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                    <option value="">Semua Desa</option>
                    @foreach ($this->villages as $v)
                        <option value="{{ $v }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Filter Kelompok (Tampil untuk Super Admin, Admin Bidang, Pembina, dan PJP Desa - tapi HILANG untuk PJP Kelompok) --}}
        @if (!$isPjpKelompok)
            <div class="w-full md:w-48">
                <select wire:model.live="groupFilter"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                    <option value="">Semua Kelompok</option>
                    @foreach ($this->groups as $g)
                        <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->village }})</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    {{-- Persiapan Data Grouping --}}
    @php
        $user = Auth::user();
        $isPjpDesaForGrouping = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa';

        $groupedTeachers = $this->teachers->getCollection()->groupBy(function ($item) use ($isPjpDesaForGrouping) {
            if ($isPjpDesaForGrouping) {
                // PJP Desa: grup berdasarkan nama kelompok
                return 'Kelompok ' . ($item->location->name ?? 'Lainnya');
            }
            // Role lainnya: grup berdasarkan nama desa
            return 'Desa ' . ($item->location->village ?? 'Lainnya');
        });
        $nomor = $this->teachers->firstItem() ?? 1;
    @endphp

    {{-- Table (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 text-left font-medium w-16">No</th>
                        <th class="px-6 py-4 text-left font-medium">Nama Lengkap</th>
                        <th class="px-6 py-4 text-left font-medium">Status</th>
                        <th class="px-6 py-4 text-left font-medium">Lokasi</th>
                        <th class="px-6 py-4 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">

                    @forelse ($groupedTeachers as $groupKey => $items)
                        {{-- Baris Pembatas Group Desa --}}
                        <tr class="bg-zinc-100/80 dark:bg-zinc-800/80 border-y border-zinc-200 dark:border-zinc-700">
                            <td colspan="5"
                                class="px-6 py-2 text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                                {{ $groupKey }}
                            </td>
                        </tr>

                        @foreach ($items as $item)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">{{ $nomor++ }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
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
                                        <div>
                                            <div class="font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $item->name }}</div>
                                            <div class="text-xs text-zinc-500">
                                                {{ $item->birth_place ?? '-' }},
                                                {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $statusColor = match ($item->status) {
                                            'Muballigh' => 'emerald', // Contoh jika ada logic lama
                                            'MT' => 'emerald',
                                            'MS' => 'purple',
                                            'Guru Bantu' => 'blue',
                                            default => 'zinc',
                                        };
                                    @endphp
                                    <flux:badge color="{{ $statusColor }}" size="sm">{{ $item->status }}
                                    </flux:badge>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-600 dark:text-zinc-400">
                                    <div class="font-medium">{{ $item->location->name ?? '-' }}</div>
                                    <div class="text-xs text-zinc-500">{{ $item->location->village ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="flex justify-end gap-2">
                                        {{-- READ ONLY: Semua User bisa lihat Detail --}}
                                        <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                            icon="eye" variant="ghost"
                                            class="text-zinc-500 hover:text-indigo-600" />

                                        {{-- CRUD: EDIT & DELETE (Hanya jika canManage) --}}
                                        @if ($canManage)
                                            <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                                icon="pencil-square" variant="ghost"
                                                class="text-zinc-500 hover:text-blue-600" />
                                            <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm"
                                                icon="trash" variant="ghost"
                                                class="text-zinc-500 hover:text-red-600" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center gap-2 text-zinc-500">
                                    <flux:icon.academic-cap class="size-8 text-zinc-300" />
                                    <p>Belum ada data Tenaga Pendidik.</p>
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
        @foreach ($groupedTeachers as $groupKey => $items)
            <div class="px-2 pt-2 pb-1">
                <span
                    class="text-xs font-bold text-zinc-500 uppercase tracking-wider bg-zinc-100 dark:bg-zinc-800 px-3 py-1 rounded-full">
                    {{ $groupKey }}
                </span>
            </div>

            @foreach ($items as $item)
                <div
                    class="relative flex flex-col p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex items-center gap-3">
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
                            <div>
                                <h3 class="font-bold text-zinc-900 dark:text-zinc-100 line-clamp-1">{{ $item->name }}
                                </h3>
                                <flux:badge color="zinc" size="sm" class="mt-1">{{ $item->status }}
                                </flux:badge>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                            #{{ $this->teachers->firstItem() + $loop->index ?? 1 }}
                        </span>
                    </div>

                    <div
                        class="space-y-2 text-sm text-zinc-600 dark:text-zinc-400 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                        <div class="flex justify-between items-start">
                            <span class="text-xs text-zinc-400">Lokasi</span>
                            <div class="font-medium text-right">
                                <div>{{ $item->location->name ?? '-' }}</div>
                                <div class="text-xs text-zinc-400">({{ $item->location->village ?? '-' }})</div>
                            </div>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-zinc-400">Whatsapp</span>
                            @if ($item->whatsapp)
                                <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
                                    class="text-emerald-600 font-bold hover:underline flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->whatsapp }}
                                </a>
                            @else
                                <span>-</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        {{-- READ ONLY: Detail --}}
                        <button wire:click="showDetail({{ $item->id }})"
                            class="flex-1 py-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-indigo-900/20 dark:hover:bg-indigo-900/40 dark:text-indigo-400">
                            <flux:icon.eye class="size-4" /> Detail
                        </button>

                        {{-- CRUD: EDIT & DELETE (Hanya jika canManage) --}}
                        @if ($canManage)
                            <button wire:click="edit({{ $item->id }})"
                                class="flex-1 py-2 rounded-lg bg-zinc-50 hover:bg-zinc-100 text-zinc-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                                <flux:icon.pencil-square class="size-4" /> Edit
                            </button>
                            <button wire:click="confirmDelete({{ $item->id }})"
                                class="flex-1 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                                <flux:icon.trash class="size-4" /> Hapus
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="mt-2">{{ $this->teachers->links() }}</div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
        <div class="space-y-6 relative">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Detail Tenaga Pendidik</h2>
                <p class="text-sm text-zinc-500">Informasi lengkap data guru.</p>
            </div>

            @if ($viewData)
                <div class="flex flex-col items-center gap-4 text-center">
                    <div
                        class="size-24 rounded-full overflow-hidden bg-zinc-100 border-4 border-white shadow-md ring-1 ring-zinc-200">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="object-cover size-full">
                        @else
                            <div class="flex items-center justify-center size-full text-zinc-300">
                                <flux:icon.user class="size-12" />
                            </div>
                        @endif
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewData->name }}</h3>
                        <flux:badge color="zinc" class="mt-2">{{ $viewData->status }}</flux:badge>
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

    {{-- MODAL FORM (Hanya jika canManage) --}}
    @if ($canManage)
        <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">
                        {{ $editId ? 'Edit Data' : 'Tambah Data' }}
                    </h2>
                </div>

                {{-- FOTO PROFIL --}}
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

                {{-- NAMA LENGKAP --}}
                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Nama Lengkap" required />

                {{-- STATUS & WHATSAPP --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Status</label>
                        {{-- PENTING: Gunakan wire:model.live agar field Asal Kelompok muncul otomatis --}}
                        <flux:select wire:model.live="status" placeholder="Pilih Status">
                            <flux:select.option value="MT">MT</flux:select.option>
                            <flux:select.option value="MS">MS</flux:select.option>
                            <flux:select.option value="Guru Bantu">Guru Bantu</flux:select.option>
                        </flux:select>
                    </div>

                    <flux:input wire:model="whatsapp" label="No. Whatsapp" placeholder="08xxxxxxxxxx"
                        type="tel" />
                </div>

                {{-- ASAL KELOMPOK (Hanya Muncul Jika Status MT) --}}
                @if ($status === 'MT')
                    <flux:input wire:model="origin_group" label="Asal Kelompok"
                        placeholder="Contoh: Kelompok A (Desa B)" />
                @endif

                {{-- TEMPAT LAHIR & TANGGAL LAHIR --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota Lahir" />
                    <flux:input wire:model="birth_date" type="date" label="Tanggal Lahir" />
                </div>

                {{-- KELOMPOK / DESA --}}
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok / Desa
                        (Tempat Tugas)</label>

                    @php $isPjpKelompok = Auth::user()->hasRole('pjp-wilayah') && Auth::user()->pjp_level === 'kelompok'; @endphp

                    @if ($isPjpKelompok)
                        {{-- PJP Kelompok: tampilkan nama lokasi sebagai teks, nilai dikunci via PHP --}}
                        @php $fixedLocation = $this->locations->first(); @endphp
                        <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-sm text-zinc-700 dark:text-zinc-300">
                            <flux:icon.map-pin class="size-4 text-zinc-400 shrink-0" />
                            <span class="font-medium">{{ $fixedLocation?->name ?? '—' }}</span>
                            <span class="text-zinc-400">({{ $fixedLocation?->village ?? '—' }})</span>
                        </div>
                        <p class="text-xs text-zinc-400 mt-1">Lokasi dikunci sesuai kelompok Anda.</p>
                    @else
                        <flux:select wire:model="location_id" placeholder="Pilih Lokasi">
                            @foreach ($this->locations as $location)
                                <flux:select.option value="{{ $location->id }}" wire:key="{{ $location->id }}">
                                    {{ $location->name }} - {{ $location->village }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif

                    @error('location_id')
                        <span class="text-red-500 text-xs">Wajib dipilih</span>
                    @enderror
                </div>

                {{-- TOMBOL AKSI --}}
                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('modalOpen', false)" variant="ghost"
                        class="border border-zinc-200">Batal</flux:button>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- MODAL DELETE (Hanya jika canManage) --}}
        <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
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
                    <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost"
                        class="border border-zinc-200">Batal</flux:button>
                    <flux:button wire:click="destroy" variant="filled"
                        class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
