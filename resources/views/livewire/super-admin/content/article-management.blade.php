<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Article;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Manajemen Artikel & Berita')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State
    public $title = '';
    public $slug = '';
    public $category = '';
    public $content = '';
    public $excerpt = '';
    public $published_at = '';
    public $image;
    public $existingImage;
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $search = '';
    public $filterCategory = '';

    public function mount()
    {
        $this->published_at = now()->format('Y-m-d');
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    #[Computed]
    public function existingCategories()
    {
        return Article::select('category')->distinct()->orderBy('category')->pluck('category');
    }

    #[Computed]
    public function articles()
    {
        return Article::query()
            ->when($this->search, function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')->orWhere('author', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('published_at', 'desc')
            ->paginate(10);
    }

    // Actions
    public function create()
    {
        $this->reset(['title', 'slug', 'category', 'content', 'excerpt', 'image', 'existingImage', 'editId']);
        $this->published_at = now()->format('Y-m-d');
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $article = Article::findOrFail($id);
        $this->editId = $id;
        $this->title = $article->title;
        $this->category = $article->category;
        $this->content = $article->content;
        $this->excerpt = $article->excerpt;
        $this->published_at = $article->published_at->format('Y-m-d');
        $this->existingImage = $article->image;
        $this->image = null;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:50',
            'content' => 'required|string',
            'published_at' => 'required|date',
            'image' => $this->editId ? 'nullable|image|max:2048' : 'required|image|max:2048',
        ]);

        // Handle Image
        $imagePath = $this->existingImage;
        if ($this->image) {
            if ($this->editId && $this->existingImage) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $imagePath = $this->image->store('articles', 'public');
        }

        // Auto Generate Excerpt jika kosong
        $excerptText = $this->excerpt;
        if (empty($excerptText)) {
            $excerptText = Str::limit(strip_tags($this->content), 150);
        }

        // Simpan Data
        Article::updateOrCreate(
            ['id' => $this->editId],
            [
                'title' => $this->title,
                'slug' => Str::slug($this->title) . '-' . Str::random(4), // Slug unik sederhana
                'category' => Str::title($this->category),
                'content' => $this->content,
                'excerpt' => $excerptText,
                'image' => $imagePath,
                'author' => Auth::user()->name ?? 'Admin',
                'published_at' => $this->published_at,
            ],
        );

        Flux::toast(text: $this->editId ? 'Artikel berhasil diperbarui.' : 'Artikel baru berhasil diterbitkan.', heading: 'Sukses', variant: 'success');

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
            $article = Article::find($this->deleteId);
            if ($article->image) {
                Storage::disk('public')->delete($article->image);
            }
            $article->delete();
            Flux::toast(text: 'Artikel berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Artikel</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola berita, opini, dan artikel kegiatan.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tulis Artikel
        </flux:button>
    </div>

    {{-- Filter & Search --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari judul atau penulis..." class="w-full md:w-80" />

        <div class="w-full md:w-48">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200">
                <option value="">Semua Kategori</option>
                @foreach ($this->existingCategories as $cat)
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
                        {{-- [ADD] Header No --}}
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Artikel</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Kategori & Penulis</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Tanggal</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->articles() as $article)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->articles()->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="h-16 w-24 shrink-0 rounded-lg overflow-hidden border border-zinc-200 bg-zinc-100">
                                        <img src="{{ Storage::url($article->image) }}"
                                            class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex flex-col max-w-xs">
                                        <span
                                            class="text-sm font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2">{{ $article->title }}</span>
                                        <span
                                            class="text-xs text-zinc-500 line-clamp-1 mt-1">{{ $article->excerpt }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <flux:badge size="sm" color="zinc">{{ $article->category }}</flux:badge>
                                    <span class="text-xs text-zinc-500">Oleh: {{ $article->author }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $article->published_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $article->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $article->id }})" size="sm"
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
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->articles() as $article)
            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="w-full h-40 bg-zinc-100 rounded-lg overflow-hidden relative"> {{-- [ADD] relative --}}

                    <div
                        class="absolute top-2 left-2 z-10 bg-white/90 dark:bg-black/60 text-zinc-800 dark:text-white text-xs font-bold px-2 py-1 rounded shadow-sm backdrop-blur-sm">
                        #{{ $this->articles()->firstItem() + $loop->index }}
                    </div>

                    <img src="{{ Storage::url($article->image) }}" class="w-full h-full object-cover">
                </div>
                <div>
                    <div class="flex justify-between items-start mb-2">
                        <flux:badge size="sm" color="zinc">{{ $article->category }}</flux:badge>
                        <span class="text-xs text-zinc-500">{{ $article->published_at->format('d M Y') }}</span>
                    </div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2">{{ $article->title }}
                    </h3>
                </div>
                <div class="flex gap-2 mt-auto pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="edit({{ $article->id }})"
                        class="flex-1 py-2 bg-zinc-100 text-zinc-700 rounded-lg text-xs font-bold">Edit</button>
                    <button wire:click="confirmDelete({{ $article->id }})"
                        class="flex-1 py-2 bg-red-50 text-red-600 rounded-lg text-xs font-bold">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State --}}
    @if ($this->articles()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.newspaper class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada artikel</h3>
            <p class="text-zinc-500 text-sm">Mulai menulis artikel pertama Anda.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->articles()->links() }}
    </div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Artikel' : 'Tulis Artikel Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Isi konten artikel dengan lengkap.</p>
            </div>

            {{-- Image Upload --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Gambar Sampul</label>
                <div class="flex items-center gap-4">
                    <div
                        class="h-24 w-36 shrink-0 rounded-lg overflow-hidden bg-zinc-100 border border-zinc-200 flex items-center justify-center">
                        @if ($image)
                            <img src="{{ $image->temporaryUrl() }}" class="h-full w-full object-cover">
                        @elseif ($existingImage)
                            <img src="{{ Storage::url($existingImage) }}" class="h-full w-full object-cover">
                        @else
                            <flux:icon.photo class="size-8 text-zinc-400" />
                        @endif
                    </div>
                    <div class="flex-1">
                        <input type="file" wire:model="image"
                            class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200"
                            accept="image/*" />
                        <p class="mt-1 text-xs text-zinc-500">Format: JPG, PNG, WEBP (Max 2MB).</p>
                    </div>
                </div>
                @error('image')
                    <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                @enderror
            </div>

            <flux:input wire:model="title" label="Judul Artikel" placeholder="Judul yang menarik..." required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <flux:input wire:model="category" label="Kategori" placeholder="Pilih atau ketik kategori..."
                        list="category-list" required />
                    <datalist id="category-list">
                        @foreach ($this->existingCategories as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>
                </div>
                <flux:input type="date" wire:model="published_at" label="Tanggal Terbit" required />
            </div>

            <flux:textarea wire:model="content" label="Isi Artikel" placeholder="Tulis konten artikel di sini..."
                rows="10" required />

            <flux:textarea wire:model="excerpt" label="Ringkasan (Opsional)"
                placeholder="Ringkasan singkat untuk tampilan kartu..." rows="2" />

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Artikel</flux:button>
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
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Artikel?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled"
                    class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
