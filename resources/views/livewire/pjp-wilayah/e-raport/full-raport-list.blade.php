<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\RaportEntry;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Full Raport')]
class extends Component {
    use WithPagination;

    public string $search       = '';
    public string $filterLevel  = '';
    public string $filterGender = '';

    public function updatedSearch(): void       { $this->resetPage(); }
    public function updatedFilterLevel(): void  { $this->resetPage(); }
    public function updatedFilterGender(): void { $this->resetPage(); }

    /**
     * Daftar generus — hanya jenjang yang didukung cover + raport.
     */
    #[Computed]
    public function generuses()
    {
        $user  = Auth::user();
        $query = Generus::with(['location'])->whereNull('deleted_at');

        // Hanya jenjang yang didukung
        $query->whereIn('level', ['Caberawit', 'Pra-Remaja', 'Remaja']);

        // Scope per role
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
     * ID generus yang sudah punya raport entry berstatus 'selesai'.
     * Dipakai untuk menampilkan badge dan status di tiap baris.
     */
    #[Computed]
    public function completedGenerusIds(): array
    {
        $ids = $this->generuses->pluck('id');
        return RaportEntry::whereIn('generus_id', $ids)
            ->where('status', 'selesai')
            ->pluck('generus_id')
            ->unique()
            ->toArray();
    }

    /** Route download Full Raport per generus. */
    public function fullRaportRoute(int $id): string
    {
        $user = Auth::user();
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.full.pdf', $id),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.full.pdf', $id),
            default                        => route('pjp-wilayah.e-raport.full.pdf', $id),
        };
    }
}; ?>

<div class="flex flex-col gap-6">

    {{-- ── PAGE HEADER ──────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Full Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Unduh Cover + Biodata + Raport dalam satu file PDF per santri.
            </p>
        </div>
    </div>

    {{-- ── INFO BOX ─────────────────────────────────────────────────────────── --}}
    <div class="bg-cyan-50 dark:bg-cyan-900/20
        border border-cyan-200 dark:border-cyan-800 rounded-xl p-4">
        <p class="text-sm text-cyan-700 dark:text-cyan-400 flex items-start gap-2">
            <flux:icon.information-circle class="size-4 shrink-0 mt-0.5" />
            <span>
                Full Raport menggabungkan <strong>Cover Raport</strong>, <strong>Identitas Santri</strong>,
                dan <strong>Raport Hasil Belajar</strong> dalam satu file PDF.
                Santri yang raportnya belum selesai diisi tetap bisa diunduh — bagian raport
                akan dikosongkan secara otomatis.
            </span>
        </p>
    </div>

    {{-- ── FILTER BAR ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row gap-3
        bg-white dark:bg-zinc-900
        p-4 rounded-xl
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
                <flux:select.option value="Pra-Remaja">Pra-Remaja</flux:select.option>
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

    {{-- ── DESKTOP TABLE ────────────────────────────────────────────────────── --}}
    <div class="hidden md:block overflow-hidden rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">

                <colgroup>
                    <col style="width: 5%">  {{-- # --}}
                    <col style="width: 28%"> {{-- Nama Santri --}}
                    <col style="width: 14%"> {{-- Jenjang --}}
                    <col style="width: 18%"> {{-- Kelompok --}}
                    <col style="width: 17%"> {{-- Status Raport --}}
                    <col style="width: 18%"> {{-- Aksi --}}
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
                            Kelompok
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Status Raport
                        </th>
                        <th class="px-4 py-3 text-right text-xs font-semibold
                            text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white dark:bg-zinc-900
                    divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->generuses as $item)
                        @php $raportSelesai = in_array($item->id, $this->completedGenerusIds); @endphp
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
                                    {{ $item->level ?? '-' }}
                                </flux:badge>
                            </td>

                            <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $item->location?->name ?? '-' }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($raportSelesai)
                                    <flux:badge color="green" size="sm" icon="check-circle">
                                        Raport Selesai
                                    </flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">
                                        Belum Ada Raport
                                    </flux:badge>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ $this->fullRaportRoute($item->id) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg
                                        text-xs font-semibold min-h-11
                                        {{ $raportSelesai
                                            ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-400 dark:hover:bg-emerald-900/50'
                                            : 'bg-primary/10 text-primary hover:bg-primary/20 dark:bg-primary/20 dark:hover:bg-primary/30' }}
                                        transition-colors">
                                    <flux:icon.arrow-down-tray class="size-3.5 shrink-0" />
                                    Unduh Full Raport
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="flex flex-col items-center justify-center gap-3
                                    py-16 text-zinc-400 dark:text-zinc-600">
                                    <flux:icon.user-group class="size-12 opacity-40" />
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                        Tidak ada data santri
                                    </p>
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

    {{-- ── MOBILE CARD LIST ─────────────────────────────────────────────────── --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @forelse ($this->generuses as $item)
            @php $raportSelesai = in_array($item->id, $this->completedGenerusIds); @endphp
            <div class="relative flex flex-col p-4
                bg-white dark:bg-zinc-900
                rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

                <div class="absolute top-4 right-4">
                    <flux:badge
                        color="{{ match($item->level) {
                            'Caberawit'  => 'green',
                            'Pra-Remaja' => 'blue',
                            'Remaja'     => 'purple',
                            default      => 'zinc'
                        } }}"
                        size="sm">
                        {{ $item->level ?? '-' }}
                    </flux:badge>
                </div>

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

                <div class="space-y-2 border-t border-zinc-100 dark:border-zinc-800 pt-3 mt-3">
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">Status Raport</span>
                        @if ($raportSelesai)
                            <flux:badge color="green" size="sm">Selesai</flux:badge>
                        @else
                            <flux:badge color="zinc" size="sm">Belum Ada</flux:badge>
                        @endif
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <a href="{{ $this->fullRaportRoute($item->id) }}"
                        target="_blank"
                        class="flex items-center justify-center gap-2 w-full min-h-11 rounded-lg
                            {{ $raportSelesai
                                ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:hover:bg-emerald-900/50 dark:text-emerald-400'
                                : 'bg-primary/10 hover:bg-primary/20 text-primary dark:bg-primary/20 dark:hover:bg-primary/30' }}
                            text-sm font-semibold transition-colors">
                        <flux:icon.arrow-down-tray class="size-4 shrink-0" />
                        Unduh Full Raport
                    </a>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3
                py-12 text-zinc-400 dark:text-zinc-600">
                <flux:icon.user-group class="size-10 opacity-40" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Tidak ada data santri
                </p>
            </div>
        @endforelse

        @if ($this->generuses->hasPages())
            <div class="mt-2">{{ $this->generuses->links() }}</div>
        @endif
    </div>

</div>
