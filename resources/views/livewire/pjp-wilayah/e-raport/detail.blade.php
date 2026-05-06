<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Detail Raport')] class extends Component {

    public $entryId;
    public $entry;
    public $generus;
    public $template;

    public function mount($entryId)
    {
        $this->entryId = $entryId;
        $user = Auth::user();

        // Load entry
        $this->entry = RaportEntry::findOrFail($entryId);
        $this->generus = $this->entry->generus;
        $this->template = $this->entry->template;

        // Validate access - PJP yang membuat atau role lain yang berhak
        if ($user->hasRole('pjp-wilayah') && $this->entry->pjp_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke raport ini.');
        }
    }

    #[Computed]
    public function sections()
    {
        return $this->template->sections()->with('items')->orderBy('sort_order')->get();
    }

    public function backToList()
    {
        return redirect()->route('pjp-wilayah.e-raport.list');
    }

    public function downloadPDF()
    {
        // TODO: Implementasi download PDF di Phase 3
        $this->dispatch('notify-info', 'Fitur download PDF akan segera tersedia.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- BREADCRUMB --}}
    <div class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
        <a href="{{ route('pjp-wilayah.e-raport.list') }}" class="hover:text-zinc-700 dark:hover:text-zinc-200">
            Data Raport Kelompok
        </a>
        <span>/</span>
        <span class="font-medium text-zinc-900 dark:text-zinc-100">Detail Raport</span>
    </div>

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Detail Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                {{ $this->generus->name }} ({{ $this->template->jenjang }}) - Semester {{ $this->template->semester }}
            </p>
        </div>
        <div class="flex gap-2">
            <flux:button
                :href="route('pjp-wilayah.e-raport.preview', $this->entryId)"
                icon="document-magnifying-glass"
                variant="primary"
                wire:navigate>
                Preview Raport
            </flux:button>
            <flux:button wire:click="downloadPDF" icon="arrow-down-tray" variant="ghost">
                Download PDF
            </flux:button>
            <flux:button wire:click="backToList" icon="arrow-left" variant="ghost">
                Kembali
            </flux:button>
        </div>
    </div>

    {{-- STATUS BADGE --}}
    <div class="flex items-center gap-2">
        <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Status:</span>
        @if ($this->entry->status === 'selesai')
            <flux:badge color="green">✅ Selesai</flux:badge>
        @elseif ($this->entry->status === 'sedang-diisi')
            <flux:badge color="amber">🔄 Sedang Diisi</flux:badge>
        @else
            <flux:badge color="gray">⏳ Belum Diisi</flux:badge>
        @endif
    </div>

    {{-- FORM CONTAINER (READ-ONLY) --}}
    <div class="space-y-6">

        {{-- DATA GENERUS --}}
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Generus</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama</label>
                    <p class="text-zinc-900 dark:text-zinc-100 font-semibold">{{ $this->generus->name }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Jenjang</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->template->jenjang }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Tahun Ajaran</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->template->tahun_ajaran }}</p>
                </div>
            </div>
        </div>

        {{-- MATERI SECTION (READ-ONLY) --}}
        @foreach ($this->sections as $section)
            <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-6 pb-4 border-b border-zinc-200 dark:border-zinc-700">
                    {{ $section->getSectionName() }}
                </h2>

                <div class="space-y-6">
                    @foreach ($section->items as $item)
                        @php
                            $entryValue = $this->entry->values()
                                ->where('template_item_id', $item->id)
                                ->first();
                        @endphp

                        <div class="pb-6 border-b border-zinc-200 dark:border-zinc-700 last:border-0 last:pb-0">
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                                {{ $item->nama_materi }}
                                <span class="text-xs text-zinc-500 ml-2">({{ ucfirst($item->tipe_nilai) }})</span>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                {{-- NILAI DISPLAY --}}
                                <div>
                                    <div class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                                        @if ($entryValue)
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">Nilai:</p>
                                            <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $entryValue->nilai ?? '-' }}</p>
                                            <p class="text-xs text-zinc-500 mt-1">{{ $entryValue->getNilaiDescription() }}</p>
                                        @else
                                            <p class="text-sm text-zinc-500 italic">Belum diisi</p>
                                        @endif
                                    </div>
                                </div>

                                {{-- CAPAIAN TARGET DISPLAY --}}
                                <div>
                                    <div class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                                        @if ($entryValue && $entryValue->capaian_target)
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">Capaian Target:</p>
                                            <p class="text-zinc-900 dark:text-zinc-100 text-sm">{{ $entryValue->capaian_target }}</p>
                                        @else
                                            <p class="text-sm text-zinc-500 italic">Belum ada catatan</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- DATA TANDA TANGAN & CATATAN --}}
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Tanda Tangan & Catatan</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Guru Kelas</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->entry->nama_guru_kelas ?? '-' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Kepala TPA</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->entry->nama_kepala_tpa ?? '-' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Orang Tua / Wali</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->entry->nama_orang_tua_wali ?? '-' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Tempat Tanda Tangan</label>
                    <p class="text-zinc-900 dark:text-zinc-100">{{ $this->entry->tempat_tanda_tangan ?? '-' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Tanggal Tanda Tangan</label>
                    <p class="text-zinc-900 dark:text-zinc-100">
                        {{ $this->entry->tanggal_tanda_tangan?->format('d-m-Y') ?? '-' }}
                    </p>
                </div>
            </div>

            @if ($this->entry->catatan_guru)
                <div>
                    <label class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Catatan Guru</label>
                    <div class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700 mt-2">
                        <p class="text-zinc-900 dark:text-zinc-100 text-sm whitespace-pre-wrap">{{ $this->entry->catatan_guru }}</p>
                    </div>
                </div>
            @endif
        </div>

        {{-- METADATA --}}
        <div class="bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 text-xs text-zinc-600 dark:text-zinc-400">
            <p>Dibuat: {{ $this->entry->created_at->format('d-m-Y H:i') }}</p>
            <p>Diperbarui: {{ $this->entry->updated_at->format('d-m-Y H:i') }}</p>
        </div>
    </div>
</div>
