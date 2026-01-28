<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\ActivityVideo;
use Illuminate\Support\Str;

new #[Layout('components.layouts.app')] #[Title('Manajemen Video Kegiatan (Shorts)')] class extends Component {
    use WithPagination;

    // State Form
    public $title = '';
    public $url = '';
    public $date = '';
    public $category = '';
    public $editId = null;

    // State Filter & UI
    public $search = '';
    public $filterCategory = '';
    public $modalOpen = false;

    // State Delete
    public $deleteId = null;
    public $deleteModalOpen = false;

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterCategory()
    {
        $this->resetPage();
    }

    #[Computed]
    public function existingCategories()
    {
        return ActivityVideo::select('category')->distinct()->whereNotNull('category')->orderBy('category', 'asc')->pluck('category');
    }

    #[Computed]
    public function videos()
    {
        return ActivityVideo::query()
            ->when($this->search, function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('date', 'desc')
            ->paginate(10); // Menyesuaikan layout list, pagination 10
    }

    public function create()
    {
        $this->reset(['title', 'url', 'date', 'category', 'editId']);
        $this->date = now()->format('Y-m-d');
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $video = ActivityVideo::findOrFail($id);
        $this->editId = $id;
        $this->title = $video->title;
        $this->url = $video->url;
        $this->date = $video->date->format('Y-m-d');
        $this->category = $video->category;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url',
            'date' => 'required|date',
            'category' => 'required|string|max:100',
        ]);

        $cleanUrl = $this->url;
        if (Str::contains($cleanUrl, '/shorts/')) {
            $cleanUrl = Str::replace('/shorts/', '/embed/', $cleanUrl);
        }

        ActivityVideo::updateOrCreate(
            ['id' => $this->editId],
            [
                'title' => $this->title,
                'url' => $cleanUrl, // Gunakan URL yang sudah dibersihkan
                'date' => $this->date,
                'category' => $this->category,
            ],
        );

        Flux::toast(text: $this->editId ? 'Video berhasil diperbarui.' : 'Video berhasil ditambahkan.', variant: 'success');
        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        if ($this->deleteId) {
            ActivityVideo::find($this->deleteId)->delete();
            Flux::toast(text: 'Video berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- ========================================== --}}
    {{-- HEADER PAGE --}}
    {{-- ========================================== --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Video Kegiatan (Shorts)</flux:heading>
            <flux:subheading>Koleksi video pendek dokumentasi kegiatan.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Video</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- FILTER & SEARCH --}}
    {{-- ========================================== --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul video..."
            class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Kategori</option>
                @foreach ($this->existingCategories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- VIEW 1: TABLE (DESKTOP) --}}
    {{-- ========================================== --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
                        <th class="px-6 py-4 font-medium">Judul Video</th>
                        <th class="px-6 py-4 font-medium">Kategori</th>
                        <th class="px-6 py-4 font-medium">Tanggal</th>
                        <th class="px-6 py-4 font-medium">Link</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->videos as $video)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->videos->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-zinc-900 dark:text-zinc-100">{{ $video->title }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ $video->date->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <a href="{{ $video->url }}" target="_blank"
                                    class="text-primary hover:underline text-xs flex items-center gap-1">
                                    <flux:icon.link class="size-3" /> Buka Link
                                </a>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $video->id }})" size="sm"
                                        icon="pencil-square" variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600" />
                                    <flux:button wire:click="confirmDelete({{ $video->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                Belum ada video kegiatan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- VIEW 2: CARD (MOBILE) --}}
    {{-- ========================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:hidden">
        @foreach ($this->videos as $video)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $this->videos->firstItem() + $loop->index }}
                </span>

                <div class="mb-3 pr-8">
                    <h3 class="font-bold text-lg text-zinc-900 dark:text-white leading-tight mb-1">
                        {{ $video->title }}
                    </h3>
                    <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                </div>

                <div class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">
                    <div class="flex items-center gap-2 mb-2 text-xs">
                        <flux:icon.calendar-days class="size-3.5" />
                        <span>{{ $video->date->format('d M Y') }}</span>
                    </div>
                    <a href="{{ $video->url }}" target="_blank"
                        class="text-primary text-xs flex items-center gap-1 hover:underline">
                        <flux:icon.link class="size-3.5" /> Buka Tautan
                    </a>
                </div>

                {{-- Footer Action Bar --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-3">
                        <button wire:click="edit({{ $video->id }})" class="text-zinc-500 hover:text-blue-600">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>
                        <button wire:click="confirmDelete({{ $video->id }})"
                            class="text-red-500 hover:text-red-600">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->videos->links() }}
    </div>

    {{-- ========================================== --}}
    {{-- MODAL FORM --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Video' : 'Tambah Video Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Video ini akan masuk ke koleksi dokumentasi kegiatan.</p>
            </div>

            <flux:input wire:model="title" label="Judul Video" placeholder="Contoh: Highlight Outbound 2024" required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Muda-mudi" required />
                <flux:input wire:model="date" label="Tanggal Kegiatan" type="date" required />
            </div>

            <flux:input wire:model="url" label="Link Video" placeholder="https://youtube.com/shorts/..." required />
            <p class="text-xs text-zinc-500 -mt-4">Bisa menggunakan link shorts, watch, atau embed.</p>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- ========================================== --}}
    {{-- MODAL DELETE --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Video?</h3>
                    <p class="text-sm text-zinc-500">Data tidak dapat dikembalikan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>
