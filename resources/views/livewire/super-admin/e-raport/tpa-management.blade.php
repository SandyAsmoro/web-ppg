<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\TpaHead;
use App\Models\Location;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Flux\Flux;

new #[Layout('components.layouts.app')] #[Title('Data Kepala TPA')] class extends Component {
    use WithPagination, WithFileUploads;

    // ── Form State ────────────────────────────────────────────────
    public string $name        = '';
    public string $whatsapp    = '';
    public string $location_id = '';
    public string $selectedVillageForm = '';
    public $photo          = null;
    public ?string $existingPhoto = null;

    // ── UI State ──────────────────────────────────────────────────
    public ?int $editId          = null;
    public bool $modalOpen       = false;
    public bool $deleteModalOpen = false;
    public ?int $deleteId        = null;
    public bool $viewModalOpen   = false;
    public mixed $viewData       = null;

    // ── Access Control ────────────────────────────────────────────
    public bool $canManage = false;

    // ── Filter State ──────────────────────────────────────────────
    public string $search        = '';
    public string $villageFilter = '';
    public string $groupFilter   = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->canManage = $user->hasRole('super-admin')
            || ($user->hasRole('pjp-wilayah') && in_array($user->pjp_level, ['desa', 'kelompok']));
    }

    public function updatedSearch(): void        { $this->resetPage(); }
    public function updatedVillageFilter(): void { $this->groupFilter = ''; $this->resetPage(); }
    public function updatedGroupFilter(): void   { $this->resetPage(); }

    // ── Computed ──────────────────────────────────────────────────

    #[Computed]
    public function villages(): \Illuminate\Support\Collection
    {
        return Location::select('village')
            ->distinct()
            ->where('village', '!=', 'Pondok Pesantren')
            ->orderBy('village')
            ->pluck('village');
    }

    #[Computed]
    public function groups(): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        return Location::query()
            ->where('village', '!=', 'Pondok Pesantren')
            ->when(
                $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa',
                fn($q) => $q->where('village', $user->scope_bidang)
            )
            ->when(
                !($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') && $this->villageFilter,
                fn($q) => $q->where('village', $this->villageFilter)
            )
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function locations(): \Illuminate\Support\Collection
    {
        $user  = Auth::user();
        $query = Location::query()->where('village', '!=', 'Pondok Pesantren');

        if ($user->hasRole('super-admin')) {
            return $query->orderBy('village')->orderBy('name')->get();
        }

        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') {
            return $query->where('village', $user->scope_bidang)->orderBy('name')->get();
        }

        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            return $query->where('id', $user->location_id)->get();
        }

        return collect();
    }

    #[Computed]
    public function tpaHeads()
    {
        $user = Auth::user();

        return TpaHead::query()
            ->select('tpa_heads.*')
            ->join('locations', 'tpa_heads.location_id', '=', 'locations.id')
            ->with('location')
            ->when($this->search, fn($q) =>
                $q->where('tpa_heads.name', 'like', "%{$this->search}%")
            )
            ->when($this->villageFilter, fn($q) =>
                $q->where('locations.village', $this->villageFilter)
            )
            ->when($this->groupFilter, fn($q) =>
                $q->where('tpa_heads.location_id', $this->groupFilter)
            )
            ->when(
                $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa',
                fn($q) => $q->where('locations.village', $user->scope_bidang)
            )
            ->when(
                $user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok',
                fn($q) => $q->where('tpa_heads.location_id', $user->location_id)
            )
            ->orderBy('locations.village')
            ->orderBy('locations.name')
            ->orderBy('tpa_heads.name')
            ->paginate(10);
    }

    // ── Actions ───────────────────────────────────────────────────

    public function showDetail(int $id): void
    {
        $this->viewData       = TpaHead::with('location')->find($id);
        $this->viewModalOpen  = (bool) $this->viewData;
    }

    public function create(): void
    {
        if (!$this->canManage) return;

        $this->reset(['name', 'whatsapp', 'location_id', 'editId', 'selectedVillageForm', 'photo', 'existingPhoto']);
        $this->resetValidation();

        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = (string) $user->location_id;
        }

        $this->modalOpen = true;
    }

    public function edit(int $id): void
    {
        if (!$this->canManage) return;

        $tpa         = TpaHead::findOrFail($id);
        $this->editId        = $id;
        $this->name          = $tpa->name;
        $this->whatsapp      = $tpa->whatsapp ?? '';
        $this->existingPhoto = $tpa->photo;
        $this->photo         = null;

        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = (string) $user->location_id;
        } else {
            $this->location_id          = (string) $tpa->location_id;
            $this->selectedVillageForm  = $tpa->location?->village ?? '';
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save(): void
    {
        if (!$this->canManage) abort(403);

        $this->validate([
            'name'        => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
            'whatsapp'    => 'nullable|string|max:20',
            'photo'       => 'nullable|image|max:2048',
        ], [
            'name.required'        => 'Nama kepala TPA wajib diisi.',
            'location_id.required' => 'Kelompok wajib dipilih.',
            'location_id.exists'   => 'Kelompok tidak valid.',
            'photo.image'          => 'File harus berupa gambar.',
            'photo.max'            => 'Ukuran foto maksimal 2MB.',
        ]);

        // Paksa location_id untuk pjp kelompok
        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok') {
            $this->location_id = (string) $user->location_id;
        }

        // Format nomor WhatsApp
        $wa = preg_replace('/[^0-9]/', '', $this->whatsapp);
        if ($wa && str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        $data = [
            'name'        => $this->name,
            'whatsapp'    => $wa ?: null,
            'location_id' => $this->location_id,
        ];

        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $data['photo'] = $this->photo->store('tpa-photos', 'public');
        }

        if ($this->editId) {
            TpaHead::where('id', $this->editId)->update($data);
            Flux::toast(text: 'Data Kepala TPA diperbarui.', variant: 'success');
        } else {
            TpaHead::create($data);
            Flux::toast(text: 'Kepala TPA berhasil ditambahkan.', variant: 'success');
        }

        $this->modalOpen = false;
        unset($this->tpaHeads);
    }

    public function confirmDelete(int $id): void
    {
        if (!$this->canManage) return;
        $this->deleteId        = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy(): void
    {
        if (!$this->canManage) abort(403);
        $tpa = TpaHead::findOrFail($this->deleteId);
        if ($tpa->photo) {
            Storage::disk('public')->delete($tpa->photo);
        }
        $tpa->delete();
        Flux::toast(text: 'Data dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
        unset($this->tpaHeads);
    }
}; ?>

<div class="flex flex-col gap-6">

    @php
        $user          = Auth::user();
        $isPjpKelompok = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok';
        $isPjpDesa     = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa';
    @endphp

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Kepala TPA</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola data kepala TPA seluruh kelompok.</p>
        </div>
        @if ($canManage)
            <flux:button wire:click="create" variant="primary" icon="plus"
                class="w-full sm:w-auto justify-center sm:justify-start">
                Tambah Data
            </flux:button>
        @endif
    </div>

    {{-- ===== FILTER ===== --}}
    <div class="flex flex-col sm:flex-row gap-3
        bg-white dark:bg-zinc-900
        p-4 rounded-xl
        border border-zinc-200 dark:border-zinc-700
        shadow-sm">

        {{-- Search --}}
        <flux:input
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama kepala TPA..."
            icon="magnifying-glass"
            class="w-full sm:flex-1" />

        {{-- Filter selects row --}}
        <div class="flex gap-3 sm:contents">
            {{-- Filter Desa — hanya untuk super-admin --}}
            @if ($user->hasRole('super-admin'))
                <flux:select wire:model.live="villageFilter" class="flex-1 sm:w-44 sm:flex-none">
                    <option value="">Semua Desa</option>
                    @foreach ($this->villages as $village)
                        <option value="{{ $village }}">{{ $village }}</option>
                    @endforeach
                </flux:select>
            @endif

            {{-- Filter Kelompok — hidden untuk pjp kelompok --}}
            @if (!$isPjpKelompok)
                <flux:select wire:model.live="groupFilter" class="flex-1 sm:w-52 sm:flex-none">
                    <option value="">Semua Kelompok</option>
                    @foreach ($this->groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </flux:select>
            @endif
        </div>
    </div>

    {{-- ===== TABEL (Desktop only) ===== --}}
    <div class="hidden md:block overflow-hidden rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col class="w-10">
                    <col class="w-14">
                    <col> {{-- Nama Kepala TPA: kolom utama, menyerap sisa ruang --}}
                    @if (!$isPjpKelompok)
                        <col class="w-36">
                        <col class="w-32">
                    @endif
                    <col class="w-40">
                    <col class="w-28">
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Foto</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Nama Kepala TPA</th>
                        @if (!$isPjpKelompok)
                            <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Kelompok</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Desa</th>
                        @endif
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">No. WhatsApp</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->tpaHeads as $tpa)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">
                            <td class="px-4 py-3 text-xs text-zinc-400 dark:text-zinc-500">
                                {{ $loop->iteration + ($this->tpaHeads->currentPage() - 1) * $this->tpaHeads->perPage() }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="size-9 rounded-full overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shrink-0">
                                    @if ($tpa->photo)
                                        <img src="{{ Storage::url($tpa->photo) }}"
                                            class="object-cover size-full" alt="{{ $tpa->name }}" />
                                    @else
                                        <div class="flex items-center justify-center size-full text-zinc-300 dark:text-zinc-600">
                                            <flux:icon.user class="size-5" />
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium text-zinc-800 dark:text-zinc-100 truncate">
                                {{ $tpa->name }}
                            </td>
                            @if (!$isPjpKelompok)
                                <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $tpa->location?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $tpa->location?->village ?? '-' }}
                                </td>
                            @endif
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($tpa->whatsapp)
                                    <a href="https://wa.me/{{ $tpa->whatsapp }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 text-sm
                                            text-emerald-600 dark:text-emerald-400 hover:underline">
                                        <flux:icon.phone class="size-3.5 shrink-0" />
                                        <span class="truncate">{{ $tpa->whatsapp }}</span>
                                    </a>
                                @else
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500 italic">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button wire:click="showDetail({{ $tpa->id }})"
                                        size="xs" icon="eye" variant="ghost" />

                                    @if ($canManage)
                                        @php
                                            $canEditThis =
                                                $user->hasRole('super-admin') ||
                                                ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') ||
                                                ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok' && $user->location_id == $tpa->location_id);
                                        @endphp
                                        @if ($canEditThis)
                                            <flux:button wire:click="edit({{ $tpa->id }})"
                                                size="xs" icon="pencil-square" variant="ghost" />
                                            <flux:button wire:click="confirmDelete({{ $tpa->id }})"
                                                size="xs" icon="trash" variant="ghost"
                                                class="text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300" />
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isPjpKelompok ? 5 : 7 }}" class="px-4 py-16">
                                <div class="flex flex-col items-center justify-center gap-3 text-zinc-400 dark:text-zinc-600">
                                    <flux:icon.inbox class="size-12 opacity-40" />
                                    <div class="text-center">
                                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Belum ada data kepala TPA</p>
                                        <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">Mulai dengan menambahkan data baru.</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->tpaHeads->hasPages())
            <div class="px-4 py-3 border-t border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
                {{ $this->tpaHeads->links() }}
            </div>
        @endif
    </div>

    {{-- ===== MOBILE CARD (Mobile only) ===== --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @forelse ($this->tpaHeads as $tpa)
            <div class="relative flex flex-col p-4 sm:p-5
                bg-white dark:bg-zinc-900 rounded-xl
                border border-zinc-200 dark:border-zinc-700 shadow-sm">

                {{-- Avatar + Nama --}}
                <div class="flex items-center gap-3 mb-3">
                    {{-- Avatar / Foto --}}
                    <div class="size-11 shrink-0 rounded-full overflow-hidden
                        bg-zinc-100 dark:bg-zinc-800
                        border border-zinc-200 dark:border-zinc-700">
                        @if ($tpa->photo)
                            <img src="{{ Storage::url($tpa->photo) }}"
                                class="object-cover size-full" alt="{{ $tpa->name }}" />
                        @else
                            <div class="flex items-center justify-center size-full text-zinc-400 dark:text-zinc-500">
                                <flux:icon.user class="size-5" />
                            </div>
                        @endif
                    </div>

                    {{-- Nama + Kelompok --}}
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-sm text-zinc-800 dark:text-zinc-100 truncate">
                            {{ $tpa->name }}
                        </p>
                        @if (!$isPjpKelompok)
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 truncate mt-0.5">
                                {{ $tpa->location?->name ?? '-' }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Detail rows --}}
                <div class="space-y-2 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                    @if (!$isPjpKelompok)
                        <div class="flex justify-between items-baseline gap-2">
                            <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Desa</span>
                            <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300 text-right truncate">
                                {{ $tpa->location?->village ?? '-' }}
                            </span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">WhatsApp</span>
                        @if ($tpa->whatsapp)
                            <a href="https://wa.me/{{ $tpa->whatsapp }}" target="_blank"
                                class="inline-flex items-center gap-1 text-xs
                                    text-emerald-600 dark:text-emerald-400 hover:underline">
                                <flux:icon.phone class="size-3.5 shrink-0" />
                                <span class="truncate">{{ $tpa->whatsapp }}</span>
                            </a>
                        @else
                            <span class="text-xs text-zinc-400 dark:text-zinc-500 italic">-</span>
                        @endif
                    </div>
                </div>

                {{-- Action Buttons — touch-safe min-h-11 (44px) --}}
                <div class="flex gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    {{-- Detail --}}
                    <button wire:click="showDetail({{ $tpa->id }})"
                        class="flex-1 min-h-11 rounded-lg
                            bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                            text-primary text-xs font-semibold
                            flex items-center justify-center gap-1.5
                            transition-colors
                            dark:bg-primary/20 dark:hover:bg-primary/30">
                        <flux:icon.eye class="size-3.5 shrink-0" /> Detail
                    </button>

                    @if ($canManage)
                        @php
                            $canEditThis =
                                $user->hasRole('super-admin') ||
                                ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') ||
                                ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok' && $user->location_id == $tpa->location_id);
                        @endphp
                        @if ($canEditThis)
                            <button wire:click="edit({{ $tpa->id }})"
                                class="flex-1 min-h-11 rounded-lg
                                    bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                                    text-zinc-600 text-xs font-semibold
                                    flex items-center justify-center gap-1.5
                                    transition-colors
                                    dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                                <flux:icon.pencil-square class="size-3.5 shrink-0" /> Edit
                            </button>
                            <button wire:click="confirmDelete({{ $tpa->id }})"
                                class="flex-1 min-h-11 rounded-lg
                                    bg-red-50 hover:bg-red-100 active:bg-red-200
                                    text-red-600 text-xs font-semibold
                                    flex items-center justify-center gap-1.5
                                    transition-colors
                                    dark:bg-red-900/20 dark:hover:bg-red-900/40
                                    dark:text-red-400">
                                <flux:icon.trash class="size-3.5 shrink-0" /> Hapus
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3
                py-16 text-zinc-400 dark:text-zinc-600">
                <flux:icon.inbox class="size-12 opacity-40" />
                <div class="text-center px-4">
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Belum ada data kepala TPA</p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">Mulai dengan menambahkan data baru.</p>
                </div>
            </div>
        @endforelse

        {{-- Pagination mobile --}}
        @if ($this->tpaHeads->hasPages())
            <div class="mt-2">{{ $this->tpaHeads->links() }}</div>
        @endif
    </div>

    {{-- ===== MODAL: CREATE / EDIT ===== --}}
    <flux:modal wire:model="modalOpen" class="w-full max-w-md">
        <div class="p-5 sm:p-6 space-y-5">
            {{-- Header --}}
            <div>
                <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">
                    {{ $editId ? 'Edit Kepala TPA' : 'Tambah Kepala TPA' }}
                </h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    {{ $editId ? 'Perbarui data kepala TPA.' : 'Isi data kepala TPA baru.' }}
                </p>
            </div>

            <div class="space-y-4">
                {{-- Nama --}}
                <flux:field>
                    <flux:label>
                        Nama Kepala TPA
                        <span class="text-danger-600 dark:text-danger-400">*</span>
                    </flux:label>
                    <flux:input wire:model="name" placeholder="Nama lengkap kepala TPA" autofocus />
                    <flux:error name="name" />
                </flux:field>

                {{-- Foto --}}
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Foto</label>
                    <div class="flex items-center gap-4">
                        <div class="shrink-0 size-16 rounded-full overflow-hidden
                            bg-zinc-100 dark:bg-zinc-800
                            border border-zinc-200 dark:border-zinc-700">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="object-cover size-full" />
                            @elseif ($existingPhoto)
                                <img src="{{ Storage::url($existingPhoto) }}" class="object-cover size-full" />
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300 dark:text-zinc-600">
                                    <flux:icon.camera class="size-6" />
                                </div>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" wire:model="photo" accept="image/*"
                                class="block w-full text-sm text-zinc-500 dark:text-zinc-400
                                    file:mr-3 file:py-2 file:px-4
                                    file:rounded-full file:border-0
                                    file:text-sm file:font-semibold
                                    file:bg-primary/10 file:text-primary
                                    hover:file:bg-primary/20
                                    cursor-pointer" />
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-1">JPG, PNG, WebP. Maks. 2MB.</p>
                            @error('photo')
                                <span class="text-danger-600 dark:text-danger-400 text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Pilih Desa (hanya super-admin) --}}
                @if ($user->hasRole('super-admin'))
                    <flux:field>
                        <flux:label>Desa</flux:label>
                        <flux:select wire:model.live="selectedVillageForm">
                            <option value="">-- Pilih Desa --</option>
                            @foreach ($this->villages as $village)
                                <option value="{{ $village }}">{{ $village }}</option>
                            @endforeach
                        </flux:select>
                    </flux:field>
                @endif

                {{-- Pilih Kelompok --}}
                @if (!$isPjpKelompok)
                    <flux:field>
                        <flux:label>
                            Kelompok
                            <span class="text-danger-600 dark:text-danger-400">*</span>
                        </flux:label>
                        <flux:select wire:model="location_id">
                            <option value="">-- Pilih Kelompok --</option>
                            @foreach ($this->locations->when($selectedVillageForm, fn($c) => $c->where('village', $selectedVillageForm)) as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->village }})</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="location_id" />
                    </flux:field>
                @else
                    {{-- PJP kelompok: locked field --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Kelompok</label>
                        <div class="flex items-center gap-2 px-3 py-2.5 rounded-lg
                            border border-zinc-200 dark:border-zinc-700
                            bg-zinc-50 dark:bg-zinc-800
                            text-sm text-zinc-700 dark:text-zinc-300">
                            <flux:icon.map-pin class="size-4 text-zinc-400 shrink-0" />
                            <span class="font-medium truncate">{{ Auth::user()->location?->name }}</span>
                        </div>
                        <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-1">Kelompok dikunci otomatis.</p>
                    </div>
                @endif

                {{-- WhatsApp --}}
                <flux:field>
                    <flux:label>No. WhatsApp</flux:label>
                    <flux:input wire:model="whatsapp" placeholder="cth: 08123456789" type="tel" />
                    <flux:error name="whatsapp" />
                </flux:field>
            </div>

            {{-- Footer --}}
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3
                pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button type="button" wire:click="$set('modalOpen', false)" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="save" variant="primary" icon="check"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto justify-center">
                    <span wire:loading.remove wire:target="save">
                        {{ $editId ? 'Perbarui' : 'Simpan' }}
                    </span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- ===== MODAL: DETAIL ===== --}}
    <flux:modal wire:model="viewModalOpen" class="w-full max-w-md">
        @if ($viewData)
            <div class="p-5 sm:p-6 space-y-5">
                {{-- Header --}}
                <div>
                    <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">
                        Detail Kepala TPA
                    </h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        {{ $viewData->location?->name }} — {{ $viewData->location?->village }}
                    </p>
                </div>

                {{-- Foto --}}
                <div class="flex justify-center">
                    <div class="size-24 rounded-full overflow-hidden
                        bg-zinc-100 dark:bg-zinc-800
                        border-2 border-zinc-200 dark:border-zinc-700">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}"
                                class="object-cover size-full" alt="{{ $viewData->name }}" />
                        @else
                            <div class="flex items-center justify-center size-full text-zinc-300 dark:text-zinc-600">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Data rows --}}
                <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-4 space-y-3">
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">Nama</span>
                        <span class="text-xs font-medium text-zinc-800 dark:text-zinc-200 text-right break-words">
                            {{ $viewData->name }}
                        </span>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">Kelompok</span>
                        <span class="text-xs font-medium text-zinc-800 dark:text-zinc-200 text-right break-words">
                            {{ $viewData->location?->name ?? '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">Desa</span>
                        <span class="text-xs font-medium text-zinc-800 dark:text-zinc-200 text-right break-words">
                            {{ $viewData->location?->village ?? '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center gap-3">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">WhatsApp</span>
                        @if ($viewData->whatsapp)
                            <a href="https://wa.me/{{ $viewData->whatsapp }}" target="_blank"
                                class="inline-flex items-center gap-1 text-xs
                                    text-emerald-600 dark:text-emerald-400 hover:underline">
                                <flux:icon.phone class="size-3.5 shrink-0" />
                                {{ $viewData->whatsapp }}
                            </a>
                        @else
                            <span class="text-xs text-zinc-400 dark:text-zinc-500 italic">-</span>
                        @endif
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">Ditambahkan</span>
                        <span class="text-xs font-medium text-zinc-800 dark:text-zinc-200 text-right">
                            {{ $viewData->created_at?->format('d M Y') }}
                        </span>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button type="button" wire:click="$set('viewModalOpen', false)"
                        class="w-full sm:w-auto justify-center">
                        Tutup
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- ===== MODAL: KONFIRMASI HAPUS ===== --}}
    <flux:modal wire:model="deleteModalOpen" class="w-full max-w-sm">
        <div class="p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-3">
                <div class="size-10 shrink-0 rounded-full
                    bg-danger-100 dark:bg-danger-900/30
                    flex items-center justify-center">
                    <flux:icon.exclamation-triangle
                        class="size-5 text-danger-600 dark:text-danger-400" />
                </div>
                <div>
                    <h3 class="font-semibold text-zinc-800 dark:text-zinc-100">Hapus Kepala TPA?</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                        Data akan dihapus permanen dan tidak dapat dibatalkan.
                    </p>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3
                pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button type="button" wire:click="$set('deleteModalOpen', false)" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="destroy" variant="danger" icon="trash"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto justify-center">
                    <span wire:loading.remove wire:target="destroy">Ya, Hapus</span>
                    <span wire:loading wire:target="destroy">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>
