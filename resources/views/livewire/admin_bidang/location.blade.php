<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Location;

new #[Layout('components.layouts.app')] #[Title('Daftar Lokasi & Kelompok')] class extends Component {
    use WithPagination;

    // Filter State
    public $search = '';
    public $filterVillage = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterVillage() { $this->resetPage(); }

    // Daftar Desa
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
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Lokasi</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar data kelompok binaan dan peta lokasi.</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kelompok..." class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterVillage" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Desa / Wilayah</option>
                @foreach ($this->getVillages() as $v)
                    <option value="{{ $v }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Table Desktop --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama Kelompok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Desa / Wilayah</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Alamat & Peta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->locations() as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $item->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $item->village }}</flux:badge>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col max-w-sm">
                                    <span class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-2">{{ $item->address }}</span>
                                    @if ($item->map_link)
                                        <a href="{{ $item->map_link }}" target="_blank" class="text-xs text-primary hover:underline mt-1 flex items-center gap-1">
                                            <flux:icon.map-pin class="size-3" /> Lihat Peta
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Card Mobile --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->locations() as $item)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="flex justify-between items-start">
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $item->name }}</h3>
                    <flux:badge size="sm" color="zinc">{{ $item->village }}</flux:badge>
                </div>
                <div class="text-sm text-zinc-500">
                    <p>{{ $item->address }}</p>
                    @if ($item->map_link)
                        <a href="{{ $item->map_link }}" target="_blank" class="text-primary text-xs mt-2 inline-flex items-center gap-1">
                            <flux:icon.map-pin class="size-3" /> Buka Maps
                        </a>
                    @endif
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
</div>
