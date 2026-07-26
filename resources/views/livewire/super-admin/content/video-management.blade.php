<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Video;

new #[Layout('components.layouts.app')] #[Title('Manajemen Video Pembelajaran')] class extends Component {
    use WithPagination;

    // ==========================================
    // STATE MANAGEMENT
    // ==========================================
    public $title = '';
    public $category = '';
    public $url = '';
    public $description = '';
    public $published_at;
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $search = '';

    // Delete State
    public $deleteId = null;
    public $deleteModalOpen = false;

    // Reset pagination saat search berubah
    public function updatedSearch()
    {
        $this->resetPage();
    }

    // ==========================================
    // DATA QUERY
    // ==========================================
    #[Computed]
    public function videos()
    {
        return Video::query()
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%')->orWhere('category', 'like', '%' . $this->search . '%');
            })
            ->orderBy('published_at', 'desc')
            ->paginate(10);
    }

    // ==========================================
    // ACTIONS
    // ==========================================
    public function create()
    {
        $this->reset(['title', 'category', 'url', 'description', 'editId']);
        $this->published_at = now()->format('Y-m-d');
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $video = Video::findOrFail($id);
        $this->editId = $id;
        $this->title = $video->title;
        $this->category = $video->category;
        $this->url = $video->url;
        $this->description = $video->description;
        $this->published_at = $video->published_at->format('Y-m-d');

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'url' => 'required|url',
            'published_at' => 'required|date',
            'description' => 'nullable|string',
        ]);

        $cleanUrl = trim($this->url);

        Video::updateOrCreate(
            ['id' => $this->editId],
            [
                'title' => $this->title,
                'category' => $this->category,
                'url' => $cleanUrl, // Gunakan variabel yg sudah di-trim
                'published_at' => $this->published_at,
                'description' => $this->description,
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
            Video::find($this->deleteId)->delete();
            Flux::toast(text: 'Video berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 md:gap-6 lg:gap-8">

    {{-- ========================================== --}}
    {{-- HEADER PAGE --}}
    {{-- ========================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Video Pembelajaran</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola video tutorial dan materi pembelajaran.</p>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            <span class="hidden sm:inline">Tambah Video</span>
            <span class="sm:hidden">Tambah</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- FILTER & SEARCH --}}
    {{-- ========================================== --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul video..."
            class="w-full sm:flex-1" />
    </div>

    {{-- ========================================== --}}
    {{-- VIEW 1: TABLE (DESKTOP) --}}
    {{-- ========================================== --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col class="w-[7%] lg:w-[6%]">    {{-- No --}}
                    <col class="w-[33%] lg:w-[32%]">  {{-- Judul Video: kolom utama --}}
                    <col class="w-[24%] lg:w-[14%]">  {{-- Kategori (+ Tanggal Upload saat tablet) --}}
                    <col class="hidden lg:table-column lg:w-[16%]"> {{-- Tanggal Upload: kolom terpisah mulai lg --}}
                    <col class="w-[16%] lg:w-[14%]">  {{-- Link --}}
                    <col class="w-[20%] lg:w-[18%]">  {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium">No</th>
                        <th class="px-6 py-4 font-medium">Judul Video</th>
                        <th class="px-6 py-4 font-medium">Kategori</th>
                        <th class="hidden lg:table-cell px-6 py-4 font-medium">Tanggal Upload</th>
                        <th class="px-6 py-4 font-medium">Link</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->videos as $video)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-zinc-500">
                                {{ $this->videos->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4 min-w-0">
                                <span
                                    class="font-bold text-zinc-900 dark:text-zinc-100 block truncate">{{ $video->title }}</span>
                                <span
                                    class="text-xs text-zinc-500 truncate block max-w-xs">{{ $video->description }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                                {{-- Tanggal Upload ikut tampil di sini saat tablet (kolom terpisah disembunyikan) --}}
                                <div class="lg:hidden text-xs text-zinc-500 mt-1">
                                    {{ $video->published_at->format('d M Y') }}
                                </div>
                            </td>
                            <td class="hidden lg:table-cell px-6 py-4 whitespace-nowrap">
                                {{ $video->published_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ $video->url }}" target="_blank"
                                    class="text-primary hover:underline text-xs flex items-center gap-1">
                                    <flux:icon.video-camera class="size-4" /> Tonton
                                </a>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $video->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $video->id }})" size="sm"
                                        icon="trash" variant="danger" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                Belum ada video yang ditambahkan.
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
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->videos as $video)
            <div class="relative flex flex-col p-4 bg-white dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 shadow-sm">

                {{-- Badge Kategori: pojok kanan atas --}}
                <div class="absolute top-4 right-4">
                    <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                </div>

                {{-- Judul & Deskripsi --}}
                <div class="mb-3 pr-20 min-w-0">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 leading-tight line-clamp-2">
                        {{ $video->title }}
                    </h3>
                    <p class="text-xs text-zinc-400 dark:text-zinc-500 line-clamp-1 mt-1">
                        {{ $video->description }}
                    </p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-1">
                        {{ $video->published_at->format('d M Y') }}
                    </p>
                </div>

                {{-- Link Video --}}
                <div class="text-xs mb-4">
                    <a href="{{ $video->url }}" target="_blank"
                        class="text-primary dark:text-blue-400 flex items-center gap-1 hover:underline">
                        <flux:icon.video-camera class="size-4" /> Buka di Youtube
                    </a>
                </div>

                {{-- Footer Action Bar --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 dark:text-zinc-500 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="edit({{ $video->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button wire:click="confirmDelete({{ $video->id }})" size="sm" icon="trash"
                            variant="danger" />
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
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Video' : 'Tambah Video Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Video akan tampil di halaman Video Pembelajaran.</p>
            </div>

            <flux:input wire:model="title" label="Judul Video" placeholder="Contoh: Teknik Mengajar Cabe Rawit"
                required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Metode Mengajar" required />
                <flux:input wire:model="published_at" label="Tanggal Upload" type="date" required />
            </div>

            <flux:input wire:model="url" label="Link Youtube" placeholder="https://www.youtube.com/watch?v=..."
                required />
            <p class="text-xs text-zinc-500 -mt-4">Bisa menggunakan link biasa (watch) atau link embed.</p>

            <flux:textarea wire:model="description" label="Deskripsi Singkat"
                placeholder="Penjelasan singkat tentang isi video..." />

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- ========================================== --}}
    {{-- MODAL DELETE --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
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
                <flux:button wire:click="destroy" variant="danger">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>
