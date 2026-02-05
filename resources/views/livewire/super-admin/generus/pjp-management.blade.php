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
    public $villageFilter = '';
    public $groupFilter = '';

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
    public function updatedVillageFilter()
    {
        $this->groupFilter = '';
        $this->resetPage();
    }

    // --- Data Source ---

    #[Computed]
    public function villages()
    {
        // [UPDATE] Filter Pondok Pesantren agar tidak muncul di Dropdown Filter
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        // [UPDATE] Filter Pondok Pesantren agar tidak muncul di Dropdown Modal & Filter
        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren')
            ->when($this->villageFilter, function ($q) {
                $q->where('village', $this->villageFilter);
            })
            ->orderBy('name')
            ->get();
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
            // Coba cari ID lokasi berdasarkan nama desa (scope_bidang)
            // Agar yang tersimpan adalah ID-nya, bukan String namanya
            $desaLocation = Location::where('name', $user->scope_bidang)->first();

            if ($desaLocation) {
                $this->location_id = $desaLocation->id;
            } else {
                // Fallback jika data desa tidak ada di tabel locations
                $this->location_id = '';
            }
        } elseif ($value === 'PJP Kelompok') {
            $this->location_id = '';
        }
    }

    #[Computed]
    public function locations()
    {
        $user = Auth::user();

        // --- LOGIKA UNTUK SUPER ADMIN ---
        if ($user->hasRole('super-admin')) {
            // 1. Jika Status PJP Desa: Tampilkan daftar Desa (Village)
            if ($this->status === 'PJP Desa') {
                // Kita ambil satu ID per desa (misal ID terkecil/teratas) agar select tetap punya value ID
                // Dan kita alias-kan 'village' menjadi 'name' agar tampil sebagai label di dropdown
                return Location::query()->selectRaw('MIN(id) as id, village as name')->where('village', '!=', 'Pondok Pesantren')->groupBy('village')->orderBy('village')->get();
            }

            // 2. Jika Status PJP Kelompok: Tampilkan semua Nama Kelompok
            if ($this->status === 'PJP Kelompok') {
                return Location::query()->where('village', '!=', 'Pondok Pesantren')->orderBy('name')->get();
            }

            // Default fallback (jika status belum dipilih)
            return Location::query()->where('village', '!=', 'Pondok Pesantren')->orderBy('name')->get();
        }

        // --- LOGIKA UNTUK PJP WILAYAH / USER LAIN (TETAP SAMA) ---
        $query = Location::query();

        // Skenario 1: Jika Status PJP Desa
        // Cari lokasi yang namanya persis dengan scope_bidang user
        if ($this->status === 'PJP Desa') {
            return $query->where('name', $user->scope_bidang)->get();
        }

        // Skenario 2: Jika Status PJP Kelompok
        // Cari kelompok yang berada di desa (village) yang sama dengan scope_bidang user
        if ($this->status === 'PJP Kelompok') {
            return $query->where('village', $user->scope_bidang)->orderBy('name')->get();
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
            ->when($this->villageFilter, function ($q) {
                $q->where('locations.village', $this->villageFilter);
            })
            ->when($this->groupFilter, function ($q) {
                $q->where('pjps.location_id', $this->groupFilter);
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

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            {{-- <flux:heading size="lg" class="lg:text-2xl font-bold">Data PJP</flux:heading> --}}
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data PJP</h1>
            <flux:subheading>Kelola data Penanggung Jawab Program (Desa & Kelompok).</flux:subheading>
        </div>
        <div class="flex flex-row gap-2 w-full md:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 md:flex-none justify-center">
                Export
            </flux:button>
            @if ($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus"
                    class="flex-1 md:flex-none justify-center">
                    Tambah Data
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama PJP..."
            class="w-full md:w-80" />

        <div class="w-full md:w-48">
            <select wire:model.live="villageFilter"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Desa</option>
                @foreach ($this->villages as $v)
                    <option value="{{ $v }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full md:w-48">
            <select wire:model.live="groupFilter"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Kelompok</option>
                @foreach ($this->groups as $g)
                    <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->village }})</option>
                @endforeach
            </select>
        </div>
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
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">Nama
                            Lengkap</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">
                            Status</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">
                            Kontak</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">
                            Lokasi</th>
                        <th class="px-6 py-4 text-end font-medium text-zinc-500 uppercase tracking-wider w-16">Aksi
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
                                            'PJP Desa' => 'purple',
                                            'PJP Kelompok' => 'cyan',
                                            default => 'zinc',
                                        };
                                    @endphp
                                    <flux:badge color="{{ $statusColor }}" size="sm">{{ $item->status }}
                                    </flux:badge>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if ($item->whatsapp)
                                        <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
                                            class="text-emerald-600 hover:text-emerald-700 hover:underline flex items-center gap-1 font-medium">
                                            <flux:icon.phone class="size-3" /> {{ $item->whatsapp }}
                                        </a>
                                    @else
                                        <span class="text-zinc-400 text-xs italic">Tidak ada</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-600 dark:text-zinc-400">
                                    @if ($item->status === 'PJP Desa')
                                        {{-- Jika PJP Desa: Hanya tampilkan Desa --}}
                                        <div class="font-medium">{{ $item->location->village ?? '-' }}</div>
                                    @else
                                        {{-- Jika PJP Kelompok: Tampilkan Kelompok & Desa --}}
                                        <div class="font-medium">{{ $item->location->name ?? '-' }}</div>
                                        <div class="text-xs text-zinc-500">{{ $item->location->village ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="flex justify-end gap-2">
                                        <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                            icon="eye" variant="ghost"
                                            class="text-zinc-500 hover:text-indigo-600" />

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
                                @php
                                    $statusColor = match ($item->status) {
                                        'PJP Desa' => 'purple',
                                        'PJP Kelompok' => 'cyan',
                                        default => 'zinc',
                                    };
                                @endphp
                                <flux:badge color="{{ $statusColor }}" size="sm" class="mt-1">
                                    {{ $item->status }}</flux:badge>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                            #{{ $this->pjps->firstItem() + $loop->index ?? 1 }}
                        </span>
                    </div>

                    <div
                        class="space-y-2 text-sm text-zinc-600 dark:text-zinc-400 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                        <div class="flex justify-between items-start">
                            <span class="text-xs text-zinc-400">Lokasi</span>
                            <div class="font-medium text-right">
                                @if ($item->status === 'PJP Desa')
                                    {{-- Jika PJP Desa --}}
                                    {{ $item->location->village ?? '-' }}
                                @else
                                    {{-- Jika PJP Kelompok --}}
                                    <div>{{ $item->location->name ?? '-' }}</div>
                                    <div class="text-xs text-zinc-400">({{ $item->location->village ?? '-' }})</div>
                                @endif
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
                        <button wire:click="showDetail({{ $item->id }})"
                            class="flex-1 py-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-indigo-900/20 dark:hover:bg-indigo-900/40 dark:text-indigo-400">
                            <flux:icon.eye class="size-4" /> Detail
                        </button>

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

    <div class="mt-2">{{ $this->pjps->links() }}</div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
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
                        @php
                            $statusColor = match ($viewData->status) {
                                'PJP Desa' => 'purple',
                                'PJP Kelompok' => 'cyan',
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
        <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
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

                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota Lahir" />
                    <flux:input wire:model="birth_date" type="date" label="Tanggal Lahir" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok /
                        Desa</label>
                    <flux:select wire:model="location_id" placeholder="Pilih Lokasi">
                        @foreach ($this->locations as $location)
                            {{-- Ganti flux:option menjadi flux:select.option --}}
                            <flux:select.option value="{{ $location->id }}" wire:key="{{ $location->id }}">
                                {{ $location->name }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                    @error('location_id')
                        <span class="text-red-500 text-xs">Wajib dipilih</span>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('modalOpen', false)" variant="ghost"
                        class="border border-zinc-200">Batal</flux:button>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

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
