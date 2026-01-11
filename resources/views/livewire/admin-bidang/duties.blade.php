<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\Duty;

new
#[Layout('components.layouts.app')] // Menggunakan Layout Admin Panel
#[Title('Daftar Tugas & Tanggung Jawab')]
class extends Component {

    // State untuk Modal Detail
    public $viewDuty = null;
    public $viewModalOpen = false;

    // Ambil data (Read Only)
    #[Computed]
    public function duties()
    {
        return Duty::orderBy('order', 'asc')->orderBy('created_at', 'asc')->get();
    }

    // Aksi Buka Modal Detail
    public function viewDetails($id)
    {
        $this->viewDuty = Duty::find($id);
        $this->viewModalOpen = true;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Tugas & Tanggung Jawab</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar deskripsi tugas (Jobdesk) untuk setiap bidang.</p>
        </div>
    </div>

    {{-- Grid Card --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach ($this->duties as $duty)
            <div
                wire:click="viewDetails({{ $duty->id }})"
                class="bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col h-full group hover:shadow-md hover:border-primary/50 transition-all duration-300 cursor-pointer"
            >
                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-primary group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                            <flux:icon :name="$duty->icon" class="size-5" />
                        </div>
                        <h3 class="font-bold text-lg text-zinc-800 dark:text-zinc-100 group-hover:text-primary transition-colors">{{ $duty->role }}</h3>
                    </div>
                </div>

                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4 line-clamp-2">
                    {{ $duty->description }}
                </p>

                {{-- Preview List Tugas --}}
                <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3 flex-grow border border-zinc-100 dark:border-zinc-700/50">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-zinc-400 uppercase tracking-wider">Daftar Tugas</span>
                        <span class="text-xs text-primary flex items-center gap-1">
                            Detail <flux:icon.arrow-right class="size-3" />
                        </span>
                    </div>

                    <ul class="space-y-1">
                        @if(!empty($duty->tasks))
                            @foreach(array_slice($duty->tasks, 0, 3) as $task)
                                <li class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                                    <span class="text-primary mt-1">•</span>
                                    <span class="line-clamp-1">{{ $task }}</span>
                                </li>
                            @endforeach
                            @if(count($duty->tasks) > 3)
                                <li class="text-xs text-zinc-400 mt-1 pl-3 font-medium italic">+ {{ count($duty->tasks) - 3 }} tugas lainnya...</li>
                            @endif
                        @else
                            <li class="text-sm text-zinc-400 italic">Belum ada rincian tugas.</li>
                        @endif
                    </ul>
                </div>
            </div>
        @endforeach
    </div>

    {{-- MODAL VIEW DETAIL --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
        @if($viewDuty)
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-primary/10 text-primary rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <flux:icon :name="$viewDuty->icon" class="size-8" />
                </div>
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewDuty->role }}</h2>
                @if($viewDuty->description)
                    <p class="text-sm text-zinc-500 mt-2">{{ $viewDuty->description }}</p>
                @endif
            </div>

            <div class="bg-zinc-50 dark:bg-zinc-800 rounded-xl p-5 max-h-[60vh] overflow-y-auto custom-scrollbar border border-zinc-100 dark:border-zinc-700">
                <h3 class="text-sm font-bold text-zinc-700 dark:text-zinc-200 mb-3 uppercase tracking-wide">Rincian Tugas</h3>
                <ul class="space-y-3">
                    @forelse($viewDuty->tasks as $task)
                        <li class="flex items-start gap-3 text-sm text-zinc-600 dark:text-zinc-300">
                            <flux:icon.check-circle class="size-5 text-primary shrink-0 mt-0.5" />
                            <span class="leading-relaxed">{{ $task }}</span>
                        </li>
                    @empty
                        <li class="text-zinc-400 italic text-center">Tidak ada rincian tugas.</li>
                    @endforelse
                </ul>
            </div>

            <div class="flex justify-end mt-6 pt-4 border-t border-zinc-100 dark:border-zinc-700">
                <flux:button wire:click="$set('viewModalOpen', false)" variant="primary">Tutup</flux:button>
            </div>
        @endif
    </flux:modal>
</div>
