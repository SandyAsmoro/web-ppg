<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.app')] #[Title('Biodata Generus')]
class extends Component {
    use WithPagination;

    public string $search         = '';
    public string $filterLevel    = '';
    public string $filterGender   = '';
    public string $filterLocation = '';

    public function updatedSearch(): void         { $this->resetPage(); }
    public function updatedFilterLevel(): void    { $this->resetPage(); }
    public function updatedFilterGender(): void   { $this->resetPage(); }
    public function updatedFilterLocation(): void { $this->resetPage(); }

    // ─────────────────────────────────────────────────────────
    // COMPUTED
    // ─────────────────────────────────────────────────────────

    #[Computed]
    public function generuses()
    {
        $user  = Auth::user();
        $query = Generus::with(['location'])
            ->whereNull('deleted_at')
            // Tambahkan batasan hanya untuk 3 jenjang ini:
            ->whereIn('level', ['Caberawit', 'Pra-Remaja', 'Remaja']);

        // Scope berdasarkan pjp_level
        if ($user->hasRole('pjp-wilayah')) {
            if ($user->pjp_level === 'kelompok' && $user->location_id) {
                // Kelompok: hanya generus di location yang sama
                $query->where('location_id', $user->location_id);
            } elseif ($user->pjp_level === 'desa' && $user->scope_bidang) {
                // Desa: semua generus yang locationnya berada di desa yang sama
                $query->whereHas('location', fn ($lq) => $lq->where('village', $user->scope_bidang));
            }
        }

        return $query
            ->when($this->search,         fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->filterGender,   fn ($q) => $q->where('gender', $this->filterGender))
            ->when($this->filterLocation, fn ($q) => $q->where('location_id', $this->filterLocation))
            ->when(
                $this->filterLevel && $this->filterLevel !== 'Caberawit',
                fn ($q) => $q->where('level', $this->filterLevel)
            )
            ->when(
                $this->filterLevel === 'Caberawit',
                fn ($q) => $q->where('level', 'Caberawit')
            )
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function locations()
    {
        $user = Auth::user();

        // PJP kelompok & desa tidak perlu filter lokasi (sudah di-scope otomatis)
        if ($user->hasRole('pjp-wilayah') && in_array($user->pjp_level, ['kelompok', 'desa'])) {
            return collect();
        }

        return Location::orderBy('name')->get();
    }

    // ─────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────

    public function biodataDetailRoute(int $id): string
    {
        $user = Auth::user();
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.biodata.detail', $id),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.detail', $id),
            default                        => route('pjp-wilayah.e-raport.biodata.detail', $id),
        };
    }
};
?>

