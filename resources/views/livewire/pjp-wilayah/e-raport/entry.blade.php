<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\RaportEntryValue;
use App\Models\Generus;
use Illuminate\Support\Facades\Auth;

new #[Layout('components.layouts.app')] #[Title('Form Pengisian Raport')] class extends Component {

    public $generusId;
    public $entry;
    public $generus;
    public $template;

    // Form Data
    public $values = []; // ['template_item_id' => 'nilai']
    public $capaian = []; // ['template_item_id' => 'capaian_target']
    public $nama_guru_kelas = '';
    public $nama_kepala_tpa = '';
    public $nama_orang_tua_wali = '';
    public $tempat_tanda_tangan = '';
    public $tanggal_tanda_tangan = '';
    public $catatan_guru = '';

    // UI State
    public $saving = false;
    public $successMessage = '';
    public bool $isLocked = false; // true jika status entry sudah 'selesai'
    public bool $confirmUnlock = false; // tampilkan modal konfirmasi buka kunci

    private function jenjangToLevel(string $jenjang): array
    {
        return match($jenjang) {
            'CB-PAUD' => ['level' => 'Caberawit', 'caberawit_level' => 'PAUD'],
            'CB-A'    => ['level' => 'Caberawit', 'caberawit_level' => 'A'],
            'CB-B'    => ['level' => 'Caberawit', 'caberawit_level' => 'B'],
            'CB-C'    => ['level' => 'Caberawit', 'caberawit_level' => 'C'],
            'PRA-RMJ' => ['level' => 'Pra-Remaja', 'caberawit_level' => null],
            'RMJ'     => ['level' => 'Remaja',     'caberawit_level' => null],
            default   => ['level' => $jenjang,     'caberawit_level' => null],
        };
    }

    // Kebalikan: dari kolom generus → kode jenjang template
    private function generusToJenjang(Generus $generus): string
    {
        if ($generus->level === 'Caberawit') {
            return match($generus->caberawit_level) {
                'PAUD' => 'CB-PAUD',
                'A'    => 'CB-A',
                'B'    => 'CB-B',
                'C'    => 'CB-C',
                default => 'CB-' . $generus->caberawit_level,
            };
        }
        return match($generus->level) {
            'Pra-Remaja' => 'PRA-RMJ',
            'Remaja'     => 'RMJ',
            default      => $generus->level,
        };
    }

    public function mount($generusId, $templateId = null)
    {
        $this->generusId = $generusId;
        $user = Auth::user();

        // Load generus
        $this->generus = Generus::findOrFail($generusId);

        // Validate ownership
        if ($user->pjp_level === 'kelompok' && $user->location_id !== $this->generus->location_id) {
            abort(403, 'Anda tidak memiliki akses ke generus ini.');
        }

        // Load template — prioritaskan templateId dari query param,
        // fallback ke template aktif yang cocok dengan jenjang generus
        if ($templateId) {
            $this->template = RaportTemplate::where('id', $templateId)
                ->where('status', 'aktif')
                ->firstOrFail();
        } else {
            $jenjangKode = $this->generusToJenjang($this->generus);
            $this->template = RaportTemplate::active()
                ->where('jenjang', $jenjangKode)
                ->first();
        }

        if (!$this->template) {
            abort(404, 'Template raport aktif untuk jenjang ini tidak ditemukan.');
        }

        // Load or create entry
        $this->entry = RaportEntry::firstOrCreate(
            [
                'template_id' => $this->template->id,
                'generus_id'  => $this->generusId,
            ],
            [
                'location_id' => $this->generus->location_id,
                'pjp_id'      => $user->id,
                'status'      => 'sedang-diisi',
            ]
        );

        // Load existing values
        $this->loadExistingValues();
    }

    private function loadExistingValues()
    {
        $entryValues = $this->entry->values()->get();

        foreach ($entryValues as $val) {
            $this->values[$val->template_item_id] = $val->nilai;
            $this->capaian[$val->template_item_id] = $val->capaian_target;
        }

        $this->nama_guru_kelas     = $this->entry->nama_guru_kelas;
        $this->nama_kepala_tpa     = $this->entry->nama_kepala_tpa;
        $this->nama_orang_tua_wali = $this->entry->nama_orang_tua_wali;
        $this->tempat_tanda_tangan = $this->entry->tempat_tanda_tangan;
        $this->tanggal_tanda_tangan = $this->entry->tanggal_tanda_tangan?->format('Y-m-d');
        $this->catatan_guru        = $this->entry->catatan_guru;

        // Kunci form jika sudah selesai
        $this->isLocked = $this->entry->status === 'selesai';
    }

    #[Computed]
    public function sections()
    {
        return $this->template->sections()->with('items')->orderBy('sort_order')->get();
    }

    public function save()
    {
        $this->saving = true;

        try {
            $this->validate([
                'nama_guru_kelas' => 'required|string|max:100',
                'nama_kepala_tpa' => 'nullable|string|max:100',
                'nama_orang_tua_wali' => 'nullable|string|max:100',
                'tempat_tanda_tangan' => 'nullable|string|max:100',
                'tanggal_tanda_tangan' => 'nullable|date',
                'catatan_guru' => 'nullable|string',
            ]);

            // Save entry header data
            $this->entry->update([
                'nama_guru_kelas' => $this->nama_guru_kelas,
                'nama_kepala_tpa' => $this->nama_kepala_tpa,
                'nama_orang_tua_wali' => $this->nama_orang_tua_wali,
                'tempat_tanda_tangan' => $this->tempat_tanda_tangan,
                'tanggal_tanda_tangan' => $this->tanggal_tanda_tangan,
                'catatan_guru' => $this->catatan_guru,
                'status' => 'sedang-diisi'
            ]);

            // Save entry values
            foreach ($this->template->getAllItems() as $item) {
                $nilai = $this->values[$item->id] ?? null;
                $capaian = $this->capaian[$item->id] ?? null;

                if ($nilai || $capaian) {
                    // Validate nilai based on tipe_nilai
                    if ($nilai) {
                        if ($item->tipe_nilai === 'angka') {
                            if (!is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                                throw new \Exception("Nilai harus angka 0-100 untuk materi: {$item->nama_materi}");
                            }
                        } elseif ($item->tipe_nilai === 'huruf') {
                            if (!in_array($nilai, ['A', 'B', 'C', 'D'])) {
                                throw new \Exception("Nilai harus A/B/C/D untuk materi: {$item->nama_materi}");
                            }
                        }
                    }

                    RaportEntryValue::updateOrCreate(
                        [
                            'entry_id' => $this->entry->id,
                            'template_item_id' => $item->id,
                        ],
                        [
                            'nilai' => $nilai,
                            'capaian_target' => $capaian,
                        ]
                    );
                }
            }

            $this->successMessage = '✅ Raport berhasil disimpan!';
            $this->saving = false;

            // Auto-dismiss notification
            $this->dispatch('notify-success', 'Raport berhasil disimpan!');

        } catch (\Exception $e) {
            $this->dispatch('notify-error', 'Error: ' . $e->getMessage());
            $this->saving = false;
        }
    }

    public function markAsComplete()
    {
        // Simpan dulu sebelum selesaikan
        $this->save();

        $this->entry->update(['status' => 'selesai']);
        $this->isLocked = true;
        $this->dispatch('notify-success', 'Raport ditetapkan sebagai selesai!');
        return redirect()->route('pjp-wilayah.e-raport.list');
    }

    // Buka kunci untuk koreksi — status kembali ke sedang-diisi
    public function unlockForEdit(): void
    {
        $this->entry->update(['status' => 'sedang-diisi']);
        $this->isLocked     = false;
        $this->confirmUnlock = false;
        $this->dispatch('notify-success', 'Raport dibuka kembali. Silakan lakukan koreksi.');
    }

    // Tampilkan modal konfirmasi buka kunci
    public function requestUnlock(): void
    {
        $this->confirmUnlock = true;
    }

    public function getNilaiDescription(string $tipe, ?string $nilai): string
    {
        if (!$nilai) return '-';

        if ($tipe === 'angka') {
            $n = (int) $nilai;
            return match(true) {
                $n >= 91 => 'Sangat Baik',
                $n >= 81 => 'Baik',
                $n >= 71 => 'Cukup',
                default  => 'Kurang',
            };
        }

        return match($nilai) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Kurang',
            default => '-',
        };
    }

    public function back()
    {
        return redirect()->route('pjp-wilayah.e-raport.list');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- BREADCRUMB --}}
    <div class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
        <a href="{{ route('pjp-wilayah.e-raport.list') }}" class="hover:text-zinc-700 dark:hover:text-zinc-200">
            Data Raport Kelompok
        </a>
        <span>/</span>
        <span class="font-medium text-zinc-900 dark:text-zinc-100">Pengisian Raport</span>
    </div>

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Form Pengisian Raport
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                {{ $this->generus->name }} ({{ $this->template->jenjang }}) - Semester {{ $this->template->semester }}
            </p>
        </div>
        <flux:button icon="arrow-left" href="{{ route('pjp-wilayah.e-raport.list') }}" variant="ghost">
            Kembali
        </flux:button>
    </div>

    {{-- SUCCESS MESSAGE --}}
    @if ($this->successMessage)
        <flux:toast>
            {{ $this->successMessage }}
        </flux:toast>
    @endif

    {{-- BANNER STATUS SELESAI --}}
    @if ($this->isLocked)
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3
            bg-lime-50 dark:bg-lime-900/20
            border border-lime-300 dark:border-lime-700
            rounded-xl px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="text-2xl">✅</span>
                <div>
                    <p class="font-semibold text-lime-800 dark:text-lime-300">Raport Sudah Selesai</p>
                    <p class="text-sm text-lime-700 dark:text-lime-400">
                        Semua nilai telah disimpan. Klik "Edit / Koreksi" jika ada kesalahan input.
                    </p>
                </div>
            </div>
            <flux:button
                wire:click="requestUnlock"
                icon="pencil-square"
                variant="ghost"
                class="text-lime-700 dark:text-lime-300 border border-lime-300 dark:border-lime-600
                       hover:bg-lime-100 dark:hover:bg-lime-900/40 shrink-0">
                Edit / Koreksi
            </flux:button>
        </div>
    @endif

    {{-- MODAL KONFIRMASI BUKA KUNCI --}}
    <flux:modal wire:model="confirmUnlock" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white">Buka Kunci Raport?</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Status raport akan dikembalikan ke <strong>Sedang Diisi</strong>.
                    Anda dapat mengoreksi nilai lalu menekan "Selesaikan" kembali.
                </p>
            </div>
            <div class="flex gap-2 justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('confirmUnlock', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button wire:click="unlockForEdit" variant="primary" icon="lock-open">
                    Ya, Buka untuk Koreksi
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- FORM CONTAINER --}}
    <div class="space-y-6">

        {{-- DATA GENERUS (READ-ONLY) --}}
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

        {{-- MATERI SECTION --}}
        @foreach ($this->sections as $section)
            <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-6 pb-4 border-b border-zinc-200 dark:border-zinc-700">
                    {{ $section->getSectionName() }}
                </h2>

                <div class="space-y-6">
                    @foreach ($section->items as $item)
                        <div class="pb-6 border-b border-zinc-200 dark:border-zinc-700 last:border-0 last:pb-0">
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                                {{ $item->nama_materi }}
                                <span class="text-xs text-zinc-500 ml-2">({{ ucfirst($item->tipe_nilai) }})</span>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                {{-- NILAI INPUT --}}
                                @if ($item->tipe_nilai === 'angka')
                                    <div>
                                        <flux:input
                                            wire:model.live="values.{{ $item->id }}"
                                            type="number"
                                            min="0"
                                            max="100"
                                            placeholder="Nilai (0-100)"
                                            :disabled="$this->isLocked"
                                            class="w-full"
                                        />
                                        @if (!empty($this->values[$item->id]))
                                            <span class="text-xs text-zinc-500 mt-1 block">
                                                {{ $this->getNilaiDescription($item->tipe_nilai, $this->values[$item->id]) }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif ($item->tipe_nilai === 'huruf')
                                    <div>
                                        <flux:select
                                            wire:model.live="values.{{ $item->id }}"
                                            placeholder="Pilih nilai"
                                            :disabled="$this->isLocked">
                                            <option value="">-- Pilih --</option>
                                            <option value="A">A (Sangat Baik)</option>
                                            <option value="B">B (Baik)</option>
                                            <option value="C">C (Cukup)</option>
                                            <option value="D">D (Kurang)</option>
                                        </flux:select>
                                    </div>
                                @endif

                                {{-- CAPAIAN TARGET --}}
                                <div>
                                    <flux:textarea
                                        wire:model.live="capaian.{{ $item->id }}"
                                        placeholder="Capaian target / Catatan"
                                        :disabled="$this->isLocked"
                                        rows="2"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- KETERANGAN NILAI & CATATAN GURU (berdampingan, sesuai rancangan v1.1) --}}
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- KIRI: Keterangan Nilai (read-only, hardcoded) --}}
                <div>
                    <h3 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300 mb-3">Keterangan Nilai</h3>

                    @if ($this->template->hasItemsWithValueType('angka'))
                        <div class="mb-3">
                            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Nilai Angka:</p>
                            <table class="w-full text-xs border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden">
                                <thead class="bg-zinc-50 dark:bg-zinc-800">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">Rentang</th>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900">
                                    <tr><td class="px-3 py-1.5">91 – 100</td><td class="px-3 py-1.5 font-medium text-lime-600">Sangat Baik</td></tr>
                                    <tr><td class="px-3 py-1.5">81 – 90</td><td class="px-3 py-1.5 font-medium text-blue-600">Baik</td></tr>
                                    <tr><td class="px-3 py-1.5">71 – 80</td><td class="px-3 py-1.5 font-medium text-amber-600">Cukup</td></tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($this->template->hasItemsWithValueType('huruf'))
                        <div>
                            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Nilai Huruf:</p>
                            <table class="w-full text-xs border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden">
                                <thead class="bg-zinc-50 dark:bg-zinc-800">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">Nilai</th>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900">
                                    <tr><td class="px-3 py-1.5 font-bold">A</td><td class="px-3 py-1.5 font-medium text-lime-600">Sangat Baik</td></tr>
                                    <tr><td class="px-3 py-1.5 font-bold">B</td><td class="px-3 py-1.5 font-medium text-blue-600">Baik</td></tr>
                                    <tr><td class="px-3 py-1.5 font-bold">C</td><td class="px-3 py-1.5 font-medium text-amber-600">Cukup</td></tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- KANAN: Catatan Guru --}}
                <div>
                    <flux:textarea
                        wire:model="catatan_guru"
                        label="Catatan Guru"
                        placeholder="Catatan perkembangan generus..."
                        :disabled="$this->isLocked"
                        rows="6"
                    />
                </div>
            </div>
        </div>

        {{-- DATA TANDA TANGAN --}}
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Tanda Tangan</h2>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-4">
                Nama Guru Kelas dan Kepala TPA berlaku untuk semua generus dalam kelompok. Dapat diisi kapan saja sebelum raport diselesaikan.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <flux:input wire:model="nama_guru_kelas" label="Nama Guru Kelas"
                    placeholder="Nama guru kelas" :disabled="$this->isLocked" required />
                <flux:input wire:model="nama_kepala_tpa" label="Nama Kepala TPA"
                    placeholder="Nama kepala TPA" :disabled="$this->isLocked" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <flux:input wire:model="nama_orang_tua_wali" label="Nama Orang Tua / Wali Murid"
                    placeholder="Nama orang tua/wali (spesifik per generus)" :disabled="$this->isLocked" />
                <flux:input wire:model="tempat_tanda_tangan" label="Tempat"
                    placeholder="Contoh: Kediri" :disabled="$this->isLocked" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:input wire:model="tanggal_tanda_tangan" type="date"
                    label="Tanggal" :disabled="$this->isLocked" />
            </div>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="flex gap-3 justify-end">
            @if (!$this->isLocked)
                <flux:button
                    wire:click="save"
                    :loading="$this->saving"
                    icon="arrow-path"
                    variant="primary">
                    💾 Simpan Draft
                </flux:button>

                <flux:button
                    wire:click="markAsComplete"
                    icon="check-circle"
                    variant="filled">
                    ✅ Selesaikan Pengisian
                </flux:button>
            @else
                <p class="text-sm text-zinc-500 dark:text-zinc-400 self-center">
                    Raport sudah selesai. Klik <strong>Edit / Koreksi</strong> di atas untuk mengubah nilai.
                </p>
            @endif
        </div>
    </div>
</div>
