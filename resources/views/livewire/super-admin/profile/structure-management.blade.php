<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Structure;
use Illuminate\Support\Facades\Storage;

new #[Layout('components.layouts.app')] #[Title('Manajemen Struktur Pengurus')] class extends Component {
    use WithFileUploads, WithPagination;

    // State untuk Form Create/Edit
    public $name = '';
    public $whatsapp = '';
    public $role = '';
    public $group = '';
    public $category = '';
    public $photo;
    public $existingPhoto;
    public $editId = null;

    // State untuk Delete Confirmation
    public $deleteId = null;
    public $deleteModalOpen = false;

    // State UI Umum
    public $modalOpen = false;
    public $search = '';

    // Reset pagination saat melakukan pencarian
    public function updatedSearch()
    {
        $this->resetPage();
    }

    // Query Data
    #[Computed]
    public function members()
    {
        return Structure::query()
            ->when($this->search, function ($query) {
                $query
                    ->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('role', 'like', '%' . $this->search . '%')
                    ->orWhere('group', 'like', '%' . $this->search . '%');
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    // Opsi Select
    public function categories()
    {
        return ['Pembina', 'Pengurus Harian', 'Bidang Kurikulum', 'Tenaga Pendidik', 'Penggalang Dana', 'Sarana Prasarana', 'Muda Mudi', 'Olahraga & Seni', 'Kemandirian', 'Keputrian', 'Bimbingan & Konseling', 'Tahfidz'];
    }

    public function groups()
    {
        return ['Brojoguno', 'Bandar Anyar', 'Bandar Lor', 'Wakhid Hasyim', 'Ploso', 'Maesan', 'Muning', 'Pulosari', 'Campurejo Barat', 'Campurejo Timur', 'Bujel', 'Mrican', 'Templek', 'Banyakan', 'Bagol 1', 'Bagol 2', 'Combre', 'Pojok Timur', 'Pojok Barat', 'Pojok Utara', 'Pojok Raya', 'Bedrek', 'Pilangbango', 'Sarasehan', 'Gambyok', 'Sagi', 'PPNHA', 'PPUQ'];
    }

    // Actions: Create / Edit
    public function create()
    {
        $this->reset(['name', 'whatsapp', 'role', 'group', 'category', 'photo', 'existingPhoto', 'editId']);
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $structure = Structure::findOrFail($id);

        $this->editId = $id;
        $this->name = $structure->name;
        $this->whatsapp = $structure->whatsapp;
        $this->role = $structure->role;
        $this->group = $structure->group;
        $this->category = $structure->category;
        $this->existingPhoto = $structure->photo;
        $this->photo = null;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'whatsapp' => 'required|numeric',
            'role' => 'required|string',
            'group' => 'required|string',
            'category' => 'required|string',
            'photo' => 'nullable|image|max:2048', // Max 2MB
        ]);

        $photoPath = $this->existingPhoto;
        if ($this->photo) {
            if ($this->editId && $this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('structures', 'public');
        }

        Structure::updateOrCreate(
            ['id' => $this->editId],
            [
                'name' => $this->name,
                'whatsapp' => $this->whatsapp,
                'role' => $this->role,
                'group' => $this->group,
                'category' => $this->category,
                'photo' => $photoPath,
            ],
        );

        Flux::toast(text: $this->editId ? 'Data pengurus berhasil diperbarui.' : 'Pengurus baru berhasil ditambahkan.', heading: 'Sukses', variant: 'success');

        $this->modalOpen = false;
    }

    // Actions: Delete Logic (Dipecah menjadi 2 tahap)

    // Tahap 1: Konfirmasi (Buka Modal)
    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    // Tahap 2: Eksekusi Hapus
    public function destroy()
    {
        if ($this->deleteId) {
            $structure = Structure::find($this->deleteId);

            if ($structure) {
                if ($structure->photo) {
                    Storage::disk('public')->delete($structure->photo);
                }
                $structure->delete();
                Flux::toast(text: 'Data pengurus berhasil dihapus.', variant: 'success');
            }
        }

        // Reset state
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    // Membatalkan hapus
    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Pengurus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola data struktur organisasi, jabatan, dan kontak.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Pengurus
        </flux:button>
    </div>

    {{-- Filter & Search --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live="search" icon="magnifying-glass" placeholder="Cari nama atau jabatan..."
            class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABEL (Hanya muncul di Desktop / md ke atas) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Nama Lengkap</th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Kontak</th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Jabatan & Kelompok</th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Kategori</th>
                        <th scope="col"
                            class="relative px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider dark:text-zinc-400">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->members() as $member)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->members()->firstItem() + $loop->index }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="h-10 w-10 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700">
                                        <img class="h-full w-full object-cover" src="{{ $member->photo_url }}"
                                            alt="{{ $member->name }}">
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $member->name }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.phone class="size-4 text-zinc-400" />
                                    <span>{{ $member->whatsapp }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $member->role }}</span>
                                    <span class="text-xs text-zinc-500">{{ $member->group }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $member->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    {{-- Update Button: Menggunakan confirmDelete --}}
                                    <flux:button wire:click="confirmDelete({{ $member->id }})" size="sm"
                                        icon="trash" variant="ghost"
                                        class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (Hanya muncul di Mobile/Tablet / md ke bawah) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($this->members() as $member)
            <div
                class="relative bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-4">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $this->members()->firstItem() + $loop->index }}
                </span>

                <div class="flex items-start gap-4 border-b border-zinc-100 dark:border-zinc-800 pb-3 pr-6">
                    <div
                        class="h-12 w-12 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700">
                        <img class="h-full w-full object-cover" src="{{ $member->photo_url }}"
                            alt="{{ $member->name }}">
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $member->name }}
                        </h3>
                        <div class="flex items-center gap-2 mt-1">
                            <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                        </div>
                    </div>
                </div>

                {{-- Body Card --}}
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="flex flex-col">
                        <span class="text-xs text-zinc-400 mb-0.5">Jabatan</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $member->role }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-xs text-zinc-400 mb-0.5">Kelompok</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $member->group }}</span>
                    </div>
                    <div class="flex flex-col col-span-2">
                        <span class="text-xs text-zinc-400 mb-0.5">WhatsApp</span>
                        <div class="flex items-center gap-1.5 text-zinc-600 dark:text-zinc-400">
                            <flux:icon.phone class="size-3.5" />
                            <span>{{ $member->whatsapp }}</span>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex gap-3 mt-2">
                    <button wire:click="edit({{ $member->id }})"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 text-sm font-medium rounded-lg transition-colors">
                        <flux:icon.pencil-square class="size-4" />
                        Edit
                    </button>
                    {{-- Update Button: Menggunakan confirmDelete --}}
                    <button wire:click="confirmDelete({{ $member->id }})"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400 text-sm font-medium rounded-lg transition-colors">
                        <flux:icon.trash class="size-4" />
                        Hapus
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- State Kosong --}}
    @if ($this->members()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <div class="flex flex-col items-center justify-center gap-3">
                <div class="bg-zinc-100 dark:bg-zinc-800 p-3 rounded-full">
                    <flux:icon.users class="size-8 text-zinc-400" />
                </div>
                <div>
                    <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada data pengurus</h3>
                    <p class="text-zinc-500 dark:text-zinc-400 text-sm">Silakan tambahkan data baru atau gunakan kata
                        kunci pencarian lain.</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $this->members()->links() }}
    </div>

    {{-- Modal Form (Create/Edit) --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Data Pengurus' : 'Tambah Pengurus Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Lengkapi informasi di bawah ini.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Foto Upload --}}
                <div class="md:col-span-2 flex flex-col gap-3">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Foto Profil</label>
                    <div class="flex items-center gap-4">
                        <div
                            class="h-16 w-16 rounded-full overflow-hidden bg-zinc-100 ring-1 ring-zinc-200 flex items-center justify-center">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="h-full w-full object-cover">
                            @elseif ($existingPhoto)
                                <img src="{{ Storage::url($existingPhoto) }}" class="h-full w-full object-cover">
                            @else
                                <flux:icon.user class="size-8 text-zinc-400" />
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="photo"
                                class="block w-full text-sm text-zinc-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-zinc-100 file:text-zinc-700
                                hover:file:bg-zinc-200
                                dark:file:bg-zinc-800 dark:file:text-zinc-200
                            " />
                            <p class="mt-1 text-xs text-zinc-500">JPG, PNG, max 2MB.</p>
                        </div>
                    </div>
                </div>

                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: H. Fiklul Choir" required />
                <flux:input wire:model="whatsapp" label="No. WhatsApp" placeholder="0812xxxxxxx" type="tel"
                    required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kategori
                        Struktur</label>
                    <select wire:model="category"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Kategori</option>
                        @foreach ($this->categories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok /
                        Asal</label>
                    <select wire:model="group"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Kelompok</option>
                        @foreach ($this->groups() as $grp)
                            <option value="{{ $grp }}">{{ $grp }}</option>
                        @endforeach
                    </select>
                </div>

                <flux:input wire:model="role" label="Jabatan" placeholder="Contoh: Ketua, Bendahara, Anggota"
                    class="md:col-span-2" required />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Data</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Konfirmasi Hapus (BARU) --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div
                    class="flex items-center justify-center w-10 h-10 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data Pengurus?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="cancelDelete" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled"
                    class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus Data</flux:button>
            </div>
        </div>
    </flux:modal>

</div>
