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
    public $selectedCategory = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSelectedCategory()
    {
        $this->resetPage();
    }

    #[Computed]
    public function members()
    {
        return Structure::query()
            ->when($this->search, function ($query) {
                $query
                    ->where(function($q) {
                        $q->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('role', 'like', '%' . $this->search . '%')
                          ->orWhere('group', 'like', '%' . $this->search . '%');
                    });
            })
            ->when($this->selectedCategory, function ($query) {
                $query->where('category', $this->selectedCategory);
            })
            // Pengurutan Paten Berdasarkan Kategori
            ->orderByRaw("
                CASE category
                    WHEN 'Pembina' THEN 1
                    WHEN 'Pengurus Harian' THEN 2
                    WHEN 'Bidang Kurikulum' THEN 3
                    WHEN 'Tenaga Pendidik' THEN 4
                    WHEN 'Penggalang Dana' THEN 5
                    WHEN 'Sarana Prasarana' THEN 6
                    WHEN 'Muda Mudi' THEN 7
                    WHEN 'Olahraga & Seni' THEN 8
                    WHEN 'Kemandirian' THEN 9
                    WHEN 'Keputrian' THEN 10
                    WHEN 'Bimbingan & Konseling' THEN 11
                    WHEN 'Tahfidz' THEN 12
                    ELSE 13
                END
            ")
            // Pengurutan Paten Berdasarkan Jabatan (Role)
            ->orderByRaw("
                CASE role
                    WHEN 'Pembina' THEN 1
                    WHEN 'Ketua' THEN 2
                    WHEN 'Wakil Ketua' THEN 3
                    WHEN 'Sekretaris' THEN 4
                    WHEN 'Bendahara' THEN 5
                    WHEN 'Koor. Bidang' THEN 6
                    WHEN 'Anggota' THEN 7
                    ELSE 8
                END
            ")
            ->orderBy('id', 'asc') // Urutan alfabet jika kategori & jabatan sama
            ->paginate(10);
    }

    public function categories()
    {
        return ['Pembina', 'Pengurus Harian', 'Bidang Kurikulum', 'Tenaga Pendidik', 'Penggalang Dana', 'Sarana Prasarana', 'Muda Mudi', 'Olahraga & Seni', 'Kemandirian', 'Keputrian', 'Bimbingan & Konseling', 'Tahfidz'];
    }

    public function groups()
    {
        return ['Brojoguno', 'Bandar Anyar', 'Bandar Lor', 'Wakhid Hasyim', 'Ploso', 'Maesan', 'Muning', 'Pulosari', 'Campurejo Barat', 'Campurejo Timur', 'Bujel', 'Mrican', 'Templek', 'Banyakan', 'Bagol 1', 'Bagol 2', 'Combre', 'Pojok Timur', 'Pojok Barat', 'Pojok Utara', 'Pojok Raya', 'Bedrek', 'Pilangbango', 'Sarasehan', 'Gambyok', 'Sagi', 'PPNHA', 'PPUQ'];
    }

    public function create()
    {
        $this->reset(['name', 'whatsapp', 'role', 'group', 'category', 'photo', 'existingPhoto', 'editId']);
        if ($this->selectedCategory) {
            $this->category = $this->selectedCategory;
        }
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
            'photo' => 'nullable|image|max:2048',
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
            ]
        );

        Flux::toast(text: $this->editId ? 'Data pengurus berhasil diperbarui.' : 'Pengurus baru berhasil ditambahkan.', heading: 'Sukses', variant: 'success');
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
            $structure = Structure::find($this->deleteId);
            if ($structure) {
                if ($structure->photo) {
                    Storage::disk('public')->delete($structure->photo);
                }
                $structure->delete();
                Flux::toast(text: 'Data pengurus berhasil dihapus.', variant: 'success');
            }
        }
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- HEADER --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Manajemen Pengurus</flux:heading>
            <flux:subheading>Kelola data struktur organisasi, jabatan, dan urutan otomatis.</flux:subheading>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Pengurus</span>
        </flux:button>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama atau jabatan..." class="w-full md:w-80" />

        <select wire:model.live="selectedCategory"
            class="block w-full md:w-64 rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
            <option value="">Semua Kategori</option>
            @foreach ($this->categories() as $cat)
                <option value="{{ $cat }}">{{ $cat }}</option>
            @endforeach
        </select>
    </div>

    {{-- VIEW 1: TABEL (DESKTOP) --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
            <colgroup>
                <col style="width: 6%">
                <col style="width: 26%">
                <col style="width: 16%">
                <col style="width: 24%">
                <col style="width: 14%">
                <col style="width: 14%">
            </colgroup>
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium">No</th>
                    <th class="px-6 py-4 font-medium">Nama Lengkap</th>
                    <th class="px-6 py-4 font-medium">Kontak</th>
                    <th class="px-6 py-4 font-medium">Jabatan & Kelompok</th>
                    <th class="px-6 py-4 font-medium">Kategori</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @foreach ($this->members() as $member)
                    <tr wire:key="member-{{ $member->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-zinc-500 whitespace-nowrap">
                            {{ $this->members()->firstItem() + $loop->index }}
                        </td>

                        <td class="px-6 py-4 min-w-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700 bg-zinc-100 dark:bg-zinc-800">
                                    @if ($member->photo_url)
                                        <img class="h-full w-full object-cover" src="{{ $member->photo_url }}"
                                            alt="{{ $member->name }}">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center font-bold text-zinc-400">
                                            {{ substr($member->name, 0, 1) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="font-medium text-zinc-900 dark:text-white truncate">{{ $member->name }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 truncate">
                            <div class="flex items-center gap-2 text-zinc-600 dark:text-zinc-400">
                                <flux:icon.phone class="size-4 text-zinc-400 shrink-0" />
                                <span class="truncate">{{ $member->whatsapp }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 min-w-0">
                            <div class="flex flex-col min-w-0">
                                <span class="text-sm font-medium text-zinc-900 dark:text-white truncate">{{ $member->role }}</span>
                                <span class="text-xs text-zinc-500 truncate">{{ $member->group }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 text-end whitespace-nowrap">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $member->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />
                                <flux:button wire:click="confirmDelete({{ $member->id }})" size="sm"
                                    icon="trash" variant="danger" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- VIEW 2: CARD LIST (MOBILE) --}}
    <div class="grid grid-cols-1 gap-3 md:gap-4 lg:hidden">
        @foreach ($this->members() as $member)
            <div wire:key="mobile-member-{{ $member->id }}"
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <div class="flex items-start gap-4 mb-4">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700 bg-zinc-100 dark:bg-zinc-800">
                        @if ($member->photo_url)
                            <img class="h-full w-full object-cover" src="{{ $member->photo_url }}"
                                alt="{{ $member->name }}">
                        @else
                            <div class="flex h-full w-full items-center justify-center font-bold text-lg text-zinc-400">
                                {{ substr($member->name, 0, 1) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-white text-lg leading-tight">{{ $member->name }}</h3>
                        <div class="flex items-center gap-2 mt-1">
                            <flux:badge size="sm" color="zinc">{{ $member->category }}</flux:badge>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm mb-2">
                    <div class="flex flex-col">
                        <span class="text-[10px] text-zinc-400 uppercase tracking-wider font-semibold">Jabatan</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-200">{{ $member->role }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[10px] text-zinc-400 uppercase tracking-wider font-semibold">Kelompok</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-200">{{ $member->group }}</span>
                    </div>
                    <div class="col-span-2 flex items-center gap-2 text-zinc-600 dark:text-zinc-400 bg-zinc-50 dark:bg-zinc-800/50 p-2 rounded-lg">
                        <flux:icon.phone class="size-4 text-zinc-400" />
                        <span class="font-mono text-xs">{{ $member->whatsapp }}</span>
                    </div>
                </div>

                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="edit({{ $member->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button wire:click="confirmDelete({{ $member->id }})" size="sm" icon="trash"
                            variant="danger" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($this->members()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.users class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada data</h3>
            <p class="text-zinc-500 dark:text-zinc-400 text-sm">Silakan tambahkan pengurus baru.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->members()->links() }}
    </div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Data Pengurus' : 'Tambah Pengurus Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Lengkapi informasi di bawah ini.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2 flex flex-col gap-3">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Foto Profil</label>
                    <div class="flex items-center gap-4">
                        <div class="h-16 w-16 rounded-full overflow-hidden bg-zinc-100 ring-1 ring-zinc-200 flex items-center justify-center dark:bg-zinc-800 dark:ring-zinc-700">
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
                                class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 dark:file:bg-zinc-800 dark:file:text-zinc-200" />
                            <p class="mt-1 text-xs text-zinc-500">JPG, PNG, max 2MB.</p>
                        </div>
                    </div>
                </div>

                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: H. Fiklul Choir" required />
                <flux:input wire:model="whatsapp" label="No. WhatsApp" placeholder="0812xxxxxxx" type="tel" required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kategori Struktur</label>
                    <select wire:model="category"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Kategori</option>
                        @foreach ($this->categories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kelompok / Asal</label>
                    <select wire:model="group"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-primary focus:ring-primary dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Kelompok</option>
                        @foreach ($this->groups() as $grp)
                            <option value="{{ $grp }}">{{ $grp }}</option>
                        @endforeach
                    </select>
                </div>

                <flux:input wire:model="role" label="Jabatan" placeholder="Contoh: Ketua, Bendahara, Anggota" class="md:col-span-2" required />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Data</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 shrink-0">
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
