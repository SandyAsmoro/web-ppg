<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\Duty;

new
#[Layout('components.layouts.app')]
#[Title('Manajemen Tugas & Tanggung Jawab')]
class extends Component {

    // Form State (Create/Edit)
    public $role = '';
    public $icon = 'briefcase';
    public $description = '';
    public $tasks = [];
    public $editId = null;

    // View Detail State (BARU)
    public $viewDuty = null;     // Menyimpan data duty yang sedang dilihat
    public $viewModalOpen = false; // Mengontrol modal detail

    // UI State
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;

    public function getIcons()
    {
        return [
            'user-group' => 'User Group (Ketua)',
            'document-text' => 'Document (Sekretaris)',
            'calculator' => 'Calculator (Bendahara)',
            'banknotes' => 'Money (Dana)',
            'book-open' => 'Book (Kurikulum)',
            'academic-cap' => 'Academic (Pendidik)',
            'wrench-screwdriver' => 'Tools (Sarpras)',
            'sparkles' => 'Sparkles (Muda-Mudi)',
            'trophy' => 'Trophy (Olahraga)',
            'briefcase' => 'Briefcase (Kemandirian)',
            'heart' => 'Heart (Keputrian)',
            'chat-bubble-left-right' => 'Chat (BK)',
            'bookmark-square' => 'Bookmark (Tahfidz)',
        ];
    }

    #[Computed]
    public function duties()
    {
        return Duty::orderBy('order', 'asc')->orderBy('created_at', 'asc')->get();
    }

    // --- Task Manipulation ---
    public function addTask()
    {
        $this->tasks[] = '';
    }

    public function removeTask($index)
    {
        unset($this->tasks[$index]);
        $this->tasks = array_values($this->tasks);
    }

    // --- Actions ---

    // Fungsi Baru: Membuka Modal Detail
    public function viewDetails($id)
    {
        $this->viewDuty = Duty::find($id);
        $this->viewModalOpen = true;
    }

