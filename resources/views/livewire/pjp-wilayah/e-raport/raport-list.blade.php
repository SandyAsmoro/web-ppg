<?php

use Flux\Flux;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\Generus;
use App\Models\Location;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Exceptions\ERaport\RaportCorrectionException;
use App\Services\ERaport\RaportCorrectionService;

new #[Layout('components.layouts.app')] #[Title('Data Raport Kelompok')] class extends Component {
    // null  = tampilkan daftar template
    // int   = tampilkan daftar generus untuk template tersebut
    public ?int $selectedTemplateId = null;

    public string $search = '';

    // Filter kelompok — hanya relevan/ditampilkan untuk PJP level desa,
    // karena PJP level kelompok memang hanya melihat generus di kelompoknya sendiri.
    public string $filterLocation = '';

    // Tambahkan property
    public $deleteEntryId = null;
    public $deleteEntryModalOpen = false;
    public $unlockEntryId = null;
    public $unlockModalOpen = false;

    /** Filter periode: id periode akademik, 'legacy' (tanpa periode), atau '' (semua). */
    public string $periodFilter = '';

    public function mount(): void
    {
        $active = app(\App\Services\ERaport\AcademicCalendarService::class)->activePeriod();
        $this->periodFilter = (string) ($active?->id ?? '');
    }

    public function updatedPeriodFilter(): void
    {
        $this->selectedTemplateId = null;
    }
    public string $unlockReason = '';

    // ── HELPER: mapping jenjang template → kondisi query generus ────────────
    // private function applyJenjangFilter($query, string $jenjang)
    // {
    //     return match ($jenjang) {
    //         'CB-PAUD' => $query->where('level', 'Caberawit')->where('caberawit_level', 'PAUD'),
    //         'CB-A' => $query->where('level', 'Caberawit')->where('caberawit_level', 'A'),
    //         'CB-B' => $query->where('level', 'Caberawit')->where('caberawit_level', 'B'),
    //         'CB-C' => $query->where('level', 'Caberawit')->where('caberawit_level', 'C'),
    //         'PRA-RMJ' => $query->where('level', 'Pra-Remaja'),
    //         'RMJ' => $query->where('level', 'Remaja'),
    //         default => $query->where('level', $jenjang),
    //     };
    // }

    private function applyJenjangFilter($query, string $jenjang)
    {
        return RaportTemplate::filterGenerusByJenjang($query, $jenjang);
    }

    // ── COMPUTED: daftar template aktif ─────────────────────────────────────
    #[Computed]
    public function activeTemplates()
    {
        $user = Auth::user();
        $locationId = $user->location_id;
        $calendar = app(\App\Services\ERaport\AcademicCalendarService::class);

        $isYearFilter = str_starts_with($this->periodFilter, 'year:');

        $query = RaportTemplate::query();

        if ($isYearFilter) {
            // Filter historis per TAHUN AJARAN (boleh aktif maupun nonaktif):
            // tampilkan template APA PUN statusnya (aktif/nonaktif), supaya
            // raport historis tidak hilang hanya karena template-nya sudah
            // dinonaktifkan. Hanya dipakai PJP untuk MELIHAT, bukan membuat
            // raport baru — pembuatan/pengeditan tetap dijaga di backend
            // lewat AcademicCalendarService::assertEntryEditable().
            $yearId = (int) substr($this->periodFilter, 5);
            $year = \App\Models\AcademicYear::find($yearId);

            $query->when(
                $year,
                fn ($q) => $q->where('tahun_ajaran', $year->name),
                fn ($q) => $q->whereRaw('1 = 0'),
            );
        } else {
            $query->active()
                ->when($this->periodFilter !== '' && $this->periodFilter !== 'legacy', function ($q) use ($calendar) {
                    // Template untuk periode terpilih: tahun ajaran sama dan semester materi sesuai ganjil-genap.
                    $period = \App\Models\AcademicPeriod::with('academicYear')->find((int) $this->periodFilter);
                    if (! $period) {
                        $q->whereRaw('1 = 0');

                        return;
                    }
                    $q->where('tahun_ajaran', $period->academicYear->name)
                        ->whereIn('semester', \App\Services\ERaport\AcademicSemesterMap::materialSemestersFor((int) $period->semester));
                })
                ->when($this->periodFilter === 'legacy', function ($q) {
                    // Template lama: tahun ajaran belum tercatat sebagai tahun ajaran akademik.
                    $q->whereNotIn('tahun_ajaran', \App\Models\AcademicYear::query()->select('name'));
                });
        }

        return $query
            ->where(function ($query) use ($locationId) {
                // Template universal: tidak punya assignment lokasi sama sekali
                $query
                    ->whereDoesntHave('assignedLocations')
                    // ATAU template yang memang di-assign ke lokasi user ini
                    ->orWhereHas('assignedLocations', function ($q) use ($locationId) {
                        $q->where('location_id', $locationId);
                    });
            })
            ->orderBy('jenjang')
            ->orderBy('semester')
            ->get();
    }

    // ── COMPUTED: template yang sedang dipilih ───────────────────────────────
    #[Computed]
    public function selectedTemplate()
    {
        if (!$this->selectedTemplateId) {
            return null;
        }
        return RaportTemplate::find($this->selectedTemplateId);
    }

    // ── COMPUTED: daftar kelompok dalam wilayah desa PJP, untuk filter ──────
    // Hanya relevan untuk pjp_level 'desa' (PJP kelompok cuma punya 1 kelompok).
    #[Computed]
    public function desaLocations()
    {
        $user = Auth::user();

        if ($user->pjp_level !== 'desa' || !$user->scope_bidang) {
            return collect();
        }

        return Location::where('village', $user->scope_bidang)
            ->where('name', '!=', 'Pondok Pesantren')
            ->orderBy('name')
            ->get();
    }

    // ── COMPUTED: daftar generus + status entry untuk template terpilih ─────
    #[Computed]
    public function generusData()
    {
        if (!$this->selectedTemplateId) {
            return collect();
        }

        $user = Auth::user();
        $template = $this->selectedTemplate;

        // Ambil generus sesuai jenjang template DAN wilayah PJP
        $generuses = $this->applyJenjangFilter(Generus::query(), $template->jenjang)
            ->with('location')
            ->where(function ($q) use ($user) {
                if ($user->pjp_level === 'kelompok' && $user->location_id) {
                    $q->where('location_id', $user->location_id);
                } elseif ($user->pjp_level === 'desa') {
                    $q->whereHas('location', fn($lq) => $lq->where('village', $user->scope_bidang));
                }
            })
            // Filter kelompok tambahan — hanya berlaku untuk PJP desa (PJP
            // kelompok sudah otomatis ter-scope ke 1 kelompok di atas).
            ->when(
                $user->pjp_level === 'desa' && $this->filterLocation,
                fn($q) => $q->where('location_id', $this->filterLocation),
            )
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();

        return $generuses->map(function ($generus) {
            $entry = RaportEntry::where('template_id', $this->selectedTemplateId)->where('generus_id', $generus->id)->first();

            return [
                'generus' => $generus,
                'entry' => $entry,
                'status' => $entry?->status ?? 'belum-diisi',
            ];
        });
    }

    // ── ACTIONS ──────────────────────────────────────────────────────────────
    public function selectTemplate(int $templateId): void
    {
        $this->selectedTemplateId = $templateId;
        $this->search = '';
        $this->filterLocation = '';
    }

    public function backToTemplates(): void
    {
        $this->selectedTemplateId = null;
        $this->search = '';
        $this->filterLocation = '';
    }

    public function startFilling(int $generusId): void
    {
        if (app(\App\Services\ERaport\AcademicCalendarService::class)->activePeriod() === null) {
            Flux::toast(text: 'Belum ada periode akademik aktif, sehingga raport baru belum dapat dibuat.', variant: 'danger');

            return;
        }

        redirect()->route('pjp-wilayah.e-raport.entry', [
            'generusId' => $generusId,
            'templateId' => $this->selectedTemplateId,
        ]);
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'selesai' => 'Selesai',
            'sedang-diisi' => 'Sedang Diisi',
            default => 'Belum Diisi',
        };
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'selesai' => 'green',
            'sedang-diisi' => 'blue',
            default => 'zinc',
        };
    }

    // ── HELPER: cek apakah user boleh mengelola (edit/hapus) entry ini ──────
    public function canManageEntry(?RaportEntry $entry): bool
    {
        if (!$entry) {
            return false;
        }

        $user = Auth::user();

        if ($user->pjp_level === 'kelompok' && $user->location_id) {
            return $entry->location_id === $user->location_id;
        }

        if ($user->pjp_level === 'desa' && $user->scope_bidang) {
            $village = $entry->generus?->location?->village;
            return $village !== null && $village === $user->scope_bidang;
        }

        return false;
    }

    // Tambahkan methods
    public function confirmDeleteEntry($entryId)
    {
        $entry = RaportEntry::findOrFail($entryId);

        // PJP hanya bisa hapus entry di wilayahnya sendiri (kelompok / desa)
        if (!$this->canManageEntry($entry)) {
            Flux::toast(text: 'Anda tidak memiliki akses untuk menghapus data ini.', variant: 'danger');
            return;
        }

        $this->deleteEntryId = $entryId;
        $this->deleteEntryModalOpen = true;
    }

    public function deleteEntry()
    {
        $entry = RaportEntry::findOrFail($this->deleteEntryId);

        // Double-check otorisasi di server
        if (!$this->canManageEntry($entry)) {
            abort(403);
        }

        // Raport dari tahun ajaran nonaktif (atau data legacy) tidak boleh dihapus.
        try {
            app(\App\Services\ERaport\AcademicCalendarService::class)->assertEntryEditable($entry);
        } catch (\App\Exceptions\ERaport\AcademicCalendarException $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger');
            $this->deleteEntryModalOpen = false;
            $this->deleteEntryId = null;
            return;
        }

        $entry->delete();
        unset($this->generusData);

        Flux::toast(text: 'Data raport generus berhasil dihapus', variant: 'success');
        $this->deleteEntryModalOpen = false;
        $this->deleteEntryId = null;
    }

    public function cancelDeleteEntry()
    {
        $this->deleteEntryModalOpen = false;
        $this->deleteEntryId = null;
    }

    public function confirmUnlockEntry($entryId)
    {
        $entry = RaportEntry::findOrFail($entryId);

        // Hak koreksi diperiksa lewat Policy (terpisah dari hak melihat/mengelola)
        if (!Gate::allows('reopen', $entry)) {
            Flux::toast(text: 'Anda tidak memiliki akses untuk mengedit data ini.', variant: 'danger');
            return;
        }

        $this->unlockEntryId = $entryId;
        $this->unlockReason = '';
        $this->resetErrorBag('unlockReason');
        $this->unlockModalOpen = true;
    }

    // Jalur pembukaan ini memakai service yang sama dengan halaman entry:
    // otorisasi, alasan wajib, perubahan status, dan audit log dalam satu transaksi.
    public function unlockAndEdit()
    {
        $entry = RaportEntry::findOrFail($this->unlockEntryId);

        // Double-check server side
        abort_unless(Gate::allows('reopen', $entry), 403);

        $this->validate(
            ['unlockReason' => ['required', 'string', 'max:1000']],
            [
                'unlockReason.required' => 'Alasan koreksi wajib diisi.',
                'unlockReason.max' => 'Alasan koreksi maksimal 1000 karakter.',
            ],
        );

        try {
            app(RaportCorrectionService::class)->reopen(Auth::user(), $entry, $this->unlockReason);
        } catch (RaportCorrectionException $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger');
            $this->cancelUnlock();
            return;
        } catch (\Throwable $e) {
            report($e);
            Flux::toast(text: 'Raport gagal dibuka kembali. Tidak ada perubahan yang tersimpan.', variant: 'danger');
            $this->cancelUnlock();
            return;
        }

        $this->unlockModalOpen = false;
        $this->unlockEntryId = null;
        $this->unlockReason = '';

        // Redirect ke halaman entry
        return redirect()->route('pjp-wilayah.e-raport.entry', [
            'generusId' => $entry->generus_id,
            'templateId' => $entry->template_id,
        ]);
    }

    public function cancelUnlock()
    {
        $this->unlockModalOpen = false;
        $this->unlockEntryId = null;
        $this->unlockReason = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- ════════════════════════════════════════════════════════════════════ --}}
    {{-- VIEW 1: DAFTAR TEMPLATE AKTIF                                       --}}
    {{-- ════════════════════════════════════════════════════════════════════ --}}
    @if (!$this->selectedTemplateId)

        @php
            $calendar = app(\App\Services\ERaport\AcademicCalendarService::class);
            $activePeriod = $calendar->activePeriod();
            $allYears = $calendar->allYears();
        @endphp

        {{-- HEADER --}}
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Raport Kelompok</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Pilih template raport untuk melihat daftar generus.</p>
        </div>

        {{-- FILTER PERIODE --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <flux:select wire:model.live="periodFilter" label="Tampilkan periode" class="w-full sm:w-80">
                <flux:select.option value="">Semua periode</flux:select.option>
                @if ($activePeriod)
                    <flux:select.option value="{{ $activePeriod->id }}">Periode aktif ({{ $activePeriod->name }} · {{ $activePeriod->academicYear->name }})</flux:select.option>
                @endif
                <flux:select.option value="legacy">Data lama (tanpa periode akademik)</flux:select.option>
                @if ($allYears->isNotEmpty())
                    <optgroup label="Tahun Ajaran (riwayat)">
                        @foreach ($allYears as $year)
                            <flux:select.option value="year:{{ $year->id }}">
                                {{ $year->name }} ({{ $year->status === 'active' ? 'Aktif' : 'Nonaktif' }})
                            </flux:select.option>
                        @endforeach
                    </optgroup>
                @endif
            </flux:select>
            @if ($activePeriod)
                <p class="text-sm text-zinc-600 dark:text-zinc-300">
                    Periode aktif: <strong>{{ $activePeriod->name }}</strong>, TA {{ $activePeriod->academicYear->name }}
                </p>
            @endif
        </div>

        {{-- GRID TEMPLATE CARDS - Mobile: 1 col, sm: 2 col, lg: 3 col --}}
        @if ($this->activeTemplates->isEmpty())
            <div
                class="flex flex-col items-center justify-center gap-3 px-4 py-16 md:py-20
                bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <flux:icon.document-text class="size-10 sm:size-12 text-zinc-400 dark:text-zinc-600 opacity-40" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Belum ada template raport yang dipublikasikan.
                </p>
                <p class="text-xs text-zinc-400 dark:text-zinc-500 text-center max-w-xs">
                    Hubungi Admin Bidang Kurikulum untuk menerbitkan template.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($this->activeTemplates as $template)
                    @php
                        $user = Auth::user();

                        // Scope entry & generus sesuai pjp_level (kelompok & desa)
                        $entryBase = RaportEntry::where('template_id', $template->id)
                            ->when(
                                $user->pjp_level === 'kelompok' && $user->location_id,
                                fn($q) => $q->where('location_id', $user->location_id),
                            )
                            ->when(
                                $user->pjp_level === 'desa' && $user->scope_bidang,
                                fn($q) => $q->whereHas(
                                    'location',
                                    fn($lq) => $lq->where('village', $user->scope_bidang),
                                ),
                            );

                        $totalSelesai = (clone $entryBase)->where('status', 'selesai')->count();
                        $totalSedang = (clone $entryBase)->where('status', 'sedang-diisi')->count();

                        $totalGenerus = $this->applyJenjangFilter(Generus::query(), $template->jenjang)
                            ->when(
                                $user->pjp_level === 'kelompok' && $user->location_id,
                                fn($q) => $q->where('location_id', $user->location_id),
                            )
                            ->when(
                                $user->pjp_level === 'desa' && $user->scope_bidang,
                                fn($q) => $q->whereHas(
                                    'location',
                                    fn($lq) => $lq->where('village', $user->scope_bidang),
                                ),
                            )
                            ->count();

                        $totalBelum = max(0, $totalGenerus - $totalSelesai - $totalSedang);
                        $pct = $totalGenerus > 0 ? round(($totalSelesai / $totalGenerus) * 100) : 0;
                    @endphp

                    <button type="button" wire:key="template-{{ $template->id }}" wire:click="selectTemplate({{ $template->id }})"
                        class="group text-left bg-white dark:bg-zinc-900
                               border border-zinc-200 dark:border-zinc-700
                               hover:border-primary dark:hover:border-blue-400
                               active:scale-[0.99] focus-visible:ring-2 focus-visible:ring-primary
                               hover:shadow-md rounded-xl p-4 sm:p-5 shadow-sm
                               transition-all duration-200 cursor-pointer w-full">

                        <div class="flex items-start justify-between mb-3">
                            <div class="flex flex-wrap gap-1.5">
                                <flux:badge color="green" size="sm">Aktif</flux:badge>
                                @if ($template->assignedLocations->isNotEmpty())
                                    <flux:badge color="purple" size="sm">Khusus</flux:badge>
                                @endif
                            </div>
                            <flux:icon.chevron-right
                                class="size-4 text-zinc-400 group-hover:text-primary dark:text-zinc-500 dark:group-hover:text-blue-400
                                       group-hover:translate-x-0.5 transition-all" />
                        </div>

                        <h3 class="text-base md:text-lg font-bold text-zinc-900 dark:text-zinc-100 mb-0.5">
                            {{-- {{ $template->jenjang }} --}}
                            {{ $template->jenjang_label }}
                            <span class="text-zinc-500 dark:text-zinc-400 font-normal">— Semester {{ $template->semester }}</span>
                        </h3>

                        <p class="text-sm text-zinc-500 dark:text-zinc-400 {{ $template->deskripsi ? 'mb-1' : 'mb-3' }}">
                            TA {{ $template->tahun_ajaran }}
                        </p>

                        @if ($template->deskripsi)
                            <p class="text-xs font-medium text-primary dark:text-blue-400 mb-3 leading-snug">
                                {{ $template->deskripsi }}
                            </p>
                        @endif

                        {{-- Badge breakdown status --}}
                        @if ($totalGenerus > 0)
                            <div class="flex flex-wrap gap-1.5 mb-3">
                                <flux:badge size="sm" color="green">{{ $totalSelesai }} selesai</flux:badge>
                                @if ($totalSedang > 0)
                                    <flux:badge size="sm" color="blue">{{ $totalSedang }} sedang diisi</flux:badge>
                                @endif
                                @if ($totalBelum > 0)
                                    <flux:badge size="sm" color="zinc">{{ $totalBelum }} belum diisi</flux:badge>
                                @endif
                            </div>
                        @endif

                        {{-- Progress bar --}}
                        <div>
                            <div class="flex justify-between text-xs text-zinc-500 dark:text-zinc-400 mb-1">
                                @if ($totalGenerus > 0)
                                    <span>{{ $totalSelesai }}/{{ $totalGenerus }} selesai</span>
                                    <span>{{ $pct }}%</span>
                                @else
                                    <span class="italic">Belum ada generus di jenjang ini</span>
                                @endif
                            </div>
                            @if ($totalGenerus > 0)
                                <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-1.5">
                                    <div class="bg-emerald-500 dark:bg-emerald-400 h-1.5 rounded-full transition-all"
                                        style="width: {{ $pct }}%"></div>
                                </div>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- VIEW 2: DAFTAR GENERUS DALAM TEMPLATE TERPILIH                     --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
    @else
        {{-- BREADCRUMB --}}
        <div class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
            <button wire:click="backToTemplates"
                class="hover:text-primary dark:hover:text-zinc-200 transition-colors min-h-11 flex items-center">
                Data Raport Kelompok
            </button>
            <span>/</span>
            <span class="font-medium text-zinc-900 dark:text-zinc-100">
                {{ $this->selectedTemplate?->jenjang_label }} — Semester {{ $this->selectedTemplate?->semester }}
                @if ($this->selectedTemplate?->deskripsi)
                    <span class="text-zinc-400 dark:text-zinc-500 font-normal"> · {{ $this->selectedTemplate->deskripsi }}</span>
                @endif
            </span>
        </div>

        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                    <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                        {{ $this->selectedTemplate?->jenjang_label }} — Semester {{ $this->selectedTemplate?->semester }}
                    </h1>
                    @if ($this->selectedTemplate?->assignedLocations->isNotEmpty())
                        <flux:badge color="purple" size="sm">Khusus</flux:badge>
                    @endif
                </div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 {{ $this->selectedTemplate?->deskripsi ? 'mt-0' : 'mt-1' }}">
                    TA {{ $this->selectedTemplate?->tahun_ajaran }} · Daftar generus jenjang ini
                    {{ Auth::user()->pjp_level === 'desa' ? 'di wilayah desa Anda.' : 'di kelompok Anda.' }}
                </p>
                @if ($this->selectedTemplate?->deskripsi)
                    <p class="text-xs font-medium text-primary dark:text-blue-400 mt-0.5">
                        {{ $this->selectedTemplate->deskripsi }}
                    </p>
                @endif
            </div>
            <flux:button wire:click="backToTemplates" icon="arrow-left" variant="ghost"
                class="w-full sm:w-auto justify-center">
                Kembali
            </flux:button>
        </div>

        {{-- SEARCH & FILTER --}}
        <div
            class="flex flex-col sm:flex-row gap-3
            bg-white dark:bg-zinc-900 p-4 rounded-xl
            border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass"
                placeholder="Cari nama generus..." class="w-full sm:flex-1" />

            @if (Auth::user()->pjp_level === 'desa')
                <flux:select wire:model.live="filterLocation" placeholder="Semua Kelompok"
                    class="w-full sm:w-52 sm:flex-none">
                    <flux:select.option value="">Semua Kelompok</flux:select.option>
                    @foreach ($this->desaLocations as $loc)
                        <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        {{-- TABLE DESKTOP --}}
        <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full table-fixed text-left text-sm divide-y divide-zinc-200 dark:divide-zinc-700">
                    @php $isDesaPjp = Auth::user()->pjp_level === 'desa'; @endphp
                    <thead class="bg-zinc-50 dark:bg-zinc-800">
                        <tr>
                            <th class="w-16 px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">No</th>
                            <th class="px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Nama Generus</th>
                            @if ($isDesaPjp)
                                <th class="w-1/5 px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Kelompok</th>
                            @endif
                            <th class="w-36 px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Status Raport</th>
                            <th class="w-48 text-right px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900">
                        @forelse ($this->generusData as $item)
                            <tr wire:key="row-{{ $item['generus']->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-4 py-3 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                    {{ $item['generus']->name }}
                                </td>
                                @if ($isDesaPjp)
                                    <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400 truncate">
                                        {{ $item['generus']->location->name ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <flux:badge size="sm" :color="$this->statusColor($item['status'])">
                                        {{ $this->statusLabel($item['status']) }}
                                    </flux:badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                    @if ($item['status'] !== 'selesai')
                                        <flux:button wire:click="startFilling({{ $item['generus']->id }})"
                                            icon="pencil" variant="ghost" class="min-h-11 min-w-11"
                                            title="Isi Raport" aria-label="Isi Raport" />
                                    @endif
                                    @if ($item['entry'])
                                        <flux:button :href="route('pjp-wilayah.e-raport.detail', $item['entry']->id)"
                                            icon="eye" variant="ghost" class="min-h-11 min-w-11"
                                            title="Lihat Detail" aria-label="Lihat Detail" wire:navigate />
                                        @if ($item['status'] === 'selesai' && $this->canManageEntry($item['entry']))
                                            <flux:button wire:click="confirmUnlockEntry({{ $item['entry']->id }})"
                                                icon="pencil-square" variant="ghost"
                                                class="min-h-11 min-w-11 text-amber-600 dark:text-amber-400"
                                                title="Edit Raport" aria-label="Edit Raport" />
                                        @endif
                                        @if ($this->canManageEntry($item['entry']))
                                            <flux:button wire:click="confirmDeleteEntry({{ $item['entry']->id }})"
                                                icon="trash" variant="ghost"
                                                class="min-h-11 min-w-11 text-danger-600 dark:text-danger-400"
                                                title="Hapus Data Raport" aria-label="Hapus Data Raport" />
                                        @endif
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isDesaPjp ? 5 : 4 }}" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <flux:icon.users class="size-10 sm:size-12 text-zinc-400 dark:text-zinc-600 opacity-40" />
                                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                            @if ($this->search)
                                                Tidak ada generus cocok dengan "{{ $this->search }}".
                                            @else
                                                Belum ada generus jenjang
                                                <strong>{{ $this->selectedTemplate?->jenjang_label }}</strong>
                                                {{ $isDesaPjp ? 'di wilayah desa Anda.' : 'di kelompok Anda.' }}
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MOBILE CARDS VIEW --}}
        <div class="md:hidden grid grid-cols-1 gap-4">
            @forelse ($this->generusData as $item)
                <div wire:key="card-{{ $item['generus']->id }}" class="flex flex-col p-4 sm:p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="size-10 shrink-0 rounded-full bg-primary/10 dark:bg-primary/30 flex items-center justify-center text-sm font-bold text-primary dark:text-blue-300">
                            {{ mb_strtoupper(mb_substr($item['generus']->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-sm text-zinc-800 dark:text-zinc-100 truncate">{{ $item['generus']->name }}</p>
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 truncate">
                                {{ $item['generus']->caberawit_level ?? $item['generus']->level }}
                                @if ($isDesaPjp)
                                    · {{ $item['generus']->location->name ?? '-' }}
                                @endif
                            </p>
                        </div>
                        <flux:badge size="sm" class="shrink-0" :color="$this->statusColor($item['status'])">
                            {{ $this->statusLabel($item['status']) }}
                        </flux:badge>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        @if ($item['status'] !== 'selesai')
                            <button type="button" wire:click="startFilling({{ $item['generus']->id }})" class="min-h-11 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors active:scale-95 bg-primary/10 hover:bg-primary/20 text-primary dark:bg-primary/20 dark:hover:bg-primary/30 dark:text-blue-300">
                                <flux:icon.pencil class="size-3.5 shrink-0" /> Isi
                            </button>
                        @endif
                        @if ($item['entry'])
                            <a href="{{ route('pjp-wilayah.e-raport.detail', $item['entry']->id) }}" wire:navigate class="min-h-11 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors active:scale-95 bg-zinc-50 hover:bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                                <flux:icon.eye class="size-3.5 shrink-0" /> Detail
                            </a>
                            @if ($item['status'] === 'selesai' && $this->canManageEntry($item['entry']))
                                <button type="button" wire:click="confirmUnlockEntry({{ $item['entry']->id }})" class="min-h-11 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors active:scale-95 bg-amber-50 hover:bg-amber-100 text-amber-600 dark:bg-amber-900/20 dark:hover:bg-amber-900/40 dark:text-amber-400">
                                    <flux:icon.pencil-square class="size-3.5 shrink-0" /> Edit
                                </button>
                            @endif
                            @if ($this->canManageEntry($item['entry']))
                                <button type="button" wire:click="confirmDeleteEntry({{ $item['entry']->id }})" class="min-h-11 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors active:scale-95 bg-danger-50 hover:bg-danger-100 text-danger-600 dark:bg-danger-900/20 dark:hover:bg-danger-900/40 dark:text-danger-400">
                                    <flux:icon.trash class="size-3.5 shrink-0" /> Hapus
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div
                    class="flex flex-col items-center justify-center gap-2 py-12 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm px-4 text-center">
                    <flux:icon.users class="size-10 sm:size-12 text-zinc-400 dark:text-zinc-600 opacity-40" />
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        @if ($this->search)
                            Tidak ada generus cocok dengan "{{ $this->search }}".
                        @else
                            Belum ada generus jenjang
                            <strong>{{ $this->selectedTemplate?->jenjang_label }}</strong>
                            {{ $isDesaPjp ? 'di wilayah desa Anda.' : 'di kelompok Anda.' }}
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

    @endif

    {{-- MODAL DELETE ENTRY --}}
    <flux:modal wire:model="deleteEntryModalOpen" class="w-full max-w-sm">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <div
                    class="shrink-0 mt-0.5 flex size-10 items-center justify-center rounded-full bg-danger-100 dark:bg-danger-900/30">
                    <flux:icon.exclamation-triangle class="size-5 text-danger-600 dark:text-danger-400" />
                </div>
                <div>
                    <h2 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">Hapus Data Raport Generus?</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Semua nilai yang sudah diisi untuk generus ini akan terhapus permanen.
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>
            <div
                class="flex flex-col-reverse sm:flex-row gap-3 sm:justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="cancelDeleteEntry()" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="deleteEntry()" variant="danger"
                    wire:loading.attr="disabled" wire:target="deleteEntry" class="w-full sm:w-auto justify-center">
                    <span wire:loading.remove wire:target="deleteEntry">Ya, Hapus</span>
                    <span wire:loading wire:target="deleteEntry">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL KONFIRMASI EDIT RAPORT SELESAI --}}
    <flux:modal wire:model="unlockModalOpen" class="w-full max-w-sm">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <div
                    class="shrink-0 mt-0.5 flex size-10 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                    <flux:icon.pencil-square class="size-5 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <h2 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">Edit Raport yang Sudah Selesai?</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Raport yang sudah diselesaikan akan dibuka kembali agar dapat diperbaiki.
                        Status menjadi <strong>Sedang Diisi</strong>; tindakan ini dicatat dalam riwayat.
                    </p>
                </div>
            </div>
            <flux:textarea wire:model="unlockReason" label="Alasan Koreksi" rows="3" maxlength="1000"
                placeholder="Jelaskan apa yang perlu dikoreksi…" />
            @error('unlockReason')
                <p class="text-sm text-danger-600 dark:text-danger-400" role="alert">{{ $message }}</p>
            @enderror
            <div
                class="flex flex-col-reverse sm:flex-row gap-3 sm:justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button type="button" wire:click="cancelUnlock()" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button type="button" wire:click="unlockAndEdit()" variant="primary" icon="pencil-square"
                    wire:loading.attr="disabled" wire:target="unlockAndEdit" class="w-full sm:w-auto justify-center">
                    <span wire:loading.remove wire:target="unlockAndEdit">Buka Kembali</span>
                    <span wire:loading wire:target="unlockAndEdit">Membuka...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
