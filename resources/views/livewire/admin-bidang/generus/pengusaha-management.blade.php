<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\PengusahaJamaah;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Flux\Flux;

new #[Layout('components.layouts.app')] #[Title('Pengusaha Sukses Jamaah')] class extends Component {
    use WithPagination, WithFileUploads;

    // ===== Form State: PROFIL =====
    public $photo;
    public $existingPhoto;
    public $name = '';
    public $address = '';
    public $whatsapp = '';
    public $location_id = '';

    // ===== Form State: PROFIL USAHA =====
    public $business_photo;
    public $existingBusinessPhoto;
    public $business_type = '';
    public $business_name = '';
    public $business_founded_year = '';
    public $business_scale = 'Mikro';
    public $employee_count = '';
    public $monthly_revenue = '';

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
    public $scaleFilter = '';

    public function mount()
    {
        $user = Auth::user();

        // Hanya 3 role berikut yang boleh kelola (CRUD) data Pengusaha Sukses Jamaah:
        // 1. super-admin
        // 2. admin-bidang dengan scope_bidang "Kemandirian"
        // 3. pjp-wilayah dengan pjp_level "desa"
        // Role lain (pembina, admin-bidang scope lain, pjp-wilayah kelompok) hanya bisa melihat (read-only).
        $this->canManage =
            $user->hasRole('super-admin') ||
            ($user->hasRole('admin-bidang') && $user->scope_bidang === 'Kemandirian') ||
            ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa');
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedVillageFilter()
    {
        $this->resetPage();
    }

    public function updatedScaleFilter()
    {
        $this->resetPage();
    }

    // --- Data Source ---

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function locations()
    {
        return Location::query()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->orderBy('name')->get();
    }

    #[Computed]
    public function pengusahas()
    {
        return PengusahaJamaah::query()
            ->select('pengusaha_jamaahs.*')
            ->leftJoin('locations', 'pengusaha_jamaahs.location_id', '=', 'locations.id')
            ->with('location')
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('pengusaha_jamaahs.name', 'like', '%' . $this->search . '%')
                        ->orWhere('pengusaha_jamaahs.business_name', 'like', '%' . $this->search . '%')
                        ->orWhere('pengusaha_jamaahs.business_type', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->villageFilter, function ($q) {
                $q->where('locations.village', $this->villageFilter);
            })
            ->when($this->scaleFilter, function ($q) {
                $q->where('pengusaha_jamaahs.business_scale', $this->scaleFilter);
            })
            ->orderBy('locations.village', 'asc')
            ->orderBy('pengusaha_jamaahs.name', 'asc')
            ->paginate(10);
    }

    // --- Actions ---

    public function showDetail($id)
    {
        $this->viewData = PengusahaJamaah::with('location')->find($id);
        if ($this->viewData) {
            $this->viewModalOpen = true;
        }
    }

    public function create()
    {
        if (!$this->canManage) {
            return;
        }
        $this->reset(['name', 'photo', 'address', 'whatsapp', 'location_id', 'editId', 'existingPhoto', 'business_photo', 'existingBusinessPhoto', 'business_type', 'business_name', 'business_founded_year', 'employee_count', 'monthly_revenue']);
        $this->business_scale = 'Mikro';
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        if (!$this->canManage) {
            return;
        }

        $item = PengusahaJamaah::findOrFail($id);
        $this->editId = $id;
        $this->name = $item->name;
        $this->address = $item->address;
        $this->whatsapp = $item->whatsapp;
        $this->location_id = $item->location_id;
        $this->business_type = $item->business_type;
        $this->business_name = $item->business_name;
        $this->business_founded_year = $item->business_founded_year;
        $this->business_scale = $item->business_scale;
        $this->employee_count = $item->employee_count;
        $this->monthly_revenue = $item->monthly_revenue;
        $this->existingPhoto = $item->photo;
        $this->existingBusinessPhoto = $item->business_photo;
        $this->photo = null;
        $this->business_photo = null;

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
            'address' => 'required|string|max:500',
            'whatsapp' => 'nullable|string|max:20',
            'location_id' => 'nullable|exists:locations,id',
            'photo' => 'nullable|image|max:2048',
            'business_photo' => 'nullable|image|max:2048',
            'business_type' => 'required|string|max:255',
            'business_name' => 'nullable|string|max:255',
            'business_founded_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'business_scale' => 'required|in:Mikro,Kecil,Menengah',
            'employee_count' => 'nullable|integer|min:0',
            'monthly_revenue' => 'nullable|numeric|min:0',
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
            'address' => $this->address,
            'whatsapp' => $formattedWhatsapp,
            'location_id' => $this->location_id ?: null,
            'business_type' => $this->business_type,
            'business_name' => $this->business_name,
            'business_founded_year' => $this->business_founded_year ?: null,
            'business_scale' => $this->business_scale,
            'employee_count' => $this->employee_count !== '' ? $this->employee_count : null,
            'monthly_revenue' => $this->monthly_revenue !== '' ? $this->monthly_revenue : null,
        ];

        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $data['photo'] = $this->photo->store('pengusaha-photos', 'public');
        }

        if ($this->business_photo) {
            if ($this->editId && $this->existingBusinessPhoto) {
                Storage::disk('public')->delete($this->existingBusinessPhoto);
            }
            $data['business_photo'] = $this->business_photo->store('pengusaha-usaha-photos', 'public');
        }

        if ($this->editId) {
            PengusahaJamaah::where('id', $this->editId)->update($data);
            Flux::toast(text: 'Data pengusaha diperbarui.', variant: 'success');
        } else {
            PengusahaJamaah::create($data);
            Flux::toast(text: 'Data pengusaha berhasil ditambahkan.', variant: 'success');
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

        $item = PengusahaJamaah::findOrFail($this->deleteId);
        if ($item->photo) {
            Storage::disk('public')->delete($item->photo);
        }
        if ($item->business_photo) {
            Storage::disk('public')->delete($item->business_photo);
        }
        $item->delete();

        Flux::toast(text: 'Data dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Pengusaha Sukses Jamaah</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Pendataan profil pengusaha sukses jamaah Kediri
                Barat.</p>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            @if ($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus"
                    class="flex-1 sm:flex-none justify-center">
                    Tambah Data
                </flux:button>
            @else
                <flux:badge color="zinc" icon="eye">Mode Lihat Saja</flux:badge>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama / usaha / jenis usaha..." class="w-full sm:flex-1" />

        <div class="w-full sm:w-48 sm:flex-none">
            <select wire:model.live="villageFilter"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Desa</option>
                @foreach ($this->villages as $v)
                    <option value="{{ $v }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-44 sm:flex-none">
            <select wire:model.live="scaleFilter"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Skala</option>
                <option value="Mikro">Mikro</option>
                <option value="Kecil">Kecil</option>
                <option value="Menengah">Menengah</option>
            </select>
        </div>
    </div>

    @php
        $groupedPengusahas = $this->pengusahas->getCollection()->groupBy(function ($item) {
            return $item->location->village ?? 'Belum Ada Kelompok';
        });
        $scaleColor = fn($scale) => match ($scale) {
            'Mikro' => 'cyan',
            'Kecil' => 'amber',
            'Menengah' => 'purple',
            default => 'zinc',
        };
        $rupiah = fn($value) => $value !== null ? 'Rp ' . number_format((float) $value, 0, ',', '.') : '-';
    @endphp

    {{-- Table (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider w-16">No
                        </th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">Profil
                        </th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">Usaha</th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">Skala
                        </th>
                        <th class="px-6 py-4 text-left font-medium text-zinc-500 uppercase tracking-wider">Kontak &
                            Kelompok</th>
                        <th class="px-6 py-4 text-end font-medium text-zinc-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @php $nomor = $this->pengusahas->firstItem() ?? 1; @endphp

                    @forelse ($groupedPengusahas as $groupKey => $items)
                        <tr class="bg-zinc-100/80 dark:bg-zinc-800/80 border-y border-zinc-200 dark:border-zinc-700">
                            <td colspan="6"
                                class="px-6 py-2 text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                                Desa {{ $groupKey }}
                            </td>
                        </tr>

                        @foreach ($items as $item)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">{{ $nomor++ }}</td>
                                <td class="px-6 py-4">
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
                                            <div class="text-xs text-zinc-500 line-clamp-1 max-w-[16rem]">
                                                {{ $item->address }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="font-medium text-zinc-800 dark:text-zinc-200">
                                        {{ $item->business_name ?: '-' }}</div>
                                    <div class="text-xs text-zinc-500">{{ $item->business_type }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <flux:badge color="{{ $scaleColor($item->business_scale) }}" size="sm">
                                        {{ $item->business_scale }}</flux:badge>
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
                                    <div class="text-xs text-zinc-500 mt-0.5">
                                        {{ $item->location->name ?? '-' }}</div>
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
                                    <flux:icon.building-storefront class="size-8 text-zinc-300" />
                                    <p>Belum ada data pengusaha.</p>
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
        @forelse ($groupedPengusahas as $groupKey => $items)
            <div class="px-2 pt-2 pb-1">
                <span
                    class="text-xs font-bold text-zinc-500 uppercase tracking-wider bg-zinc-100 dark:bg-zinc-800 px-3 py-1 rounded-full">
                    Desa {{ $groupKey }}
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
                                <flux:badge color="{{ $scaleColor($item->business_scale) }}" size="sm" class="mt-1">
                                    {{ $item->business_scale }}</flux:badge>
                            </div>
                        </div>
                    </div>

                    <div
                        class="space-y-2 text-sm text-zinc-600 dark:text-zinc-400 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                        <div class="flex justify-between items-start">
                            <span class="text-xs text-zinc-400">Usaha</span>
                            <div class="font-medium text-right">
                                {{ $item->business_name ?: '-' }}
                                <div class="text-xs text-zinc-400">{{ $item->business_type }}</div>
                            </div>
                        </div>
                        <div class="flex justify-between items-start">
                            <span class="text-xs text-zinc-400">Kelompok</span>
                            <span class="font-medium text-right">{{ $item->location->name ?? '-' }}</span>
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

                    <div
                        class="flex gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-800/50 px-4 py-3 -mx-5 -mb-5 rounded-b-xl">
                        <button wire:click="showDetail({{ $item->id }})"
                            class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors"
                            title="Detail">
                            <flux:icon.eye class="size-4" />
                        </button>

                        @if ($canManage)
                            <button wire:click="edit({{ $item->id }})"
                                class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors"
                                title="Edit">
                                <flux:icon.pencil-square class="size-4" />
                            </button>
                            <button wire:click="confirmDelete({{ $item->id }})"
                                class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-danger-600 dark:text-danger-400 hover:bg-danger-100 dark:hover:bg-danger-900/30 transition-colors"
                                title="Hapus">
                                <flux:icon.trash class="size-4" />
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        @empty
            <div class="flex flex-col items-center justify-center gap-2 text-zinc-500 py-12">
                <flux:icon.building-storefront class="size-8 text-zinc-300" />
                <p>Belum ada data pengusaha.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-2">{{ $this->pengusahas->links() }}</div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
        <div class="space-y-6 relative">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Detail Pengusaha</h2>
                    <p class="text-sm text-zinc-500">Profil lengkap pengusaha sukses jamaah.</p>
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
                        <flux:badge color="{{ $scaleColor($viewData->business_scale) }}" class="mt-2">Usaha
                            {{ $viewData->business_scale }}</flux:badge>
                    </div>
                </div>

                <div
                    class="grid gap-3 p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-zinc-100 dark:border-zinc-700/50">
                    <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Profil</p>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Alamat</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->address }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">No. Whatsapp</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">
                            @if ($viewData->whatsapp)
                                <a href="https://wa.me/{{ $viewData->whatsapp }}" target="_blank"
                                    class="text-emerald-600 hover:underline inline-flex items-center gap-1">
                                    : <flux:icon.phone class="size-3" /> {{ $viewData->whatsapp }}
                                </a>
                            @else
                                : -
                            @endif
                        </span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Klp & Desa</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->location->name ?? '-' }}
                            ({{ $viewData->location->village ?? '-' }})</span>
                    </div>
                </div>

                <div
                    class="grid gap-3 p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-zinc-100 dark:border-zinc-700/50">
                    <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Profil Usaha</p>

                    @if ($viewData->business_photo)
                        <div class="w-full aspect-video rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700">
                            <img src="{{ Storage::url($viewData->business_photo) }}"
                                class="w-full h-full object-cover">
                        </div>
                    @endif

                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Jenis Usaha</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->business_type }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Nama Usaha</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->business_name ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Tahun Berdiri</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->business_founded_year ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Jumlah Karyawan</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $viewData->employee_count ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        <span class="text-zinc-500">Omzet / Bulan</span>
                        <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">:
                            {{ $rupiah($viewData->monthly_revenue) }}</span>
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
            <form wire:submit="save" class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">
                        {{ $editId ? 'Edit Data Pengusaha' : 'Tambah Data Pengusaha' }}</h2>
                </div>

                {{-- ===== PROFIL ===== --}}
                {{-- <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider -mb-2">Profil</p> --}}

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
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Foto</label>
                        <input type="file" wire:model="photo"
                            class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        @error('photo')
                            <span class="text-red-500 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Nama Lengkap" required />

                <div>
                    <flux:textarea wire:model="address" label="Alamat Lengkap" rows="2"
                        placeholder="Desa/Kelurahan, Kecamatan" required />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="whatsapp" label="No. WhatsApp" placeholder="08xxxxxxxxxx"
                        type="tel" />

                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Klp & Desa
                            (sambung)</label>
                        <flux:select wire:model="location_id" placeholder="Pilih Kelompok">
                            @foreach ($this->locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->village }})</option>
                            @endforeach
                        </flux:select>
                    </div>
                </div>

                {{-- ===== PROFIL USAHA ===== --}}
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider pt-2 -mb-2 border-t border-zinc-100 dark:border-zinc-800">
                    Profil Usaha</p> <br>

                <div class="flex items-center gap-4">
                    <div
                        class="shrink-0 w-28 aspect-video rounded-lg overflow-hidden bg-zinc-100 border border-zinc-200">
                        @if ($business_photo)
                            <img src="{{ $business_photo->temporaryUrl() }}" class="object-cover w-full h-full">
                        @elseif ($existingBusinessPhoto)
                            <img src="{{ Storage::url($existingBusinessPhoto) }}" class="object-cover w-full h-full">
                        @else
                            <div class="flex items-center justify-center w-full h-full text-zinc-300">
                                <flux:icon.building-storefront class="size-6" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Foto
                            Usaha</label>
                        <input type="file" wire:model="business_photo" accept="image/*"
                            class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        <p class="text-xs text-zinc-400 mt-1">Gunakan foto landscape (mendatar) untuk hasil terbaik.</p>
                        @error('business_photo')
                            <span class="text-red-500 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="business_type" label="Jenis Usaha" placeholder="Kuliner, Konveksi, dll"
                        required />
                    <flux:input wire:model="business_name" label="Nama Usaha / Brand"
                        placeholder="Nama Usaha / Brand" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="business_founded_year" type="number" label="Tahun Berdiri Usaha"
                        placeholder="2020" min="1900" max="{{ date('Y') }}" />

                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Skala
                            Usaha</label>
                        <flux:select wire:model="business_scale">
                            <flux:select.option value="Mikro">Mikro</flux:select.option>
                            <flux:select.option value="Kecil">Kecil</flux:select.option>
                            <flux:select.option value="Menengah">Menengah</flux:select.option>
                        </flux:select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="employee_count" type="number" min="0" label="Jumlah Karyawan"
                        placeholder="Jika ada" />
                    <flux:input wire:model="monthly_revenue" type="number" min="0" step="50000"
                        label="Perkiraan Omzet / Bulan" placeholder="Contoh: 5000000" />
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
