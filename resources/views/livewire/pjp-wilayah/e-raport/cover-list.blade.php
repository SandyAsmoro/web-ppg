<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\CoverSetting;
use App\Models\Generus;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Cover Raport')]
class extends Component {
    use WithPagination;

    public string $search       = '';
    public string $filterLevel  = '';
    public string $filterGender = '';

    public function updatedSearch(): void       { $this->resetPage(); }
    public function updatedFilterLevel(): void  { $this->resetPage(); }
    public function updatedFilterGender(): void { $this->resetPage(); }

    /**
     * Daftar generus — hanya jenjang Caberawit, Pra Remaja, Remaja.
     */
    #[Computed]
    public function generuses()
    {
        $user  = Auth::user();
        $query = Generus::with(['location'])->whereNull('deleted_at');

        // Batasi ke jenjang yang didukung cover
        $query->whereIn('level', ['Caberawit', 'Pra-Remaja', 'Remaja']);

        // Scope data PJP Wilayah
        if ($user->hasRole('pjp-wilayah')) {
            if ($user->pjp_level === 'kelompok' && $user->location_id) {
                $query->where('location_id', $user->location_id);
            } elseif ($user->pjp_level === 'desa' && $user->scope_bidang) {
                $query->whereHas('location', fn ($q) => $q->where('village', $user->scope_bidang));
            }
        }

        return $query
            ->when($this->search,       fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->filterLevel,  fn ($q) => $q->where('level', $this->filterLevel))
            ->when($this->filterGender, fn ($q) => $q->where('gender', $this->filterGender))
            ->orderBy('name')
            ->paginate(20);
    }

    /**
     * Cek apakah pjp-wilayah (kelompok) sudah mengatur cover.
     */
    #[Computed]
    public function hasCoverSetting(): bool
    {
        $user = Auth::user();
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok' && $user->location_id) {
            return CoverSetting::where('location_id', $user->location_id)->exists();
        }
        return true; // admin/super-admin tidak perlu setup, anggap sudah
    }

    /** Route download PDF per generus. */
    public function coverDownloadRoute(int $id): string
    {
        $user = Auth::user();
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.cover.pdf', $id),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.cover.pdf', $id),
            default                        => route('pjp-wilayah.e-raport.cover.pdf', $id),
        };
    }

    /** Route ke halaman setup/update cover. */
    public function coverSetupRoute(): string
    {
        $user = Auth::user();
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.cover.setup'),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.cover.setup'),
            default                        => route('pjp-wilayah.e-raport.cover.setup'),
        };
    }
}; ?>

