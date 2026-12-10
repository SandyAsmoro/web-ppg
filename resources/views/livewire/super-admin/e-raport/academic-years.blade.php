<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use App\Exceptions\ERaport\RaportException;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Services\ERaport\AcademicCalendarService;
use App\Services\ERaport\RaportAccess;

new #[Layout('components.layouts.app')] #[Title('Tahun Ajaran E-Raport')] class extends Component {
    public ?int $selectedYearId = null;

    // Form tahun ajaran
    public ?int $yearId = null;
    public string $name = '';
    public string $start_date = '';
    public string $end_date = '';
    public bool $yearModalOpen = false;

    // Form periode
    public ?int $editingSemester = null;
    public string $period_start = '';
    public string $period_end = '';
    public bool $periodModalOpen = false;

    // Tutup paksa periode
    public ?int $forceCloseId = null;
    public string $forceCloseReason = '';
    public bool $forceCloseModalOpen = false;

    // Tutup paksa tahun ajaran
    public ?int $forceCloseYearId = null;
    public string $forceCloseYearReason = '';
    public bool $forceCloseYearModalOpen = false;

    public function mount(): void
    {
        $this->authorizeManage();
    }

    /** Dicek di setiap aksi: pemanggilan Livewire langsung tidak boleh melewati mount(). */
    private function authorizeManage(): void
    {
        abort_unless(app(RaportAccess::class)->canManageAcademicCalendar(Auth::user()), 403, 'Anda tidak memiliki akses ke halaman ini.');
    }

    private function notifyError(string $message): void
    {
        $this->dispatch('notify', type: 'error', message: $message);
    }

    #[Computed]
    public function years()
    {
        return AcademicYear::withCount(['periods'])->orderByDesc('start_date')->get()
            ->map(fn ($y) => $y->setAttribute('raport_count', $y->entries()->count()));
    }

    #[Computed]
    public function activePeriod(): ?AcademicPeriod
    {
        return app(AcademicCalendarService::class)->activePeriod();
    }

    #[Computed]
    public function selectedYear(): ?AcademicYear
    {
        return $this->selectedYearId ? AcademicYear::with('periods')->find($this->selectedYearId) : null;
    }

    // ── Tahun ajaran ────────────────────────────────────────────────────

    public function createYear(): void
    {
        $this->authorizeManage();
        $this->resetYearForm();
        $this->yearModalOpen = true;
    }

    public function editYear(int $id): void
    {
        $this->authorizeManage();
        $year = AcademicYear::findOrFail($id);
        $this->yearId = $year->id;
        $this->name = $year->name;
        $this->start_date = $year->start_date->format('Y-m-d');
        $this->end_date = $year->end_date->format('Y-m-d');
        $this->yearModalOpen = true;
    }

    public function saveYear(): void
    {
        $this->authorizeManage();
        $service = app(AcademicCalendarService::class);
        $actor = Auth::user();
        $data = ['name' => $this->name, 'start_date' => $this->start_date, 'end_date' => $this->end_date];

        try {
            $year = $this->yearId
                ? $service->updateYear($actor, AcademicYear::findOrFail($this->yearId), $data)
                : $service->createYear($actor, $data);
        } catch (RaportException $e) {
            $this->notifyError($e->getMessage());

            return;
        }

        $this->selectedYearId = $year->id;
        $this->yearModalOpen = false;
        $this->resetYearForm();
        $this->dispatch('notify', type: 'success', message: 'Tahun ajaran disimpan.');
    }

    public function selectYear(int $id): void
    {
        $this->authorizeManage();
        $this->selectedYearId = $id;
    }

    public function activateYear(int $id): void
    {
        $this->authorizeManage();
        $this->runAction(fn ($s, $actor) => $s->activateYear($actor, AcademicYear::findOrFail($id)), 'Tahun ajaran diaktifkan.');
    }

    public function closeYear(int $id): void
    {
        $this->authorizeManage();
        $this->runAction(fn ($s, $actor) => $s->closeYear($actor, AcademicYear::findOrFail($id)), 'Tahun ajaran ditutup.');
    }

    /** Konfirmasi tutup paksa tahun ajaran: tampilkan modal alasan. Tidak ada perubahan di sini. */
    public function confirmForceCloseYear(int $id): void
    {
        $this->authorizeManage();
        $this->forceCloseYearId = $id;
        $this->forceCloseYearReason = '';
        $this->resetErrorBag('forceCloseYearReason');
        $this->forceCloseYearModalOpen = true;
    }

    /**
     * Tutup tahun ajaran sekaligus periode aktifnya, meski masih ada raport
     * yang belum selesai (lihat AcademicCalendarService::forceCloseYear).
     */
    public function forceCloseYear(): void
    {
        $this->authorizeManage();

        $this->validate(
            ['forceCloseYearReason' => ['required', 'string', 'max:1000']],
            ['forceCloseYearReason.required' => 'Alasan tutup paksa wajib diisi.'],
        );

        $year = AcademicYear::findOrFail($this->forceCloseYearId);

        $ok = true;
        try {
            app(AcademicCalendarService::class)->forceCloseYear(Auth::user(), $year, $this->forceCloseYearReason);
        } catch (RaportException $e) {
            $this->notifyError($e->getMessage());
            $ok = false;
        }

        $this->forceCloseYearModalOpen = false;
        $this->forceCloseYearReason = '';

        if ($ok) {
            $this->dispatch('notify', type: 'success', message: 'Tahun ajaran ditutup paksa beserta periode aktifnya. Raport yang belum selesai tetap dapat dilanjutkan.');
        }
    }

    public function deleteYear(int $id): void
    {
        $this->authorizeManage();
        $this->runAction(function ($s, $actor) use ($id) {
            $s->deleteYear($actor, AcademicYear::findOrFail($id));
            $this->selectedYearId = null;
        }, 'Tahun ajaran dihapus.');
    }

    // ── Periode ─────────────────────────────────────────────────────────

    public function editPeriod(int $yearId, int $semester): void
    {
        $this->authorizeManage();
        $year = AcademicYear::with('periods')->findOrFail($yearId);
        $period = $year->periods->firstWhere('semester', $semester);

        $this->selectedYearId = $yearId;
        $this->editingSemester = $semester;
        $this->period_start = $period?->start_date->format('Y-m-d') ?? '';
        $this->period_end = $period?->end_date->format('Y-m-d') ?? '';
        $this->periodModalOpen = true;
    }

    public function savePeriod(): void
    {
        $this->authorizeManage();
        $year = AcademicYear::findOrFail($this->selectedYearId);

        try {
            app(AcademicCalendarService::class)->savePeriod(Auth::user(), $year, (int) $this->editingSemester, [
                'start_date' => $this->period_start,
                'end_date' => $this->period_end,
            ]);
        } catch (RaportException $e) {
            $this->notifyError($e->getMessage());

            return;
        }

        $this->periodModalOpen = false;
        $this->dispatch('notify', type: 'success', message: 'Periode akademik disimpan.');
    }

    public function activatePeriod(int $periodId): void
    {
        $this->authorizeManage();
        $this->runAction(fn ($s, $actor) => $s->activatePeriod($actor, AcademicPeriod::findOrFail($periodId)), 'Periode diaktifkan.');
    }

    public function closePeriod(int $periodId): void
    {
        $this->authorizeManage();
        $this->runAction(fn ($s, $actor) => $s->closePeriod($actor, AcademicPeriod::findOrFail($periodId)), 'Periode ditutup.');
    }

    /** Konfirmasi tutup paksa: tampilkan modal alasan. Tidak ada perubahan di sini. */
    public function confirmForceClosePeriod(int $periodId): void
    {
        $this->authorizeManage();
        $this->forceCloseId = $periodId;
        $this->forceCloseReason = '';
        $this->resetErrorBag('forceCloseReason');
        $this->forceCloseModalOpen = true;
    }

    /**
     * Tutup periode meski masih ada raport yang belum selesai. Setiap raport
     * yang belum selesai mendapat catatan di riwayatnya sendiri (lihat
     * AcademicCalendarService::forceClosePeriod).
     */
    public function forceClosePeriod(): void
    {
        $this->authorizeManage();

        $this->validate(
            ['forceCloseReason' => ['required', 'string', 'max:1000']],
            ['forceCloseReason.required' => 'Alasan tutup paksa wajib diisi.'],
        );

        $period = AcademicPeriod::findOrFail($this->forceCloseId);

        $ok = true;
        try {
            app(AcademicCalendarService::class)->forceClosePeriod(Auth::user(), $period, $this->forceCloseReason);
        } catch (RaportException $e) {
            $this->notifyError($e->getMessage());
            $ok = false;
        }

        $this->forceCloseModalOpen = false;
        $this->forceCloseReason = '';

        if ($ok) {
            $this->dispatch('notify', type: 'success', message: 'Periode ditutup paksa. Raport yang belum selesai tetap dapat dilanjutkan.');
        }
    }

    // ── helpers ─────────────────────────────────────────────────────────

    private function runAction(callable $action, string $successMessage): void
    {
        try {
            $action(app(AcademicCalendarService::class), Auth::user());
        } catch (RaportException $e) {
            $this->notifyError($e->getMessage());

            return;
        }

        $this->dispatch('notify', type: 'success', message: $successMessage);
    }

    private function resetYearForm(): void
    {
        $this->yearId = null;
        $this->name = '';
        $this->start_date = '';
        $this->end_date = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Tahun Ajaran E-Raport</h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola tahun ajaran dan periode akademik Semester 1 dan 2.</p>
    </div>

    {{-- Periode aktif --}}
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4">
        @if ($this->activePeriod)
            <p class="text-sm text-zinc-700 dark:text-zinc-200">
                Periode aktif: <strong>{{ $this->activePeriod->name }}</strong>
                · TA {{ $this->activePeriod->academicYear->name }}
            </p>
        @else
            <p class="text-sm text-amber-700 dark:text-amber-300">Belum ada periode akademik aktif.</p>
        @endif
    </div>

    <div class="flex justify-end">
        <flux:button wire:click="createYear" variant="primary" icon="plus">Tambah Tahun Ajaran</flux:button>
    </div>

    {{-- Daftar tahun ajaran --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300">
                <tr>
                    <th class="px-4 py-2 text-left">Tahun Ajaran</th>
                    <th class="px-4 py-2 text-left">Mulai</th>
                    <th class="px-4 py-2 text-left">Selesai</th>
                    <th class="px-4 py-2 text-left">Status</th>
                    <th class="px-4 py-2 text-left">Periode</th>
                    <th class="px-4 py-2 text-left">Raport</th>
                    <th class="px-4 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->years as $year)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-2 font-medium">{{ $year->name }}</td>
                        <td class="px-4 py-2">{{ $year->start_date->format('d-m-Y') }}</td>
                        <td class="px-4 py-2">{{ $year->end_date->format('d-m-Y') }}</td>
                        <td class="px-4 py-2">{{ ucfirst($year->status) }}</td>
                        <td class="px-4 py-2">{{ $year->periods_count }}</td>
                        <td class="px-4 py-2">{{ $year->raport_count }}</td>
                        <td class="px-4 py-2 text-right space-x-1">
                            <flux:button size="sm" variant="ghost" wire:click="selectYear({{ $year->id }})">Periode</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="editYear({{ $year->id }})">Edit</flux:button>
                            @if ($year->status !== 'active')
                                <flux:button size="sm" variant="ghost" wire:click="activateYear({{ $year->id }})">
                                    {{ $year->status === 'closed' ? 'Aktifkan Kembali' : 'Aktifkan' }}
                                </flux:button>
                            @endif
                            @if ($year->status === 'active')
                                <flux:button size="sm" variant="ghost" wire:click="closeYear({{ $year->id }})">Tutup</flux:button>
                                <flux:button size="sm" variant="ghost" class="text-amber-700 dark:text-amber-400"
                                    wire:click="confirmForceCloseYear({{ $year->id }})">Tutup Paksa</flux:button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-zinc-500">Belum ada tahun ajaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Detail periode --}}
    @if ($this->selectedYear)
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4 space-y-3">
            <h2 class="font-semibold text-zinc-800 dark:text-zinc-100">Periode {{ $this->selectedYear->name }}</h2>
            @foreach ([1, 2] as $semester)
                @php $period = $this->selectedYear->periods->firstWhere('semester', $semester); @endphp
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-3">
                    <div>
                        <p class="font-medium">Semester {{ $semester }}</p>
                        @if ($period)
                            <p class="text-xs text-zinc-500">
                                {{ $period->start_date->format('d-m-Y') }} s/d {{ $period->end_date->format('d-m-Y') }}
                                · {{ ucfirst($period->status) }}
                            </p>
                        @else
                            <p class="text-xs text-zinc-500">Belum diatur</p>
                        @endif
                    </div>
                    <div class="space-x-1">
                        <flux:button size="sm" variant="ghost" wire:click="editPeriod({{ $this->selectedYear->id }}, {{ $semester }})">Atur tanggal</flux:button>
                        @if ($period && $period->status !== 'active')
                            <flux:button size="sm" variant="ghost" wire:click="activatePeriod({{ $period->id }})">
                                {{ $period->status === 'closed' ? 'Aktifkan Kembali' : 'Aktifkan' }}
                            </flux:button>
                        @endif
                        @if ($period && $period->status === 'active')
                            <flux:button size="sm" variant="ghost" wire:click="closePeriod({{ $period->id }})">Tutup</flux:button>
                            <flux:button size="sm" variant="ghost" class="text-amber-700 dark:text-amber-400"
                                wire:click="confirmForceClosePeriod({{ $period->id }})">Tutup Paksa</flux:button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal tahun ajaran --}}
    <flux:modal wire:model="yearModalOpen" class="min-w-[20rem] max-w-md">
        <div class="space-y-4">
            <h2 class="font-bold">{{ $yearId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran' }}</h2>
            <flux:input wire:model="name" label="Nama (contoh 2026/2027)" />
            <flux:input wire:model="start_date" type="date" label="Tanggal mulai" />
            <flux:input wire:model="end_date" type="date" label="Tanggal selesai" />
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('yearModalOpen', false)">Batal</flux:button>
                <flux:button variant="primary" wire:click="saveYear">Simpan</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal tutup paksa tahun ajaran --}}
    <flux:modal wire:model="forceCloseYearModalOpen" class="min-w-[20rem] max-w-md">
        <div class="space-y-4">
            <h2 class="font-bold text-amber-700 dark:text-amber-400">Tutup Paksa Tahun Ajaran?</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Tahun ajaran beserta periode aktifnya akan ditutup meski masih ada raport yang belum
                selesai. Raport tersebut TIDAK diubah dan tetap dapat dilanjutkan; setiap raport yang
                belum selesai akan mendapat catatan di riwayatnya.
            </p>
            <flux:textarea wire:model="forceCloseYearReason" label="Alasan Tutup Paksa" rows="3" maxlength="1000"
                placeholder="Jelaskan alasan menutup tahun ajaran meski masih ada raport yang belum selesai…" />
            @error('forceCloseYearReason')
                <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('forceCloseYearModalOpen', false)">Batal</flux:button>
                <flux:button variant="danger" wire:click="forceCloseYear">Konfirmasi Tutup Paksa</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal tutup paksa --}}
    <flux:modal wire:model="forceCloseModalOpen" class="min-w-[20rem] max-w-md">
        <div class="space-y-4">
            <h2 class="font-bold text-amber-700 dark:text-amber-400">Tutup Paksa Periode?</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Periode akan ditutup meski masih ada raport yang belum selesai. Raport tersebut TIDAK
                diubah dan tetap dapat dilanjutkan; setiap raport yang belum selesai akan mendapat
                catatan di riwayatnya.
            </p>
            <flux:textarea wire:model="forceCloseReason" label="Alasan Tutup Paksa" rows="3" maxlength="1000"
                placeholder="Jelaskan alasan menutup periode meski masih ada raport yang belum selesai…" />
            @error('forceCloseReason')
                <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('forceCloseModalOpen', false)">Batal</flux:button>
                <flux:button variant="danger" wire:click="forceClosePeriod">Konfirmasi Tutup Paksa</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal periode --}}
    <flux:modal wire:model="periodModalOpen" class="min-w-[20rem] max-w-md">
        <div class="space-y-4">
            <h2 class="font-bold">Semester {{ $editingSemester }}</h2>
            <flux:input wire:model="period_start" type="date" label="Tanggal mulai" />
            <flux:input wire:model="period_end" type="date" label="Tanggal selesai" />
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('periodModalOpen', false)">Batal</flux:button>
                <flux:button variant="primary" wire:click="savePeriod">Simpan</flux:button>
            </div>
        </div>
    </flux:modal>
</div>