<div class="flex flex-col gap-4 md:gap-6">

    {{-- ════════════════════════════════════════════════════
         PAGE HEADER
    ════════════════════════════════════════════════════ --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Biodata Generus
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                @php $pjpLevel = Auth::user()->hasRole('pjp-wilayah') ? Auth::user()->pjp_level : null; @endphp
                @if ($pjpLevel === 'kelompok')
                    Data identitas santri kelompok Anda
                @elseif ($pjpLevel === 'desa')
                    Data identitas santri desa {{ Auth::user()->scope_bidang }}
                @else
                    Data identitas santri seluruh wilayah
                @endif
            </p>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════
         FILTER / SEARCH BAR
    ════════════════════════════════════════════════════ --}}
    <div x-data="{ filterOpen: false }"
        class="flex flex-col md:flex-row gap-3 md:gap-4
        bg-white dark:bg-zinc-900
        p-4 md:p-6 rounded-xl
        border border-zinc-200 dark:border-zinc-700
        shadow-sm">

        {{-- Search --}}
        <flux:input
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama generus…"
            icon="magnifying-glass"
            class="w-full md:flex-1"
        />

        {{-- ===== TABLET (md–lg): filter digabung dalam 1 trigger, kontrol tetap terpisah di dalam panel ===== --}}
        <div class="relative hidden md:block lg:hidden" @click.outside="filterOpen = false">
            <button type="button" @click="filterOpen = !filterOpen"
                class="w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-200 shadow-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 transition">
                <flux:icon.funnel class="size-4" />
                <span>Filter</span>
                @php
                    $activeFilterCount = collect([$filterLevel, $filterGender, $filterLocation])->filter()->count();
                @endphp
                @if ($activeFilterCount > 0)
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-primary text-white text-xs font-semibold leading-none">
                        {{ $activeFilterCount }}
                    </span>
                @endif
                <flux:icon.chevron-down class="size-4 transition-transform" x-bind:class="filterOpen ? 'rotate-180' : ''" />
            </button>

            <div x-show="filterOpen" x-cloak x-transition.opacity.duration.150ms
                class="absolute right-0 top-full z-30 mt-2 w-80 space-y-4 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 shadow-lg">

                <div class="flex items-center justify-between border-b border-zinc-100 dark:border-zinc-800 pb-2">
                    <h4 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Filter Data</h4>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Kelas</label>
                    <flux:select wire:model.live="filterLevel" class="w-full" placeholder="Semua Kelas">
                        <flux:select.option value="">Semua Kelas</flux:select.option>
                        <flux:select.option value="Caberawit">Caberawit</flux:select.option>
                        <flux:select.option value="Pra-Remaja">Pra-Remaja</flux:select.option>
                        <flux:select.option value="Remaja">Remaja</flux:select.option>
                    </flux:select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Jenis Kelamin</label>
                    <flux:select wire:model.live="filterGender" class="w-full" placeholder="Semua J/K">
                        <flux:select.option value="">Semua J/K</flux:select.option>
                        <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                        <flux:select.option value="Perempuan">Perempuan</flux:select.option>
                    </flux:select>
                </div>

                @if (!(Auth::user()->hasRole('pjp-wilayah') && in_array(Auth::user()->pjp_level, ['kelompok', 'desa'])))
                    <div>
                        <label class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Kelompok</label>
                        <flux:select wire:model.live="filterLocation" class="w-full" placeholder="Semua Kelompok">
                            <flux:select.option value="">Semua Kelompok</flux:select.option>
                            @foreach ($this->locations as $loc)
                                <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                @endif
            </div>
        </div>

        {{-- ===== MOBILE (< md): tetap stacked penuh, semua kontrol langsung terlihat ===== --}}
        <div class="flex flex-col gap-3 w-full md:hidden">
            <flux:select wire:model.live="filterLevel" class="w-full" placeholder="Semua Kelas">
                <flux:select.option value="">Semua Kelas</flux:select.option>
                <flux:select.option value="Caberawit">Caberawit</flux:select.option>
                <flux:select.option value="Pra-Remaja">Pra-Remaja</flux:select.option>
                <flux:select.option value="Remaja">Remaja</flux:select.option>
            </flux:select>

            <flux:select wire:model.live="filterGender" class="w-full" placeholder="Semua J/K">
                <flux:select.option value="">Semua J/K</flux:select.option>
                <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                <flux:select.option value="Perempuan">Perempuan</flux:select.option>
            </flux:select>

            @if (!(Auth::user()->hasRole('pjp-wilayah') && in_array(Auth::user()->pjp_level, ['kelompok', 'desa'])))
                <flux:select wire:model.live="filterLocation" class="w-full" placeholder="Semua Kelompok">
                    <flux:select.option value="">Semua Kelompok</flux:select.option>
                    @foreach ($this->locations as $loc)
                        <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        {{-- ===== DESKTOP (lg ke atas): tetap inline terpisah seperti semula ===== --}}
        <div class="hidden lg:flex lg:flex-row gap-3 lg:gap-4 lg:w-auto">
            <flux:select wire:model.live="filterLevel"
                class="lg:w-40 lg:flex-none"
                placeholder="Semua Kelas">
                <flux:select.option value="">Semua Kelas</flux:select.option>
                <flux:select.option value="Caberawit">Caberawit</flux:select.option>
                <flux:select.option value="Pra-Remaja">Pra-Remaja</flux:select.option>
                <flux:select.option value="Remaja">Remaja</flux:select.option>
                {{-- Opsi Pra-Nikah dan Mahasiswa sudah dihapus --}}
            </flux:select>

            <flux:select wire:model.live="filterGender"
                class="lg:w-36 lg:flex-none"
                placeholder="Semua J/K">
                <flux:select.option value="">Semua J/K</flux:select.option>
                <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                <flux:select.option value="Perempuan">Perempuan</flux:select.option>
            </flux:select>

            {{-- Filter kelompok: hanya tampil untuk role yang tidak di-scope otomatis --}}
            @if (!(Auth::user()->hasRole('pjp-wilayah') && in_array(Auth::user()->pjp_level, ['kelompok', 'desa'])))
                <flux:select wire:model.live="filterLocation"
                    class="lg:w-52 lg:flex-none"
                    placeholder="Semua Kelompok">
                    <flux:select.option value="">Semua Kelompok</flux:select.option>
                    @foreach ($this->locations as $loc)
                        <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════
         TABEL DAFTAR GENERUS
    ════════════════════════════════════════════════════ --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        {{-- ── DESKTOP TABLE (md+) ── --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col style="width: 5%">  {{-- # --}}
                    <col style="width: 28%"> {{-- Nama --}}
                    <col style="width: 12%"> {{-- Kelas --}}
                    <col style="width: 7%">  {{-- J/K --}}
                    <col style="width: 16%"> {{-- Kelompok --}}
                    <col style="width: 12%"> {{-- Masuk TPA --}}
                    <col style="width: 12%"> {{-- Kelengkapan --}}
                    <col style="width: 8%">  {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Nama</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Kelas</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">J/K</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Kelompok</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Masuk TPA</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Kelengkapan</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->generuses as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">

                            <td class="px-4 py-3 text-xs text-zinc-400 dark:text-zinc-500">
                                {{ ($this->generuses->currentPage() - 1) * $this->generuses->perPage() + $loop->iteration }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-8 shrink-0 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden border border-zinc-200 dark:border-zinc-700">
                                        @if ($item->photo)
                                            <img src="{{ Storage::url($item->photo) }}"
                                                 class="w-full h-full object-cover object-top" alt="">
                                        @else
                                            <div class="flex w-full h-full items-center justify-center text-zinc-300 dark:text-zinc-600">
                                                <flux:icon.user class="size-4" />
                                            </div>
                                        @endif
                                    </div>
                                    <span class="font-medium text-sm text-zinc-800 dark:text-zinc-100 truncate">{{ $item->name }}</span>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $item->level === 'Caberawit' && $item->caberawit_level
                                    ? 'Caberawit ' . $item->caberawit_level
                                    : $item->level }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $item->gender === 'Laki-laki'
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                                        : 'bg-pink-50 text-pink-700 dark:bg-pink-900/30 dark:text-pink-400' }}">
                                    {{ $item->gender === 'Laki-laki' ? 'L' : 'P' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $item->location->name ?? '-' }}
                            </td>

                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                @if ($item->joined_tpa_at)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">
                                        {{ \Carbon\Carbon::parse($item->joined_tpa_at)->isoFormat('DD MMM YYYY') }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500 italic">— belum diisi —</span>
                                @endif
                            </td>

                            {{-- Completeness badge --}}
                            <td class="px-4 py-3 whitespace-nowrap">
                                @php
                                    $missing = collect([
                                        !$item->photo           ? 'Foto' : null,
                                        !$item->birth_place     ? 'TTL' : null,
                                        !$item->current_address ? 'Alamat' : null,
                                        !$item->parent_phone    ? 'No. HP' : null,
                                        !$item->joined_tpa_at   ? 'Tgl Masuk' : null,
                                    ])->filter()->values();
                                @endphp
                                @if ($missing->isEmpty())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                        ✅ Lengkap
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400"
                                          title="Belum lengkap: {{ $missing->join(', ') }}">
                                        ⚠️ -{{ $missing->count() }} data
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ $this->biodataDetailRoute($item->id) }}"
                                    wire:navigate
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                           bg-primary/10 text-primary hover:bg-primary/20
                                           dark:bg-primary/20 dark:hover:bg-primary/30
                                           transition-colors">
                                    <flux:icon.eye class="size-3.5 shrink-0" /> Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-14 text-center">
                                <flux:icon.users class="size-10 mx-auto mb-3 opacity-25 text-zinc-400 dark:text-zinc-600" />
                                <p class="text-sm text-zinc-400 dark:text-zinc-500">Tidak ada data generus ditemukan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── MOBILE CARD (< md) ── --}}
        <div class="md:hidden">
            @forelse ($this->generuses as $item)
                <div class="flex items-center gap-3 px-4 py-4 border-b border-zinc-100 dark:border-zinc-800 last:border-0">

                    {{-- Foto avatar --}}
                    <div class="size-10 shrink-0 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden border border-zinc-200 dark:border-zinc-700">
                        @if ($item->photo)
                            <img src="{{ Storage::url($item->photo) }}"
                                 class="w-full h-full object-cover object-top" alt="">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300 dark:text-zinc-600">
                                <flux:icon.user class="size-5" />
                            </div>
                        @endif
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm text-zinc-800 dark:text-zinc-100 truncate">{{ $item->name }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $item->level === 'Caberawit' && $item->caberawit_level
                                ? 'Caberawit ' . $item->caberawit_level
                                : $item->level }}
                            &middot; {{ $item->location->name ?? '-' }}
                        </p>
                        @if ($item->joined_tpa_at)
                            <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5">
                                Masuk: {{ \Carbon\Carbon::parse($item->joined_tpa_at)->isoFormat('DD MMM YYYY') }}
                            </p>
                        @else
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 italic mt-0.5">Tgl masuk belum diisi</p>
                        @endif
                        {{-- Completeness badge mobile --}}
                        @php
                            $missingMobile = collect([
                                !$item->photo           ? 'Foto' : null,
                                !$item->birth_place     ? 'TTL' : null,
                                !$item->current_address ? 'Alamat' : null,
                                !$item->parent_phone    ? 'No. HP' : null,
                                !$item->joined_tpa_at   ? 'Tgl Masuk' : null,
                            ])->filter()->values();
                        @endphp
                        @if ($missingMobile->isEmpty())
                            <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold
                                         bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                ✅ Lengkap
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold
                                         bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400"
                                  title="Belum lengkap: {{ $missingMobile->join(', ') }}">
                                ⚠️ -{{ $missingMobile->count() }} data
                            </span>
                        @endif
                    </div>

                    {{-- Aksi --}}
                    <a href="{{ $this->biodataDetailRoute($item->id) }}"
                        wire:navigate
                        class="shrink-0 inline-flex items-center justify-center gap-1.5
                               px-3 py-2 rounded-lg text-xs font-semibold
                               bg-primary/10 text-primary hover:bg-primary/20
                               dark:bg-primary/20 dark:hover:bg-primary/30
                               transition-colors min-h-11 min-w-11">
                        <flux:icon.eye class="size-3.5 shrink-0" />
                        <span>Detail</span>
                    </a>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center gap-3 py-16">
                    <flux:icon.users class="size-12 opacity-25 text-zinc-400 dark:text-zinc-600" />
                    <p class="text-sm text-zinc-400 dark:text-zinc-500">Tidak ada data generus ditemukan.</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($this->generuses->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100 dark:border-zinc-800">
                {{ $this->generuses->links() }}
            </div>
        @endif
    </div>

</div>
