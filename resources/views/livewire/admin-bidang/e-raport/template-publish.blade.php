<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Models\RaportTemplate;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Template Raport - Publikasi')] class extends Component {
    use WithPagination;

    public $search = '';
    public $filterJenjang = '';
    public $filterStatus = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterJenjang()
    {
        $this->resetPage();
    }

    public function updatedFilterStatus()
    {
        $this->resetPage();
    }

    #[Computed]
    public function templates()
    {
        return RaportTemplate::query()
            ->when($this->search, fn($q) => $q->where(function ($sub) {
                $sub->where('jenjang', 'like', "%{$this->search}%")
                    ->orWhere('tahun_ajaran', 'like', "%{$this->search}%")
                    ->orWhere('deskripsi', 'like', "%{$this->search}%");
            }))
            ->when($this->filterJenjang, fn($q) => $q->where('jenjang', $this->filterJenjang))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('jenjang')
            ->orderBy('semester')
            ->paginate(10);
    }

    public function publishTemplate($id)
    {
        $template = RaportTemplate::findOrFail($id);

        if ($template->status === 'draft') {
            // Publish template
            $template->update([
                'status' => 'aktif',
                'updated_by' => Auth::id()
            ]);
            $this->dispatch('notify-success', 'Template berhasil dipublikasikan!');
        }
    }

    public function deactivateTemplate($id)
    {
        $template = RaportTemplate::findOrFail($id);

        if ($template->status === 'aktif') {
            $template->update([
                'status' => 'nonaktif',
                'updated_by' => Auth::id()
            ]);
            $this->dispatch('notify-success', 'Template berhasil dinonaktifkan!');
        }
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Template Raport - Publikasi
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Kelola publikasi template raport untuk jenjang & semester. Hanya template aktif yang bisa diisi oleh PJP Wilayah.
            </p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4
        bg-white dark:bg-zinc-900 p-4 rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari template..." class="w-full sm:flex-1" />

        <flux:select wire:model.live="filterJenjang" placeholder="Semua Jenjang" class="w-full sm:w-48">
            <option value="">Semua Jenjang</option>
            <option value="CB-PAUD">CB-PAUD</option>
            <option value="CB-A">CB-A</option>
            <option value="CB-B">CB-B</option>
            <option value="CB-C">CB-C</option>
            <option value="PRA-RMJ">PRA-RMJ</option>
            <option value="RMJ">RMJ</option>
        </flux:select>

        <flux:select wire:model.live="filterStatus" placeholder="Semua Status" class="w-full sm:w-48">
            <option value="">Semua Status</option>
            <option value="draft">Draft</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Non-Aktif</option>
        </flux:select>
    </div>

    {{-- TABLE --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                    <tr>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Jenjang</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Semester</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Tahun Ajaran</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Status</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Diperbarui</th>
                        <th class="px-6 py-3 font-semibold text-zinc-900 dark:text-zinc-100">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->templates as $template)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-900 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $template->jenjang }}</td>
                            <td class="px-6 py-4">Semester {{ $template->semester }}</td>
                            <td class="px-6 py-4">{{ $template->tahun_ajaran }}</td>
                            <td class="px-6 py-4">
                                @if ($template->status === 'aktif')
                                    <flux:badge color="green">✅ Aktif</flux:badge>
                                @elseif ($template->status === 'draft')
                                    <flux:badge color="gray">📝 Draft</flux:badge>
                                @else
                                    <flux:badge color="red">❌ Non-Aktif</flux:badge>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-500">
                                {{ $template->updated_at->format('d-m-Y H:i') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    @if ($template->status === 'draft')
                                        <flux:button wire:click="publishTemplate({{ $template->id }})"
                                            size="sm" variant="primary" icon="paper-airplane">
                                            Publikasikan
                                        </flux:button>
                                    @elseif ($template->status === 'aktif')
                                        <flux:button wire:click="deactivateTemplate({{ $template->id }})"
                                            size="sm" variant="danger" icon="x-mark">
                                            Nonaktifkan
                                        </flux:button>
                                    @else
                                        <span class="text-xs text-zinc-500">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-zinc-500">
                                Tidak ada template ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->templates->links() }}
    </div>
</div>
