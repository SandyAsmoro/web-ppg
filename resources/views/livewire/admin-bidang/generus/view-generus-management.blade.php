<?php

use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenerusExport;

new #[Layout('components.layouts.app')] #[Title('Data Generus')] class extends Component {
    use WithPagination;

    // UI State
    public $viewModalOpen = false;
    public $viewId = null;

    // Filter Table
    public $search = '';
    public $filterLevel = '';
    public $filterVillage = '';
    public $filterLocation = '';

    // --- LIFECYCLE HOOKS FOR FILTER ---
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterLevel()
    {
        $this->resetPage();
    }
    public function updatedFilterVillage()
    {
        $this->filterLocation = ''; // Reset kelompok saat desa berubah
        $this->resetPage();
    }
    public function updatedFilterLocation()
    {
        $this->resetPage();
    }

    // --- ACTIONS ---

    // 1. Export Excel
    public function export()
    {
        $timestamp = date('Y-m-d_H-i');

        return Excel::download(new GenerusExport($this->search, $this->filterLevel, $this->filterVillage, $this->filterLocation, Auth::user()), "data_generus_{$timestamp}.xlsx");
    }

    public function openViewModal($id)
    {
        $this->viewId = $id;
        $this->viewModalOpen = true;
    }

    #[On('echo:generus-channel,.generus.created')]
    #[On('echo:generus-channel,.generus.updated')]
    #[On('echo:generus-channel,.generus.deleted')]
    public function refreshDataOnGenerusMutation()
    {
        // $this->viewData sekarang memanggil fungsi #[Computed] di atas
        // Jika modal terbuka, TAPI datanya sudah null (karena dihapus), maka tutup modalnya.
        if ($this->viewModalOpen && !$this->viewData) {
            $this->viewModalOpen = false;
            $this->viewId = null;
            $this->dispatch('notify', type: 'info', title: 'Informasi', message: 'Data ini baru saja dihapus oleh admin lain.');
        }

        $this->resetPage();
    }

    // 2. View Detail
    public function showDetail($id)
    {
        $this->viewData = Generus::with('location')->findOrFail($id);
        $this->viewModalOpen = true;
    }

    // --- COMPUTED PROPERTIES (Untuk Dropdown Filter) ---

    #[Computed]
    public function viewData()
    {
        if (!$this->viewId) {
            return null;
        }

        // Menggunakan find() biasa, akan me-return null jika data tidak ada,
        // sehingga tidak akan menyebabkan error 404.
        return Generus::find($this->viewId);
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')->distinct()->where('village', '!=', 'Pondok Pesantren')->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function filterLocationsOption()
    {
        if (empty($this->filterVillage)) {
            return [];
        }

        return Location::where('village', $this->filterVillage)->where('name', '!=', 'Pondok Pesantren')->orderBy('name')->get();
    }

    // --- MAIN QUERY ---

    #[Computed]
    public function generus()
    {
        return Generus::query()
            ->with('location')
            // 1. Filter Search
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')->orWhere('parent_name', 'like', '%' . $this->search . '%');
                });
            })
            // 2. Filter Level
            ->when($this->filterLevel, function ($query) {
                if (str_contains($this->filterLevel, 'Caberawit:')) {
                    $levelPart = explode(':', $this->filterLevel)[1];
                    $query->where('level', 'Caberawit')->where('caberawit_level', $levelPart);
                } else {
                    $query->where('level', $this->filterLevel);
                }
            })
            // 3. Filter Desa
            ->when($this->filterVillage, function ($query) {
                $query->whereHas('location', function ($q) {
                    $q->where('village', $this->filterVillage);
                });
            })
            // 4. Filter Kelompok
            ->when($this->filterLocation, function ($query) {
                $query->where('location_id', $this->filterLocation);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Data Generus</flux:heading>
            <flux:subheading>Monitoring data generus Kediri Barat.</flux:subheading>
        </div>

        {{-- BUTTON GROUP (HANYA EXPORT) --}}
        <div class="flex flex-row gap-2 w-full md:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 md:flex-none justify-center">
                Export Excel
            </flux:button>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama, orang tua..." class="w-full md:w-80" />

        {{-- Wrapper Dropdown (Flex Layout) --}}
        <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto">

            {{-- Filter Desa --}}
            <div class="w-full md:w-56">
                <select wire:model.live="filterVillage"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">Semua Desa</option>
                    @foreach ($this->villages as $village)
                        <option value="{{ $village }}">{{ $village }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Kelompok --}}
            <div class="w-full md:w-56">
                <select wire:model.live="filterLocation"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm disabled:bg-zinc-100 disabled:text-zinc-500"
                    @if (empty($filterVillage)) disabled @endif>
                    <option value="">Semua Kelompok</option>
                    @foreach ($this->filterLocationsOption as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Jenjang --}}
            <div class="w-full md:w-56">
                <select wire:model.live="filterLevel"
                    class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">Semua Jenjang</option>
                    <optgroup label="Caberawit">
                        <option value="Caberawit">Semua Caberawit</option>
                        <option value="Caberawit:PAUD">Caberawit - PAUD</option>
                        <option value="Caberawit:A">Caberawit - Kelas A</option>
                        <option value="Caberawit:B">Caberawit - Kelas B</option>
                        <option value="Caberawit:C">Caberawit - Kelas C</option>
                    </optgroup>
                    <optgroup label="Lainnya">
                        <option value="Pra-Remaja">Pra-Remaja</option>
                        <option value="Remaja">Remaja</option>
                        <option value="Pra-Nikah">Pra-Nikah</option>
                        <option value="Mahasiswa">Mahasiswa</option>
                    </optgroup>
                </select>
            </div>
        </div>
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
                        <th class="px-6 py-4 font-medium">Nama Lengkap</th>
                        <th class="px-6 py-4 font-medium">Jenjang & Gender</th>
                        <th class="px-6 py-4 font-medium">Lahir</th>
                        <th class="px-6 py-4 font-medium">Orang Tua & Kontak</th>
                        <th class="px-6 py-4 font-medium">Lokasi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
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
                                    <div class="flex items-center gap-2">
                                        <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                        @if ($item->level === 'Caberawit')
                                            <span
                                                class="text-xs text-zinc-500">({{ $item->caberawit_level ?? '-' }})</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                                        @if ($item->is_gun)
                                            <flux:badge size="xs" color="amber">GUN</flux:badge>
                                        @endif
                                        @if ($item->is_tahfidz)
                                            <flux:badge size="xs" color="green">Tahfidz</flux:badge>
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
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    {{-- HANYA TOMBOL VIEW --}}
                                    <flux:button wire:click="showDetail({{ $item->id }})" size="sm"
                                        icon="eye" variant="ghost" title="Lihat Detail"
                                        class="text-zinc-500 hover:text-blue-600" />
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
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">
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
                                    @if ($item->level === 'Caberawit')
                                        <span class="ml-1">({{ $item->caberawit_level ?? '-' }})</span>
                                    @endif
                                </span>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->generus->firstItem() + $loop->index }}
                    </span>
                </div>
                {{-- Badges --}}
                @if ($item->is_gun || $item->is_tahfidz)
                    <div class="flex flex-wrap gap-2 mt-3">
                        @if ($item->is_gun)
                            <flux:badge size="xs" color="amber" icon="star" variant="solid">GUN
                            </flux:badge>
                        @endif
                        @if ($item->is_tahfidz)
                            <flux:badge size="xs" color="green" icon="book-open" variant="solid">Tahfidz
                            </flux:badge>
                        @endif
                    </div>
                @endif
                <hr class="border-dashed border-zinc-200 dark:border-zinc-700 my-4">
                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm mb-3">
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                            {{ $item->birth_place }}
                        </div>
                        <div class="text-[10px] text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate text-xs">
                            {{ $item->location->name ?? '-' }}
                        </div>
                        <div class="text-[10px] text-zinc-500 truncate">
                            {{ $item->location->village ?? '' }}
                        </div>
                    </div>
                    <div class="col-span-2">
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Orang Tua &
                            Kontak</div>
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                                    {{ $item->parent_name }}</div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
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
                </div>
                {{-- Footer Action Bar (Hanya View) --}}
                <div
                    class="mt-auto flex items-center justify-center border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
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
        @if ($this->viewData)
            <div class="flex flex-col h-full">
                {{-- 1. Header: Foto, Nama, Jenjang Utama --}}
                <div class="flex items-start gap-5 pb-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200 shadow-sm">
                        @if ($this->viewData->photo)
                            <img src="{{ Storage::url($this->viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 space-y-1">
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white leading-tight">
                            {{ $this->viewData->name }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Badge Gender --}}
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $this->viewData->gender }}
                            </span>

                            {{-- Badge Level --}}
                            <flux:badge color="zinc">{{ $this->viewData->level }}</flux:badge>

                            {{-- Badge Caberawit (Jika Ada) --}}
                            @if ($this->viewData->level === 'Caberawit' && $this->viewData->caberawit_level)
                                <flux:badge color="teal">Kelas: {{ $this->viewData->caberawit_level }}</flux:badge>
                            @endif
                        </div>

                        {{-- Status Khusus --}}
                        <div class="flex gap-2 mt-1">
                            @if ($this->viewData->is_gun)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                    <flux:icon.star class="size-3 mr-1" variant="solid" /> GUN
                                </span>
                            @endif
                            @if ($this->viewData->is_tahfidz)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                    <flux:icon.book-open class="size-3 mr-1" variant="solid" /> Tahfidz
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 2. Content Scrollable --}}
                <div class="flex-1 overflow-y-auto py-6 space-y-8">

                    {{-- Section A: Informasi Dasar & Lokasi --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Tempat & Tanggal Lahir
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ $this->viewData->birth_place ?? '-' }},
                                {{ $this->viewData->birth_date ? \Carbon\Carbon::parse($this->viewData->birth_date)->format('d F Y') : '-' }}
                            </p>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Lokasi Sambung
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ $this->viewData->location->name ?? '-' }}
                            </p>
                            <p class="text-xs text-zinc-500">
                                Desa {{ $this->viewData->location->village ?? '-' }}
                            </p>
                        </div>
                    </div>

                    {{-- Section B: Kontak & Keluarga --}}
                    <div>
                        <h4
                            class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-zinc-100 mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                            <flux:icon.users class="size-4 text-zinc-400" /> Kontak & Keluarga
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Nama Orang Tua / Wali
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ $this->viewData->parent_name }}
                                </p>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Orang Tua
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.phone class="size-3 text-zinc-400" />
                                    {{ $this->viewData->parent_phone ?? '-' }}
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Pribadi (Generus)
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.chat-bubble-left-ellipsis class="size-3 text-primary" />
                                    {{ $this->viewData->whatsapp ?? '-' }}
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Alamat Tempat Tinggal
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ $this->viewData->current_address ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Section C: Data Akademik (Khusus Mahasiswa) --}}
                    @if ($this->viewData->level === 'Mahasiswa')
                        <div
                            class="bg-zinc-50 dark:bg-zinc-800/50 rounded-xl p-4 border border-zinc-100 dark:border-zinc-700">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-primary mb-4">
                                <flux:icon.academic-cap class="size-4" /> Data Akademik & Domisili
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                                {{-- Kolom Kiri --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Universitas
                                        </span>
                                        <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->university }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Jurusan & Semester
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->major }} <span class="text-zinc-400">•</span> Semester
                                            {{ $this->viewData->semester }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Kelompok Asal
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $this->viewData->origin_group }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Kolom Kanan --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Alamat Domisili Sekarang
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200 leading-relaxed">
                                            {{ $this->viewData->current_address }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Status Tempat Tinggal
                                        </span>
                                        <div class="flex flex-col gap-1">
                                            <flux:badge size="sm" color="zinc">
                                                Tinggal bersama: {{ $this->viewData->living_with }}
                                            </flux:badge>

                                            @if ($this->viewData->living_with === 'Kost' && $this->viewData->boarding_owner_whatsapp)
                                                <span class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                                    <flux:icon.phone class="size-3" /> WA Pemilik:
                                                    {{ $this->viewData->boarding_owner_whatsapp }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                {{-- 3. Footer --}}
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

</div>
