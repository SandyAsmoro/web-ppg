<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.app')] #[Title('Data Generus')] class extends Component {
    use WithPagination;

    // UI State
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter Table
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

    // METHOD VIEW DETAIL
    public function showDetail($id)
    {
        $this->viewData = Generus::with('location')->findOrFail($id);
        $this->viewModalOpen = true;
    }

    #[Computed]
    public function generus()
    {
        return Generus::query()
            ->with('location')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')->orWhere('parent_name', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterLevel, function ($query) {
                $query->where('level', $this->filterLevel);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
}; ?>

<div class="flex flex-col gap-6">

    {{-- HEADER (Tanpa Tombol Tambah Data) --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Generus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Monitoring data peserta didik (Read Only).</p>
        </div>
        {{-- Tombol Tambah Dihilangkan --}}
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, orang tua..."
            class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterLevel"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Jenjang</option>
                <option value="Caberawit">Caberawit</option>
                <option value="Pra-Remaja">Pra-Remaja</option>
                <option value="Remaja">Remaja</option>
                <option value="Mahasiswa">Mahasiswa</option>
                <option value="Pra-Nikah">Pra-Nikah</option>
            </select>
        </div>
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Lengkap</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Jenjang & Kelamin</th>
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
                                    {{-- Hanya Tombol View --}}
                                    <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                        icon="eye" variant="ghost" title="Lihat Detail" />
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
        @foreach ($this->generus as $item)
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
                        #{{ $this->generus->firstItem() + $loop->index }}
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
                <div class="mt-2">
                    <button wire:click="showDetail({{ $item->id }})"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold transition-colors border rounded-lg text-zinc-600 border-zinc-200 hover:bg-zinc-50 hover:text-zinc-800 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-200">
                        <flux:icon.eye class="size-4" /> Lihat Detail
                    </button>
                </div>

            </div>
        @endforeach
    </div>

    <div class="mt-2">
        {{ $this->generus->links() }}
    </div>

    {{-- MODAL VIEW DETAIL --}}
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
</div>
