<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Location;

new #[Layout('components.layouts.app')] #[Title('Manajemen Lokasi & Kelompok')] class extends Component {
    use WithPagination;

    // Form State
    public $name = '';
    public $village = '';
    public $address = '';
    public $map_link = '';
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $search = '';
    public $filterVillage = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterVillage()
    {
        $this->resetPage();
    }

    public function getVillages()
    {
        return ['Bandar', 'Karangsono', 'Mrican', 'Bagol', 'Pojok', 'Pondok Pesantren'];
    }

    #[Computed]
    public function locations()
    {
        return Location::query()
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')->orWhere('address', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterVillage, function ($q) {
                $q->where('village', $this->filterVillage);
            })
            ->orderBy('id', 'asc')
            ->paginate(10);
    }

    public function create()
    {
        $this->reset(['name', 'village', 'address', 'map_link', 'editId']);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $loc = Location::findOrFail($id);
        $this->editId = $id;
        $this->name = $loc->name;
        $this->village = $loc->village;
        $this->address = $loc->address;
        $this->map_link = $loc->map_link;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'village' => 'required|string',
            'address' => 'required|string',
            'map_link' => 'nullable|url',
        ]);

        Location::updateOrCreate(
            ['id' => $this->editId],
            [
                'name' => $this->name,
                'village' => $this->village,
                'address' => $this->address,
                'map_link' => $this->map_link,
            ],
        );

        Flux::toast(text: $this->editId ? 'Lokasi berhasil diperbarui.' : 'Lokasi baru berhasil ditambahkan.', variant: 'success');
        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        if ($this->deleteId) {
            Location::find($this->deleteId)->delete();
            Flux::toast(text: 'Lokasi berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Manajemen Lokasi</flux:heading>
            <flux:subheading>Kelola data kelompok binaan dan peta lokasi.</flux:subheading>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Lokasi</span>
        </flux:button>
    </div>

    {{-- Filter & Search --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kelompok..."
            class="w-full md:w-80" />
        <div class="w-full md:w-64">
            <select wire:model.live="filterVillage"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Desa / Wilayah</option>
                @foreach ($this->getVillages() as $v)
                    <option value="{{ $v }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Table Desktop --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
            <colgroup>
                <col style="width: 6%">
                <col style="width: 24%">
                <col style="width: 16%">
                <col style="width: 38%">
                <col style="width: 16%">
            </colgroup>
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium">No</th>
                    <th class="px-6 py-4 font-medium">Nama Kelompok</th>
                    <th class="px-6 py-4 font-medium">Desa / Wilayah</th>
                    <th class="px-6 py-4 font-medium">Alamat & Peta</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @foreach ($this->locations() as $item)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-zinc-500 whitespace-nowrap">
                            {{ $this->locations()->firstItem() + $loop->index }}
                        </td>
                        <td class="px-6 py-4 truncate">
                            <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $item->name }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <flux:badge size="sm" color="zinc">{{ $item->village }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 min-w-0">
                            <div class="flex flex-col min-w-0">
                                <span
                                    class="text-sm text-zinc-600 dark:text-zinc-400 truncate">{{ $item->address }}</span>
                                @if ($item->map_link)
                                    <a href="{{ $item->map_link }}" target="_blank"
                                        class="text-xs text-primary hover:underline mt-1 flex items-center gap-1">
                                        <flux:icon.map-pin class="size-3" /> Lihat Peta
                                    </a>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-end whitespace-nowrap">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />
                                <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm"
                                    icon="trash" variant="danger" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Card Mobile --}}
    <div class="grid grid-cols-1 gap-3 md:gap-4 lg:hidden">
        @foreach ($this->locations() as $item)
            <div
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $this->locations()->firstItem() + $loop->index }}
                </span>

                <div class="min-w-0 pr-8 mb-2">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate">{{ $item->name }}</h3>
                </div>

                <div class="mb-3">
                    <flux:badge size="sm" color="zinc">{{ $item->village }}</flux:badge>
                </div>

                <div class="text-sm text-zinc-500 dark:text-zinc-400 mb-2">
                    <p class="mb-1">{{ $item->address }}</p>
                    @if ($item->map_link)
                        <a href="{{ $item->map_link }}" target="_blank"
                            class="text-primary text-xs inline-flex items-center gap-1">
                            <flux:icon.map-pin class="size-3" /> Buka Google Maps
                        </a>
                    @endif
                </div>

                {{-- Footer Action Bar --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm" icon="trash"
                            variant="danger" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State --}}
    @if ($this->locations()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.map class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Data Kosong</h3>
            <p class="text-zinc-500 text-sm">Belum ada data lokasi yang ditambahkan.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->locations()->links() }}
    </div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Lokasi' : 'Tambah Lokasi Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Informasi alamat dan titik peta.</p>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="name" label="Nama Kelompok" placeholder="Contoh: Pulosari" required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Desa /
                        Wilayah</label>
                    <select wire:model="village"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Desa</option>
                        @foreach ($this->getVillages() as $v)
                            <option value="{{ $v }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                <flux:textarea wire:model="address" label="Alamat Lengkap" placeholder="Jl. Raya..." rows="3"
                    required />
                <flux:input wire:model="map_link" label="Link Google Maps"
                    placeholder="https://maps.app.goo.gl/..." />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Lokasi?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled"
                    class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
