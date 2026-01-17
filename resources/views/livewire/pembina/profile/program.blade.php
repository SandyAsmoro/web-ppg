<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Program;
use Illuminate\Support\Number;

new
#[Layout('components.layouts.app')]
#[Title('Daftar Program Kerja')]
class extends Component {
    use WithPagination;

    public $search = '';
    public $filterCategory = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterCategory() { $this->resetPage(); }

    public function getCategories()
    {
        return [
            'Kesekretariatan/Umum', 'Bidang Kurikulum', 'Bidang Penggalangan Dana',
            'Bidang Sarana Prasarana', 'Bidang Tenaga Pendidik', 'Bidang Muda-Mudi',
            'Bidang Olahraga & Seni', 'Bidang Kemandirian', 'Bidang Keputrian',
            'Bidang Bimbingan Konseling', "Bidang Tahfidz Qur'an"
        ];
    }

    public function getMonths()
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
    }

    // Helper: Format Tampilan Jadwal di Tabel
    public function formatSchedule($scheduleData)
    {
        if (empty($scheduleData) || !is_array($scheduleData)) {
            return '-';
        }

        sort($scheduleData);

        if (count($scheduleData) == 12) {
            return 'Rutin (Setiap Bulan)';
        }

        $monthNames = array_map(function($m) {
            return substr($this->getMonths()[$m], 0, 3);
        }, $scheduleData);

        return implode(', ', $monthNames);
    }

    #[Computed]
    public function programs()
    {
        return Program::query()
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('category', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10);
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Program Kerja</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar rencana kegiatan, jadwal, dan alokasi anggaran.</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama kegiatan..." class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterCategory" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Bidang</option>
                @foreach($this->getCategories() as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama Kegiatan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Bidang</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Jadwal & Ket</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Anggaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->programs() as $program)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $program->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $program->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col max-w-sm">
                                    <div class="flex items-start gap-1 text-xs font-semibold text-primary mb-1">
                                        <flux:icon.calendar-days class="size-3 mt-0.5 shrink-0" />
                                        <span class="leading-tight">{{ $this->formatSchedule($program->schedule) }}</span>
                                    </div>
                                    <span class="text-xs text-zinc-500 line-clamp-2">{{ $program->description ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <span class="text-sm font-mono text-zinc-700 dark:text-zinc-300">
                                    Rp {{ number_format($program->budget, 0, ',', '.') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Card Mobile --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->programs() as $program)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="flex justify-between items-start">
                    <flux:badge size="sm" color="zinc">{{ $program->category }}</flux:badge>
                    <span class="text-sm font-mono font-bold text-zinc-700 dark:text-zinc-300">
                        Rp {{ number_format($program->budget, 0, ',', '.') }}
                    </span>
                </div>
                <div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $program->name }}</h3>
                    <div class="flex items-start gap-2 text-xs text-primary mt-1 mb-2 font-medium">
                        <flux:icon.calendar-days class="size-3.5 mt-0.5 shrink-0" />
                        <span>{{ $this->formatSchedule($program->schedule) }}</span>
                    </div>
                    <p class="text-sm text-zinc-500 leading-snug">{{ $program->description }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State --}}
    @if($this->programs()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.briefcase class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada program</h3>
            <p class="text-zinc-500 text-sm">Gunakan kata kunci pencarian lain.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->programs()->links() }}
    </div>
</div>
