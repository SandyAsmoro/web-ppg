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

    // Reset pagination saat search/filter berubah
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
            ->paginate(10);
    }

    private function formatYoutubeUrl($url)
    {
        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([^"&?\/\s]{11})/', $url, $matches);

        if (isset($matches[1])) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        return $url;
    }

    // Actions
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
        $this->date = $video->date instanceof \DateTime ? $video->date->format('Y-m-d') : $video->date;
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

        $embedUrl = $this->formatYoutubeUrl($this->url);

        ActivityVideo::updateOrCreate(
            ['id' => $this->editId],
            [
                'title' => $this->title,
                'url' => $embedUrl,
                'date' => $this->date,
                'category' => Str::title($this->category),
            ],
        );

        Flux::toast(text: $this->editId ? 'Video berhasil diperbarui.' : 'Video baru berhasil ditambahkan.', heading: 'Sukses', variant: 'success');

        $this->modalOpen = false;
    }

    // Delete Logic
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

    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function setFilterCategory($cat)
    {
        $this->filterCategory = $this->filterCategory === $cat ? '' : $cat;
    }
}; ?>

<div class="flex flex-col gap-6">

    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Video Kegiatan</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola video shorts YouTube untuk halaman kegiatan.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Video
        </flux:button>
    </div>

    {{-- Search & Filter --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul video..."
            class="w-full md:w-80" />
    </div>

    {{-- Filter Horizontal --}}
    @if ($this->existingCategories->isNotEmpty())
        <div class="relative">
            <div class="flex overflow-x-auto flex-nowrap gap-3 pb-2 no-scrollbar mask-linear-fade">
                <button wire:click="setFilterCategory('')"
                    class="px-4 py-1.5 rounded-full text-sm font-medium transition-all duration-200 whitespace-nowrap border
                    {{ $filterCategory === ''
                        ? 'bg-zinc-800 text-white border-zinc-800 dark:bg-zinc-100 dark:text-zinc-900'
                        : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-400 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-400' }}">
                    Semua
                </button>

                @foreach ($this->existingCategories as $cat)
                    <button wire:click="setFilterCategory('{{ $cat }}')"
                        class="px-4 py-1.5 rounded-full text-sm font-medium transition-all duration-200 whitespace-nowrap border
                        {{ $filterCategory === $cat
                            ? 'bg-zinc-800 text-white border-zinc-800 dark:bg-zinc-100 dark:text-zinc-900'
                            : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-400 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-400' }}">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
            <div
                class="absolute right-0 top-0 h-full w-8 bg-gradient-to-l from-zinc-50 to-transparent dark:from-zinc-950 pointer-events-none md:hidden">
            </div>
        </div>
    @endif

    {{-- Table Desktop --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Video
                            Info</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Kategori</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Tanggal</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->videos() as $video)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->videos()->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="h-16 w-9 shrink-0 bg-black rounded overflow-hidden border border-zinc-200">
                                        <iframe src="{{ $video->url }}" class="w-full h-full pointer-events-none"
                                            tabindex="-1"></iframe>
                                    </div>
                                    <div class="flex flex-col max-w-xs">
                                        <span
                                            class="text-sm font-medium text-zinc-900 dark:text-zinc-100 line-clamp-2">{{ $video->title }}</span>
                                        <a href="{{ $video->url }}" target="_blank"
                                            class="text-xs text-blue-500 hover:underline truncate">{{ $video->url }}</a>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                    <span>{{ \Carbon\Carbon::parse($video->date)->format('d M Y') }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $video->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $video->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Card Mobile --}}
    <div class="md:hidden grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach ($this->videos() as $video)
            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="w-full aspect-[16/9] bg-black rounded-lg overflow-hidden relative">
                    <div
                        class="absolute top-2 left-2 z-10 bg-black/60 text-white text-xs font-bold px-2 py-1 rounded backdrop-blur-sm">
                        #{{ $this->videos()->firstItem() + $loop->index }}
                    </div>

                    <iframe src="{{ $video->url }}" class="w-full h-full absolute top-0 left-0"
                        allowfullscreen></iframe>
                </div>
                <div class="flex justify-between items-start">
                    <h3 class="text-sm font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2">{{ $video->title }}
                    </h3>
                    <flux:badge size="xs" color="zinc">{{ $video->category }}</flux:badge>
                </div>
                <div class="text-xs text-zinc-500">
                    <span>{{ \Carbon\Carbon::parse($video->date)->format('d M Y') }}</span>
                </div>
                <div class="flex gap-2 mt-auto pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="edit({{ $video->id }})"
                        class="flex-1 py-2 bg-zinc-100 text-zinc-700 rounded-lg text-xs font-bold">Edit</button>
                    <button wire:click="confirmDelete({{ $video->id }})"
                        class="flex-1 py-2 bg-red-50 text-red-600 rounded-lg text-xs font-bold">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State --}}
    @if ($this->videos()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.video-camera class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada video</h3>
            <p class="text-zinc-500 text-sm">Coba ubah filter atau tambahkan video baru.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->videos()->links() }}
    </div>

    {{-- Modal Form (Create/Edit) --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Video' : 'Tambah Video Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Video akan tampil di halaman Video Kegiatan.</p>
            </div>

            <flux:input wire:model="title" label="Judul Video" placeholder="Contoh: Kegiatan Outbound 2024" required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Input Kategori Manual dengan Datalist --}}
                <div>
                    <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Pengajian"
                        list="category-suggestions" required />
                    <datalist id="category-suggestions">
                        @foreach ($this->existingCategories as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>
                </div>

                <flux:input type="date" wire:model="date" label="Tanggal Kegiatan" required />
            </div>

            <flux:input wire:model="url" label="Link YouTube" placeholder="https://youtube.com/shorts/..." required />
            <p class="text-xs text-zinc-500 -mt-4">Bisa menggunakan link shorts, watch, atau embed.</p>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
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
                <flux:button wire:click="cancelDelete" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled"
                    class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
