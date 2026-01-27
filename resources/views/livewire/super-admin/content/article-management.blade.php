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

    // LOGIC LIVEWIRE (TIDAK DIUBAH)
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
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('published_at', 'desc')
            ->paginate(10);
    }

    public function create()
    {
        $this->reset(['title', 'slug', 'category', 'content', 'excerpt', 'image', 'existingImage', 'editId']);
        $this->published_at = now()->format('Y-m-d');
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string',
            'content' => 'required|string',
            'image' => 'nullable|image|max:2048',
            'published_at' => 'required|date',
        ]);

        $data = [
            'title' => $this->title,
            'slug' => Str::slug($this->title),
            'category' => $this->category,
            'content' => $this->content,
            // Strip tags agar excerpt bersih dari HTML code editor
            'excerpt' => $this->excerpt ?: Str::limit(strip_tags($this->content), 150),
            'published_at' => $this->published_at,
            'user_id' => Auth::id(),
            'author' => Auth::user()->name,
        ];

        if ($this->image) {
            if ($this->editId && $this->existingImage) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $data['image'] = $this->image->store('articles', 'public');
        }

        Article::updateOrCreate(['id' => $this->editId], $data);

        Flux::toast(text: $this->editId ? 'Artikel diperbarui.' : 'Artikel diterbitkan.', variant: 'success');
        $this->modalOpen = false;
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

        $this->resetValidation();
        $this->modalOpen = true;
    }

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
            Flux::toast(text: 'Artikel dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- LOAD LIBRARY QUILL EDITOR --}}
    @assets
        <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>

        {{-- STYLE CUSTOM UNTUK DARK MODE & FLUX COMPATIBILITY --}}
        <style>
            .ql-toolbar {
                border-top-left-radius: 0.5rem;
                border-top-right-radius: 0.5rem;
                border-color: #e4e4e7 !important; /* zinc-200 */
                background-color: #f4f4f5; /* zinc-100 */
            }
            .ql-container {
                border-bottom-left-radius: 0.5rem;
                border-bottom-right-radius: 0.5rem;
                border-color: #e4e4e7 !important;
                font-family: inherit;
                font-size: 0.875rem; /* text-sm */
            }
            .ql-editor {
                min-height: 150px;
            }

            /* DARK MODE OVERRIDES */
            .dark .ql-toolbar {
                background-color: #27272a; /* zinc-800 */
                border-color: #3f3f46 !important; /* zinc-700 */
            }
            .dark .ql-container {
                border-color: #3f3f46 !important;
                background-color: #18181b; /* zinc-900 */
                color: #e4e4e7; /* zinc-200 */
            }
            .dark .ql-stroke { stroke: #a1a1aa !important; }
            .dark .ql-fill { fill: #a1a1aa !important; }
            .dark .ql-picker { color: #a1a1aa !important; }
        </style>
    @endassets

    {{-- ========================================== --}}
    {{-- HEADER PAGE --}}
    {{-- ========================================== --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Artikel & Berita</flux:heading>
            <flux:subheading>Publikasikan informasi dan kegiatan terbaru.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tulis Artikel</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- FILTER & SEARCH --}}
    {{-- ========================================== --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul artikel..."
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
                        <th class="px-6 py-4 font-medium">Judul Artikel</th>
                        <th class="px-6 py-4 font-medium">Kategori</th>
                        <th class="px-6 py-4 font-medium">Penulis</th>
                        <th class="px-6 py-4 font-medium">Tanggal</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->articles as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->articles->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="h-10 w-16 shrink-0 overflow-hidden rounded-md bg-zinc-100 border border-zinc-200">
                                        @if ($item->image)
                                            <img src="{{ Storage::url($item->image) }}"
                                                class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-zinc-300">
                                                <flux:icon.photo class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="block font-bold text-zinc-900 dark:text-zinc-100 line-clamp-1">
                                            {{ $item->title }}
                                        </span>
                                        <span class="text-xs text-zinc-500 line-clamp-1">{{ $item->excerpt }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $item->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                {{ $item->user->name ?? ($item->author ?? 'Admin') }}
                            </td>
                            <td class="px-6 py-4 text-xs whitespace-nowrap">
                                {{ $item->published_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600" />
                                    <flux:button wire:click="confirmDelete({{ $item->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                Belum ada artikel.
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
        @foreach ($this->articles as $item)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 overflow-hidden">

                {{-- Image Cover Mobile --}}
                <div class="aspect-video w-full bg-zinc-100 border-b border-zinc-100 dark:border-zinc-800">
                    @if ($item->image)
                        <img src="{{ Storage::url($item->image) }}" class="w-full h-full object-cover">
                    @else
                        <div class="flex w-full h-full items-center justify-center text-zinc-300">
                            <flux:icon.photo class="size-12" />
                        </div>
                    @endif
                </div>

                <div class="p-5">
                    <div class="flex items-center justify-between mb-2">
                        <flux:badge size="xs" color="zinc">{{ $item->category }}</flux:badge>
                        <span class="text-xs text-zinc-400">{{ $item->published_at->format('d M Y') }}</span>
                    </div>

                    <h3 class="font-bold text-lg text-zinc-900 dark:text-white leading-tight mb-2">
                        {{ $item->title }}
                    </h3>
                    <p class="text-sm text-zinc-500 line-clamp-2">{{ $item->excerpt }}</p>
                </div>

                {{-- Footer Action Bar (User Management Style) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-3">
                        <button wire:click="edit({{ $item->id }})" class="text-zinc-500 hover:text-blue-600">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>
                        <button wire:click="confirmDelete({{ $item->id }})"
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
        {{ $this->articles->links() }}
    </div>

    {{-- ========================================== --}}
    {{-- MODAL FORM --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Artikel' : 'Tulis Artikel Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Bagikan informasi kepada pengguna.</p>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <flux:input wire:model="title" label="Judul Artikel" placeholder="Judul menarik..." required />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Berita, Kegiatan"
                        required />
                    <flux:input wire:model="published_at" type="date" label="Tanggal Publish" required />
                </div>

                <div class="space-y-2">
                    <flux:label>Gambar Sampul</flux:label>
                    <div
                        class="relative w-full aspect-video rounded-lg border-2 border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 flex flex-col items-center justify-center overflow-hidden">
                        @if ($image)
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover">
                        @elseif($existingImage)
                            <img src="{{ Storage::url($existingImage) }}" class="w-full h-full object-cover">
                        @else
                            <flux:icon.photo class="size-8 text-zinc-400 mb-2" />
                            <span class="text-xs text-zinc-500">Klik untuk upload</span>
                        @endif
                        <input type="file" wire:model="image"
                            class="absolute inset-0 opacity-0 cursor-pointer w-full h-full">
                    </div>
                </div>

                {{-- ========================================== --}}
                {{-- EDITOR WYSIWYG (QUILL) --}}
                {{-- ========================================== --}}
                <div class="space-y-2">
                    <flux:label>Isi Konten</flux:label>

                    {{-- Wire:ignore agar Livewire tidak mereset editor saat mengetik --}}
                    <div wire:ignore
                         x-data="{
                             content: @entangle('content'),
                             init() {
                                 const quill = new Quill(this.$refs.quillEditor, {
                                     theme: 'snow',
                                     placeholder: 'Tulis konten artikel disini...',
                                     modules: {
                                         toolbar: [
                                             ['bold', 'italic', 'underline'],
                                             [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                             [{ 'header': [2, 3, false] }],
                                             ['clean']
                                         ]
                                     }
                                 });

                                 // Set nilai awal dari database
                                 quill.root.innerHTML = this.content;

                                 // Update Livewire saat mengetik
                                 quill.on('text-change', () => {
                                     this.content = quill.root.innerHTML;
                                 });

                                 // Update editor jika Livewire mereset form (misal setelah save)
                                 this.$watch('content', (newContent) => {
                                     if (newContent !== quill.root.innerHTML) {
                                         quill.root.innerHTML = newContent;
                                     }
                                 });
                             }
                         }"
                    >
                        <div x-ref="quillEditor" class="bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100"></div>
                    </div>
                </div>

                <flux:textarea wire:model="excerpt" label="Ringkasan (Opsional)"
                    placeholder="Ringkasan singkat untuk tampilan kartu..." rows="2" />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Artikel</flux:button>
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
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Artikel?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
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
