<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Status Pengisian Raport')] class extends Component {
    use WithPagination;

    public $jenjangFilter = '';
    public $semesterFilter = '';
    public $statusFilter = '';
    public $search = '';
    public $deleteEntryId = null;
    public $deleteEntryModalOpen = false;
    public $filterVillage = '';
    public $filterLocation = '';

    // Tab aktif: 'entries' (riwayat sedang-diisi/selesai) atau 'belum-diisi'
    // (generus caberawit/pra-remaja/remaja yang belum punya progres sama sekali).
    public $activeTab = 'entries';

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
    }

    public function updatedSearch()
    {
        $this->resetPage();
        $this->resetPage('belumDiisiPage');
    }

    public function updatedFilterVillage()
    {
        $this->filterLocation = '';
        $this->resetPage();
        $this->resetPage('belumDiisiPage');
    }

    public function updatedFilterLocation()
    {
        $this->resetPage();
        $this->resetPage('belumDiisiPage');
    }

    public function updatedJenjangFilter()
    {
        $this->resetPage();
        $this->resetPage('belumDiisiPage');
    }

    public function updatedSemesterFilter()
    {
        $this->resetPage();
        $this->resetPage('belumDiisiPage');
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    #[Computed]
    public function villages()
    {
        return Location::select('village')
            ->distinct()
            ->whereNotNull('village')
            ->where('village', '!=', 'Pondok Pesantren') // Sesuaikan dengan referensi
            ->orderBy('village')
            ->pluck('village');
    }

    #[Computed]
    public function filterLocationsOption()
    {
        if (empty($this->filterVillage)) {
            return [];
        }

        return Location::where('village', $this->filterVillage)
            ->where('name', '!=', 'Pondok Pesantren') // Sesuaikan dengan referensi
            ->orderBy('name')
            ->get();
    }

    // Statistik total — query langsung, tidak bergantung pada pagination
    #[Computed]
    public function stats()
    {
        $base = RaportEntry::query()->when($this->jenjangFilter, fn($q) => $q->whereHas('template', fn($tq) => $tq->where('jenjang', $this->jenjangFilter)))->when($this->semesterFilter, fn($q) => $q->whereHas('template', fn($tq) => $tq->where('semester', $this->semesterFilter)))->when($this->search, fn($q) => $q->whereHas('generus', fn($gq) => $gq->where('name', 'like', "%{$this->search}%")))->when($this->filterVillage, fn($q) => $q->whereHas('location', fn($lq) => $lq->where('village', $this->filterVillage)))->when($this->filterLocation, fn($q) => $q->where('location_id', $this->filterLocation));

        return [
            'belum-diisi' => $this->countBelumDiisi(),

            // PERBAIKAN: Gunakan distinct berdasarkan generus_id agar 1 orang yang
            // punya 2 raport tidak dihitung ganda di kotak statistik.
            'sedang-diisi' => (clone $base)->where('status', 'sedang-diisi')->distinct()->count('generus_id'),

            'selesai' => (clone $base)->where('status', 'selesai')->distinct()->count('generus_id'),
        ];
    }

    public function mount(): void
    {
        $user = Auth::user();

        // Validasi Akses:
        // 1. Jika bukan super-admin
        // 2. ATAU jika role-nya admin-bidang TAPI scope_bidang-nya bukan 'kurikulum'
        if (!$user->hasRole('super-admin')) {
            if (!$user->hasRole('admin-bidang') || $user->scope_bidang !== 'Kurikulum') {
                abort(403, 'Anda tidak memiliki akses ke halaman ini.');
            }
        }
    }

    // ── HELPER: mapping jenjang template → kondisi query generus ────────────
    // Pola sama persis dengan pjp-wilayah.e-raport.raport-list, supaya konsisten.
    private function applyJenjangFilter($query, string $jenjang)
    {
        return match ($jenjang) {
            'CB-PAUD' => $query->where('level', 'Caberawit')->where('caberawit_level', 'PAUD'),
            'CB-A' => $query->where('level', 'Caberawit')->where('caberawit_level', 'A'),
            'CB-B' => $query->where('level', 'Caberawit')->where('caberawit_level', 'B'),
            'CB-C' => $query->where('level', 'Caberawit')->where('caberawit_level', 'C'),
            'PRA-RMJ' => $query->where('level', 'Pra-Remaja'),
            'RMJ' => $query->where('level', 'Remaja'),
            default => $query->where('level', $jenjang),
        };
    }

    // ── HELPER: query dasar generus caberawit/pra-remaja/remaja yang BELUM
    // punya entry berstatus sedang-diisi/selesai (baik yang entry-nya masih
    // 'belum-diisi' maupun yang belum punya baris raport_entries sama sekali).
    //
    // Catatan penting: pengecualian generus hanya berdasarkan STATUS entry
    // (sedang-diisi/selesai), bukan berdasarkan template/semester tertentu.
    // Jadi kalau satu jenjang punya beberapa template aktif dengan semester
    // berbeda (mis. CB-PAUD semester 2 & semester 4), begitu generus sudah
    // punya progres pada salah satu template tersebut, dia tetap dianggap
    // "sudah" — tidak dihitung ganda per template/semester.
    private function belumDiisiGenerusQuery()
    {
        $sudahDiisiQuery = RaportEntry::select('generus_id')
            ->whereIn('status', ['sedang-diisi', 'selesai'])
            ->when($this->semesterFilter, function ($q) {
                $q->whereHas('template', function ($tq) {
                    $tq->where('semester', $this->semesterFilter);
                });
            });

        return Generus::query()
            ->whereIn('level', ['Caberawit', 'Pra-Remaja', 'Remaja'])
            ->when($this->jenjangFilter, fn($q) => $this->applyJenjangFilter($q, $this->jenjangFilter))
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            // Tambahan Filter Lokasi
            ->when($this->filterVillage, fn($q) => $q->whereHas('location', fn($lq) => $lq->where('village', $this->filterVillage)))
            ->when($this->filterLocation, fn($q) => $q->where('location_id', $this->filterLocation))
            ->whereNotIn('id', $sudahDiisiQuery);
    }

    private function countBelumDiisi(): int
    {
        return $this->belumDiisiGenerusQuery()->count();
    }

    // Daftar generus "belum diisi" untuk ditampilkan di tab terpisah.
    #[Computed]
    public function belumDiisiGenerus()
    {
        return $this->belumDiisiGenerusQuery()
            ->with('location')
            ->orderBy('name')
            ->paginate(15, ['*'], 'belumDiisiPage');
    }

    // Label jenjang generus untuk ditampilkan di tab "Belum Diisi" —
    // cukup nama jenjang, tanpa info semester (semester template tidak
    // relevan karena generus ini belum terikat ke satu template tertentu).
    public function getGenerusJenjangLabel($generus): string
    {
        if ($generus->level === 'Caberawit') {
            return trim('Caberawit ' . ($generus->caberawit_level ?? ''));
        }

        return $generus->level;
    }

    #[Computed]
    public function entries()
    {
        return RaportEntry::query()
            ->with('template', 'generus', 'pjp', 'location')
            ->when($this->jenjangFilter, fn($q) => $q->whereHas('template', fn($tq) => $tq->where('jenjang', $this->jenjangFilter)))
            ->when($this->semesterFilter, fn($q) => $q->whereHas('template', fn($tq) => $tq->where('semester', $this->semesterFilter)))
            // Tab "Riwayat" fokus ke entry yang sudah ada progresnya. Entry
            // yang statusnya masih 'belum-diisi' (baris sudah dibuat tapi
            // kosong) tetap dihitung sebagai "belum diisi" di tab sebelah,
            // jadi tidak perlu tampil di sini kecuali memang dicari eksplisit.
            ->when(
                $this->statusFilter,
                fn($q) => $q->where('status', $this->statusFilter),
                fn($q) => $q->whereIn('status', ['sedang-diisi', 'selesai']),
            )
            ->when($this->search, fn($q) => $q->whereHas('generus', fn($gq) => $gq->where('name', 'like', "%{$this->search}%")))
            // Tambahan Filter Lokasi
            ->when($this->filterVillage, fn($q) => $q->whereHas('location', fn($lq) => $lq->where('village', $this->filterVillage)))
            ->when($this->filterLocation, fn($q) => $q->where('location_id', $this->filterLocation))
            ->orderBy('updated_at', 'desc')
            ->paginate(15);
    }

    public function getStatusColor($status)
    {
        return match ($status) {
            'selesai' => 'green',
            'sedang-diisi' => 'amber',
            'belum-diisi' => 'gray',
            default => 'gray',
        };
    }

    public function getStatusIcon($status)
    {
        return match ($status) {
            'selesai' => '✅ Selesai',
            'sedang-diisi' => '🔄 Sedang Diisi',
            'belum-diisi' => '⏳ Belum Diisi',
            default => 'Unknown',
        };
    }

    // Tambahkan methods
    public function confirmDeleteEntry($entryId)
    {
        $this->deleteEntryId = $entryId;
        $this->deleteEntryModalOpen = true;
    }

    public function deleteEntry()
    {
        $user = Auth::user();
        $entry = RaportEntry::findOrFail($this->deleteEntryId);

        // Double-check otorisasi di server
        if (!$user->hasRole('super-admin') && !$user->hasRole('admin-bidang')) {
            abort(403);
        }

        // Raport dari tahun ajaran nonaktif (atau data legacy) tidak boleh dihapus.
        try {
            app(\App\Services\ERaport\AcademicCalendarService::class)->assertEntryEditable($entry);
        } catch (\App\Exceptions\ERaport\AcademicCalendarException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
            $this->deleteEntryModalOpen = false;
            return;
        }

        $entry->delete();

        $this->dispatch('notify', type: 'success', message: 'Data raport generus berhasil dihapus');
        $this->deleteEntryModalOpen = false;
        $this->deleteEntryId = null;
    }

    public function cancelDeleteEntry()
    {
        $this->deleteEntryModalOpen = false;
        $this->deleteEntryId = null;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Status Pengisian Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Monitor progress pengisian raport oleh PJP Wilayah di bidang Anda.
            </p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col sm:flex-row flex-wrap gap-3 sm:gap-4
        bg-white dark:bg-zinc-900 p-4 rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">

        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama generus..."
            class="w-full sm:flex-1 min-w-[200px]" />

        {{-- Filter Desa --}}
        <flux:select wire:model.live="filterVillage" placeholder="Semua Desa" class="w-full sm:w-40">
            <option value="">Semua Desa</option>
            @foreach ($this->villages as $village)
                <option value="{{ $village }}">{{ $village }}</option>
            @endforeach
        </flux:select>

        {{-- Filter Kelompok (Disabled otomatis jika Desa belum dipilih) --}}
        <flux:select wire:model.live="filterLocation" placeholder="Semua Kelompok" class="w-full sm:w-40"
            :disabled="empty($filterVillage)">
            <option value="">Semua Kelompok</option>
            @foreach ($this->filterLocationsOption as $loc)
                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
            @endforeach
        </flux:select>

        {{-- Filter Atribut Raport --}}
        <flux:select wire:model.live="jenjangFilter" placeholder="Semua Jenjang" class="w-full sm:w-40">
            <option value="">Semua Jenjang</option>
            <option value="CB-PAUD">CB-PAUD</option>
            <option value="CB-A">CB-A</option>
            <option value="CB-B">CB-B</option>
            <option value="CB-C">CB-C</option>
            <option value="PRA-RMJ">PRA-RMJ</option>
            <option value="RMJ">RMJ</option>
        </flux:select>

        <flux:select wire:model.live="semesterFilter" placeholder="Semua Semester" class="w-full sm:w-40">
            <option value="">Semua Semester</option>
            @for ($i = 1; $i <= 6; $i++)
                <option value="{{ $i }}">Semester {{ $i }}</option>
            @endfor
        </flux:select>

        @if ($activeTab === 'entries')
            <flux:select wire:model.live="statusFilter" placeholder="Semua Status" class="w-full sm:w-40">
                <option value="">Semua Status</option>
                <option value="sedang-diisi">Sedang Diisi</option>
                <option value="selesai">Selesai</option>
            </flux:select>
        @endif
    </div>

    {{-- STATISTICS — dihitung dari total data, bukan hanya halaman aktif --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <button type="button" wire:click="setTab('belum-diisi')"
            class="text-left bg-white dark:bg-zinc-900 border rounded-xl p-4 shadow-sm transition-colors
                {{ $activeTab === 'belum-diisi' ? 'border-zinc-400 dark:border-zinc-500 ring-1 ring-zinc-300 dark:ring-zinc-600' : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Belum Diisi</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $this->stats['belum-diisi'] }}</p>
                </div>
                <span class="text-3xl">⏳</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('entries')"
            class="text-left bg-white dark:bg-zinc-900 border rounded-xl p-4 shadow-sm transition-colors
                {{ $activeTab === 'entries' ? 'border-zinc-400 dark:border-zinc-500 ring-1 ring-zinc-300 dark:ring-zinc-600' : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Sedang Diisi</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $this->stats['sedang-diisi'] }}
                    </p>
                </div>
                <span class="text-3xl">🔄</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('entries')"
            class="text-left bg-white dark:bg-zinc-900 border rounded-xl p-4 shadow-sm transition-colors
                {{ $activeTab === 'entries' ? 'border-zinc-400 dark:border-zinc-500 ring-1 ring-zinc-300 dark:ring-zinc-600' : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Selesai</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $this->stats['selesai'] }}</p>
                </div>
                <span class="text-3xl">✅</span>
            </div>
        </button>
    </div>

    {{-- TAB SWITCHER --}}
    <div class="flex gap-1 border-b border-zinc-200 dark:border-zinc-700">
        <button type="button" wire:click="setTab('entries')"
            class="min-h-11 px-4 text-sm font-semibold border-b-2 -mb-px transition-colors
                {{ $activeTab === 'entries'
                    ? 'border-primary text-primary'
                    : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300' }}">
            Riwayat Pengisian
        </button>
        <button type="button" wire:click="setTab('belum-diisi')"
            class="min-h-11 px-4 text-sm font-semibold border-b-2 -mb-px transition-colors
                {{ $activeTab === 'belum-diisi'
                    ? 'border-primary text-primary'
                    : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300' }}">
            Belum Diisi ({{ $this->stats['belum-diisi'] }})
        </button>
    </div>

    @if ($activeTab === 'entries')
    {{-- TABLE (Desktop only) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col style="width: 32%"> {{-- Nama Generus: kolom utama, paling lebar --}}
                    <col style="width: 16%"> {{-- Jenjang --}}
                    <col style="width: 18%"> {{-- PJP Pengisi --}}
                    <col style="width: 14%"> {{-- Status --}}
                    <col style="width: 12%"> {{-- Diperbarui --}}
                    <col style="width: 8%">  {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                    <tr>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Nama Generus</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Jenjang</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">PJP Pengisi</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Status</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Diperbarui</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->entries as $entry)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-900 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $entry->generus->name }}</td>
                            <td class="px-6 py-4 truncate">{{ $entry->template->jenjang }} - Sem.
                                {{ $entry->template->semester }}</td>
                            <td class="px-6 py-4 text-sm truncate">{{ $entry->pjp->name ?? '-' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge :color="$this->getStatusColor($entry->status)">
                                    {{ $this->getStatusIcon($entry->status) }}
                                </flux:badge>
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-500 whitespace-nowrap">
                                {{ $entry->updated_at->format('d-m-Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <flux:button
                                    :href="auth()->user()->hasRole('super-admin')
                                                                            ? route('admin.e-raport.entry.detail', $entry->id)
                                                                            : route('bidang.e-raport.entry.detail', $entry->id)"
                                    {{-- :href="route('pjp-wilayah.e-raport.detail', $entry->id)" --}} size="sm" icon="eye" variant="ghost"
                                    title="Lihat Detail Raport" wire:navigate />

                                <flux:button wire:click="confirmDeleteEntry({{ $entry->id }})" size="sm"
                                    icon="trash" variant="ghost" class="text-red-600" title="Hapus Data Raport" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-zinc-500">
                                Tidak ada data raport ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD LIST (Mobile only) --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->entries as $entry)
            <div class="rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 shadow-sm">
                {{-- Nama + Status --}}
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                            {{ $entry->generus->name }}
                        </p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 truncate">
                            {{ $entry->template->jenjang }} - Sem. {{ $entry->template->semester }}
                        </p>
                    </div>
                    <flux:badge :color="$this->getStatusColor($entry->status)" class="shrink-0">
                        {{ $this->getStatusIcon($entry->status) }}
                    </flux:badge>
                </div>

                {{-- Detail rows --}}
                <div class="space-y-2 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">PJP Pengisi</span>
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300 text-right truncate">
                            {{ $entry->pjp->name ?? '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Diperbarui</span>
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300 text-right">
                            {{ $entry->updated_at->format('d-m-Y H:i') }}
                        </span>
                    </div>
                </div>

                {{-- Actions — touch-safe min-h-11 (44px) --}}
                <div class="flex gap-2 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <a href="{{ auth()->user()->hasRole('super-admin')
                            ? route('admin.e-raport.entry.detail', $entry->id)
                            : route('bidang.e-raport.entry.detail', $entry->id) }}"
                        wire:navigate
                        class="flex-1 min-h-11 rounded-lg
                            bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                            text-primary text-xs font-semibold
                            flex items-center justify-center gap-1.5 transition-colors
                            dark:bg-primary/20 dark:hover:bg-primary/30">
                        <flux:icon.eye class="size-3.5 shrink-0" /> Detail
                    </a>
                    <button wire:click="confirmDeleteEntry({{ $entry->id }})"
                        class="flex-1 min-h-11 rounded-lg
                            bg-red-50 hover:bg-red-100 active:bg-red-200
                            text-red-600 text-xs font-semibold
                            flex items-center justify-center gap-1.5 transition-colors
                            dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                        <flux:icon.trash class="size-3.5 shrink-0" /> Hapus
                    </button>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3 py-16 text-zinc-400 dark:text-zinc-600">
                <flux:icon.inbox class="size-12 opacity-40" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Tidak ada data raport ditemukan.
                </p>
            </div>
        @endforelse
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->entries->links() }}
    </div>
    @else
    {{-- TAB: BELUM DIISI — daftar generus caberawit/pra-remaja/remaja yang
         belum punya progres (tidak berbasis raport_entries, karena generus
         ini memang belum punya baris entry sama sekali). --}}

    {{-- TABLE (Desktop only) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col style="width: 40%"> {{-- Nama Generus: kolom utama, paling lebar --}}
                    <col style="width: 20%"> {{-- Jenjang --}}
                    <col style="width: 25%"> {{-- Lokasi --}}
                    <col style="width: 15%"> {{-- Status --}}
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                    <tr>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Nama Generus</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Jenjang</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Lokasi</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->belumDiisiGenerus as $generus)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-900 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $generus->name }}</td>
                            <td class="px-6 py-4 truncate">{{ $this->getGenerusJenjangLabel($generus) }}</td>
                            <td class="px-6 py-4 truncate">{{ $generus->location->name ?? '-' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge color="gray">⏳ Belum Diisi</flux:badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-zinc-500">
                                Semua generus pada jenjang ini sudah punya progres pengisian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD LIST (Mobile only) --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->belumDiisiGenerus as $generus)
            <div class="rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                            {{ $generus->name }}
                        </p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 truncate">
                            {{ $this->getGenerusJenjangLabel($generus) }}
                        </p>
                    </div>
                    <flux:badge color="gray" class="shrink-0">⏳ Belum Diisi</flux:badge>
                </div>

                <div class="space-y-2 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Lokasi</span>
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300 text-right truncate">
                            {{ $generus->location->name ?? '-' }}
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3 py-16 text-zinc-400 dark:text-zinc-600">
                <flux:icon.inbox class="size-12 opacity-40" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Semua generus pada jenjang ini sudah punya progres pengisian.
                </p>
            </div>
        @endforelse
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->belumDiisiGenerus->links() }}
    </div>
    @endif

    {{-- MODAL DELETE ENTRY --}}
    <flux:modal wire:model="deleteEntryModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white">Hapus Data Raport Generus?</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Semua nilai yang sudah diisi oleh PJP untuk generus ini akan terhapus permanen.
                    Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="cancelDeleteEntry()" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="deleteEntry()" variant="danger">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
