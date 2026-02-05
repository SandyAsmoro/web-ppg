<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\YouthStructure;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\YouthStructureExport;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Struktur Pengurus KMM')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $whatsapp = '';
    public $location_id = '';
    public $position = '';

    // UI State
    public $editId = null;
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;

    // Access Control
    public $canManage = false;

    // Filter State
    public $search = '';
    public $villageFilter = '';
    public $groupFilter = '';

    public function mount()
    {
        $user = Auth::user();

        // LOGIKA HAK AKSES:
        // Super Admin ATAU Admin Bidang scope 'KMM' -> Full Access
        // Selain itu -> Read Only
        if ($user->hasRole('super-admin') || ($user->hasRole('admin-bidang') && str_contains($user->scope_bidang, 'KMM'))) {
            $this->canManage = true;
        } else {
            $this->canManage = false;
        }
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedVillageFilter() {
        $this->groupFilter = '';
        $this->resetPage();
    }

    // --- Data Source ---
    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function groups()
    {
        return Location::query()
            ->when($this->villageFilter, function ($q) {
                $q->where('village', $this->villageFilter);
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function structures()
    {
        return YouthStructure::with('location')
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('position', 'like', '%' . $this->search . '%');
            })
            ->when($this->villageFilter, function ($q) {
                $q->whereHas('location', function ($sub) {
                    $sub->where('village', $this->villageFilter);
                });
            })
            ->when($this->groupFilter, function ($q) {
                $q->where('location_id', $this->groupFilter);
            })
            ->orderBy('position', 'asc') // Urutkan berdasarkan jabatan (A-Z sederhana)
            ->orderBy('name', 'asc')
            ->paginate(10);
    }

    // --- Actions ---
    public function create()
    {
        if (!$this->canManage) abort(403);

        $this->reset(['name', 'photo', 'birth_place', 'birth_date', 'whatsapp', 'location_id', 'editId', 'existingPhoto', 'position']);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        if (!$this->canManage) abort(403);

        $data = YouthStructure::findOrFail($id);
        $this->editId = $id;
        $this->name = $data->name;
        $this->birth_place = $data->birth_place;
        $this->birth_date = $data->birth_date ? $data->birth_date->format('Y-m-d') : '';
        $this->whatsapp = $data->whatsapp;
        $this->location_id = $data->location_id;
        $this->position = $data->position;
        $this->existingPhoto = $data->photo;
        $this->photo = null;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        if (!$this->canManage) abort(403);

        $rules = [
            'name' => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
            'whatsapp' => 'nullable|string|max:20',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|image|max:2048',
            'position' => 'required|string|max:255',
        ];

        $this->validate($rules);

        // Format Whatsapp (0 -> 62)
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
            'position' => $this->position,
        ];

        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $data['photo'] = $this->photo->store('kmm-photos', 'public');
        }

        if ($this->editId) {
            YouthStructure::where('id', $this->editId)->update($data);
            Flux::toast(text: 'Data Pengurus diperbarui.', variant: 'success');
        } else {
            YouthStructure::create($data);
            Flux::toast(text: 'Data Pengurus berhasil ditambahkan.', variant: 'success');
        }

        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        if (!$this->canManage) abort(403);
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        if (!$this->canManage) abort(403);

        $item = YouthStructure::findOrFail($this->deleteId);
        if ($item->photo) {
            Storage::disk('public')->delete($item->photo);
        }
        $item->delete();

        Flux::toast(text: 'Data dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }

    public function export()
    {
        return Excel::download(new YouthStructureExport, 'struktur_kmm_' . date('Y-m-d_His') . '.xlsx');
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <flux:heading size="lg">Pengurus Muda-Mudi</flux:heading>
            <flux:subheading>Struktur kepengurusan KMM Daerah.</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:button wire:click="export" variant="ghost" icon="arrow-down-tray">Export Excel</flux:button>

            @if($canManage)
                <flux:button wire:click="create" variant="primary" icon="plus">Tambah Pengurus</flux:button>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau jabatan..." class="w-full md:w-80" />

        <div class="w-full md:w-48">
            <select wire:model.live="villageFilter" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Desa</option>
                @foreach ($this->villages as $v)
                    <option value="{{ $v }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full md:w-48">
            <select wire:model.live="groupFilter" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Kelompok</option>
                @foreach ($this->groups as $g)
                    <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->village }})</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Table (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-10">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama Lengkap</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Jabatan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Kontak</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Lokasi</th>
                        @if($canManage)
                            <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->structures as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">
                                {{ $this->structures->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="shrink-0 size-10 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200">
                                        @if ($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                                        @else
                                            <div class="flex items-center justify-center size-full text-zinc-300">
                                                <flux:icon.user class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $item->name }}</div>
                                        <div class="text-xs text-zinc-500">
                                            {{ $item->birth_place ?? '-' }}, {{ $item->birth_date ? $item->birth_date->format('d M Y') : '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge color="indigo" size="sm">{{ $item->position }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($item->whatsapp)
                                    <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank" class="text-emerald-600 hover:text-emerald-700 hover:underline flex items-center gap-1 font-medium">
                                        <flux:icon.phone class="size-3" /> {{ $item->whatsapp }}
                                    </a>
                                @else
                                    <span class="text-zinc-400 text-xs italic">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-600 dark:text-zinc-400">
                                <div class="font-medium">{{ $item->location->name ?? '-' }}</div>
                                <div class="text-xs text-zinc-500">{{ $item->location->village ?? '-' }}</div>
                            </td>

                            @if($canManage)
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="flex justify-end gap-2">
                                        <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square" variant="ghost" class="text-zinc-500 hover:text-blue-600" />
                                        <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm" icon="trash" variant="ghost" class="text-zinc-500 hover:text-red-600" />
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center gap-2 text-zinc-500">
                                    <flux:icon.users class="size-8 text-zinc-300" />
                                    <p>Belum ada data pengurus.</p>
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
        @foreach ($this->structures as $item)
            <div class="relative flex flex-col p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-3">
                        <div class="size-12 rounded-full overflow-hidden bg-zinc-100 border border-zinc-200 shrink-0">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-6" />
                                </div>
                            @endif
                        </div>
                        <div>
                            <h3 class="font-bold text-zinc-900 dark:text-zinc-100 line-clamp-1">{{ $item->name }}</h3>
                            <flux:badge color="indigo" size="sm" class="mt-1">{{ $item->position }}</flux:badge>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 text-sm text-zinc-600 dark:text-zinc-400 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                    <div class="flex justify-between">
                        <span class="text-xs text-zinc-400">Lokasi</span>
                        <span class="font-medium text-right">{{ $item->location->name ?? '-' }} <br> <span class="text-xs text-zinc-400">{{ $item->location->village ?? '-' }}</span></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-zinc-400">Whatsapp</span>
                        @if($item->whatsapp)
                            <a href="https://wa.me/{{ $item->whatsapp }}" target="_blank" class="text-emerald-600 font-bold hover:underline flex items-center gap-1">
                                <flux:icon.phone class="size-3" /> {{ $item->whatsapp }}
                            </a>
                        @else
                            <span>-</span>
                        @endif
                    </div>
                </div>

                @if($canManage)
                    <div class="flex gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        <button wire:click="edit({{ $item->id }})" class="flex-1 py-2 rounded-lg bg-zinc-50 hover:bg-zinc-100 text-zinc-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                            <flux:icon.pencil-square class="size-4" /> Edit
                        </button>
                        <button wire:click="confirmDelete({{ $item->id }})" class="flex-1 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                            <flux:icon.trash class="size-4" /> Hapus
                        </button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->structures->links() }}</div>

    {{-- Modal Form --}}
    @if($canManage)
        <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">{{ $editId ? 'Edit Pengurus' : 'Tambah Pengurus' }}</h2>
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
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Foto Profil</label>
                        <input type="file" wire:model="photo" class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        @error('photo') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Nama Lengkap" required />
                <flux:input wire:model="position" label="Jabatan" placeholder="Contoh: Ketua, Sekretaris, dll" required />

                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota" />
                    <flux:input wire:model="birth_date" type="date" label="Tanggal Lahir" />
                </div>

                <flux:input wire:model="whatsapp" label="No. Whatsapp" placeholder="08xxxxxxxxxx" type="tel" />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok / Desa</label>
                    <select wire:model="location_id" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                        <option value="">Pilih Kelompok</option>
                        @foreach ($this->groups as $g)
                            <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->village }})</option>
                        @endforeach
                    </select>
                    @error('location_id') <span class="text-red-500 text-xs">Wajib dipilih</span> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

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
    @endif
</div>
