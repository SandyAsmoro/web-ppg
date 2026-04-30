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
use Flux\Flux;

new #[Layout('components.layouts.app')] #[Title('Manajemen Artikel Kegiatan')] class extends Component {
    use WithPagination, WithFileUploads;

    // LOGIC LIVEWIRE
    public $title = '';
    public $slug = '';
    public $category = '';
    public $content = '';
    public $excerpt = '';
    public $published_at = '';
    public $image_caption = '';

    public $image;
    public $existingImage;
    public $editor_image_file;
    public $editId = null;

    // Properti Kunci untuk Re-render Editor
    public $editorKey;

    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $search = '';
    public $filterCategory = '';

    public function mount()
    {
        $this->published_at = now()->format('Y-m-d');
        // Inisialisasi awal key
        $this->editorKey = Str::random(10);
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
        $this->reset(['title', 'slug', 'category', 'content', 'excerpt', 'image', 'existingImage', 'editId', 'editor_image_file', 'image_caption']);
        $this->published_at = now()->format('Y-m-d');
        $this->resetValidation();

        // GENERATE KEY BARU: Memaksa editor di-render ulang sepenuhnya
        $this->editorKey = Str::random(10);

        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $article = Article::findOrFail($id);
        $this->editId = $id;
        $this->title = $article->title;
        $this->category = $article->category;
        $this->image_caption = $article->image_caption;

        // Set content dari DB
        $this->content = $article->content;

        $this->excerpt = $article->excerpt;
        $this->published_at = $article->published_at->format('Y-m-d');
        $this->existingImage = $article->image;

        $this->resetValidation();

        // GENERATE KEY BARU: Memaksa editor di-render ulang dengan konten baru
        $this->editorKey = Str::random(10);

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
            'image_caption' => 'nullable|string|max:255',
        ]);

        $data = [
            'title' => $this->title,
            'slug' => Str::slug($this->title),
            'category' => $this->category,
            'content' => $this->content,
            'excerpt' => $this->excerpt ?: Str::limit(strip_tags($this->content), 150),
            'published_at' => $this->published_at,
            'user_id' => Auth::id(),
            'author' => Auth::user()->name,
            'image_caption' => $this->image_caption,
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

    public function saveEditorImage()
    {
        $this->validate([
            'editor_image_file' => 'image|max:3072',
        ]);

        $path = $this->editor_image_file->store('article-content-images', 'public');
        $this->editor_image_file = null;

        return Storage::url($path);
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

    {{-- ASSETS & SCRIPTS --}}
    @assets
        <style>
            /* Tiptap Editor Styles */
            .tiptap {
                outline: none !important;
                min-height: 300px;
                color: #18181b;
                /* zinc-900 */
            }

            /* Dark mode text color */
            :is(.dark .tiptap) {
                color: #e4e4e7;
                /* zinc-200 */
            }

            .tiptap p.is-editor-empty:first-child::before {
                color: #a1a1aa;
                content: attr(data-placeholder);
                float: left;
                height: 0;
                pointer-events: none;
            }

            .ProseMirror {
                outline: none !important;
                min-height: 300px !important;
                /* Wajib pakai !important agar tidak tertimpa */
                padding: 1rem;
                /* p-4 setara 1rem */
                color: #18181b;
                width: 100%;
            }

            /* Dark mode text color */
            :is(.dark .ProseMirror) {
                color: #e4e4e7;
            }

            /* Pastikan Container pembungkus juga punya tinggi */
            .tiptap-wrapper {
                display: flex;
                flex-direction: column;
                min-height: 300px;
            }

            /* Typography Styling yang lebih lengkap */
            .tiptap h1 {
                font-size: 1.8em;
                font-weight: 800;
                margin: 0.8em 0 0.4em;
                line-height: 1.2;
            }

            .tiptap h2 {
                font-size: 1.4em;
                font-weight: 700;
                margin: 0.6em 0 0.3em;
            }

            .tiptap h3 {
                font-size: 1.2em;
                font-weight: 600;
                margin: 0.4em 0 0.2em;
            }

            .tiptap ul {
                list-style-type: disc;
                padding-left: 1.5em;
                margin: 1em 0;
            }

            .tiptap ol {
                list-style-type: decimal;
                padding-left: 1.5em;
                margin: 1em 0;
            }

            .tiptap blockquote {
                border-left: 4px solid #e4e4e7;
                padding-left: 1em;
                margin: 1em 0;
                font-style: italic;
                color: #52525b;
            }

            :is(.dark .tiptap blockquote) {
                border-left-color: #3f3f46;
                color: #a1a1aa;
            }

            .tiptap hr {
                border: none;
                border-top: 2px solid #e4e4e7;
                margin: 2rem 0;
            }

            :is(.dark .tiptap hr) {
                border-top-color: #3f3f46;
            }

            .tiptap a {
                color: #2563eb;
                text-decoration: underline;
                cursor: pointer;
            }

            :is(.dark .tiptap a) {
                color: #60a5fa;
            }

            .tiptap img {
                display: block;
                max-width: 100%;
                height: auto;
                border-radius: 0.5rem;
                margin: 1rem 0;
            }

            .tiptap img.ProseMirror-selectednode {
                outline: 3px solid #3b82f6;
            }
        </style>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('tiptapEditor', (entangledContent) => {
                    // 1. DEFINISIKAN VARIABLE EDITOR DI SINI (Local Variable)
                    // Variabel ini "invisible" bagi sistem reaktivitas Alpine,
                    // sehingga instance Tiptap tetap murni (Raw Object) dan tidak rusak.
                    let editor = null;

                    return {
                        content: entangledContent,
                        isUploading: false,
                        updatedAt: Date.now(), // Trigger manual untuk update UI toolbar

                        init() {
                            let checkInterval = setInterval(() => {
                                if (window.Tiptap) {
                                    clearInterval(checkInterval);
                                    this.mountEditor();
                                }
                            }, 50);
                        },

                        mountEditor() {
                            const {
                                Editor,
                                StarterKit,
                                Image,
                                Link,
                                Underline,
                                TextAlign,
                                Placeholder
                            } = window.Tiptap;

                            // 2. Gunakan variabel 'editor' lokal, BUKAN 'this.editor'
                            editor = new Editor({
                                element: this.$refs.element,
                                extensions: [
                                    StarterKit.configure({
                                        heading: {
                                            levels: [1, 2, 3]
                                        }
                                    }),
                                    Underline,
                                    Link.configure({
                                        openOnClick: false,
                                        autolink: true
                                    }),
                                    Image,
                                    TextAlign.configure({
                                        types: ['heading', 'paragraph']
                                    }),
                                    Placeholder.configure({
                                        placeholder: 'Mulai menulis konten...'
                                    })
                                ],
                                content: this.content,
                                editorProps: {
                                    attributes: {
                                        class: 'prose dark:prose-invert max-w-none focus:outline-none',
                                    },
                                },
                                // Update timestamp agar tombol toolbar berubah warna (aktif/tidak)
                                onTransaction: () => {
                                    this.updatedAt = Date.now();
                                },
                                onUpdate: ({
                                    editor
                                }) => {
                                    if (this.content !== editor.getHTML()) {
                                        this.content = editor.getHTML();
                                    }
                                },
                            });

                            // Watcher
                            this.$watch('content', (newValue) => {
                                if (!editor) return;
                                if (newValue !== editor.getHTML()) {
                                    editor.commands.setContent(newValue || '');
                                }
                            });
                        },

                        // --- Helper Functions (Gunakan variable 'editor') ---

                        isActive(type, opts = {}) {
                            this.updatedAt; // Dependency agar Alpine me-render ulang saat state berubah
                            return editor ? editor.isActive(type, opts) : false;
                        },

                        toggleBold() {
                            editor?.chain().focus().toggleBold().run();
                        },
                        toggleItalic() {
                            editor?.chain().focus().toggleItalic().run();
                        },
                        toggleUnderline() {
                            editor?.chain().focus().toggleUnderline().run();
                        },

                        toggleH1() {
                            editor?.chain().focus().toggleHeading({
                                level: 1
                            }).run();
                        },
                        toggleH2() {
                            editor?.chain().focus().toggleHeading({
                                level: 2
                            }).run();
                        },
                        toggleH3() {
                            editor?.chain().focus().toggleHeading({
                                level: 3
                            }).run();
                        },

                        toggleBulletList() {
                            editor?.chain().focus().toggleBulletList().run();
                        },
                        toggleOrderedList() {
                            editor?.chain().focus().toggleOrderedList().run();
                        },

                        toggleBlockquote() {
                            editor?.chain().focus().toggleBlockquote().run();
                        },
                        setHorizontalRule() {
                            editor?.chain().focus().setHorizontalRule().run();
                        },

                        setTextAlign(align) {
                            editor?.chain().focus().setTextAlign(align).run();
                        },

                        undo() {
                            editor?.chain().focus().undo().run();
                        },
                        redo() {
                            editor?.chain().focus().redo().run();
                        },

                        setLink() {
                            if (!editor) return;
                            const previousUrl = editor.getAttributes('link').href;
                            const url = window.prompt('Masukkan URL:', previousUrl);

                            if (url === null) return;
                            if (url === '') {
                                editor.chain().focus().extendMarkRange('link').unsetLink().run();
                                return;
                            }
                            editor.chain().focus().extendMarkRange('link').setLink({
                                href: url
                            }).run();
                        },

                        handleImageUpload(e, component) {
                            if (!editor) return;
                            const file = e.target.files[0];
                            if (!file) return;

                            // 1. Minta input Keterangan Gambar (Caption)
                            const caption = window.prompt('Masukkan keterangan gambar (Opsional):');

                            this.isUploading = true;

                            component.upload('editor_image_file', file,
                                (uploadedFilename) => {
                                    component.saveEditorImage().then(url => {
                                        // 2. Simpan gambar beserta caption-nya (title & alt)
                                        editor.chain().focus().setImage({
                                            src: url,
                                            title: caption, // Ini yang akan jadi caption
                                            alt: caption // Untuk aksesibilitas/SEO
                                        }).run();

                                        this.isUploading = false;
                                    });
                                },
                                () => {
                                    alert('Gagal mengupload gambar.');
                                    this.isUploading = false;
                                }
                            );
                            e.target.value = '';
                        }
                    };
                });
            });
        </script>
    @endassets

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Artikel & Kegiatan</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Publikasikan informasi dan kegiatan terbaru.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            <span class="hidden sm:inline">Tulis Artikel</span>
            <span class="sm:hidden">Tulis</span>
        </flux:button>
    </div>

    {{-- FILTER --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul artikel..."
            class="w-full sm:flex-1" />
        <div class="w-full sm:w-64 sm:flex-none">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Kategori</option>
                @foreach ($this->existingCategories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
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
                                {{ $this->articles->firstItem() + $loop->index }}</td>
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
                                        <span
                                            class="block font-bold text-zinc-900 dark:text-zinc-100 line-clamp-1">{{ $item->title }}</span>
                                        <span class="text-xs text-zinc-500 line-clamp-1">{{ $item->excerpt }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $item->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 text-xs">{{ $item->user->name ?? ($item->author ?? 'Admin') }}</td>
                            <td class="px-6 py-4 text-xs whitespace-nowrap">{{ $item->published_at->format('d M Y') }}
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
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">Belum ada artikel.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MOBILE CARD --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->articles as $item)
            <div class="relative flex flex-col p-4 sm:p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

                {{-- Image thumbnail --}}
                <div class="aspect-video w-full mb-3 bg-zinc-100 dark:bg-zinc-800 rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700">
                    @if ($item->image)
                        <img src="{{ Storage::url($item->image) }}" class="w-full h-full object-cover">
                    @else
                        <div class="flex w-full h-full items-center justify-center text-zinc-300">
                            <flux:icon.photo class="size-8" />
                        </div>
                    @endif
                </div>

                {{-- Category badge and date --}}
                <div class="flex items-center justify-between mb-2">
                    <flux:badge size="sm" color="zinc">{{ $item->category }}</flux:badge>
                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ $item->published_at->format('d M Y') }}</span>
                </div>

                {{-- Title and excerpt --}}
                <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 leading-tight mb-2 line-clamp-2">{{ $item->title }}</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 line-clamp-2">{{ $item->excerpt }}</p>

                {{-- Penulis --}}
                <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-2">Oleh: {{ $item->author }}</p>

                {{-- Footer Action Bar --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 sm:-mx-5 sm:-mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-2">
                        <button wire:click="edit({{ $item->id }})" class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
                            <flux:icon.pencil-square class="size-4" />
                        </button>
                        <button wire:click="confirmDelete({{ $item->id }})" class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-danger-600 dark:text-danger-400 hover:bg-danger-100 dark:hover:bg-danger-900/30 transition-colors">
                            <flux:icon.trash class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->articles->links() }}</div>

    {{-- MODAL FORM --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-4xl">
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
                    <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Kemandirian, Kegiatan Muda-mudi"
                        required />
                    <flux:input wire:model="published_at" type="date" label="Tanggal Publish" required />
                </div>

                {{-- Gambar Sampul (Tetap sama) --}}
                <div class="space-y-2">
                    <flux:label>Gambar Sampul</flux:label>

                    {{-- Area Upload Gambar (Kode Lama Anda) --}}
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

                    @if (!empty($image_caption))
                        <div class="mt-2 text-center text-sm text-zinc-500 italic">
                            {{ $image_caption }}
                        </div>
                    @endif

                    {{-- INPUT BARU: Caption Gambar Sampul --}}
                    <div class="mt-2">
                        <flux:input wire:model="image_caption"
                            placeholder="Tulis keterangan gambar sampul di sini (Opsional)..." size="sm" />
                    </div>
                </div>

                {{-- EDITOR TIPTAP LENGKAP --}}
                <div class="space-y-2">
                    <flux:label>Isi Konten</flux:label>

                    <div wire:key="{{ $editorKey }}" x-data="tiptapEditor(@entangle('content'))"
                        class="rounded-lg border border-zinc-200 dark:border-zinc-700 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
                        {{-- Hidden File Input --}}
                        <input type="file" id="tiptap-image-upload" class="hidden" accept="image/*"
                            @change="handleImageUpload($event, @this)">

                        {{-- TOOLBAR --}}
                        <div
                            class="flex flex-wrap items-center gap-1 p-2 border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 sticky top-0 z-10">

                            {{-- Group 1: History --}}
                            <button type="button" @click="undo()"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-500"
                                title="Undo">
                                <flux:icon.arrow-uturn-left class="size-4" />
                            </button>
                            <button type="button" @click="redo()"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-500"
                                title="Redo">
                                <flux:icon.arrow-uturn-right class="size-4" />
                            </button>

                            <div class="w-px h-5 bg-zinc-300 dark:bg-zinc-600 mx-1"></div>

                            {{-- Group 2: Basic Formatting --}}
                            <button type="button" @click="toggleBold()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'bold'),
                                    'text-zinc-500': !isActive('bold')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Bold">
                                <flux:icon.bold class="size-4" />
                            </button>
                            <button type="button" @click="toggleItalic()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'italic'),
                                    'text-zinc-500': !isActive('italic')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Italic">
                                <flux:icon.italic class="size-4" />
                            </button>
                            <button type="button" @click="toggleUnderline()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'underline'),
                                    'text-zinc-500': !isActive('underline')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Underline">
                                <flux:icon.underline class="size-4" />
                            </button>
                            <button type="button" @click="setLink()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'link'),
                                    'text-zinc-500': !isActive('link')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Link">
                                <flux:icon.link class="size-4" />
                            </button>

                            <div class="w-px h-5 bg-zinc-300 dark:bg-zinc-600 mx-1"></div>

                            {{-- Group 3: Headings --}}
                            <button type="button" @click="toggleH1()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'heading', { level: 1 }),
                                    'text-zinc-500': !isActive('heading', { level: 1 })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 font-bold text-xs"
                                title="Heading 1">H1</button>
                            <button type="button" @click="toggleH2()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'heading', { level: 2 }),
                                    'text-zinc-500': !isActive('heading', { level: 2 })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 font-bold text-xs"
                                title="Heading 2">H2</button>
                            <button type="button" @click="toggleH3()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'heading', { level: 3 }),
                                    'text-zinc-500': !isActive('heading', { level: 3 })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 font-bold text-xs"
                                title="Heading 3">H3</button>

                            <div class="w-px h-5 bg-zinc-300 dark:bg-zinc-600 mx-1"></div>

                            {{-- Group 4: Alignment --}}
                            <button type="button" @click="setTextAlign('left')"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive({ textAlign: 'left' }),
                                    'text-zinc-500':
                                        !isActive({ textAlign: 'left' })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Align Left">
                                <flux:icon.bars-3-bottom-left class="size-4" />
                            </button>
                            <button type="button" @click="setTextAlign('center')"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive({ textAlign: 'center' }),
                                    'text-zinc-500':
                                        !isActive({ textAlign: 'center' })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Align Center">
                                <flux:icon.bars-3 class="size-4" />
                            </button>
                            <button type="button" @click="setTextAlign('right')"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive({ textAlign: 'right' }),
                                    'text-zinc-500':
                                        !isActive({ textAlign: 'right' })
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Align Right">
                                <flux:icon.bars-3-bottom-right class="size-4" />
                            </button>

                            <div class="w-px h-5 bg-zinc-300 dark:bg-zinc-600 mx-1"></div>

                            {{-- Group 5: Lists & Structure --}}
                            <button type="button" @click="toggleBulletList()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'bulletList'),
                                    'text-zinc-500': !isActive('bulletList')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Bullet List">
                                <flux:icon.list-bullet class="size-4" />
                            </button>
                            <button type="button" @click="toggleOrderedList()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'orderedList'),
                                    'text-zinc-500': !isActive('orderedList')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Ordered List">
                                <flux:icon.queue-list class="size-4" />
                            </button>
                            <button type="button" @click="toggleBlockquote()"
                                :class="{
                                    'bg-zinc-200 dark:bg-zinc-700 text-black dark:text-white': isActive(
                                        'blockquote'),
                                    'text-zinc-500': !isActive('blockquote')
                                }"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700" title="Blockquote">
                                <flux:icon.chat-bubble-bottom-center-text class="size-4" />
                            </button>
                            <button type="button" @click="setHorizontalRule()"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-500"
                                title="Horizontal Rule">
                                <flux:icon.minus class="size-4" />
                            </button>

                            <div class="w-px h-5 bg-zinc-300 dark:bg-zinc-600 mx-1"></div>

                            {{-- Group 6: Media --}}
                            <button type="button" @click="document.getElementById('tiptap-image-upload').click()"
                                class="p-1.5 rounded hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-500 relative"
                                title="Upload Image">
                                <flux:icon.photo class="size-4" />
                                <div x-show="isUploading"
                                    class="absolute inset-0 bg-white/50 dark:bg-black/50 flex items-center justify-center rounded">
                                    <div
                                        class="w-3 h-3 border-2 border-zinc-500 border-t-transparent rounded-full animate-spin">
                                    </div>
                                </div>
                            </button>
                        </div>

                        {{-- AREA EDITOR --}}
                        <div wire:ignore x-ref="element"
                            class="tiptap-content min-h-[300px] w-full bg-white dark:bg-zinc-900 cursor-text"
                            style="min-height: 300px;"></div>
                    </div>
                </div>

                <flux:textarea wire:model="excerpt" label="Ringkasan (Opsional)" rows="2" />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Artikel</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DELETE --}}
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
                    Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
