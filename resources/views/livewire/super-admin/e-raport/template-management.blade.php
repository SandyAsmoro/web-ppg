<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Exceptions\ERaport\RaportException;
use App\Models\RaportTemplate;
use App\Services\ERaport\RaportAccess;
use App\Services\ERaport\RaportTemplateService;
use App\Models\RaportTemplateSection;
use App\Models\RaportTemplateItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

new #[Layout('components.layouts.app')] #[Title('Manajemen Template Raport')] class extends Component {
    use WithPagination;

    // Form State - Template
    public $templateId = null;
    public $jenjang = '';
    public $semester = '';
    public $tahun_ajaran = '';
    public $deskripsi = '';
    public $templateStatus = 'draft';

    // Form State - Items
    public $editingItemId = null;
    public $itemSectionId = null;
    public $nama_materi = '';
    public $tipe_nilai = 'angka';

    // UI State
    public $modalOpen = false;
    public $itemModalOpen = false;
    public $deleteModalOpen = false;
    public $deleteItemModalOpen = false;
    public $deleteId = null;
    public $deleteItemId = null;
    public $deleteHasEntryConfirmed = false;
    public $expandedTemplateId = null;
    public $search = '';
    public $filterJenjang = '';
    public $filterStatus = '';

    // Assign Modal State
    public $assignModalOpen = false;
    public $assignTemplateId = null;
    public $selectedLocationIds = [];

    // Jenjang & Semester mapping
    // private $jenjangSemesterMap = [
    //     'CB-PAUD' => 4,
    //     'CB-A' => 4,
    //     'CB-B' => 4,
    //     'CB-C' => 4,
    //     'PRA-RMJ' => 6,
    //     'RMJ' => 6,
    // ];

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

    public function mount(): void
    {
        $this->authorizeManage();
    }

    /**
     * Setiap aksi yang mengubah data memeriksa ulang hak akses, karena aksi
     * Livewire dapat dipanggil langsung tanpa melalui mount().
     */
    private function authorizeManage(): void
    {
        abort_unless(
            app(RaportAccess::class)->canManageTemplates(Auth::user()),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );
    }

    /** Jalankan operasi service; kegagalan proteksi ditampilkan ke pengguna. */
    private function attempt(\Closure $operation): bool
    {
        try {
            $operation();

            return true;
        } catch (RaportException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());

            return false;
        }
    }
    #[Computed]
    public function templates()
    {
        return RaportTemplate::with(['sections.items', 'assignedLocations'])
            ->when($this->search, fn($q) => $q->where(fn($w) => $w
                ->where('tahun_ajaran', 'like', "%{$this->search}%")
                ->orWhere('deskripsi', 'like', "%{$this->search}%")))
            ->when($this->filterJenjang, fn($q) => $q->where('jenjang', $this->filterJenjang))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    public function createTemplate()
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->modalOpen = true;
    }
    public function editTemplate($id)
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($id);
        $this->templateId = $id;
        $this->jenjang = $template->jenjang;
        $this->semester = $template->semester;
        $this->tahun_ajaran = $template->tahun_ajaran;
        $this->deskripsi = $template->deskripsi;
        $this->templateStatus = $template->status;
        $this->modalOpen = true;
    }
    public function saveTemplate()
    {
        $this->authorizeManage();

        // $this->validate([
        //     'jenjang' => 'required|in:CB-PAUD,CB-A,CB-B,CB-C,PRA-RMJ,RMJ',
        //     'semester' => 'required|integer|min:1',
        //     'tahun_ajaran' => 'required|string|max:20',
        // ]);

        $this->validate([
            'jenjang' => ['required', Rule::in(RaportTemplate::allJenjangValues())],
            'semester' => 'required|integer|min:1',
            'tahun_ajaran' => 'required|string|max:20',
        ]);

        if ($this->templateId) {
            // Template yang sudah digunakan raport tidak dapat diubah (ditolak service)
            $saved = $this->attempt(fn () => app(RaportTemplateService::class)->updateTemplate(
                RaportTemplate::findOrFail($this->templateId),
                [
                    'jenjang' => $this->jenjang,
                    'semester' => $this->semester,
                    'tahun_ajaran' => $this->tahun_ajaran,
                    'deskripsi' => $this->deskripsi,
                ],
                Auth::id(),
            ));

            if (! $saved) {
                return;
            }

            $message = 'Template diperbarui';
        } else {
            $template = RaportTemplate::create([
                'jenjang' => $this->jenjang,
                'semester' => $this->semester,
                'tahun_ajaran' => $this->tahun_ajaran,
                'deskripsi' => $this->deskripsi,
                'status' => 'draft',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            // Create default sections
            foreach (['alim-faqih', 'akhlaqul-karimah', 'kemandirian'] as $i => $sectionName) {
                RaportTemplateSection::create([
                    'template_id' => $template->id,
                    'section' => $sectionName,
                    'sort_order' => $i,
                ]);
            }

            $this->templateId = $template->id;
            $message = 'Template dibuat';
        }

        $this->dispatch('notify', type: 'success', message: $message);
        $this->modalOpen = false;
        $this->resetForm();
    }

    /** Buat versi baru (draft) dari template — sumber tidak diubah. */
    public function duplicateTemplate($id)
    {
        $this->authorizeManage();

        $copy = null;
        $ok = $this->attempt(function () use ($id, &$copy) {
            $copy = app(RaportTemplateService::class)->duplicate(RaportTemplate::findOrFail($id), Auth::id());
        });

        if (! $ok || ! $copy) {
            return;
        }

        $this->dispatch('notify', type: 'success', message: 'Template diduplikasi sebagai draft baru. Sesuaikan lalu publikasikan.');

        // Langsung buka form edit salinan agar tahun ajaran/semester bisa disesuaikan
        $this->editTemplate($copy->id);
    }
    public function publishTemplate($id)
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($id);

        if ($template->sections()->with('items')->get()->flatMap->items->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Template harus memiliki minimal satu item materi');
            return;
        }

        // Hindari dua template aktif untuk jenjang + semester + tahun ajaran yang sama
        // (mis. setelah duplikasi): salah satu harus dinonaktifkan lebih dulu.
        $konflik = RaportTemplate::where('status', 'aktif')
            ->where('id', '!=', $template->id)
            ->where('jenjang', $template->jenjang)
            ->where('semester', $template->semester)
            ->where('tahun_ajaran', $template->tahun_ajaran)
            ->exists();

        // if ($konflik) {
        //     $this->dispatch('notify', type: 'error', message: "Sudah ada template aktif untuk {$template->jenjang} Semester {$template->semester} TA {$template->tahun_ajaran}. Nonaktifkan dulu atau ubah tahun ajaran/semester versi baru.");
        //     return;
        // }

        if ($konflik) {
            $this->dispatch('notify', type: 'error', message: "Sudah ada template aktif untuk {$template->jenjang_label} Semester {$template->semester} TA {$template->tahun_ajaran}. Nonaktifkan dulu atau ubah tahun ajaran/semester versi baru.");
            return;
        }

        $template->update([
            'status' => 'aktif',
            'updated_by' => Auth::id(),
        ]);

        $this->dispatch('notify', type: 'success', message: 'Template dipublikasikan');
    }
    public function deactivateTemplate($id)
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($id);
        $template->update([
            'status' => 'nonaktif',
            'updated_by' => Auth::id(),
        ]);

        $this->dispatch('notify', type: 'success', message: 'Template dinonaktifkan');
    }
    public function retractToDraft($id)
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($id);

        if ($template->status !== 'aktif') {
            $this->dispatch('notify', type: 'error', message: 'Hanya template aktif yang dapat ditarik ke draft');
            return;
        }

        // Blokir jika sudah ada entry raport apa pun (termasuk yang masih diisi):
        // template yang sudah dipakai tidak boleh dibuka kembali untuk diedit.
        if (app(RaportTemplateService::class)->isUsed($template)) {
            $this->dispatch('notify', type: 'error', message: 'Template tidak dapat ditarik ke draft karena sudah digunakan oleh raport. Gunakan "Duplikat" untuk membuat versi baru.');
            return;
        }

        $template->update([
            'status' => 'draft',
            'updated_by' => Auth::id(),
        ]);

        $this->dispatch('notify', type: 'success', message: 'Template berhasil ditarik ke draft dan dapat diedit kembali.');
    }
    public function reactivateTemplate($id)
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($id);

        if ($template->status !== 'nonaktif') {
            $this->dispatch('notify', type: 'error', message: 'Hanya template nonaktif yang dapat diaktifkan kembali');
            return;
        }

        // ✅ Cek apakah sudah ada template aktif untuk jenjang + semester yang sama
        $konflik = RaportTemplate::where('status', 'aktif')->where('jenjang', $template->jenjang)->where('semester', $template->semester)->where('tahun_ajaran', $template->tahun_ajaran)->exists();

        // if ($konflik) {
        //     $this->dispatch('notify', type: 'error', message: "Sudah ada template aktif untuk {$template->jenjang} Semester {$template->semester} TA {$template->tahun_ajaran}. Nonaktifkan dulu sebelum mengaktifkan yang lain.");
        //     return;
        // }

        if ($konflik) {
            $this->dispatch('notify', type: 'error', message: "Sudah ada template aktif untuk {$template->jenjang_label} Semester {$template->semester} TA {$template->tahun_ajaran}. Nonaktifkan dulu atau ubah tahun ajaran/semester versi baru.");
            return;
        }

        $template->update([
            'status' => 'aktif',
            'updated_by' => Auth::id(),
        ]);

        $this->dispatch('notify', type: 'success', message: 'Template berhasil diaktifkan kembali');
    }

    public function confirmDelete($id)
    {
        $this->authorizeManage();

        $this->deleteId = $id;
        $this->deleteHasEntryConfirmed = false;
        $this->deleteModalOpen = true;
    }
    public function deleteTemplate()
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($this->deleteId);

        // Aturan (di service): template aktif atau yang sudah digunakan raport tidak dapat dihapus.
        $deleted = $this->attempt(fn () => app(RaportTemplateService::class)->deleteTemplate($template));

        $this->deleteModalOpen = false;
        $this->deleteHasEntryConfirmed = false;
        $this->deleteId = null;

        if ($deleted) {
            $this->dispatch('notify', type: 'success', message: 'Template berhasil dihapus');
        }
    }
    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
        $this->deleteHasEntryConfirmed = false;
    }

    // ===== ITEM MANAGEMENT =====

    public function toggleExpandTemplate($templateId)
    {
        $this->expandedTemplateId = $this->expandedTemplateId === $templateId ? null : $templateId;
    }

    public function createItem($sectionId)
    {
        $this->authorizeManage();

        $this->editingItemId = null;
        $this->itemSectionId = $sectionId;
        $this->nama_materi = '';
        $this->tipe_nilai = 'angka';
        $this->itemModalOpen = true;
    }
    public function editItem($itemId)
    {
        $this->authorizeManage();

        $item = RaportTemplateItem::findOrFail($itemId);
        $this->editingItemId = $itemId;
        $this->itemSectionId = $item->section_id;
        $this->nama_materi = $item->nama_materi;
        $this->tipe_nilai = $item->tipe_nilai;
        $this->itemModalOpen = true;
    }
    public function saveItem()
    {
        $this->authorizeManage();

        $this->validate([
            'nama_materi' => 'required|string|max:255',
            'tipe_nilai' => 'required|in:angka,huruf',
        ]);

        $service = app(RaportTemplateService::class);

        if ($this->editingItemId) {
            $saved = $this->attempt(fn () => $service->updateItem(
                RaportTemplateItem::findOrFail($this->editingItemId),
                ['nama_materi' => $this->nama_materi, 'tipe_nilai' => $this->tipe_nilai],
            ));
            $message = 'Item materi diperbarui';
        } else {
            $saved = $this->attempt(fn () => $service->createItem(
                RaportTemplateSection::findOrFail($this->itemSectionId),
                $this->nama_materi,
                $this->tipe_nilai,
            ));
            $message = 'Item materi ditambahkan';
        }

        if (! $saved) {
            $this->itemModalOpen = false;
            $this->resetItemForm();
            return;
        }

        $this->dispatch('notify', type: 'success', message: $message);
        $this->itemModalOpen = false;
        $this->resetItemForm();
    }
    public function confirmDeleteItem($itemId)
    {
        $this->authorizeManage();

        $this->deleteItemId = $itemId;
        $this->deleteItemModalOpen = true;
    }
    public function deleteItem()
    {
        $this->authorizeManage();

        $item = RaportTemplateItem::findOrFail($this->deleteItemId);
        $deleted = $this->attempt(fn () => app(RaportTemplateService::class)->deleteItem($item));

        $this->deleteItemModalOpen = false;

        if ($deleted) {
            $this->dispatch('notify', type: 'success', message: 'Item materi dihapus');
        }
    }
    public function moveItemUp($itemId)
    {
        $this->authorizeManage();

        $this->attempt(fn () => app(RaportTemplateService::class)->moveItem(RaportTemplateItem::findOrFail($itemId), 'up'));
    }
    public function moveItemDown($itemId)
    {
        $this->authorizeManage();

        $this->attempt(fn () => app(RaportTemplateService::class)->moveItem(RaportTemplateItem::findOrFail($itemId), 'down'));
    }
    public function resetForm()
    {
        $this->templateId = null;
        $this->jenjang = '';
        $this->semester = '';
        $this->tahun_ajaran = '';
        $this->deskripsi = '';
        $this->templateStatus = 'draft';
    }

    public function resetItemForm()
    {
        $this->editingItemId = null;
        $this->itemSectionId = null;
        $this->nama_materi = '';
        $this->tipe_nilai = 'angka';
    }

    // ===== ASSIGN LOKASI =====

    public function openAssignModal(int $templateId): void
    {
        $this->authorizeManage();

        $this->assignTemplateId = $templateId;
        $template = RaportTemplate::with('assignedLocations')->findOrFail($templateId);
        $this->selectedLocationIds = $template->assignedLocations->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->assignModalOpen = true;
    }

    public function saveAssignment(): void
    {
        $this->authorizeManage();

        $template = RaportTemplate::findOrFail($this->assignTemplateId);
        $template->assignedLocations()->sync($this->selectedLocationIds);

        $count = count($this->selectedLocationIds);
        $message = $count > 0 ? "Template di-assign ke {$count} lokasi." : 'Assignment dihapus. Template kini berlaku untuk semua lokasi.';

        $this->dispatch('notify', type: 'success', message: $message);
        $this->assignModalOpen = false;
        $this->assignTemplateId = null;
        $this->selectedLocationIds = [];
    }

    #[Computed]
    public function allLocations()
    {
        return \App\Models\Location::orderBy('name')->get();
    }

    // public function getSemesterOptions()
    // {
    //     if (!$this->jenjang) {
    //         return [];
    //     }

    //     $max = $this->jenjangSemesterMap[$this->jenjang] ?? 0;
    //     return range(1, $max);
    // }

    public function getSemesterOptions()
    {
        if (! $this->jenjang) {
            return [];
        }

        $group = RaportTemplate::groupForJenjang($this->jenjang);

        $max = match ($group) {
            'Caberawit'  => 4,
            'Pra-Remaja' => 6,
            'Remaja'     => 6,
            default      => 0,
        };

        return range(1, $max);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- HEADER PAGE --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Manajemen Template Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Kelola template dan materi raport per jenjang.
            </p>
        </div>
        <flux:button wire:click="createTemplate" icon="plus" class="w-full sm:w-auto justify-center">
            Template Baru
        </flux:button>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4
        bg-white dark:bg-zinc-900 p-4 rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari tahun ajaran..."
            class="w-full sm:flex-1" />

        {{-- <flux:select wire:model.live="filterJenjang" placeholder="Semua Jenjang" class="w-full sm:w-48">
            <option value="">Semua Jenjang</option>
            <option value="CB-PAUD">CB-PAUD</option>
            <option value="CB-A">CB-A</option>
            <option value="CB-B">CB-B</option>
            <option value="CB-C">CB-C</option>
            <option value="PRA-RMJ">PRA-RMJ</option>
            <option value="RMJ">RMJ</option>
        </flux:select> --}}

        <flux:select wire:model.live="filterJenjang" placeholder="Semua Jenjang" class="w-full sm:w-56">
            <option value="">Semua Jenjang</option>
            @foreach (\App\Models\RaportTemplate::JENJANG_GROUPS as $group => $classes)
                <optgroup label="{{ $group }}">
                    @foreach ($classes as $class)
                        <option value="{{ $class }}">{{ $group }} - {{ $class }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="filterStatus" placeholder="Semua Status" class="w-full sm:w-48">
            <option value="">Semua Status</option>
            <option value="draft">Draft</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
        </flux:select>
    </div>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col class="w-12">
                    <col> {{-- Jenjang: kolom utama, menyerap sisa ruang --}}
                    <col class="w-28">
                    <col class="w-28">
                    <col class="w-24">
                    <col class="hidden lg:table-column w-32">
                    <col class="hidden lg:table-column w-36">
                    <col class="w-64">
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase text-zinc-500 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3 font-semibold">No</th>
                        <th class="px-4 py-3 font-semibold">Jenjang</th>
                        <th class="px-4 py-3 font-semibold">Semester</th>
                        <th class="px-4 py-3 font-semibold">Tahun Ajaran</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="hidden lg:table-cell px-4 py-3 font-semibold">Dibuat Oleh</th>
                        <th class="hidden lg:table-cell px-4 py-3 font-semibold">Tanggal Dibuat</th>
                        <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 bg-white dark:bg-zinc-900">
                    @forelse ($this->templates as $template)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">
                            <td class="px-4 py-3 font-medium text-zinc-500 dark:text-zinc-400">
                                {{ $this->templates->firstItem() + $loop->index }}
                            </td>
                            <td class="px-4 py-3 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                        {{-- {{ $template->jenjang }} --}}
                                        {{ $template->jenjang_label }}
                                    </span>
                                    @if ($template->assignedLocations->isNotEmpty())
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300
                                                     border border-blue-200 dark:border-blue-700">
                                            📍 Khusus
                                        </span>
                                    @endif
                                </div>
                                @if ($template->deskripsi)
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 truncate">
                                        {{ $template->deskripsi }}
                                    </p>
                                @endif
                                @if ($template->assignedLocations->isNotEmpty())
                                    <p class="text-xs text-blue-500 dark:text-blue-400 mt-0.5 truncate">
                                        {{ $template->assignedLocations->pluck('name')->join(', ') }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-900 dark:text-zinc-100 whitespace-nowrap">
                                Semester {{ $template->semester }}
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $template->tahun_ajaran }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <flux:badge
                                    :color="$template->status === 'aktif' ? 'lime' : ($template->status === 'draft' ? 'zinc' : 'red')">
                                    {{ ucfirst($template->status) }}
                                </flux:badge>
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 truncate">
                                {{ $template->createdBy->name ?? '-' }}
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                {{ $template->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center flex-wrap gap-1">
                                <flux:button wire:click="toggleExpandTemplate({{ $template->id }})" size="sm"
                                    :icon="$expandedTemplateId === $template->id ? 'chevron-up' : 'chevron-down'"
                                    variant="ghost" title="Lihat / Kelola Items" />
                                <flux:button wire:click="editTemplate({{ $template->id }})" size="sm"
                                    icon="pencil" variant="ghost" title="Edit Template" />
                                <flux:button wire:click="duplicateTemplate({{ $template->id }})" size="sm"
                                    icon="document-duplicate" variant="ghost" title="Duplikat sebagai versi baru (draft)" />
                                <flux:button wire:click="openAssignModal({{ $template->id }})" size="sm"
                                    icon="map-pin" variant="ghost"
                                    class="{{ $template->assignedLocations->isNotEmpty() ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-400 dark:text-zinc-500' }}"
                                    title="{{ $template->assignedLocations->isNotEmpty() ? 'Kelola Lokasi (' . $template->assignedLocations->count() . ')' : 'Assign ke Lokasi' }}" />
                                @if ($template->status === 'draft')
                                    <flux:button wire:click="publishTemplate({{ $template->id }})" size="sm"
                                        icon="check" variant="ghost" class="text-lime-600" title="Publikasikan" />
                                @endif
                                @if ($template->status === 'aktif')
                                    <flux:button wire:click="retractToDraft({{ $template->id }})" size="sm"
                                        icon="arrow-uturn-left" variant="ghost"
                                        class="text-amber-600 dark:text-amber-400"
                                        title="Tarik ke Draft (edit kembali)" />
                                    <flux:button wire:click="deactivateTemplate({{ $template->id }})" size="sm"
                                        icon="x-mark" variant="ghost" class="text-red-600" title="Nonaktifkan" />
                                @endif
                                @if ($template->status === 'nonaktif')
                                    <flux:button wire:click="deactivateTemplate({{ $template->id }})" size="sm"
                                        icon="x-mark" variant="ghost" class="text-red-600" title="Nonaktifkan" />
                                    <flux:button wire:click="reactivateTemplate({{ $template->id }})" size="sm"
                                        icon="arrow-path" variant="ghost" class="text-blue-600"
                                        title="Aktifkan Kembali" />
                                @endif
                                @if ($template->status !== 'aktif')
                                    <flux:button wire:click="confirmDelete({{ $template->id }})" size="sm"
                                        icon="trash" variant="ghost" class="text-red-600"
                                        title="Hapus Template" />
                                @endif
                                </div>
                            </td>
                        </tr>
                        {{-- EXPANDED ROW — SECTIONS & ITEMS --}}
                        @if ($expandedTemplateId === $template->id)
                            <tr class="bg-zinc-50 dark:bg-zinc-800/50">
                                <td colspan="8" class="px-4 py-4">
                                    <div class="space-y-4">
                                        @foreach ($template->sections as $section)
                                            <div
                                                class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-lg p-4">
                                                {{-- SECTION HEADER --}}
                                                <div class="flex items-center justify-between mb-3">
                                                    <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">
                                                        {{ match ($section->section) {
                                                            'alim-faqih' => '🕌 Alim - Faqih',
                                                            'akhlaqul-karimah' => '✨ Akhlaqul Karimah',
                                                            'kemandirian' => '💪 Kemandirian',
                                                            default => $section->getSectionName(),
                                                        } }}
                                                    </h3>
                                                    <flux:button wire:click="createItem({{ $section->id }})"
                                                        size="sm" icon="plus" variant="subtle"
                                                        class="text-lime-600">
                                                        Tambah Item
                                                    </flux:button>
                                                </div>

                                                {{-- ITEMS LIST --}}
                                                <div class="space-y-2">
                                                    @forelse ($section->items()->orderBy('sort_order')->get() as $item)
                                                        <div
                                                            class="flex items-center justify-between bg-zinc-50 dark:bg-zinc-800 p-3 rounded border border-zinc-200 dark:border-zinc-700">
                                                            <div class="flex-1">
                                                                <p
                                                                    class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                                                    {{ $item->nama_materi }}
                                                                </p>
                                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                                                    Tipe: <span
                                                                        class="font-semibold">{{ ucfirst($item->tipe_nilai) }}</span>
                                                                </p>
                                                            </div>
                                                            <div class="flex items-center gap-1">
                                                                @if ($loop->index > 0)
                                                                    <flux:button
                                                                        wire:click="moveItemUp({{ $item->id }})"
                                                                        size="sm" icon="chevron-up"
                                                                        variant="ghost" />
                                                                @endif
                                                                @if ($loop->index < $section->items()->count() - 1)
                                                                    <flux:button
                                                                        wire:click="moveItemDown({{ $item->id }})"
                                                                        size="sm" icon="chevron-down"
                                                                        variant="ghost" />
                                                                @endif
                                                                <flux:button
                                                                    wire:click="editItem({{ $item->id }})"
                                                                    size="sm" icon="pencil" variant="ghost" />
                                                                <flux:button
                                                                    wire:click="confirmDeleteItem({{ $item->id }})"
                                                                    size="sm" icon="trash" variant="ghost"
                                                                    class="text-red-600" />
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <p class="text-sm text-zinc-500 dark:text-zinc-400 italic">
                                                            Belum ada item dalam seksi ini.
                                                        </p>
                                                    @endforelse
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-zinc-500 dark:text-zinc-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.document-text class="size-8 text-zinc-300 dark:text-zinc-700" />
                                    <p class="text-sm font-medium">Belum ada template.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD LIST (Mobile only) --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->templates as $template)
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 shadow-sm">
                {{-- Header: Jenjang + Status --}}
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                {{-- {{ $template->jenjang }} --}}
                                {{ $template->jenjang_label }}
                            </span>
                            @if ($template->assignedLocations->isNotEmpty())
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold
                                             bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300
                                             border border-blue-200 dark:border-blue-700">
                                    📍 Khusus
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            Semester {{ $template->semester }} · TA {{ $template->tahun_ajaran }}
                        </p>
                        @if ($template->deskripsi)
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 truncate">
                                {{ $template->deskripsi }}
                            </p>
                        @endif
                        @if ($template->assignedLocations->isNotEmpty())
                            <p class="text-xs text-blue-500 dark:text-blue-400 mt-1 truncate">
                                {{ $template->assignedLocations->pluck('name')->join(', ') }}
                            </p>
                        @endif
                    </div>
                    <flux:badge
                        :color="$template->status === 'aktif' ? 'lime' : ($template->status === 'draft' ? 'zinc' : 'red')"
                        class="shrink-0">
                        {{ ucfirst($template->status) }}
                    </flux:badge>
                </div>

                {{-- Detail rows --}}
                <div class="grid grid-cols-2 gap-3 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <div class="min-w-0">
                        <p class="text-xs text-zinc-400 dark:text-zinc-500">Dibuat Oleh</p>
                        <p class="text-xs font-medium text-zinc-700 dark:text-zinc-300 truncate">
                            {{ $template->createdBy->name ?? '-' }}
                        </p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-zinc-400 dark:text-zinc-500">Tanggal Dibuat</p>
                        <p class="text-xs font-medium text-zinc-700 dark:text-zinc-300">
                            {{ $template->created_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                </div>

                {{-- Actions — touch-safe min-h-11 (44px) --}}
                <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="toggleExpandTemplate({{ $template->id }})"
                        class="min-h-11 px-3 rounded-lg bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                            text-zinc-600 text-xs font-semibold flex items-center justify-center gap-1.5
                            transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                        <flux:icon
                            :icon="$expandedTemplateId === $template->id ? 'chevron-up' : 'chevron-down'"
                            class="size-3.5 shrink-0" />
                        Item Materi
                    </button>
                    <button wire:click="editTemplate({{ $template->id }})"
                        class="min-h-11 px-3 rounded-lg bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                            text-zinc-600 text-xs font-semibold flex items-center justify-center gap-1.5
                            transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                        <flux:icon.pencil class="size-3.5 shrink-0" /> Edit
                    </button>
                    <button wire:click="duplicateTemplate({{ $template->id }})"
                        class="min-h-11 px-3 rounded-lg bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                            text-zinc-600 text-xs font-semibold flex items-center justify-center gap-1.5
                            transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                        <flux:icon.document-duplicate class="size-3.5 shrink-0" /> Duplikat
                    </button>
                    <button wire:click="openAssignModal({{ $template->id }})"
                        class="min-h-11 px-3 rounded-lg bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                            text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors
                            dark:bg-zinc-800 dark:hover:bg-zinc-700
                            {{ $template->assignedLocations->isNotEmpty() ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-500 dark:text-zinc-400' }}">
                        <flux:icon.map-pin class="size-3.5 shrink-0" />
                        Lokasi{{ $template->assignedLocations->isNotEmpty() ? ' (' . $template->assignedLocations->count() . ')' : '' }}
                    </button>
                    @if ($template->status === 'draft')
                        <button wire:click="publishTemplate({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-lime-50 hover:bg-lime-100 active:bg-lime-200
                                text-lime-700 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-lime-900/20 dark:hover:bg-lime-900/40 dark:text-lime-400">
                            <flux:icon.check class="size-3.5 shrink-0" /> Publikasikan
                        </button>
                    @endif
                    @if ($template->status === 'aktif')
                        <button wire:click="retractToDraft({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 active:bg-amber-200
                                text-amber-700 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-amber-900/20 dark:hover:bg-amber-900/40 dark:text-amber-400">
                            <flux:icon.arrow-uturn-left class="size-3.5 shrink-0" /> Tarik ke Draft
                        </button>
                        <button wire:click="deactivateTemplate({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-red-50 hover:bg-red-100 active:bg-red-200
                                text-red-600 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                            <flux:icon.x-mark class="size-3.5 shrink-0" /> Nonaktifkan
                        </button>
                    @endif
                    @if ($template->status === 'nonaktif')
                        <button wire:click="deactivateTemplate({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-red-50 hover:bg-red-100 active:bg-red-200
                                text-red-600 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                            <flux:icon.x-mark class="size-3.5 shrink-0" /> Nonaktifkan
                        </button>
                        <button wire:click="reactivateTemplate({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-blue-50 hover:bg-blue-100 active:bg-blue-200
                                text-blue-600 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-blue-900/20 dark:hover:bg-blue-900/40 dark:text-blue-400">
                            <flux:icon.arrow-path class="size-3.5 shrink-0" /> Aktifkan
                        </button>
                    @endif
                    @if ($template->status !== 'aktif')
                        <button wire:click="confirmDelete({{ $template->id }})"
                            class="min-h-11 px-3 rounded-lg bg-red-50 hover:bg-red-100 active:bg-red-200
                                text-red-600 text-xs font-semibold flex items-center justify-center gap-1.5
                                transition-colors dark:bg-red-900/20 dark:hover:bg-red-900/40 dark:text-red-400">
                            <flux:icon.trash class="size-3.5 shrink-0" /> Hapus
                        </button>
                    @endif
                </div>

                {{-- EXPANDED: SECTIONS & ITEMS --}}
                @if ($expandedTemplateId === $template->id)
                    <div class="space-y-3 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        @foreach ($template->sections as $section)
                            <div class="bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-lg p-3">
                                {{-- SECTION HEADER --}}
                                <div class="flex items-center justify-between mb-2 gap-2">
                                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 truncate">
                                        {{ match ($section->section) {
                                            'alim-faqih' => '🕌 Alim - Faqih',
                                            'akhlaqul-karimah' => '✨ Akhlaqul Karimah',
                                            'kemandirian' => '💪 Kemandirian',
                                            default => $section->getSectionName(),
                                        } }}
                                    </h3>
                                    <button wire:click="createItem({{ $section->id }})"
                                        class="shrink-0 min-h-11 min-w-11 rounded-lg text-lime-600
                                            flex items-center justify-center dark:text-lime-400">
                                        <flux:icon.plus class="size-4" />
                                    </button>
                                </div>

                                {{-- ITEMS LIST --}}
                                <div class="space-y-2">
                                    @forelse ($section->items()->orderBy('sort_order')->get() as $item)
                                        <div
                                            class="flex items-center justify-between gap-2 bg-white dark:bg-zinc-900 p-3 rounded border border-zinc-200 dark:border-zinc-700">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                                    {{ $item->nama_materi }}
                                                </p>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                                    Tipe: <span class="font-semibold">{{ ucfirst($item->tipe_nilai) }}</span>
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                @if ($loop->index > 0)
                                                    <button wire:click="moveItemUp({{ $item->id }})"
                                                        class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-zinc-500 dark:text-zinc-400">
                                                        <flux:icon.chevron-up class="size-4" />
                                                    </button>
                                                @endif
                                                @if ($loop->index < $section->items()->count() - 1)
                                                    <button wire:click="moveItemDown({{ $item->id }})"
                                                        class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-zinc-500 dark:text-zinc-400">
                                                        <flux:icon.chevron-down class="size-4" />
                                                    </button>
                                                @endif
                                                <button wire:click="editItem({{ $item->id }})"
                                                    class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-zinc-500 dark:text-zinc-400">
                                                    <flux:icon.pencil class="size-4" />
                                                </button>
                                                <button wire:click="confirmDeleteItem({{ $item->id }})"
                                                    class="min-h-11 min-w-11 flex items-center justify-center rounded-lg text-red-600 dark:text-red-400">
                                                    <flux:icon.trash class="size-4" />
                                                </button>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-zinc-500 dark:text-zinc-400 italic">
                                            Belum ada item dalam seksi ini.
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-3 py-16 text-zinc-400 dark:text-zinc-600">
                <flux:icon.document-text class="size-12 opacity-40" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Belum ada template.</p>
            </div>
        @endforelse
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $this->templates->links() }}
    </div>

    {{-- MODAL TEMPLATE FORM --}}
    <flux:modal wire:model="modalOpen" class="w-full max-w-2xl">
        <form wire:submit="saveTemplate" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                    {{ $templateId ? 'Edit Template Raport' : 'Template Raport Baru' }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- <flux:select wire:model.live="jenjang" label="Jenjang" required>
                    <option value="">Pilih Jenjang</option>
                    <option value="CB-PAUD">CB-PAUD</option>
                    <option value="CB-A">CB-A</option>
                    <option value="CB-B">CB-B</option>
                    <option value="CB-C">CB-C</option>
                    <option value="PRA-RMJ">PRA-RMJ</option>
                    <option value="RMJ">RMJ</option>
                </flux:select> --}}

                <flux:select wire:model.live="jenjang" label="Jenjang" required>
                    <option value="">Pilih Jenjang</option>
                    @foreach (\App\Models\RaportTemplate::JENJANG_GROUPS as $group => $classes)
                        <optgroup label="{{ $group }}">
                            @foreach ($classes as $class)
                                <option value="{{ $class }}">{{ $group }} - {{ $class }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </flux:select>

                <flux:select wire:model="semester" label="Semester" required>
                    <option value="">Pilih Semester</option>
                    @foreach ($this->getSemesterOptions() as $sem)
                        <option value="{{ $sem }}">Semester {{ $sem }}</option>
                    @endforeach
                </flux:select>
            </div>

            <flux:input wire:model="tahun_ajaran" label="Tahun Ajaran" placeholder="2026/2027" required />

            <flux:textarea wire:model="deskripsi" label="Deskripsi (Opsional)"
                placeholder="Catatan internal tentang template ini..." rows="3" />

            <div class="flex justify-end gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('modalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="submit" variant="primary">
                    Simpan Template
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DELETE TEMPLATE --}}
    @php
        $deleteEntryCount = $deleteId ? \App\Models\RaportTemplate::find($deleteId)?->entries()->count() : 0;
    @endphp
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div>
                @if ($deleteEntryCount > 0)
                    <h2 class="font-bold text-red-600 dark:text-red-400">Template tidak dapat dihapus</h2>
                    <div
                        class="mt-2 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                        <p class="text-sm font-semibold text-red-700 dark:text-red-400">
                            Template ini sudah digunakan oleh {{ $deleteEntryCount }} raport generus.
                        </p>
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1">
                            Agar data raport historis tidak hilang, template yang sudah digunakan tidak dapat
                            diubah atau dihapus. Gunakan tombol Duplikat untuk membuat versi baru, lalu
                            nonaktifkan template lama jika sudah tidak dipakai.
                        </p>
                    </div>
                @else
                    <h2 class="font-bold text-zinc-900 dark:text-white">Hapus Template Raport?</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Template beserta semua section dan item materi akan dihapus permanen.
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                @endif
            </div>
            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="cancelDelete()" variant="ghost">
                    {{ $deleteEntryCount > 0 ? 'Tutup' : 'Batal' }}
                </flux:button>
                @if ($deleteEntryCount === 0)
                    <flux:button type="button" wire:click="deleteTemplate()" variant="danger">
                        Hapus
                    </flux:button>
                @endif
            </div>
        </div>
    </flux:modal>

    {{-- MODAL DELETE ITEM --}}
    <flux:modal wire:model="deleteItemModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white">Hapus Item Materi?</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('deleteItemModalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="deleteItem()" variant="danger">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL ASSIGN LOKASI --}}
    <flux:modal wire:model="assignModalOpen" class="w-full max-w-lg">
        <div class="space-y-5">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                    Assign Template ke Lokasi
                </h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Centang lokasi yang boleh mengisi template ini.<br>
                    <span class="font-medium text-zinc-600 dark:text-zinc-300">
                        Jika tidak ada yang dipilih, template berlaku untuk semua lokasi (universal).
                    </span>
                </p>
            </div>

            {{-- Info template yang sedang di-assign --}}
            @if ($assignTemplateId)
                @php $assignedTemplate = \App\Models\RaportTemplate::find($assignTemplateId); @endphp
                @if ($assignedTemplate)
                    <div
                        class="flex items-center gap-3 px-4 py-3 bg-zinc-50 dark:bg-zinc-800
                                border border-zinc-200 dark:border-zinc-700 rounded-lg">
                        <flux:icon.document-text class="size-5 text-zinc-400 shrink-0" />
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                {{-- {{ $assignedTemplate->jenjang }} — Semester {{ $assignedTemplate->semester }} --}}
                                {{ $assignedTemplate->jenjang_label }} — Semester {{ $assignedTemplate->semester }}
                                <span class="font-normal text-zinc-500">TA
                                    {{ $assignedTemplate->tahun_ajaran }}</span>
                            </p>
                            @if ($assignedTemplate->deskripsi)
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                    {{ $assignedTemplate->deskripsi }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            @endif

            {{-- Checklist lokasi --}}
            <div
                class="space-y-1 max-h-72 overflow-y-auto pr-1
                        border border-zinc-200 dark:border-zinc-700 rounded-lg divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($this->allLocations as $location)
                    <label
                        class="flex items-center gap-3 px-4 py-2.5
                                  hover:bg-zinc-50 dark:hover:bg-zinc-800/60
                                  cursor-pointer transition-colors">
                        <input type="checkbox" wire:model="selectedLocationIds" value="{{ $location->id }}"
                            class="rounded border-zinc-300 dark:border-zinc-600
                                      text-blue-600 focus:ring-blue-500" />
                        <span class="flex-1 text-sm text-zinc-800 dark:text-zinc-200">
                            {{ $location->name }}
                        </span>
                        @if (isset($location->village))
                            <span class="text-xs text-zinc-400 dark:text-zinc-500">
                                {{ $location->village }}
                            </span>
                        @endif
                    </label>
                @endforeach
            </div>

            {{-- Summary dipilih --}}
            @if (count($selectedLocationIds) > 0)
                <p class="text-xs text-blue-600 dark:text-blue-400 font-medium">
                    📍 {{ count($selectedLocationIds) }} lokasi dipilih — template akan bersifat khusus.
                </p>
            @else
                <p class="text-xs text-zinc-400 dark:text-zinc-500">
                    Belum ada lokasi dipilih — template akan berlaku universal.
                </p>
            @endif

            <div class="flex justify-end gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('assignModalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="saveAssignment()" variant="primary" icon="check">
                    Simpan Assignment
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL ITEM FORM --}}
    <flux:modal wire:model="itemModalOpen" class="w-full max-w-xl">
        <form wire:submit="saveItem" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                    {{ $editingItemId ? 'Edit Item Materi' : 'Item Materi Baru' }}
                </h2>
            </div>

            <div class="space-y-4">
                <flux:input wire:model="nama_materi" label="Nama Materi"
                    placeholder="Contoh: Hafalan Surat, Bacaan Al-Qur'an, dll." required />

                <flux:select wire:model="tipe_nilai" label="Tipe Nilai" required>
                    <option value="angka">Angka (0-100)</option>
                    <option value="huruf">Huruf (A, B, C, D)</option>
                </flux:select>

                @if ($tipe_nilai === 'angka')
                    <div
                        class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded p-3">
                        <p class="text-xs text-blue-900 dark:text-blue-100">
                            <strong>Skala Nilai Angka:</strong><br>
                            91-100: Sangat Baik | 81-90: Baik | 71-80: Cukup | &lt;71: Kurang
                        </p>
                    </div>
                @elseif ($tipe_nilai === 'huruf')
                    <div
                        class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded p-3">
                        <p class="text-xs text-blue-900 dark:text-blue-100">
                            <strong>Skala Nilai Huruf:</strong><br>
                            A: Sangat Baik | B: Baik | C: Cukup | D: Kurang
                        </p>
                    </div>
                @endif
            </div>

            <div class="flex justify-end gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="$set('itemModalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button type="submit" variant="primary">
                    Simpan Item
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