    public function create()
    {
        $this->reset(['role', 'icon', 'description', 'tasks', 'editId']);
        $this->tasks = [''];
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $duty = Duty::findOrFail($id);
        $this->editId = $id;
        $this->role = $duty->role;
        $this->icon = $duty->icon;
        $this->description = $duty->description;
        $this->tasks = $duty->tasks ?? [];

        if (empty($this->tasks)) {
            $this->tasks = [''];
        }

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'role' => 'required|string|max:255',
            'icon' => 'required|string',
            'description' => 'nullable|string',
            'tasks' => 'array',
            'tasks.*' => 'required|string',
        ]);

        $cleanTasks = array_filter($this->tasks, fn($value) => !is_null($value) && $value !== '');

        Duty::updateOrCreate(
            ['id' => $this->editId],
            [
                'role' => $this->role,
                'icon' => $this->icon,
                'description' => $this->description,
                'tasks' => array_values($cleanTasks),
            ]
        );

        Flux::toast(
            text: $this->editId ? 'Data berhasil diperbarui.' : 'Data baru berhasil ditambahkan.',
            variant: 'success'
        );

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
            Duty::find($this->deleteId)->delete();
            Flux::toast(text: 'Data berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Tugas & Tanggung Jawab</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola deskripsi tugas (Jobdesk) untuk setiap bidang.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Jabatan</flux:button>
    </div>

    {{-- Grid Card --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach ($this->duties as $duty)
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col h-full group hover:shadow-md transition-all duration-300">

                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-primary">
                            <flux:icon :name="$duty->icon" class="size-5" />
                        </div>
                        <h3 class="font-bold text-lg text-zinc-800 dark:text-zinc-100">{{ $duty->role }}</h3>
                    </div>

                    {{-- Dropdown Action (Edit/Delete) --}}
                    <flux:dropdown>
                        <flux:button icon="ellipsis-horizontal" variant="ghost" size="sm" />
                        <flux:menu>
                            <flux:menu.item wire:click="edit({{ $duty->id }})" icon="pencil-square">Edit</flux:menu.item>
                            <flux:menu.item wire:click="confirmDelete({{ $duty->id }})" icon="trash" variant="danger">Hapus</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>

                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4 line-clamp-2">
                    {{ $duty->description }}
                </p>

                {{-- List Tugas (Klik area ini untuk view details) --}}
                <div
                    wire:click="viewDetails({{ $duty->id }})"
                    class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3 flex-grow cursor-pointer hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors group/list"
                >
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-zinc-400 uppercase tracking-wider">Daftar Tugas</span>
                        <span class="text-xs text-primary opacity-0 group-hover/list:opacity-100 transition-opacity flex items-center gap-1">
                            Lihat Semua <flux:icon.arrow-right class="size-3" />
                        </span>
                    </div>

                    <ul class="space-y-1">
                        @if(!empty($duty->tasks))
                            @foreach(array_slice($duty->tasks, 0, 3) as $task)
                                <li class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                                    <span class="text-primary mt-1">•</span>
                                    <span class="line-clamp-1">{{ $task }}</span>
                                </li>
                            @endforeach
                            @if(count($duty->tasks) > 3)
                                <li class="text-xs text-zinc-400 mt-1 pl-3 font-medium italic">+ {{ count($duty->tasks) - 3 }} tugas lainnya...</li>
                            @endif
                        @else
                            <li class="text-sm text-zinc-400 italic">Belum ada rincian tugas.</li>
                        @endif
                    </ul>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal Form (Create/Edit) --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Jabatan' : 'Tambah Jabatan Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Definisikan peran dan tanggung jawab.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:input wire:model="role" label="Nama Jabatan" placeholder="Contoh: Ketua PPG" required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Ikon</label>
                    <select wire:model="icon" class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700">
                        @foreach($this->getIcons() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <flux:textarea wire:model="description" label="Deskripsi Singkat" placeholder="Penjelasan umum tentang jabatan ini..." />

            {{-- Dynamic Tasks Input --}}
            <div>
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Rincian Tugas</label>
                    <button type="button" wire:click="addTask" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
                        <flux:icon.plus class="size-3" /> Tambah Baris
                    </button>
                </div>

                <div class="space-y-2 max-h-60 overflow-y-auto pr-2 custom-scrollbar">
                    @foreach($tasks as $index => $task)
                        <div class="flex gap-2 items-center">
                            <span class="text-xs text-zinc-400 w-4">{{ $loop->iteration }}.</span>
                            <div class="flex-1">
                                <flux:input wire:model="tasks.{{ $index }}" placeholder="Tulis tugas..." />
                            </div>
                            <button type="button" wire:click="removeTask({{ $index }})" class="text-red-400 hover:text-red-600 p-1">
                                <flux:icon.x-mark class="size-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
                @error('tasks.*') <span class="text-red-500 text-xs mt-1">Isi tugas tidak boleh kosong.</span> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL VIEW DETAIL (BARU) --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[20rem] max-w-lg">
        @if($viewDuty)
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-primary/10 text-primary rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <flux:icon :name="$viewDuty->icon" class="size-8" />
                </div>
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $viewDuty->role }}</h2>
                @if($viewDuty->description)
                    <p class="text-sm text-zinc-500 mt-2">{{ $viewDuty->description }}</p>
                @endif
            </div>

            <div class="bg-zinc-50 dark:bg-zinc-800 rounded-xl p-5 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <h3 class="text-sm font-bold text-zinc-700 dark:text-zinc-200 mb-3 uppercase tracking-wide">Rincian Tugas</h3>
                <ul class="space-y-3">
                    @forelse($viewDuty->tasks as $task)
                        <li class="flex items-start gap-3 text-sm text-zinc-600 dark:text-zinc-300">
                            <flux:icon.check-circle class="size-5 text-primary shrink-0 mt-0.5" />
                            <span class="leading-relaxed">{{ $task }}</span>
                        </li>
                    @empty
                        <li class="text-zinc-400 italic text-center">Tidak ada rincian tugas.</li>
                    @endforelse
                </ul>
            </div>

            <div class="flex justify-end mt-6 pt-4 border-t border-zinc-100 dark:border-zinc-700">
                <flux:button wire:click="$set('viewModalOpen', false)" variant="primary">Tutup</flux:button>
            </div>
        @endif
    </flux:modal>

    {{-- Modal Delete --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Data?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white border-transparent">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
