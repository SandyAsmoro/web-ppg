<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

new #[Layout('components.layouts.app')] #[Title('Detail Raport')] class extends Component {
    public $entryId;
    public $entry;
    public $generus;
    public $template;

    public bool $yearReadOnly = false;
    public bool $yearReadOnlyLegacy = false;

    public function mount($entryId)
    {
        $this->entry = RaportEntry::findOrFail($entryId);
        // Otorisasi terpusat (RaportEntryPolicy) — sama dengan preview & PDF
        abort_unless(
            Gate::allows('view', $this->entry),
            403,
            'Anda tidak memiliki akses ke raport ini.'
        );

        $this->generus = $this->entry->generus;
        $this->template = $this->entry->template;
        $this->yearReadOnly = ! app(\App\Services\ERaport\AcademicCalendarService::class)->isEntryEditable($this->entry);
        $this->yearReadOnlyLegacy = ! $this->entry->academic_period_id;
    }

    #[Computed]
    public function sections()
    {
        return $this->template->sections()->with('items')->orderBy('sort_order')->get();
    }

    #[Computed]
    public function previewRoute()
    {
        $user = Auth::user();
        if ($user->hasRole('super-admin')) {
            return route('admin.e-raport.entry.preview', $this->entryId);
        } elseif ($user->hasRole('admin-bidang')) {
            return route('bidang.e-raport.entry.preview', $this->entryId);
        }
        return route('pjp-wilayah.e-raport.preview', $this->entryId);
    }

    #[Computed]
    public function pdfRoute()
    {
        $user = Auth::user();
        if ($user->hasRole('super-admin')) {
            return route('admin.e-raport.entry.preview.pdf', $this->entryId);
        } elseif ($user->hasRole('admin-bidang')) {
            return route('bidang.e-raport.entry.preview.pdf', $this->entryId);
        }
        return route('pjp-wilayah.e-raport.preview.pdf', $this->entryId);
    }

    public function backToList()
    {
        $user = Auth::user();
        if ($user->hasRole('super-admin')) {
            return redirect()->route('admin.e-raport.entry.status');
        } elseif ($user->hasRole('admin-bidang')) {
            return redirect()->route('bidang.e-raport.entry.status');
        }
        return redirect()->route('pjp-wilayah.e-raport.list');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- BREADCRUMB --}}
    <div class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
        @php
            $backRoute = Auth::user()->hasRole('super-admin')
                ? route('admin.e-raport.entry.status')
                : (Auth::user()->hasRole('admin-bidang')
                    ? route('bidang.e-raport.entry.status')
                    : route('pjp-wilayah.e-raport.list'));
        @endphp
        <a href="{{ $backRoute }}"
            class="hover:text-zinc-700 dark:hover:text-zinc-200 transition-colors min-h-11 flex items-center">
            @if (Auth::user()->hasRole('pjp-wilayah'))
                Data Raport Kelompok
            @else
                Status Pengisian Raport
            @endif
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
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <flux:button :href="$this->previewRoute" icon="document-magnifying-glass" variant="primary"
                class="w-full sm:w-auto justify-center" wire:navigate>
                Preview Raport
            </flux:button>
            <flux:button :href="$this->pdfRoute" icon="arrow-down-tray" variant="ghost"
                class="w-full sm:w-auto justify-center" target="_blank">
                Download PDF
            </flux:button>
            <flux:button wire:click="backToList" icon="arrow-left" variant="ghost"
                class="w-full sm:w-auto justify-center">
                Kembali
            </flux:button>
        </div>
    </div>

    @if ($this->yearReadOnly)
        <div class="flex items-start gap-3 bg-zinc-100 dark:bg-zinc-800
                    border border-zinc-300 dark:border-zinc-600 rounded-xl p-4 shadow-sm" role="status">
            <span class="text-2xl shrink-0">🔒</span>
            <div>
                <p class="font-semibold text-zinc-800 dark:text-zinc-200">
                    {{ $this->yearReadOnlyLegacy ? 'Data Historis' : 'Tahun Ajaran Tidak Aktif' }}
                </p>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">
                    @if ($this->yearReadOnlyLegacy)
                        Raport ini adalah data historis tanpa periode akademik.
                    @else
                        Raport ini berasal dari tahun ajaran yang sudah tidak aktif.
                    @endif
                    Data hanya dapat dilihat dan tidak dapat diubah.
                </p>
            </div>
        </div>
    @endif

    {{-- STATUS BADGE --}}
    <div class="flex items-center gap-2">
        <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Status:</span>
        @if ($this->entry->status === 'selesai')
            <flux:badge color="emerald">✅ Selesai</flux:badge>
        @elseif ($this->entry->status === 'sedang-diisi')
            <flux:badge color="blue">🔄 Sedang Diisi</flux:badge>
        @else
            <flux:badge color="zinc">⏳ Belum Diisi</flux:badge>
        @endif
    </div>

    {{-- SECTION NAVIGATOR (sticky) --}}
    <div class="sticky top-0 z-10 -mx-4 md:-mx-8 px-4 md:px-8 py-2
                bg-white/90 dark:bg-zinc-950/90 backdrop-blur-sm
                border-b border-zinc-200 dark:border-zinc-700
                flex gap-2 overflow-x-auto no-scrollbar">
        <a href="#section-generus"
           class="shrink-0 px-3 py-1.5 rounded-full text-xs font-semibold
                  bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300
                  hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors no-underline">
            Data Generus
        </a>
        @foreach ($this->sections as $section)
            <a href="#section-{{ $section->id }}"
               class="shrink-0 px-3 py-1.5 rounded-full text-xs font-semibold
                      bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300
                      hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors no-underline">
                {{ $section->getSectionName() }}
            </a>
        @endforeach
        <a href="#section-ttd"
           class="shrink-0 px-3 py-1.5 rounded-full text-xs font-semibold
                  bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300
                  hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors no-underline">
            TTD &amp; Catatan
        </a>
    </div>

    {{-- FORM CONTAINER (READ-ONLY) --}}
    <div class="space-y-6">

        {{-- DATA GENERUS --}}
        <div id="section-generus" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Generus</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama</label>
                    <p class="text-zinc-900 dark:text-zinc-100 font-semibold text-sm sm:text-base">{{ $this->generus->name }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Jenjang</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->template->jenjang }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Tahun Ajaran</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->template->tahun_ajaran }}</p>
                </div>
            </div>
        </div>

        {{-- MATERI SECTION (READ-ONLY) --}}
        @foreach ($this->sections as $section)
            <div id="section-{{ $section->id }}" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm scroll-mt-20">
                <h2
                    class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4 sm:mb-6 pb-3 sm:pb-4 border-b border-zinc-200 dark:border-zinc-700">
                    {{ $section->getSectionName() }}
                </h2>

                <div class="space-y-4 sm:space-y-6">
                    @foreach ($section->items as $item)
                        @php
                            $entryValue = $this->entry->values()->where('template_item_id', $item->id)->first();
                        @endphp

                        <div class="pb-4 sm:pb-6 border-b border-zinc-200 dark:border-zinc-700 last:border-0 last:pb-0">
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                                {{ $item->nama_materi }}
                                <span class="text-xs text-zinc-500 ml-2">({{ ucfirst($item->tipe_nilai) }})</span>
                            </label>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                {{-- NILAI DISPLAY --}}
                                <div>
                                    <div
                                        class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700 text-sm">
                                        @if ($entryValue)
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Nilai:</p>
                                            <p class="font-semibold text-zinc-900 dark:text-zinc-100 mt-0.5">
                                                {{ $entryValue->nilai ?? '-' }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">
                                                {{ $entryValue->getNilaiDescription() }}</p>
                                        @else
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400 italic">Belum diisi</p>
                                        @endif
                                    </div>
                                </div>

                                {{-- CAPAIAN TARGET DISPLAY --}}
                                <div>
                                    <div
                                        class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700 text-sm">
                                        @if ($entryValue && $entryValue->capaian_target)
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Capaian Target:</p>
                                            <p class="text-zinc-900 dark:text-zinc-100 text-sm mt-0.5">
                                                {{ $entryValue->capaian_target }}</p>
                                        @else
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400 italic">Belum ada catatan</p>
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
        <div id="section-ttd" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Tanda Tangan & Catatan</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Guru Kelas</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->entry->nama_guru_kelas ?? '-' }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Kepala TPA</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->entry->nama_kepala_tpa ?? '-' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama Orang Tua / Wali</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->entry->nama_orang_tua_wali ?? '-' }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Tempat Tanda Tangan</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->entry->tempat_tanda_tangan ?? '-' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Tanggal Tanda Tangan</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">
                        {{ $this->entry->tanggal_tanda_tangan?->format('d-m-Y') ?? '-' }}
                    </p>
                </div>
            </div>

            @if ($this->entry->catatan_guru)
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Catatan Guru</label>
                    <div
                        class="bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700 mt-2">
                        <p class="text-zinc-900 dark:text-zinc-100 text-sm whitespace-pre-wrap">
                            {{ $this->entry->catatan_guru }}</p>
                    </div>
                </div>
            @endif
        </div>

        {{-- RIWAYAT PERUBAHAN (read-only) --}}
        <x-raport-audit-history :entry="$this->entry" />

        {{-- METADATA --}}
        <div
            class="bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 text-xs text-zinc-600 dark:text-zinc-400 space-y-1">
            <p><span class="font-medium">Dibuat:</span> {{ $this->entry->created_at->format('d-m-Y H:i') }}</p>
            <p><span class="font-medium">Diperbarui:</span> {{ $this->entry->updated_at->format('d-m-Y H:i') }}</p>
        </div>
    </div>
</div>
