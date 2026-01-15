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

    // FUNGSI INI YANG HILANG SEBELUMNYA
    public function create()
    {
        $this->reset(['title', 'category', 'file', 'status', 'editId']);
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
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string',
            'file' => 'required|file|max:10240',
        ]);

        $path = $this->file->store('documents', 'public');
        $size = $this->formatSize($this->file->getSize());
        $ext = $this->file->getClientOriginalExtension();

        // PERBAIKAN DI SINI:
        // Hapus logika pengecekan Super Admin.
        // Semua upload baru dipaksa menjadi status 'new'.

        Document::create([
            'title' => $this->title,
            'category' => $this->category,
            'file_path' => $path,
            'file_type' => $ext,
            'file_size' => $size,
            'status' => 'new',
            'user_id' => Auth::id(),
        ]);

        // TAMBAHKAN INI: Kirim sinyal agar badge di sidebar update seketika
        $this->dispatch('document-created');

        Flux::toast(text: 'Dokumen berhasil diunggah. Menunggu konfirmasi publish.', variant: 'success');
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

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Dokumen & File</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                @role('super-admin')
                    Kelola dan publikasikan dokumen ke Download Area.
                @else
                    Unggah dokumen untuk keperluan organisasi.
                @endrole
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
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700">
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
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ $doc->uploader->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @role('super-admin')
                                    <flux:dropdown>
                                        <button
                                            class="px-2.5 py-1 rounded-full text-xs font-bold transition-all flex items-center gap-1
                {{ $doc->status === 'published'
                    ? 'bg-green-100 text-green-700'
                    : ($doc->status === 'pending'
                        ? 'bg-yellow-100 text-yellow-700'
                        : 'bg-blue-100 text-blue-700') }}">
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
                                        class="px-2.5 py-1 rounded-full text-xs font-bold
            {{ $doc->status === 'published'
                ? 'bg-green-100 text-green-700'
                : ($doc->status === 'pending'
                    ? 'bg-yellow-100 text-yellow-700'
                    : 'bg-blue-100 text-blue-700') }}">
                                        {{ ucfirst($doc->status) }}
                                    </span>
                                @endrole
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('download.file', $doc->id) }}" target="_blank"
                                        class="p-1 text-zinc-400 hover:text-primary transition">
                                        <flux:icon.arrow-down-tray class="size-4" />
                                    </a>
                                    <button wire:click="confirmDelete({{ $doc->id }})"
                                        class="p-1 text-red-400 hover:text-red-600 transition">
                                        <flux:icon.trash class="size-4" />
                                    </button>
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

                    @role('super-admin')
                        <flux:dropdown>
                            <button
                                class="text-[10px] font-bold px-2 py-1 rounded flex items-center gap-1
                {{ $doc->status === 'published'
                    ? 'bg-green-100 text-green-700'
                    : ($doc->status === 'pending'
                        ? 'bg-yellow-100 text-yellow-700'
                        : 'bg-blue-100 text-blue-700') }}">
                                {{ ucfirst($doc->status) }}
                                <flux:icon.chevron-down class="size-3" />
                            </button>

                            <flux:menu>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'published')">Set Published
                                </flux:menu.item>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'pending')">Set Pending
                                </flux:menu.item>
                                <flux:menu.item wire:click="updateStatus({{ $doc->id }}, 'new')">Set New
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    @else
                        <span
                            class="text-[10px] font-bold px-2 py-1 rounded
            {{ $doc->status === 'published'
                ? 'bg-green-100 text-green-700'
                : ($doc->status === 'pending'
                    ? 'bg-yellow-100 text-yellow-700'
                    : 'bg-blue-100 text-blue-700') }}">
                            {{ ucfirst($doc->status) }}
                        </span>
                    @endrole
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $doc->title }}</h3>
                    <div class="flex items-center gap-2 mt-1 text-xs text-zinc-500">
                        <span class="uppercase">{{ $doc->file_type }}</span>
                        <span>•</span>
                        <span>{{ $doc->file_size }}</span>
                    </div>
                </div>
                <div class="flex gap-2 mt-2 pt-3 border-t border-zinc-100">
                    <a href="{{ route('download.file', $doc->id) }}" target="_blank"
                        class="flex-1 flex justify-center items-center gap-2 py-2 bg-zinc-100 rounded text-xs font-bold text-zinc-600">Download</a>
                    <button wire:click="confirmDelete({{ $doc->id }})"
                        class="flex-1 py-2 bg-red-50 text-red-600 rounded text-xs font-bold">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $this->documents()->links() }}
    </div>

    {{-- Modal Upload --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">Upload Dokumen Baru</h2>
                <p class="text-sm text-zinc-500">File akan ditinjau oleh Admin sebelum dipublikasikan.</p>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="title" label="Nama Dokumen" placeholder="Contoh: Juklak Kegiatan 2025"
                    required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kategori</label>
                    <select wire:model="category"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:border-zinc-700"
                        required>
                        <option value="">Pilih Kategori</option>
                        @foreach ($this->getCategories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">File</label>
                    <input type="file" wire:model="file"
                        class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                        required />
                    <p class="text-xs text-zinc-500 mt-1">PDF, DOCX, XLSX (Max 10MB)</p>
                    @error('file')
                        <span class="text-red-500 text-xs">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Upload</flux:button>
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
