<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Status Pengisian Raport')] class extends Component {
    use WithPagination;

    public $jenjangFilter = '';
    public $semesterFilter = '';
    public $statusFilter = '';
    public $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    #[Computed]
    public function entries()
    {
        $user = Auth::user();

        return RaportEntry::query()
            ->with('template', 'generus', 'pjp', 'location')
            ->when($this->jenjangFilter, fn($q) =>
                $q->whereHas('template', fn($tq) => $tq->where('jenjang', $this->jenjangFilter))
            )
            ->when($this->semesterFilter, fn($q) =>
                $q->whereHas('template', fn($tq) => $tq->where('semester', $this->semesterFilter))
            )
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->search, fn($q) =>
                $q->whereHas('generus', fn($gq) => $gq->where('name', 'like', "%{$this->search}%"))
            )
            ->orderBy('updated_at', 'desc')
            ->paginate(15);
    }

    public function getStatusColor($status)
    {
        return match($status) {
            'selesai' => 'green',
            'sedang-diisi' => 'amber',
            'belum-diisi' => 'gray',
            default => 'gray'
        };
    }

    public function getStatusIcon($status)
    {
        return match($status) {
            'selesai' => '✅ Selesai',
            'sedang-diisi' => '🔄 Sedang Diisi',
            'belum-diisi' => '⏳ Belum Diisi',
            default => 'Unknown'
        };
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
    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4
        bg-white dark:bg-zinc-900 p-4 rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama generus..." class="w-full sm:flex-1" />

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

        <flux:select wire:model.live="statusFilter" placeholder="Semua Status" class="w-full sm:w-40">
            <option value="">Semua Status</option>
            <option value="belum-diisi">Belum Diisi</option>
            <option value="sedang-diisi">Sedang Diisi</option>
            <option value="selesai">Selesai</option>
        </flux:select>
    </div>

    {{-- STATISTICS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @php
            $stats = [
                'belum-diisi' => $this->entries->filter(fn($e) => $e->status === 'belum-diisi')->count(),
                'sedang-diisi' => $this->entries->filter(fn($e) => $e->status === 'sedang-diisi')->count(),
                'selesai' => $this->entries->filter(fn($e) => $e->status === 'selesai')->count(),
            ];
        @endphp

        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Belum Diisi</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $stats['belum-diisi'] }}</p>
                </div>
                <span class="text-3xl">⏳</span>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Sedang Diisi</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $stats['sedang-diisi'] }}</p>
                </div>
                <span class="text-3xl">🔄</span>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Selesai</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $stats['selesai'] }}</p>
                </div>
                <span class="text-3xl">✅</span>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                    <tr>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Nama Generus</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Jenjang</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">PJP Pengisi</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Status</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->entries as $entry)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-900 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $entry->generus->name }}</td>
                            <td class="px-6 py-4">{{ $entry->template->jenjang }} - Sem. {{ $entry->template->semester }}</td>
                            <td class="px-6 py-4 text-sm">{{ $entry->pjp->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <flux:badge :color="$this->getStatusColor($entry->status)">
                                    {{ $this->getStatusIcon($entry->status) }}
                                </flux:badge>
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-500">
                                {{ $entry->updated_at->format('d-m-Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-zinc-500">
                                Tidak ada data raport ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->entries->links() }}
    </div>
</div>