<div class="flex flex-col gap-4 md:gap-6">

    {{-- ── PAGE HEADER ──────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Cover Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Unduh cover raport per santri (Caberawit, Pra Remaja, Remaja).
            </p>
        </div>
    </div>

    {{-- ── BANNER PENGATURAN COVER (hanya pjp-wilayah) ───────────────────── --}}
    @role('pjp-wilayah')
        @if (! $this->hasCoverSetting)
            {{-- Belum diatur: banner amber + tombol primer --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4
                bg-amber-50 dark:bg-amber-900/20
                border border-amber-200 dark:border-amber-800 rounded-xl p-4 md:p-6">
                <p class="text-sm text-amber-700 dark:text-amber-400 flex items-start gap-2">
                    <flux:icon.exclamation-triangle class="size-4 shrink-0 mt-0.5" />
                    <span>
                        Cover raport Anda <strong>belum diatur</strong>. PDF yang diunduh akan menggunakan
                        logo dan identitas default sistem. Atur cover terlebih dahulu agar tampilan
                        cover sesuai dengan identitas kelompok Anda.
                    </span>
                </p>
                <flux:button
                    href="{{ $this->coverSetupRoute() }}"
                    variant="primary"
                    icon="sparkles"
                    class="w-full sm:w-auto justify-center shrink-0">
                    Atur Cover Sekarang
                </flux:button>
            </div>
        @else
            {{-- Sudah diatur: banner emerald + tombol perbarui --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4
                bg-emerald-50 dark:bg-emerald-900/20
                border border-emerald-200 dark:border-emerald-800 rounded-xl p-4 md:p-6">
                <p class="text-sm text-emerald-700 dark:text-emerald-400 flex items-start gap-2">
                    <flux:icon.check-circle class="size-4 shrink-0 mt-0.5" />
                    <span>
                        Pengaturan cover sudah tersimpan. Cover PDF yang diunduh akan menggunakan
                        logo dan identitas instansi Anda.
                    </span>
                </p>
                <flux:button
                    href="{{ $this->coverSetupRoute() }}"
                    variant="ghost"
                    icon="cog-6-tooth"
                    class="w-full sm:w-auto justify-center shrink-0">
                    Perbarui Pengaturan Cover
                </flux:button>
            </div>
        @endif
    @endrole

    {{-- ── INFO UMUM ───────────────────────────────────────────────────────── --}}
    <div class="bg-cyan-50 dark:bg-cyan-900/20
        border border-cyan-200 dark:border-cyan-800 rounded-xl p-4 md:p-6">
        <p class="text-sm text-cyan-700 dark:text-cyan-400 flex items-start gap-2">
            <flux:icon.information-circle class="size-4 shrink-0 mt-0.5" />
            <span>
                Klik <strong>Unduh Cover</strong> pada setiap baris untuk mengunduh PDF cover
                raport santri tersebut secara langsung.
            </span>
        </p>
    </div>

    {{-- ── FILTER BAR ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row gap-3
        bg-white dark:bg-zinc-900
        p-4 md:p-6 rounded-xl
        border border-zinc-200 dark:border-zinc-700
        shadow-sm">

        <flux:input
            wire:model.live.debounce.400ms="search"
            placeholder="Cari nama santri..."
            icon="magnifying-glass"
            class="w-full sm:flex-1" />

        <div class="flex gap-3 sm:contents">
            <flux:select
                wire:model.live="filterLevel"
                class="flex-1 sm:w-44 sm:flex-none"
                placeholder="Semua Jenjang">
                <flux:select.option value="">Semua Jenjang</flux:select.option>
                <flux:select.option value="Caberawit">Caberawit</flux:select.option>
                <flux:select.option value="Pra-Remaja">Pra Remaja</flux:select.option>
                <flux:select.option value="Remaja">Remaja</flux:select.option>
            </flux:select>

            <flux:select
                wire:model.live="filterGender"
                class="flex-1 sm:w-40 sm:flex-none"
                placeholder="Semua Gender">
                <flux:select.option value="">Semua Gender</flux:select.option>
                <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                <flux:select.option value="Perempuan">Perempuan</flux:select.option>
            </flux:select>
        </div>
    </div>

    {{-- ── DESKTOP TABLE (md ke atas) ──────────────────────────────────────── --}}
    <div class="hidden md:block overflow-hidden rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">

                <colgroup>
                    <col style="width: 5%">  {{-- # --}}
                    <col style="width: 30%"> {{-- Nama Santri --}}
                    <col style="width: 16%"> {{-- Jenjang --}}
                    <col style="width: 12%"> {{-- Gender --}}
                    <col style="width: 20%"> {{-- Kelompok --}}
                    <col style="width: 17%"> {{-- Aksi --}}
                </colgroup>

                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Nama Santri
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Jenjang
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Gender
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Kelompok
                        </th>
                        <th class="px-4 py-3 text-center text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white dark:bg-zinc-900
                    divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->generuses as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">

                            <td class="px-4 py-3 text-xs text-zinc-400 dark:text-zinc-500">
                                {{ ($this->generuses->currentPage() - 1) * $this->generuses->perPage() + $loop->iteration }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-8 shrink-0 rounded-full
                                        bg-primary/10 flex items-center justify-center
                                        text-xs font-bold text-primary">
                                        {{ strtoupper(substr($item->name, 0, 2)) }}
                                    </div>
                                    <span class="font-medium text-sm text-zinc-800 dark:text-zinc-100 truncate">
                                        {{ $item->name }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <flux:badge
                                    color="{{ match($item->level) {
                                        'Caberawit'  => 'green',
                                        'Pra-Remaja' => 'blue',
                                        'Remaja'     => 'purple',
                                        default      => 'zinc'
                                    } }}"
                                    size="sm">
                                    {{ $item->level === 'Caberawit' && $item->caberawit_level
                                        ? $item->level . ' - ' . $item->caberawit_level
                                        : ($item->level ?? '-') }}
                                </flux:badge>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $item->gender === 'Laki-laki'
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                                        : 'bg-pink-50 text-pink-700 dark:bg-pink-900/30 dark:text-pink-400' }}">
                                    {{ $item->gender }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $item->location?->name ?? '-' }}
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <a href="{{ $this->coverDownloadRoute($item->id) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg
                                        text-xs font-semibold min-h-11
                                        bg-primary/10 text-primary hover:bg-primary/20
                                        dark:bg-primary/20 dark:hover:bg-primary/30
                                        transition-colors">
                                    <flux:icon.arrow-down-tray class="size-3.5 shrink-0" />
                                    Unduh Cover
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="flex flex-col items-center justify-center gap-3
                                    py-16 text-zinc-400 dark:text-zinc-600">
                                    <flux:icon.user-group class="size-12 opacity-40" />
                                    <div class="text-center">
                                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                            Tidak ada data santri
                                        </p>
                                        <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">
                                            Coba ubah filter pencarian Anda.
                                        </p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->generuses->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100 dark:border-zinc-800
                bg-white dark:bg-zinc-900">
                {{ $this->generuses->links() }}
            </div>
        @endif
    </div>

    {{-- ── MOBILE CARD LIST (di bawah md) ──────────────────────────────────── --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->generuses as $item)
            <div class="relative flex flex-col p-4
                bg-white dark:bg-zinc-900
                rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

                {{-- Badge jenjang --}}
                <div class="absolute top-4 right-4">
                    <flux:badge
                        color="{{ match($item->level) {
                            'Caberawit'  => 'green',
                            'Pra-Remaja' => 'blue',
                            'Remaja'     => 'purple',
                            default      => 'zinc'
                        } }}"
                        size="sm">
                        {{ $item->level === 'Caberawit' && $item->caberawit_level
                            ? $item->level . ' - ' . $item->caberawit_level
                            : ($item->level ?? '-') }}
                    </flux:badge>
                </div>

                {{-- Header: Avatar + Nama --}}
                <div class="flex items-center gap-3 pr-24">
                    <div class="size-10 shrink-0 rounded-full
                        bg-primary/10 flex items-center justify-center
                        text-sm font-bold text-primary">
                        {{ strtoupper(substr($item->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-sm text-zinc-800 dark:text-zinc-100 truncate">
                            {{ $item->name }}
                        </p>
                        <p class="text-xs text-zinc-400 dark:text-zinc-500 truncate mt-0.5">
                            {{ $item->location?->name ?? '-' }}
                        </p>
                    </div>
                </div>

                {{-- Data rows --}}
                <div class="space-y-2 border-t border-zinc-100 dark:border-zinc-800 pt-3 mt-3">
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Gender</span>
                        <span class="font-medium text-xs text-zinc-700 dark:text-zinc-300 text-right">
                            {{ $item->gender }}
                        </span>
                    </div>
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Kelompok</span>
                        <span class="font-medium text-xs text-zinc-700 dark:text-zinc-300 text-right truncate">
                            {{ $item->location?->name ?? '-' }}
                        </span>
                    </div>
                </div>

                {{-- Tombol Unduh Cover — touch-safe min-h-11 --}}
                <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <a href="{{ $this->coverDownloadRoute($item->id) }}"
                        target="_blank"
                        class="flex items-center justify-center gap-2 w-full min-h-11 rounded-lg
                            bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                            text-primary text-sm font-semibold
                            transition-colors
                            dark:bg-primary/20 dark:hover:bg-primary/30">
                        <flux:icon.arrow-down-tray class="size-4 shrink-0" />
                        Unduh Cover
                    </a>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3
                py-12 text-zinc-400 dark:text-zinc-600">
                <flux:icon.user-group class="size-10 opacity-40" />
                <div class="text-center px-4">
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        Tidak ada data santri
                    </p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">
                        Coba ubah filter pencarian Anda.
                    </p>
                </div>
            </div>
        @endforelse

        @if ($this->generuses->hasPages())
            <div class="mt-2">{{ $this->generuses->links() }}</div>
        @endif
    </div>

</div>
