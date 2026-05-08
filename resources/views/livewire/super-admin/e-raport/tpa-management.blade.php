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
                fn($q) => $q->where('village', $user->location?->village)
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
            return $query->where('village', $user->location?->village)->orderBy('name')->get();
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
                fn($q) => $q->where('locations.village', $user->location?->village)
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

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Kepala TPA</h1>
            <flux:subheading>Kelola data kepala TPA seluruh kelompok.</flux:subheading>
        </div>
        <div class="flex flex-row gap-2 w-full md:w-auto">
            @if ($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus"
                    class="flex-1 md:flex-none justify-center">
                    Tambah Data
                </flux:button>
            @endif
        </div>
    </div>

    {{-- ===== FILTER ===== --}}
    @php
        $user          = Auth::user();
        $isPjpKelompok = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok';
        $isPjpDesa     = $user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa';
    @endphp

    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        {{-- Search --}}
        <flux:input
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama kepala TPA..."
            icon="magnifying-glass"
            class="flex-1" />

        {{-- Filter Desa — hanya untuk super-admin --}}
        @if ($user->hasRole('super-admin'))
            <flux:select wire:model.live="villageFilter" class="md:w-44">
                <option value="">Semua Desa</option>
                @foreach ($this->villages as $village)
                    <option value="{{ $village }}">{{ $village }}</option>
                @endforeach
            </flux:select>
        @endif

        {{-- Filter Kelompok — hidden untuk pjp kelompok --}}
        @if (!$isPjpKelompok)
            <flux:select wire:model.live="groupFilter" class="md:w-52">
                <option value="">Semua Kelompok</option>
                @foreach ($this->groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
            </flux:select>
        @endif
    </div>

    {{-- ===== TABEL ===== --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 text-left">
                        <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300 w-10">#</th>
                        <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300 w-14">Foto</th>
                        <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300">Nama Kepala TPA</th>
                        @if (!$isPjpKelompok)
                            <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300">Kelompok</th>
                            <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300">Desa</th>
                        @endif
                        <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300">No. WhatsApp</th>
                        <th class="px-4 py-3 font-semibold text-zinc-600 dark:text-zinc-300 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->tpaHeads as $tpa)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 py-3 text-zinc-400 dark:text-zinc-500 text-xs">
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
                            <td class="px-4 py-3 font-medium text-zinc-900 dark:text-white">
                                {{ $tpa->name }}
                            </td>
                            @if (!$isPjpKelompok)
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $tpa->location?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $tpa->location?->village ?? '-' }}
                                </td>
                            @endif
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                @if ($tpa->whatsapp)
                                    <a href="https://wa.me/{{ $tpa->whatsapp }}" target="_blank"
                                        class="inline-flex items-center gap-1 text-green-600 hover:underline">
                                        <flux:icon.phone class="size-3.5" />
                                        {{ $tpa->whatsapp }}
                                    </a>
                                @else
                                    <span class="text-zinc-400 italic text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center space-x-1">
                                {{-- Detail --}}
                                <flux:button wire:click="showDetail({{ $tpa->id }})"
                                    size="sm" icon="eye" variant="ghost" title="Lihat Detail" />

                                {{-- Edit & Delete — hanya jika canManage --}}
                                @if ($canManage)
                                    @php
                                        $canEditThis =
                                            $user->hasRole('super-admin') ||
                                            ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'desa') ||
                                            ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok' && $user->location_id == $tpa->location_id);
                                    @endphp
                                    @if ($canEditThis)
                                        <flux:button wire:click="edit({{ $tpa->id }})"
                                            size="sm" icon="pencil-square" variant="ghost" title="Edit" />
                                        <flux:button wire:click="confirmDelete({{ $tpa->id }})"
                                            size="sm" icon="trash" variant="ghost" class="text-red-500" title="Hapus" />
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isPjpKelompok ? 5 : 7 }}"
                                class="px-4 py-12 text-center text-zinc-400 dark:text-zinc-600">
                                <div class="flex flex-col items-center gap-2">
                                    <flux:icon.building-office-2 class="size-8 opacity-30" />
                                    <span>Belum ada data kepala TPA</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->tpaHeads->hasPages())
            <div class="px-4 py-3 border-t border-zinc-200 dark:border-zinc-700">
                {{ $this->tpaHeads->links() }}
            </div>
        @endif
    </div>

    {{-- ===== MODAL: CREATE / EDIT ===== --}}
    <flux:modal wire:model="modalOpen" class="min-w-[22rem] max-w-md">
        <div class="space-y-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white">
                    {{ $editId ? 'Edit Kepala TPA' : 'Tambah Kepala TPA' }}
                </h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    {{ $editId ? 'Perbarui data kepala TPA.' : 'Isi data kepala TPA baru.' }}
                </p>
            </div>

            {{-- Nama --}}
            <flux:input wire:model="name" label="Nama Kepala TPA"
                placeholder="Nama lengkap kepala TPA" required autofocus />
            @error('name') <p class="text-xs text-red-500 -mt-2">{{ $message }}</p> @enderror

            {{-- Foto --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Foto</label>
                <div class="flex items-center gap-4">
                    <div class="shrink-0 size-16 rounded-full overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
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
                    <div class="flex-1">
                        <input type="file" wire:model="photo" accept="image/*"
                            class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        <p class="text-xs text-zinc-400 mt-1">JPG, PNG, WebP. Maks. 2MB.</p>
                        @error('photo') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Pilih Desa dulu (hanya super-admin) —— untuk narrow pilihan kelompok --}}
            @if ($user->hasRole('super-admin'))
                <flux:select wire:model.live="selectedVillageForm" label="Desa">
                    <option value="">-- Pilih Desa --</option>
                    @foreach ($this->villages as $village)
                        <option value="{{ $village }}">{{ $village }}</option>
                    @endforeach
                </flux:select>
            @endif

            {{-- Pilih Kelompok --}}
            @if (!$isPjpKelompok)
                <flux:select wire:model="location_id" label="Kelompok" required>
                    <option value="">-- Pilih Kelompok --</option>
                    @foreach ($this->locations->when($selectedVillageForm, fn($c) => $c->where('village', $selectedVillageForm)) as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->village }})</option>
                    @endforeach
                </flux:select>
                @error('location_id') <p class="text-xs text-red-500 -mt-2">{{ $message }}</p> @enderror
            @else
                {{-- PJP kelompok: tampilkan nama kelompok saja (readonly) --}}
                <flux:input
                    label="Kelompok"
                    value="{{ Auth::user()->location?->name }}"
                    disabled />
            @endif

            {{-- WhatsApp --}}
            <flux:input wire:model="whatsapp" label="No. WhatsApp"
                placeholder="cth: 08123456789" type="tel" />
            @error('whatsapp') <p class="text-xs text-red-500 -mt-2">{{ $message }}</p> @enderror

            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('modalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="save" variant="primary" icon="check">
                    {{ $editId ? 'Perbarui' : 'Simpan' }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- ===== MODAL: DETAIL ===== --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[22rem] max-w-md">
        @if ($viewData)
            <div class="space-y-4">
                <div>
                    <h2 class="font-bold text-zinc-900 dark:text-white">Detail Kepala TPA</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        {{ $viewData->location?->name }} — {{ $viewData->location?->village }}
                    </p>
                </div>

                {{-- Foto --}}
                <div class="flex justify-center">
                    <div class="size-24 rounded-full overflow-hidden bg-zinc-100 dark:bg-zinc-800 border-2 border-zinc-200 dark:border-zinc-700">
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

                <dl class="divide-y divide-zinc-100 dark:divide-zinc-800 text-sm">
                    <div class="py-2 flex gap-4">
                        <dt class="w-36 shrink-0 font-medium text-zinc-500 dark:text-zinc-400">Nama</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $viewData->name }}</dd>
                    </div>
                    <div class="py-2 flex gap-4">
                        <dt class="w-36 shrink-0 font-medium text-zinc-500 dark:text-zinc-400">Kelompok</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $viewData->location?->name ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex gap-4">
                        <dt class="w-36 shrink-0 font-medium text-zinc-500 dark:text-zinc-400">Desa</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $viewData->location?->village ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex gap-4">
                        <dt class="w-36 shrink-0 font-medium text-zinc-500 dark:text-zinc-400">WhatsApp</dt>
                        <dd>
                            @if ($viewData->whatsapp)
                                <a href="https://wa.me/{{ $viewData->whatsapp }}" target="_blank"
                                    class="text-green-600 hover:underline">
                                    {{ $viewData->whatsapp }}
                                </a>
                            @else
                                <span class="text-zinc-400 italic">-</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-2 flex gap-4">
                        <dt class="w-36 shrink-0 font-medium text-zinc-500 dark:text-zinc-400">Ditambahkan</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $viewData->created_at?->format('d M Y') }}</dd>
                    </div>
                </dl>
                <div class="flex justify-end pt-2">
                    <flux:button type="button" wire:click="$set('viewModalOpen', false)" variant="ghost">
                        Tutup
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- ===== MODAL: KONFIRMASI HAPUS ===== --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white">Hapus Kepala TPA?</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Data kepala TPA ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('deleteModalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="destroy" variant="danger" icon="trash">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>