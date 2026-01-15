<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\Program;
use Illuminate\Support\Number;

new #[Layout('components.layouts.app')] #[Title('Manajemen Program Kerja')] class extends Component {
    use WithPagination;

    // Form State
    public $name = '';
    public $category = '';

    // UBAH: Schedule sekarang adalah Array, bukan String
    public $schedule = [];

    public $budget = 0;
    public $description = '';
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
    public function updatedFilterCategory()
    {
        $this->resetPage();
    }

    public function getCategories()
    {
        return ['Kesekretariatan/Umum', 'Bidang Kurikulum', 'Bidang Penggalangan Dana', 'Bidang Sarana Prasarana', 'Bidang Tenaga Pendidik', 'Bidang Muda-Mudi', 'Bidang Olahraga & Seni', 'Bidang Kemandirian', 'Bidang Keputrian', 'Bidang Bimbingan Konseling', "Bidang Tahfidz Qur'an"];
    }

    // Helper: Daftar Bulan untuk Checkbox
    public function getMonths()
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    // Helper: Format Tampilan Jadwal di Tabel
    public function formatSchedule($scheduleData)
    {
        if (empty($scheduleData) || !is_array($scheduleData)) {
            return '-';
        }

        // Urutkan bulan
        sort($scheduleData);

        // Jika semua bulan dipilih
        if (count($scheduleData) == 12) {
            return 'Rutin (Setiap Bulan)';
        }

        // Konversi angka ke nama bulan pendek
        $monthNames = array_map(function ($m) {
            return substr($this->getMonths()[$m], 0, 3); // Jan, Feb...
        }, $scheduleData);

        return implode(', ', $monthNames);
    }

    #[Computed]
    public function programs()
    {
        return Program::query()
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($q) {
                $q->where('category', $this->filterCategory);
            })
            ->orderBy('category', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10);
    }

    public function create()
    {
        // Reset schedule menjadi array kosong
        $this->reset(['name', 'category', 'schedule', 'budget', 'description', 'editId']);
        $this->schedule = [];
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $program = Program::findOrFail($id);
        $this->editId = $id;
        $this->name = $program->name;
        $this->category = $program->category;

        // Pastikan schedule di-load sebagai array (handle jika null di database)
        $this->schedule = $program->schedule ?? [];

        $this->budget = $program->budget;
        $this->description = $program->description;

        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'schedule' => 'array', // Validasi harus array
            'budget' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        Program::updateOrCreate(
            ['id' => $this->editId],
            [
                'name' => $this->name,
                'category' => $this->category,
                'schedule' => $this->schedule, // Simpan array (otomatis jadi JSON oleh Model Cast)
                'budget' => $this->budget,
                'description' => $this->description,
            ],
        );

        Flux::toast(text: $this->editId ? 'Program berhasil diperbarui.' : 'Program baru berhasil ditambahkan.', heading: 'Sukses', variant: 'success');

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
            Program::find($this->deleteId)->delete();
            Flux::toast(text: 'Program berhasil dihapus.', variant: 'success');
        }
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Program Kerja</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Kelola kegiatan, jadwal, dan anggaran per bidang.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">Tambah Program
        </flux:button>
    </div>

    {{-- Filter & Search --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama kegiatan..."
            class="w-full md:w-80" />

        <div class="w-full md:w-64">
            <select wire:model.live="filterCategory"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Bidang</option>
                @foreach ($this->getCategories() as $cat)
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            Kegiatan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Bidang</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Jadwal & Ket</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Anggaran</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->programs() as $program)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $this->programs()->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <span
                                    class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $program->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ $program->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col max-w-sm">
                                    {{-- Tampilkan Bulan yang Dipilih --}}
                                    <div class="flex items-start gap-1 text-xs font-semibold text-primary mb-1">
                                        <flux:icon.calendar-days class="size-3 mt-0.5 shrink-0" />
                                        <span
                                            class="leading-tight">{{ $this->formatSchedule($program->schedule) }}</span>
                                    </div>
                                    <span
                                        class="text-xs text-zinc-500 line-clamp-2">{{ $program->description ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-mono text-zinc-700 dark:text-zinc-300">
                                    Rp {{ number_format($program->budget, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $program->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="confirmDelete({{ $program->id }})" size="sm"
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
        @foreach ($this->programs() as $program)
            <div
                class="relative bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">

                <div class="absolute top-4 right-4 z-10">
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->programs()->firstItem() + $loop->index }}
                    </span>
                </div>

                <div class="flex justify-between items-start pr-6">
                    <flux:badge size="sm" color="zinc">{{ $program->category }}</flux:badge>
                </div>
                <div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $program->name }}</h3>
                    <div class="flex items-start gap-2 text-xs text-primary mt-1 mb-2 font-medium">
                        <flux:icon.calendar-days class="size-3.5 mt-0.5 shrink-0" />
                        <span>{{ $this->formatSchedule($program->schedule) }}</span>
                    </div>
                    <p class="text-sm text-zinc-500 leading-snug">{{ $program->description }}</p>
                </div>
                <div class="flex gap-2 mt-auto pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="edit({{ $program->id }})"
                        class="flex-1 py-2 bg-zinc-100 text-zinc-700 rounded-lg text-xs font-bold">Edit</button>
                    <button wire:click="confirmDelete({{ $program->id }})"
                        class="flex-1 py-2 bg-red-50 text-red-600 rounded-lg text-xs font-bold">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State --}}
    @if ($this->programs()->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.briefcase class="size-8 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada program</h3>
            <p class="text-zinc-500 text-sm">Tambahkan program kerja baru untuk ditampilkan.</p>
        </div>
    @endif

    <div class="mt-2">
        {{ $this->programs()->links() }}
    </div>

    {{-- Modal Form --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $editId ? 'Edit Program' : 'Tambah Program Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Isi detail kegiatan sesuai rencana kerja.</p>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="name" label="Nama Kegiatan" placeholder="Contoh: Musyawaroh Pleno" required />

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Bidang /
                        Kategori</label>
                    <select wire:model="category"
                        class="block w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm"
                        required>
                        <option value="">Pilih Bidang</option>
                        @foreach ($this->getCategories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <flux:input type="number" wire:model="budget" label="Alokasi Dana (Rp)" placeholder="0"
                        min="0" />
                </div>

                {{-- IMPLEMENTASI 12 CHECKBOX BULAN --}}
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Waktu Pelaksanaan
                        (Bulan)</label>
                    <div class="grid grid-cols-4 gap-2">
                        @foreach ($this->getMonths() as $key => $month)
                            <label
                                class="flex items-center gap-2 p-2 border border-zinc-200 rounded-lg hover:bg-zinc-50 cursor-pointer dark:border-zinc-700 dark:hover:bg-zinc-800 transition-colors">
                                <input type="checkbox" wire:model="schedule" value="{{ $key }}"
                                    class="rounded border-zinc-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-800">
                                <span
                                    class="text-xs font-medium text-zinc-700 dark:text-zinc-300">{{ substr($month, 0, 3) }}</span>
                            </label>
                        @endforeach
                    </div>
                    {{-- Pesan error jika tidak memilih --}}
                    @error('schedule')
                        <span class="text-xs text-red-500 mt-1">Pilih minimal satu bulan.</span>
                    @enderror
                </div>

                <flux:textarea wire:model="description" label="Keterangan"
                    placeholder="Detail tujuan atau catatan tambahan..." rows="3" />
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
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
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Program?</h3>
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
