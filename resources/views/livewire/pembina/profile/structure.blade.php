<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Structure;
use Illuminate\Support\Facades\Storage;

new
#[Layout('components.layouts.app')] // Menggunakan Layout Admin
#[Title('Daftar Struktur Pengurus')]
class extends Component {
    use WithPagination;

    public $search = '';

    // Reset pagination saat melakukan pencarian
    public function updatedSearch()
    {
        $this->resetPage();
    }

    // Query Data (Read Only)
    #[Computed]
    public function members()
    {
        return Structure::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('role', 'like', '%' . $this->search . '%')
                      ->orWhere('group', 'like', '%' . $this->search . '%');
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Struktur Pengurus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar pengurus, jabatan, dan kontak yang terdaftar.</p>
        </div>
        {{-- Tombol Tambah Dihapus --}}
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live="search" icon="magnifying-glass" placeholder="Cari nama atau jabatan..." class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABEL (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">Nama Lengkap</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">Kontak</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">Jabatan & Kelompok</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">Kategori</th>
                        {{-- Kolom Aksi Dihapus --}}
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->members() as $member)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700">
                                        <img class="h-full w-full object-cover" src="{{ $member->photo_url }}" alt="{{ $member->name }}">
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $member->name }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.phone class="size-4 text-zinc-400" />
                                    {{-- Link WhatsApp agar bisa diklik --}}
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $member->whatsapp)) }}" target="_blank" class="hover:text-primary hover:underline transition">
                                        {{ $member->whatsapp }}
                                    </a>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $member->role }}</span>
                                    <span class="text-xs text-zinc-500">{{ $member->group }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (Mobile) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->members() as $member)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-4">
                {{-- Header Card --}}
                <div class="flex items-start gap-4 border-b border-zinc-100 dark:border-zinc-800 pb-3">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700">
                        <img class="h-full w-full object-cover" src="{{ $member->photo_url }}" alt="{{ $member->name }}">
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $member->name }}</h3>
                        <div class="flex items-center gap-2 mt-1">
                            <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                        </div>
                    </div>
                </div>

                {{-- Body Card --}}
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="flex flex-col">
                        <span class="text-xs text-zinc-400 mb-0.5">Jabatan</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $member->role }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-xs text-zinc-400 mb-0.5">Kelompok</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $member->group }}</span>
                    </div>
                    <div class="flex flex-col col-span-2">
                        <span class="text-xs text-zinc-400 mb-0.5">WhatsApp</span>
                        <div class="flex items-center gap-1.5 text-zinc-600 dark:text-zinc-400">
                            <flux:icon.phone class="size-3.5" />
                            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $member->whatsapp)) }}" target="_blank" class="hover:text-primary hover:underline">
                                {{ $member->whatsapp }}
                            </a>
                        </div>
                    </div>
                </div>
                {{-- Actions Dihapus --}}
            </div>
        @endforeach
    </div>

    {{-- State Kosong --}}
    @if($this->members()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <div class="flex flex-col items-center justify-center gap-3">
                <div class="bg-zinc-100 dark:bg-zinc-800 p-3 rounded-full">
                    <flux:icon.users class="size-8 text-zinc-400" />
                </div>
                <div>
                    <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada data pengurus</h3>
                    <p class="text-zinc-500 dark:text-zinc-400 text-sm">Gunakan kata kunci pencarian lain.</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $this->members()->links() }}
    </div>
</div>
