<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\Generus;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Data Raport Kelompok')] class extends Component {

    // null  = tampilkan daftar template
    // int   = tampilkan daftar generus untuk template tersebut
    public ?int $selectedTemplateId = null;

    public string $search = '';

    // ── HELPER: mapping jenjang template → kondisi query generus ────────────
    private function applyJenjangFilter($query, string $jenjang)
    {
        return match($jenjang) {
            'CB-PAUD' => $query->where('level', 'Caberawit')->where('caberawit_level', 'PAUD'),
            'CB-A'    => $query->where('level', 'Caberawit')->where('caberawit_level', 'A'),
            'CB-B'    => $query->where('level', 'Caberawit')->where('caberawit_level', 'B'),
            'CB-C'    => $query->where('level', 'Caberawit')->where('caberawit_level', 'C'),
            'PRA-RMJ' => $query->where('level', 'Pra-Remaja'),
            'RMJ'     => $query->where('level', 'Remaja'),
            default   => $query->where('level', $jenjang),
        };
    }

    // ── COMPUTED: daftar template aktif ─────────────────────────────────────
    #[Computed]
    public function activeTemplates()
    {
        return RaportTemplate::active()
            ->orderBy('jenjang')
            ->orderBy('semester')
            ->get();
    }

    // ── COMPUTED: template yang sedang dipilih ───────────────────────────────
    #[Computed]
    public function selectedTemplate()
    {
        if (!$this->selectedTemplateId) return null;
        return RaportTemplate::find($this->selectedTemplateId);
    }

    // ── COMPUTED: daftar generus + status entry untuk template terpilih ─────
    #[Computed]
    public function generusData()
    {
        if (!$this->selectedTemplateId) return collect();

        $user     = Auth::user();
        $template = $this->selectedTemplate;

        // Ambil generus sesuai jenjang template DAN wilayah PJP
        $generuses = $this->applyJenjangFilter(Generus::query(), $template->jenjang)
            ->where(function ($q) use ($user) {
                if ($user->pjp_level === 'kelompok' && $user->location_id) {
                    $q->where('location_id', $user->location_id);
                } elseif ($user->pjp_level === 'desa') {
                    $q->whereHas('location', fn($lq) =>
                        $lq->where('village', $user->scope_bidang)
                    );
                }
            })
            ->when($this->search, fn($q) =>
                $q->where('name', 'like', "%{$this->search}%")
            )
            ->orderBy('name')
            ->get();

        return $generuses->map(function ($generus) {
            $entry = RaportEntry::where('template_id', $this->selectedTemplateId)
                ->where('generus_id', $generus->id)
                ->first();

            return [
                'generus' => $generus,
                'entry'   => $entry,
                'status'  => $entry?->status ?? 'belum-diisi',
            ];
        });
    }

    // ── ACTIONS ──────────────────────────────────────────────────────────────
    public function selectTemplate(int $templateId): void
    {
        $this->selectedTemplateId = $templateId;
        $this->search = '';
    }

    public function backToTemplates(): void
    {
        $this->selectedTemplateId = null;
        $this->search = '';
    }

    public function startFilling(int $generusId): void
    {
        redirect()->route('pjp-wilayah.e-raport.entry', [
            'generusId'  => $generusId,
            'templateId' => $this->selectedTemplateId,
        ]);
    }

    public function statusLabel(string $status): string
    {
        return match($status) {
            'selesai'      => 'Selesai',
            'sedang-diisi' => 'Sedang Diisi',
            default        => 'Belum Diisi',
        };
    }

    public function statusColor(string $status): string
    {
        return match($status) {
            'selesai'      => 'lime',
            'sedang-diisi' => 'blue',
            default        => 'zinc',
        };
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- ════════════════════════════════════════════════════════════════════ --}}
    {{-- VIEW 1: DAFTAR TEMPLATE AKTIF                                       --}}
    {{-- ════════════════════════════════════════════════════════════════════ --}}
    @if (!$this->selectedTemplateId)

        {{-- HEADER --}}
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Data Raport Kelompok
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Pilih template raport untuk melihat daftar generus.
            </p>
        </div>

        {{-- GRID TEMPLATE CARDS --}}
        @if ($this->activeTemplates->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 py-20
                bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <flux:icon.document-text class="size-10 text-zinc-300 dark:text-zinc-700" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Belum ada template raport yang dipublikasikan.
                </p>
                <p class="text-xs text-zinc-400 dark:text-zinc-500">
                    Hubungi Admin Bidang Kurikulum untuk menerbitkan template.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($this->activeTemplates as $template)
                    @php
                        $user = Auth::user();
                        $totalSelesai = RaportEntry::where('template_id', $template->id)
                            ->where('status', 'selesai')
                            ->when($user->pjp_level === 'kelompok' && $user->location_id,
                                fn($q) => $q->where('location_id', $user->location_id)
                            )
                            ->count();
                        $totalGenerus = $this->applyJenjangFilter(Generus::query(), $template->jenjang)
                            ->when($user->pjp_level === 'kelompok' && $user->location_id,
                                fn($q) => $q->where('location_id', $user->location_id)
                            )
                            ->count();
                        $pct = $totalGenerus > 0 ? round(($totalSelesai / $totalGenerus) * 100) : 0;
                    @endphp

                    <button
                        wire:click="selectTemplate({{ $template->id }})"
                        class="group text-left bg-white dark:bg-zinc-900
                               border border-zinc-200 dark:border-zinc-700
                               hover:border-blue-400 dark:hover:border-blue-500
                               hover:shadow-md rounded-xl p-5 shadow-sm
                               transition-all duration-200 cursor-pointer w-full">

                        <div class="flex items-start justify-between mb-3">
                            <flux:badge color="lime" size="sm">✅ Aktif</flux:badge>
                            <flux:icon.chevron-right
                                class="size-4 text-zinc-400 group-hover:text-blue-500
                                       group-hover:translate-x-0.5 transition-all" />
                        </div>

                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 mb-0.5">
                            {{ $template->jenjang }}
                            <span class="text-zinc-500 font-normal">— Semester {{ $template->semester }}</span>
                        </h3>

                        <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">
                            TA {{ $template->tahun_ajaran }}
                        </p>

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
                                    <div class="bg-lime-500 h-1.5 rounded-full transition-all"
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
                class="hover:text-zinc-700 dark:hover:text-zinc-200 transition-colors">
                Data Raport Kelompok
            </button>
            <span>/</span>
            <span class="font-medium text-zinc-900 dark:text-zinc-100">
                {{ $this->selectedTemplate?->jenjang }} — Semester {{ $this->selectedTemplate?->semester }}
            </span>
        </div>

        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                    {{ $this->selectedTemplate?->jenjang }} — Semester {{ $this->selectedTemplate?->semester }}
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    TA {{ $this->selectedTemplate?->tahun_ajaran }} ·
                    Daftar generus jenjang ini di kelompok Anda.
                </p>
            </div>
            <flux:button wire:click="backToTemplates" icon="arrow-left" variant="ghost" size="sm">
                Kembali
            </flux:button>
        </div>

        {{-- SEARCH --}}
        <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl
            border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari nama generus..."
                class="w-full sm:max-w-sm" />
        </div>

        {{-- TABLE --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                    <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase
                                  text-zinc-500 dark:text-zinc-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold w-12">No</th>
                            <th class="px-4 py-3 font-semibold">Nama Generus</th>
                            <th class="px-4 py-3 font-semibold">Jenjang</th>
                            <th class="px-4 py-3 font-semibold">Status Raport</th>
                            <th class="px-4 py-3 font-semibold">Terakhir Diubah</th>
                            <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 bg-white dark:bg-zinc-900">
                        @forelse ($this->generusData as $item)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-4 py-3 font-medium text-zinc-500 dark:text-zinc-400">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $item['generus']->name }}
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $item['generus']->level }}
                                </td>
                                <td class="px-4 py-3">
                                    <flux:badge :color="$this->statusColor($item['status'])">
                                        {{ $this->statusLabel($item['status']) }}
                                    </flux:badge>
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $item['entry']?->updated_at?->format('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center space-x-1">
                                    @if ($item['status'] !== 'selesai')
                                        <flux:button
                                            wire:click="startFilling({{ $item['generus']->id }})"
                                            size="sm" icon="pencil" variant="ghost"
                                            title="Isi Raport" />
                                    @endif
                                    @if ($item['entry'])
                                        <flux:button
                                            :href="route('pjp-wilayah.e-raport.detail', $item['entry']->id)"
                                            size="sm" icon="eye" variant="ghost"
                                            title="Lihat Detail" wire:navigate />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="px-4 py-14 text-center text-zinc-500 dark:text-zinc-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <flux:icon.users class="size-8 text-zinc-300 dark:text-zinc-700" />
                                        <p class="text-sm font-medium">
                                            @if ($this->search)
                                                Tidak ada generus cocok dengan "{{ $this->search }}".
                                            @else
                                                Belum ada generus jenjang
                                                <strong>{{ $this->selectedTemplate?->jenjang }}</strong>
                                                di kelompok Anda.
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

    @endif

</div>