<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Flux\Flux; // Import Flux class

new #[Layout('components.layouts.app')] #[Title('Manajemen Dokumen & File')] class extends Component {
    use WithFileUploads, WithPagination;

    // Form State
    public $title = '';
    public $category = '';
    public $file; // Temporary file
    public $status = 'new';
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $search = '';
    public $filterCategory = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function getCategories()
    {
        return ['Kesekretariatan/Umum', 'Bidang Kurikulum', 'Bidang Penggalangan Dana', 'Bidang Sarana Prasarana', 'Bidang Tenaga Pendidik', 'Bidang Muda-Mudi', 'Bidang Olahraga & Seni', 'Bidang Kemandirian', 'Bidang Keputrian', 'Bidang Bimbingan Konseling', "Bidang Tahfidz Qur'an"];
    }

    // Helper: Format Bytes ke Human Readable
    private function formatSize($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }

    #[Computed]
    public function documents()
    {
        $user = Auth::user();

        return Document::query()
            // Filter: Search
            ->when($this->search, function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            // Filter: Category
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            // Role Logic:
            // Super Admin lihat semua, User biasa hanya lihat file miliknya
            ->when(!$user->hasRole('super-admin'), function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with('uploader')
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    // --- Actions ---

    public function create()
    {
        $this->reset(['title', 'category', 'file', 'status', 'editId']);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    // FITUR EDIT BARU
    public function edit($id)
    {
        $doc = Document::findOrFail($id);

        // Cek hak akses (Super Admin atau Pemilik)
        if (!Auth::user()->hasRole('super-admin') && $doc->user_id !== Auth::id()) {
            abort(403);
        }

        $this->editId = $id;
        $this->title = $doc->title;
        $this->category = $doc->category;
        $this->file = null; // Reset file input (opsional saat edit)
        $this->status = $doc->status;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function updateStatus($id, $newStatus)
    {
        if (!Auth::user()->hasRole('super-admin')) {
            return;
        }

        $doc = Document::findOrFail($id);
        $doc->update(['status' => $newStatus]);

        Flux::toast(text: 'Status dokumen diubah menjadi ' . ucfirst($newStatus), variant: 'success');
    }

    public function save()
    {
        // Validasi Kondisional
        $rules = [
            'title' => 'required|string|max:255',
            'category' => 'required|string',
        ];

        // Jika mode Edit, file bersifat opsional (nullable)
        // Jika mode Create, file wajib (required)
        if ($this->editId) {
            $rules['file'] = 'nullable|file|max:10240'; // Max 10MB
        } else {
            $rules['file'] = 'required|file|max:10240';
        }

        $this->validate($rules);

        if ($this->editId) {
            // --- UPDATE LOGIC ---
            $doc = Document::findOrFail($this->editId);

            // Cek hak akses
            if (!Auth::user()->hasRole('super-admin') && $doc->user_id !== Auth::id()) {
                abort(403);
            }

            $dataToUpdate = [
                'title' => $this->title,
                'category' => $this->category,
            ];

            // Jika ada file baru yang diunggah saat edit
            if ($this->file) {
                // Hapus file lama fisik
                if ($doc->file_path) {
                    Storage::disk('public')->delete($doc->file_path);
                }

                // Simpan file baru
                $path = $this->file->store('documents', 'public');
                $size = $this->formatSize($this->file->getSize());
                $ext = $this->file->getClientOriginalExtension();

                $dataToUpdate['file_path'] = $path;
                $dataToUpdate['file_type'] = $ext;
                $dataToUpdate['file_size'] = $size;
            }

            $doc->update($dataToUpdate);
            Flux::toast(text: 'Dokumen berhasil diperbarui.', variant: 'success');
        } else {
            // --- CREATE LOGIC ---
            $path = $this->file->store('documents', 'public');
            $size = $this->formatSize($this->file->getSize());
            $ext = $this->file->getClientOriginalExtension();

            Document::create([
                'title' => $this->title,
                'category' => $this->category,
                'file_path' => $path,
                'file_type' => $ext,
                'file_size' => $size,
                'status' => 'new',
                'user_id' => Auth::id(),
            ]);

            $this->dispatch('document-created');
            Flux::toast(text: 'Dokumen berhasil diunggah.', variant: 'success');
        }

        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $doc = Document::findOrFail($this->deleteId);

        // Cek kepemilikan jika bukan super admin
        if (!Auth::user()->hasRole('super-admin') && $doc->user_id !== Auth::id()) {
            abort(403);
        }

        if ($doc->file_path) {
            Storage::disk('public')->delete($doc->file_path);
        }
        $doc->delete();

        Flux::toast(text: 'Dokumen dihapus.', variant: 'success');
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex flex-col gap-4 md:gap-6 lg:gap-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Dokumen & File</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                @role('super-admin')
                    Kelola dan publikasikan dokumen ke Download Area.
                @else
                    Unggah dokumen untuk keperluan organisasi.
                @endrole
            </p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="arrow-up-tray" class="w-full sm:w-auto justify-center sm:justify-start">
            Upload File
        </flux:button>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama dokumen..."
            class="w-full sm:flex-1" />

        <div class="w-full sm:w-48 sm:flex-none">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
                <option value="">Semua Kategori</option>
                @foreach ($this->getCategories() as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Table --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col style="width: 6%">   {{-- No --}}
                    <col style="width: 30%">  {{-- Nama Dokumen: kolom utama --}}
                    <col style="width: 18%">  {{-- Info File --}}
                    <col style="width: 16%">  {{-- Pengunggah --}}
                    <col style="width: 14%">  {{-- Status --}}
                    <col style="width: 16%">  {{-- Aksi --}}
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            No</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Dokumen</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Info
                            File</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Pengunggah</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-4 text-end text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->documents() as $doc)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-zinc-500">
                                {{ $this->documents()->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 min-w-0">
                                <div class="flex flex-col min-w-0">
                                    <span
                                        class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $doc->title }}</span>
                                    <span class="text-xs text-zinc-500 truncate">{{ $doc->category }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="uppercase px-2 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-[10px] font-bold text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">{{ $doc->file_type }}</span>
                                    <span class="text-xs text-zinc-500 truncate">{{ $doc->file_size }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400 truncate">{{ $doc->uploader->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $statusClasses = match ($doc->status) {
                                        'published' => 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800',
                                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800',
                                        default => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-900/30 dark:text-sky-400 dark:border-sky-800',
                                    };
                                @endphp
                                @role('super-admin')
                                    <flux:dropdown>
                                        <button
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium border {{ $statusClasses }}">
                                            {{ ucfirst($doc->status) }}
                                            <flux:icon.chevron-down class="size-3" />
                                        </button>

                                        <flux:menu>
                                            <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'published')">
                                                Published</flux:menu.item>
                                            <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'pending')">
                                                Pending</flux:menu.item>
                                            <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'new')">New
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @else
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border {{ $statusClasses }}">
                                        {{ ucfirst($doc->status) }}
                                    </span>
                                @endrole
                            </td>
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    {{-- DOWNLOAD (Dengan Style Flux Button) --}}
                                    <flux:button href="{{ route('download.file', $doc->id) }}" target="_blank"
                                        size="sm" icon="arrow-down-tray" variant="ghost" title="Download" />

                                    {{-- EDIT --}}
                                    <flux:button wire:click="edit({{ $doc->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" title="Edit" />

                                    {{-- DELETE --}}
                                    <flux:button wire:click="confirmDelete({{ $doc->id }})" size="sm"
                                        icon="trash" variant="danger"
                                        title="Hapus" />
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
        @foreach ($this->documents() as $doc)
            <div class="relative flex flex-col p-4 bg-white dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 shadow-sm">

                @php
                    $statusClasses = match ($doc->status) {
                        'published' => 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800',
                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800',
                        default => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-900/30 dark:text-sky-400 dark:border-sky-800',
                    };
                @endphp

                {{-- Status Badge: pojok kanan atas --}}
                <div class="absolute top-4 right-4">
                    @role('super-admin')
                        <flux:dropdown>
                            <button
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium border {{ $statusClasses }}">
                                {{ ucfirst($doc->status) }}
                                <flux:icon.chevron-down class="size-3" />
                            </button>

                            <flux:menu>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'published')">Publish</flux:menu.item>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'pending')">Pending</flux:menu.item>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'new')">New</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    @else
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border {{ $statusClasses }}">
                            {{ ucfirst($doc->status) }}
                        </span>
                    @endrole
                </div>

                {{-- Nama Dokumen --}}
                <div class="mb-3 pr-20 min-w-0">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 leading-tight line-clamp-2">{{ $doc->title }}</h3>
                    <div class="flex items-center gap-2 mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                        <span class="uppercase font-semibold">{{ $doc->file_type }}</span>
                        <span>•</span>
                        <span>{{ $doc->file_size }}</span>
                    </div>
                </div>

                {{-- Info Kategori & Pengunggah --}}
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mb-4 space-y-1">
                    <p><strong>Kategori:</strong> {{ $doc->category }}</p>
                    <p><strong>Oleh:</strong> {{ $doc->uploader?->name ?? 'Sistem' }}</p>
                </div>

                {{-- Action Bar --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 dark:text-zinc-500 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button href="{{ route('download.file', $doc->id) }}" target="_blank" size="sm"
                            icon="arrow-down-tray" variant="ghost" />
                        <flux:button wire:click="edit({{ $doc->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button wire:click="confirmDelete({{ $doc->id }})" size="sm" icon="trash"
                            variant="danger" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $this->documents()->links() }}
    </div>

    {{-- Modal Form (Create & Edit) --}}
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                {{-- Judul Modal Dinamis --}}
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Dokumen' : 'Upload Dokumen Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">
                    {{ $editId ? 'Perbarui informasi atau ganti file dokumen.' : 'File akan ditinjau oleh Admin sebelum dipublikasikan.' }}
                </p>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="title" label="Nama Dokumen" placeholder="Contoh: Juklak Kegiatan 2025"
                    required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kategori</label>
                    <select wire:model="category"
                        class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700"
                        required>
                        <option value="">Pilih Kategori</option>
                        @foreach ($this->getCategories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                        File {{ $editId ? '(Opsional)' : '(Wajib)' }}
                    </label>
                    <input type="file" wire:model="file"
                        class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                        {{ $editId ? '' : 'required' }} />

                    <p class="text-xs text-zinc-500 mt-1">
                        PDF, DOCX, XLSX (Max 10MB).
                        @if ($editId)
                            <span class="text-amber-600 italic">Biarkan kosong jika tidak ingin mengganti file.</span>
                        @endif
                    </p>

                    @error('file')
                        <span class="text-red-500 text-xs">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $editId ? 'Simpan Perubahan' : 'Upload' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus File?</h3>
                    <p class="text-sm text-zinc-500">File fisik akan dihapus permanen.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="danger">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
