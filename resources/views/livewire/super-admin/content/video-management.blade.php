<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Video;

new #[Layout('components.layouts.app')] #[Title('Manajemen Video Pembelajaran')] class extends Component {
    use WithPagination;

    // Form State
    public $title = '';
    public $category = '';
    public $url = '';
    public $description = '';
    public $published_at;
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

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

    // Fungsi categories() DIHAPUS karena tidak lagi dipakai

    // Actions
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
            'category' => 'required|string|max:100', // Validasi string biasa
            'url' => 'required|url',
            'description' => 'nullable|string',
            'published_at' => 'required|date',
        ]);

        // Helper: Convert Youtube Watch Link to Embed Link
        $cleanUrl = $this->url;
        if (str_contains($cleanUrl, 'watch?v=')) {
            $cleanUrl = str_replace('watch?v=', 'embed/', $cleanUrl);
            $cleanUrl = explode('&', $cleanUrl)[0];
        } elseif (str_contains($cleanUrl, 'youtu.be/')) {
            $cleanUrl = str_replace('youtu.be/', 'www.youtube.com/embed/', $cleanUrl);
        }

        Video::updateOrCreate(
            ['id' => $this->editId],
            [
                'title' => $this->title,
                'category' => $this->category,
                'url' => $cleanUrl,
                'description' => $this->description,
                'published_at' => $this->published_at,
            ],
        );

        Flux::toast(text: $this->editId ? 'Video berhasil diperbarui.' : 'Video baru berhasil ditambahkan.', heading: 'Sukses', variant: 'success');

        $this->modalOpen = false;
    }

    public function delete($id)
    {
        Video::destroy($id);
        Flux::toast(text: 'Video berhasil dihapus.', variant: 'success');
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Video</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola konten video tutorial dan pembelajaran.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Video
        </flux:button>
    </div>

    {{-- Filter & Search --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live="search" icon="magnifying-glass" placeholder="Cari judul atau kategori..."
            class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABLE (Desktop) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Video Preview</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Judul & Deskripsi</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Kategori</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Tanggal</th>
                        <th
                            class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->videos() as $video)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->videos()->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 w-40">
                                <div
                                    class="aspect-video w-32 rounded-lg overflow-hidden bg-black border border-zinc-200">
                                    <iframe src="{{ $video->url }}" class="w-full h-full pointer-events-none"
                                        frameborder="0"></iframe>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col max-w-xs">
                                    <span
                                        class="text-sm font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2">{{ $video->title }}</span>
                                    <span
                                        class="text-xs text-zinc-500 line-clamp-2 mt-1">{{ $video->description ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $video->published_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $video->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="delete({{ $video->id }})" size="sm" icon="trash"
                                        variant="ghost"
                                        class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (Mobile) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->videos() as $video)
            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-4">
                <div class="aspect-video w-full rounded-lg overflow-hidden bg-black relative">
                    <div
                        class="absolute top-2 left-2 z-10 bg-black/60 text-white text-xs font-bold px-2 py-1 rounded backdrop-blur-sm">
                        #{{ $this->videos()->firstItem() + $loop->index }}
                    </div>

                    <iframe src="{{ $video->url }}" class="w-full h-full absolute top-0 left-0" frameborder="0"
                        allowfullscreen></iframe>
                </div>

                <div>
                    <div class="flex justify-between items-start mb-2">
                        <flux:badge size="sm" color="zinc">{{ $video->category }}</flux:badge>
                        <span class="text-xs text-zinc-500">{{ $video->published_at->format('d M Y') }}</span>
                    </div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $video->title }}</h3>
                    <p class="text-sm text-zinc-500 mt-1 line-clamp-2">{{ $video->description }}</p>
                </div>

                <div class="flex gap-3 mt-2 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                    <button wire:click="edit({{ $video->id }})"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 text-sm font-medium rounded-lg transition-colors">
                        <flux:icon.pencil-square class="size-4" /> Edit
                    </button>
                    <button wire:click="delete({{ $video->id }})"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400 text-sm font-medium rounded-lg transition-colors">
                        <flux:icon.trash class="size-4" /> Hapus
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- State Kosong --}}
    @if ($this->videos()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <div class="flex flex-col items-center justify-center gap-3">
                <div class="bg-zinc-100 dark:bg-zinc-800 p-3 rounded-full">
                    <flux:icon.video-camera class="size-8 text-zinc-400" />
                </div>
                <div>
                    <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada video</h3>
                    <p class="text-zinc-500 dark:text-zinc-400 text-sm">Tambahkan video baru untuk ditampilkan di
                        halaman publik.</p>
                </div>
            </div>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->videos()->links() }}
    </div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-xl">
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
                {{-- PERUBAHAN: Input Kategori sekarang teks bebas --}}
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
</div>
