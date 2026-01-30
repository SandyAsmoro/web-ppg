<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Document;
use Illuminate\Support\Facades\Auth;
use Flux\Flux;

new #[Layout('components.layouts.app')] #[Title('Data Dokumen')] class extends Component {
    use WithPagination;

    // Filter State
    public $search = '';
    public $filterCategory = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterCategory() { $this->resetPage(); }

    public function getCategories()
    {
        return ['Kesekretariatan/Umum', 'Bidang Kurikulum', 'Bidang Penggalangan Dana', 'Bidang Sarana Prasarana', 'Bidang Tenaga Pendidik', 'Bidang Muda-Mudi', 'Bidang Olahraga & Seni', 'Bidang Kemandirian', 'Bidang Keputrian', 'Bidang Bimbingan Konseling', "Bidang Tahfidz Qur'an"];
    }

    // Helper Size
    private function formatSize($bytes)
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' bytes';
    }

    #[Computed]
    public function documents()
    {
        // Query Read Only (Melihat Semua Data)
        return Document::query()
            ->with('uploader')
            ->when($this->search, function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Dokumen & File</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Monitoring seluruh dokumen organisasi (View & Download Only).
            </p>
        </div>
        {{-- Tombol Upload Dihilangkan untuk Pembina --}}
    </div>

    {{-- Filter --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama dokumen..."
            class="w-full md:w-80" />

        <div class="w-full md:w-48">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Kategori</option>
                @foreach ($this->getCategories() as $cat)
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama Dokumen</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Info File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Pengunggah</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->documents() as $doc)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->documents()->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $doc->title }}</span>
                                    <span class="text-xs text-zinc-500">{{ $doc->category }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="uppercase px-2 py-0.5 rounded bg-zinc-100 text-[10px] font-bold text-zinc-600 border border-zinc-200">{{ $doc->file_type }}</span>
                                    <span class="text-xs text-zinc-500">{{ $doc->file_size }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $doc->uploader->name }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold
                                    {{ $doc->status === 'published' ? 'bg-green-100 text-green-700' : ($doc->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-blue-100 text-blue-700') }}">
                                    {{ ucfirst($doc->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    {{-- HANYA TOMBOL DOWNLOAD --}}
                                    <flux:button href="{{ route('download.file', $doc->id) }}" target="_blank" size="sm" icon="arrow-down-tray" variant="ghost" title="Download" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.document-minus class="size-8 text-zinc-300" />
                                    <p>Tidak ada dokumen ditemukan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Card Mobile --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->documents() as $doc)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-2">
                        <span class="bg-zinc-100 dark:bg-zinc-800 text-zinc-500 text-[10px] font-bold px-2 py-1 rounded">
                            #{{ $this->documents()->firstItem() + $loop->index }}
                        </span>
                        <span class="text-[10px] font-bold uppercase bg-zinc-100 px-2 py-1 rounded">
                            {{ $doc->category }}
                        </span>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-1 rounded
                        {{ $doc->status === 'published' ? 'bg-green-100 text-green-700' : ($doc->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-blue-100 text-blue-700') }}">
                        {{ ucfirst($doc->status) }}
                    </span>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $doc->title }}</h3>
                    <div class="flex flex-col mt-1 text-xs text-zinc-500">
                        <div class="flex items-center gap-2">
                            <span class="uppercase">{{ $doc->file_type }}</span>
                            <span>•</span>
                            <span>{{ $doc->file_size }}</span>
                        </div>
                        <span class="mt-1 text-[10px]">Oleh: {{ $doc->uploader->name }}</span>
                    </div>
                </div>

                {{-- Action Mobile: Hanya Download --}}
                <div class="flex gap-2 mt-2 pt-3 border-t border-zinc-100">
                    <a href="{{ route('download.file', $doc->id) }}" target="_blank"
                        class="w-full flex justify-center items-center gap-2 py-2 bg-zinc-100 rounded text-xs font-bold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                        <flux:icon.arrow-down-tray class="size-4" /> Unduh
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->documents()->links() }}</div>
</div>
