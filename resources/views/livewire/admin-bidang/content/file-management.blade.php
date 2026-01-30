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
use Flux\Flux;

new #[Layout('components.layouts.app')] #[Title('Manajemen Dokumen')] class extends Component {
    use WithFileUploads, WithPagination;

    // Form State
    public $title = '';
    public $file;
    public $status = 'new';
    public $editId = null;

    // UI State
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;

    // Filter State
    public $search = '';
    public $filterCategory = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedFilterCategory()
    {
        $this->resetPage();
    }

    public function getCategories()
    {
        return ['Kesekretariatan/Umum', 'Bidang Kurikulum', 'Bidang Penggalangan Dana', 'Bidang Sarana Prasarana', 'Bidang Tenaga Pendidik', 'Bidang Muda-Mudi', 'Bidang Olahraga & Seni', 'Bidang Kemandirian', 'Bidang Keputrian', 'Bidang Bimbingan Konseling', "Bidang Tahfidz Qur'an"];
    }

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
        return Document::query()
            ->with('uploader')
            ->when($this->search, function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%');
            })
            // --- PERBAIKAN LOGIC FILTER ---
            ->when($this->filterCategory, function ($q) {
                $filter = $this->filterCategory;

                // Logic: Jika filter = "Bidang Kurikulum", cari juga data yang tersimpan sebagai "Kurikulum"
                if (str_contains($filter, 'Bidang ')) {
                    $stripped = str_replace('Bidang ', '', $filter);
                    $q->where(function ($sub) use ($filter, $stripped) {
                        $sub->where('category', $filter)->orWhere('category', $stripped); // Cari versi pendeknya juga
                    });
                } else {
                    $q->where('category', $filter);
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    public function create()
    {
        $this->reset(['title', 'file', 'status', 'editId']);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $doc = Document::findOrFail($id);

        if ($doc->user_id !== Auth::id()) {
            Flux::toast(text: 'Anda tidak memiliki izin mengedit file ini.', variant: 'danger');
            return;
        }

        $this->editId = $id;
        $this->title = $doc->title;
        $this->file = null;
        $this->status = $doc->status;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        // 1. Validasi Judul Dulu
        $this->validate([
            'title' => 'required|string|max:255',
        ]);

        // 2. Validasi File Terpisah (Agar pesan error lebih spesifik)
        if ($this->editId) {
            $this->validate([
                'file' => 'nullable|file|max:10240', // 10MB
            ]);
        } else {
            $this->validate([
                'file' => 'required|file|max:10240', // 10MB
            ]);
        }

        // --- LOGIKA NORMALISASI KATEGORI ---
        $userScope = Auth::user()->scope_bidang;

        $fixedCategory =
            collect($this->getCategories())->first(function ($cat) use ($userScope) {
                return str_contains($cat, $userScope);
            }) ?? $userScope;

        if ($this->editId) {
            // ... (Logic Update tetap sama) ...
            $doc = Document::findOrFail($this->editId);
            if ($doc->user_id !== Auth::id()) {
                abort(403);
            }

            $dataToUpdate = [
                'title' => $this->title,
                'category' => $fixedCategory,
            ];

            if ($this->file) {
                if ($doc->file_path) {
                    Storage::disk('public')->delete($doc->file_path);
                }

                $path = $this->file->store('documents', 'public');
                $dataToUpdate['file_path'] = $path;
                $dataToUpdate['file_type'] = $this->file->getClientOriginalExtension();
                $dataToUpdate['file_size'] = $this->formatSize($this->file->getSize());
                $dataToUpdate['status'] = 'new';
            }
            $doc->update($dataToUpdate);
            Flux::toast(text: 'Dokumen berhasil diperbarui.', variant: 'success');
        } else {
            // ... (Logic Create) ...
            $path = $this->file->store('documents', 'public');

            Document::create([
                'title' => $this->title,
                'category' => $fixedCategory,
                'file_path' => $path,
                'file_type' => $this->file->getClientOriginalExtension(),
                'file_size' => $this->formatSize($this->file->getSize()),
                'status' => 'new',
                'user_id' => Auth::id(),
            ]);

            Flux::toast(text: 'Dokumen berhasil diunggah.', variant: 'success');
        }

        $this->modalOpen = false;
        // Reset form setelah save sukses
        $this->reset(['title', 'file', 'status', 'editId']);
    }

    public function confirmDelete($id)
    {
        $doc = Document::find($id);
        if ($doc && $doc->user_id === Auth::id()) {
            $this->deleteId = $id;
            $this->deleteModalOpen = true;
        } else {
            Flux::toast(text: 'Anda tidak berhak menghapus file ini.', variant: 'danger');
        }
    }

    public function destroy()
    {
        $doc = Document::findOrFail($this->deleteId);
        if ($doc->user_id !== Auth::id()) {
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

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Dokumen & File</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Lihat semua dokumen publik. Anda mengelola dokumen bidang <span
                    class="font-bold text-primary">{{ Auth::user()->scope_bidang }}</span>.
            </p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="arrow-up-tray" class="w-full md:w-auto">Upload File
        </flux:button>
    </div>

    {{-- Filter --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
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

    {{-- Table --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Dokumen</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Info
                            File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Pengunggah</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->documents() as $doc)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->documents()->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $doc->title }}</span>
                                    <span class="text-xs text-zinc-500">{{ $doc->category }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="uppercase px-2 py-0.5 rounded bg-zinc-100 text-[10px] font-bold text-zinc-600 border border-zinc-200">{{ $doc->file_type }}</span>
                                    <span class="text-xs text-zinc-500">{{ $doc->file_size }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $doc->uploader->name }}
                                    @if ($doc->user_id === Auth::id())
                                        <span class="text-[10px] text-primary font-bold">(Anda)</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="px-2.5 py-1 rounded-full text-xs font-bold
                                    {{ $doc->status === 'published' ? 'bg-green-100 text-green-700' : ($doc->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-blue-100 text-blue-700') }}">
                                    {{ ucfirst($doc->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button href="{{ route('download.file', $doc->id) }}" target="_blank"
                                        size="sm" icon="arrow-down-tray" variant="ghost" title="Download" />

                                    {{-- Tombol Edit/Hapus Hanya Muncul Jika File Milik Sendiri --}}
                                    @if ($doc->user_id === Auth::id())
                                        <flux:button wire:click="edit({{ $doc->id }})" size="sm"
                                            icon="pencil-square" variant="ghost" title="Edit" />
                                        <flux:button wire:click="confirmDelete({{ $doc->id }})" size="sm"
                                            icon="trash" variant="ghost" class="text-red-500 hover:text-red-600"
                                            title="Hapus" />
                                    @endif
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
            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-2">
                        <span
                            class="bg-zinc-100 dark:bg-zinc-800 text-zinc-500 text-[10px] font-bold px-2 py-1 rounded">
                            #{{ $this->documents()->firstItem() + $loop->index }}
                        </span>
                        <span class="text-[10px] font-bold uppercase bg-zinc-100 px-2 py-1 rounded">
                            {{ $doc->category }}
                        </span>
                    </div>
                    <span
                        class="text-[10px] font-bold px-2 py-1 rounded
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

                <div class="flex gap-2 mt-2 pt-3 border-t border-zinc-100">
                    <a href="{{ route('download.file', $doc->id) }}" target="_blank"
                        class="flex-1 flex justify-center items-center gap-2 py-2 bg-zinc-100 rounded text-xs font-bold text-zinc-600">
                        <flux:icon.arrow-down-tray class="size-4" /> Unduh
                    </a>

                    @if ($doc->user_id === Auth::id())
                        <button wire:click="edit({{ $doc->id }})"
                            class="flex-1 flex justify-center items-center gap-2 py-2 bg-amber-50 text-amber-600 rounded text-xs font-bold border border-amber-100">
                            <flux:icon.pencil-square class="size-4" /> Edit
                        </button>
                        <button wire:click="confirmDelete({{ $doc->id }})"
                            class="flex-1 py-2 bg-red-50 text-red-600 rounded text-xs font-bold border border-red-100">
                            Hapus
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-2">{{ $this->documents()->links() }}</div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Dokumen' : 'Upload Dokumen Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">
                    Kategori otomatis diset ke: <span class="font-bold text-primary">
                        {{-- Tampilkan nama kategori yang sudah dinormalisasi --}}
                        {{ collect($this->getCategories())->first(fn($cat) => str_contains($cat, Auth::user()->scope_bidang)) ?? Auth::user()->scope_bidang }}
                    </span>
                </p>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="title" label="Nama Dokumen" placeholder="Contoh: Laporan Kegiatan" required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                        File {{ $editId ? '(Opsional)' : '(Wajib)' }}
                    </label>

                    {{-- Ganti Input File dengan yang standar HTML + Wire:Model --}}
                    <input type="file" wire:model="file"
                        class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                        {{ $editId ? '' : 'required' }} />

                    {{-- Loading Indicator untuk File Upload --}}
                    <div wire:loading wire:target="file" class="text-xs text-primary mt-1">
                        Sedang mengunggah file...
                    </div>

                    <p class="text-xs text-zinc-500 mt-1">
                        PDF, DOCX, XLSX (Max 10MB).
                        @if ($editId)
                            <span class="text-amber-600 italic">Biarkan kosong jika tidak ganti file.</span>
                        @endif
                    </p>

                    @error('file')
                        <span class="text-red-500 text-xs">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>

                {{-- Disable tombol submit saat upload sedang berjalan --}}
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="file">
                    <span wire:loading.remove wire:target="file">
                        {{ $editId ? 'Simpan Perubahan' : 'Upload' }}
                    </span>
                    <span wire:loading wire:target="file">
                        Mengunggah...
                    </span>
                </flux:button>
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
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus File?</h3>
                    <p class="text-sm text-zinc-500">File fisik akan dihapus permanen.</p>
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
