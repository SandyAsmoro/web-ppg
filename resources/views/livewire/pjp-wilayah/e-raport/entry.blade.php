<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\RaportEntryValue;
use App\Models\Generus;
use App\Models\Teacher;
use App\Models\TpaHead;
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
        return match ($jenjang) {
            'CB-PAUD' => ['level' => 'Caberawit', 'caberawit_level' => 'PAUD'],
            'CB-A' => ['level' => 'Caberawit', 'caberawit_level' => 'A'],
            'CB-B' => ['level' => 'Caberawit', 'caberawit_level' => 'B'],
            'CB-C' => ['level' => 'Caberawit', 'caberawit_level' => 'C'],
            'PRA-RMJ' => ['level' => 'Pra-Remaja', 'caberawit_level' => null],
            'RMJ' => ['level' => 'Remaja', 'caberawit_level' => null],
            default => ['level' => $jenjang, 'caberawit_level' => null],
        };
    }

    // Kebalikan: dari kolom generus → kode jenjang template
    private function generusToJenjang(Generus $generus): string
    {
        if ($generus->level === 'Caberawit') {
            return match ($generus->caberawit_level) {
                'PAUD' => 'CB-PAUD',
                'A' => 'CB-A',
                'B' => 'CB-B',
                'C' => 'CB-C',
                default => 'CB-' . $generus->caberawit_level,
            };
        }
        return match ($generus->level) {
            'Pra-Remaja' => 'PRA-RMJ',
            'Remaja' => 'RMJ',
            default => $generus->level,
        };
    }

    public function mount(int $generusId, int $templateId): void
    {
        $this->generusId = $generusId;
        $user = Auth::user();
        $template = RaportTemplate::findOrFail($templateId);

        // Cek apakah user boleh mengakses template ini
        if (!$template->isAccessibleByLocation($user->location_id)) {
            abort(403, 'Anda tidak memiliki akses ke template raport ini.');
        }

        // Load generus
        $this->generus = Generus::findOrFail($generusId);

        // Validate ownership
        if ($user->pjp_level === 'kelompok' && $user->location_id !== $this->generus->location_id) {
            abort(403, 'Anda tidak memiliki akses ke generus ini.');
        }

        if ($user->pjp_level === 'desa') {
            $generusVillage = $this->generus->location?->village;
            if (!$generusVillage || $generusVillage !== $user->scope_bidang) {
                abort(403, 'Anda tidak memiliki akses ke generus ini.');
            }
        }

        // Load template — prioritaskan templateId dari query param,
        // fallback ke template aktif yang cocok dengan jenjang generus
        if ($templateId) {
            $this->template = RaportTemplate::where('id', $templateId)->where('status', 'aktif')->firstOrFail();
        } else {
            $jenjangKode = $this->generusToJenjang($this->generus);
            $this->template = RaportTemplate::active()->where('jenjang', $jenjangKode)->first();
        }

        if (!$this->template) {
            abort(404, 'Template raport aktif untuk jenjang ini tidak ditemukan.');
        }

        // Load or create entry
        $this->entry = RaportEntry::firstOrCreate(
            [
                'template_id' => $this->template->id,
                'generus_id' => $this->generusId,
            ],
            [
                'location_id' => $this->generus->location_id,
                'pjp_id' => $user->id,
                'status' => 'sedang-diisi',
            ],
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

        $this->tempat_tanda_tangan = $this->entry->tempat_tanda_tangan;
        $this->tanggal_tanda_tangan = $this->entry->tanggal_tanda_tangan?->format('Y-m-d');
        $this->catatan_guru = $this->entry->catatan_guru;

        $this->nama_orang_tua_wali = $this->entry->nama_orang_tua_wali ?? $this->resolveParentName();

        // ✅ Autofill nama_guru_kelas dari entry jika sudah pernah dipilih,
        //    jika entry baru dan hanya ada 1 guru di kelompok, langsung pilihkan
        if ($this->entry->nama_guru_kelas) {
            $this->nama_guru_kelas = $this->entry->nama_guru_kelas;
        } else {
            $teachers = $this->teachers;
            $this->nama_guru_kelas = $teachers->count() === 1 ? $teachers->first()->name : '';
        }

        // ✅ Autofill nama_kepala_tpa dari entry jika sudah pernah dipilih,
        //    jika entry baru dan hanya ada 1 kepala TPA di kelompok, langsung pilihkan
        if ($this->entry->nama_kepala_tpa) {
            $this->nama_kepala_tpa = $this->entry->nama_kepala_tpa;
        } else {
            $tpaHeads = $this->tpaHeads;
            $this->nama_kepala_tpa = $tpaHeads->count() === 1 ? $tpaHeads->first()->name : '';
        }

        $this->isLocked = $this->entry->status === 'selesai';
    }

    private function resolveParentName(): string
    {
        $raw = $this->generus->parent_name ?? '';

        if (empty(trim($raw))) {
            return '';
        }

        // Ambil bagian sebelum pemisah & , / -
        $name = preg_split('/[&,\/\-]/', $raw)[0];
        $name = trim($name);

        if (empty($name)) {
            return '';
        }

        // Pecah menjadi kata-kata, buang yang kosong
        $words = array_values(array_filter(explode(' ', $name), fn($w) => $w !== ''));

        // Jika 3 kata atau kurang, langsung kembalikan
        if (count($words) <= 3) {
            return implode(' ', $words);
        }

        // Lebih dari 3 kata: 2 kata pertama penuh, sisanya disingkat
        // Kata yang sudah singkatan (1 huruf + titik, misal "M.") tidak diubah
        $result = [$words[0], $words[1]];

        for ($i = 2; $i < count($words); $i++) {
            $word = $words[$i];
            // Sudah singkatan jika panjang <= 2 dan diakhiri titik
            $alreadyAbbr = strlen($word) <= 2 && str_ends_with($word, '.');
            $result[] = $alreadyAbbr ? $word : strtoupper($word[0]) . '.';
        }

        return implode(' ', $result);
    }

    #[Computed]
    public function totalItems(): int
    {
        return $this->template->getAllItems()->count();
    }

    #[Computed]
    public function filledCount(): int
    {
        return collect($this->values)->filter(fn($v) => $v !== '' && $v !== null)->count();
    }

    #[Computed]
    public function progressPercent(): int
    {
        if ($this->totalItems === 0) {
            return 0;
        }
        return (int) round(($this->filledCount / $this->totalItems) * 100);
    }

    // Autosave dipanggil tiap kali values berubah (via wire:model.live)
    public function updatedValues(): void
    {
        if ($this->isLocked) {
            return;
        }
        $this->saveDraftSilently();
    }

    public function updatedCapaian(): void
    {
        if ($this->isLocked) {
            return;
        }
        $this->saveDraftSilently();
    }

    private function saveDraftSilently(): void
    {
        try {
            foreach ($this->template->getAllItems() as $item) {
                $nilai = $this->values[$item->id] ?? null;
                $capaian = $this->capaian[$item->id] ?? null;

                if ($nilai !== null || $capaian !== null) {
                    RaportEntryValue::updateOrCreate(
                        ['entry_id' => $this->entry->id, 'template_item_id' => $item->id],
                        [
                            'nilai' => $nilai !== '' ? $nilai : null,
                            'capaian_target' => $capaian !== '' ? $capaian : null,
                        ],
                    );
                }
            }

            // Pastikan status entry setidaknya 'sedang-diisi'
            if ($this->entry->status === 'belum-diisi') {
                $this->entry->update(['status' => 'sedang-diisi']);
            }
        } catch (\Exception) {
            // Autosave gagal tidak perlu crash — user masih bisa simpan manual
        }
    }

    #[Computed]
    public function sections()
    {
        return $this->template->sections()->with('items')->orderBy('sort_order')->get();
    }

    #[Computed]
    public function teachers()
    {
        $user = Auth::user();

        // PJP desa & kelompok: filter berdasarkan location_id dari generus yang sedang dibuka
        if (in_array($user->pjp_level, ['desa', 'kelompok'])) {
            return Teacher::where('location_id', $this->generus->location_id)
                ->orderBy('name')
                ->get(['id', 'name', 'status']);
        }

        // Role lain (super-admin, admin-bidang, dll): semua guru
        return Teacher::orderBy('name')->get(['id', 'name', 'status']);
    }

    #[Computed]
    public function tpaHeads()
    {
        $user = Auth::user();

        // PJP desa & kelompok: filter berdasarkan location_id dari generus yang sedang dibuka
        if (in_array($user->pjp_level, ['desa', 'kelompok'])) {
            return TpaHead::where('location_id', $this->generus->location_id)
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        // Role lain: semua kepala TPA
        return TpaHead::orderBy('name')->get(['id', 'name']);
    }

    public function save()
    {
        $this->saving = true;

        try {
            // Validasi — semua nullable agar nilai tetap tersimpan
            // meski nama_guru_kelas belum diisi
            $this->validate([
                'nama_guru_kelas' => 'nullable|string|max:100',
                'nama_kepala_tpa' => 'nullable|string|max:100',
                'nama_orang_tua_wali' => 'nullable|string|max:100',
                'tempat_tanda_tangan' => 'nullable|string|max:100',
                'tanggal_tanda_tangan' => 'nullable|date',
                'catatan_guru' => 'nullable|string',
            ]);

            // Simpan header entry
            $this->entry->update([
                'nama_guru_kelas' => $this->nama_guru_kelas,
                'nama_kepala_tpa' => $this->nama_kepala_tpa,
                'nama_orang_tua_wali' => $this->nama_orang_tua_wali,
                'tempat_tanda_tangan' => $this->tempat_tanda_tangan,
                'tanggal_tanda_tangan' => $this->tanggal_tanda_tangan,
                'catatan_guru' => $this->catatan_guru,
                'status' => 'sedang-diisi',
            ]);

            // Simpan nilai per item
            foreach ($this->template->getAllItems() as $item) {
                $nilai = $this->values[$item->id] ?? null;
                $capaian = $this->capaian[$item->id] ?? null;

                // ✅ Bug 2 fix: gunakan !== null agar nilai "0" ikut tersimpan
                if ($nilai !== null || $capaian !== null) {
                    if ($nilai !== null && $nilai !== '') {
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
                            'nilai' => $nilai !== '' ? $nilai : null,
                            'capaian_target' => $capaian !== '' ? $capaian : null,
                        ],
                    );
                }
            }

            $this->successMessage = '✅ Raport berhasil disimpan!';
            $this->saving = false;
            $this->dispatch('notify-success', 'Raport berhasil disimpan!');
        } catch (\Exception $e) {
            $this->dispatch('notify-error', 'Error: ' . $e->getMessage());
            $this->saving = false;
        }
    }

    public function markAsComplete()
    {
        // ✅ Validasi wajib hanya saat selesaikan
        $this->validate([
            'nama_guru_kelas' => 'required|string|max:100',
            'nama_kepala_tpa' => 'required|string|max:100',
        ]);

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
        $this->isLocked = false;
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
        if (!$nilai) {
            return '-';
        }

        if ($tipe === 'angka') {
            $n = (int) $nilai;
            return match (true) {
                $n >= 91 => 'Sangat Baik',
                $n >= 81 => 'Baik',
                $n >= 71 => 'Cukup',
                default => 'Kurang',
            };
        }

        return match ($nilai) {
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
        <flux:button icon="arrow-left" href="{{ route('pjp-wilayah.e-raport.list') }}" variant="ghost"
            class="justify-center">
            Kembali
        </flux:button>
    </div>

    {{-- PROGRESS BAR (sticky, hanya tampil saat belum selesai) --}}
    @if (!$this->isLocked && $this->totalItems > 0)
        <div
            class="sticky top-0 z-20 -mx-4 md:-mx-8 px-4 md:px-8 py-3
                    bg-white/95 dark:bg-zinc-950/95 backdrop-blur-sm
                    border-b border-zinc-200 dark:border-zinc-700
                    flex items-center gap-3">
            <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 shrink-0 tabular-nums">
                {{ $this->filledCount }}/{{ $this->totalItems }} nilai
            </span>
            <div class="flex-1 bg-zinc-200 dark:bg-zinc-700 rounded-full h-2 overflow-hidden">
                <div class="h-2 rounded-full transition-all duration-500
                            {{ $this->progressPercent === 100
                                ? 'bg-emerald-500'
                                : ($this->progressPercent >= 50
                                    ? 'bg-blue-500'
                                    : 'bg-amber-400') }}"
                    style="width: {{ $this->progressPercent }}%"></div>
            </div>
            <span
                class="text-xs font-bold shrink-0 tabular-nums
                         {{ $this->progressPercent === 100
                             ? 'text-emerald-600 dark:text-emerald-400'
                             : 'text-zinc-500 dark:text-zinc-400' }}">
                {{ $this->progressPercent }}%
            </span>
            @if ($this->progressPercent > 0)
                <span class="text-[10px] text-zinc-400 dark:text-zinc-500 shrink-0 hidden sm:block">
                    💾 tersimpan otomatis
                </span>
            @endif
        </div>
    @endif

    {{-- SUCCESS MESSAGE --}}
    @if ($this->successMessage)
        <flux:toast>
            {{ $this->successMessage }}
        </flux:toast>
    @endif

    {{-- BANNER STATUS SELESAI --}}
    @if ($this->isLocked)
        <div
            class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4
            bg-emerald-50 dark:bg-emerald-900/20
            border border-emerald-300 dark:border-emerald-700
            rounded-xl p-4 shadow-sm">
            <div class="flex items-start gap-3 flex-1">
                <span class="text-2xl shrink-0">✅</span>
                <div>
                    <p class="font-semibold text-emerald-900 dark:text-emerald-300">Raport Sudah Selesai</p>
                    <p class="text-sm text-emerald-800 dark:text-emerald-200">
                        Semua nilai telah disimpan. Klik "Edit / Koreksi" jika ada kesalahan input.
                    </p>
                </div>
            </div>
            <flux:button wire:click="requestUnlock" icon="pencil-square" variant="ghost"
                class="w-full sm:w-auto justify-center text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-600
                       hover:bg-emerald-100 dark:hover:bg-emerald-900/40 shrink-0">
                Edit / Koreksi
            </flux:button>
        </div>
    @endif

    {{-- MODAL KONFIRMASI BUKA KUNCI --}}
    <flux:modal wire:model="confirmUnlock" class="w-full max-w-sm">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <div
                    class="shrink-0 mt-0.5 flex size-9 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                    <flux:icon.lock-open class="size-5 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <h2 class="font-bold text-zinc-900 dark:text-white">Buka Kunci Raport?</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Status raport akan dikembalikan ke <strong>Sedang Diisi</strong>.
                        Anda dapat mengoreksi nilai lalu menekan "Selesaikan" kembali.
                    </p>
                </div>
            </div>
            <div
                class="flex flex-col-reverse sm:flex-row gap-2 sm:justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('confirmUnlock', false)" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button wire:click="unlockForEdit" variant="primary" icon="lock-open"
                    class="w-full sm:w-auto justify-center">
                    Ya, Buka untuk Koreksi
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- FORM CONTAINER --}}
    <div class="space-y-6">

        {{-- DATA GENERUS (READ-ONLY) --}}
        <div
            class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm">
            <h2 class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Generus</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Nama</label>
                    <p class="text-zinc-900 dark:text-zinc-100 font-semibold text-sm sm:text-base">
                        {{ $this->generus->name }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Jenjang</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->template->jenjang }}</p>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-medium text-zinc-600 dark:text-zinc-400">Tahun Ajaran</label>
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">
                        {{ $this->template->tahun_ajaran }}</p>
                </div>
            </div>
        </div>

        {{-- MATERI SECTION --}}
        @foreach ($this->sections as $section)
            <div
                class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm">
                <h2
                    class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4 sm:mb-6 pb-3 sm:pb-4 border-b border-zinc-200 dark:border-zinc-700">
                    {{ $section->getSectionName() }}
                </h2>

                <div class="space-y-4 sm:space-y-6">
                    @foreach ($section->items as $item)
                        <div class="pb-4 sm:pb-6 border-b border-zinc-200 dark:border-zinc-700 last:border-0 last:pb-0">
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">
                                {{ $item->nama_materi }}
                                <span
                                    class="text-xs text-zinc-500 dark:text-zinc-400 ml-1">({{ ucfirst($item->tipe_nilai) }})</span>
                            </label>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                {{-- NILAI INPUT --}}
                                @if ($item->tipe_nilai === 'angka')
                                    <div>
                                        <flux:input wire:model.live="values.{{ $item->id }}" type="number"
                                            min="0" max="100" placeholder="Nilai (0-100)"
                                            :disabled="$this->isLocked" class="w-full" />
                                        @if (!empty($this->values[$item->id]))
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 block">
                                                {{ $this->getNilaiDescription($item->tipe_nilai, $this->values[$item->id]) }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif ($item->tipe_nilai === 'huruf')
                                    <div>
                                        <flux:select wire:model.live="values.{{ $item->id }}"
                                            placeholder="Pilih nilai" :disabled="$this->isLocked">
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
                                    <flux:textarea wire:model.live="capaian.{{ $item->id }}"
                                        placeholder="Capaian target / Catatan" :disabled="$this->isLocked"
                                        rows="2" />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- KETERANGAN NILAI & CATATAN GURU (berdampingan, sesuai rancangan v1.1) --}}
        <div
            class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">

                {{-- KIRI: Keterangan Nilai (read-only, hardcoded) --}}
                <div>
                    <h3 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300 mb-3">Keterangan Nilai</h3>

                    @if ($this->template->hasItemsWithValueType('angka'))
                        <div class="mb-3">
                            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Nilai Angka:</p>
                            <table
                                class="w-full text-xs border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden">
                                <thead class="bg-zinc-50 dark:bg-zinc-800">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">
                                            Rentang</th>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">
                                            Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900">
                                    <tr>
                                        <td class="px-3 py-1.5 text-zinc-700 dark:text-zinc-300">91 – 100</td>
                                        <td class="px-3 py-1.5 font-medium text-lime-600 dark:text-lime-400">Sangat Baik
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-1.5 text-zinc-700 dark:text-zinc-300">81 – 90</td>
                                        <td class="px-3 py-1.5 font-medium text-blue-600 dark:text-blue-400">Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-1.5 text-zinc-700 dark:text-zinc-300">71 – 80</td>
                                        <td class="px-3 py-1.5 font-medium text-amber-600 dark:text-amber-400">Cukup
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($this->template->hasItemsWithValueType('huruf'))
                        <div>
                            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Nilai Huruf:</p>
                            <table
                                class="w-full text-xs border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden">
                                <thead class="bg-zinc-50 dark:bg-zinc-800">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">
                                            Nilai</th>
                                        <th class="px-3 py-2 text-left font-semibold text-zinc-600 dark:text-zinc-400">
                                            Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900">
                                    <tr>
                                        <td class="px-3 py-1.5 font-bold text-zinc-700 dark:text-zinc-300">A</td>
                                        <td class="px-3 py-1.5 font-medium text-lime-600 dark:text-lime-400">Sangat
                                            Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-1.5 font-bold text-zinc-700 dark:text-zinc-300">B</td>
                                        <td class="px-3 py-1.5 font-medium text-blue-600 dark:text-blue-400">Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-1.5 font-bold text-zinc-700 dark:text-zinc-300">C</td>
                                        <td class="px-3 py-1.5 font-medium text-amber-600 dark:text-amber-400">Cukup
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- KANAN: Catatan Guru --}}
                <div>
                    <flux:textarea wire:model="catatan_guru" label="Catatan Guru"
                        placeholder="Catatan perkembangan generus..." :disabled="$this->isLocked" rows="6" />
                </div>
            </div>
        </div>

        {{-- DATA TANDA TANGAN --}}
        <div
            class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl p-4 sm:p-6 shadow-sm">
            <h2 class="text-base md:text-lg font-semibold text-zinc-800 dark:text-zinc-100 mb-4">Data Tanda Tangan</h2>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-4">
                Nama Guru Kelas dan Kepala TPA berlaku untuk semua generus dalam kelompok. Dapat diisi kapan saja
                sebelum raport diselesaikan.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">

                {{-- ✅ Nama Guru Kelas — dropdown dari tabel teachers --}}
                <div>
                    <flux:select wire:model="nama_guru_kelas" label="Nama Guru Kelas"
                        placeholder="-- Pilih Guru Kelas --" :disabled="$this->isLocked" required>
                        <option value="">-- Pilih Guru Kelas --</option>
                        @forelse ($this->teachers as $teacher)
                            <option value="{{ $teacher->name }}">
                                {{ $teacher->name }}
                                @if ($teacher->status)
                                    ({{ $teacher->status }})
                                @endif
                            </option>
                        @empty
                            <option value="" disabled>Belum ada data guru di kelompok ini</option>
                        @endforelse
                    </flux:select>

                    @if ($this->teachers->isEmpty())
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                            ⚠️ Belum ada guru terdaftar di kelompok ini. Hubungi Admin Bidang.
                        </p>
                    @endif
                </div>

                {{-- ✅ Nama Kepala TPA — dropdown dari tabel tpa_heads --}}
                <div>
                    <flux:select wire:model="nama_kepala_tpa" label="Nama Kepala TPA"
                        placeholder="-- Pilih Kepala TPA --" :disabled="$this->isLocked" required>
                        <option value="">-- Pilih Kepala TPA --</option>
                        @forelse ($this->tpaHeads as $tpa)
                            <option value="{{ $tpa->name }}">{{ $tpa->name }}</option>
                        @empty
                            <option value="" disabled>Belum ada data kepala TPA di kelompok ini</option>
                        @endforelse
                    </flux:select>

                    @if ($this->tpaHeads->isEmpty())
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                            ⚠️ Belum ada kepala TPA terdaftar di kelompok ini. Hubungi Admin Bidang.
                        </p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                <flux:input wire:model="nama_orang_tua_wali" label="Nama Orang Tua / Wali Murid"
                    placeholder="Nama orang tua/wali (spesifik per generus)" :disabled="$this->isLocked" />
                <flux:input wire:model="tempat_tanda_tangan" label="Tempat" placeholder="Contoh: Kediri"
                    :disabled="$this->isLocked" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <flux:input wire:model="tanggal_tanda_tangan" type="date" label="Tanggal"
                    :disabled="$this->isLocked" />
            </div>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="flex flex-col sm:flex-row gap-3 justify-end">
            @if (!$this->isLocked)
                <flux:button wire:click="save" :loading="$this->saving" icon="arrow-path" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    💾 Simpan Draft
                </flux:button>

                <flux:button wire:click="markAsComplete" icon="check-circle" variant="primary"
                    class="w-full sm:w-auto justify-center">
                    ✅ Selesaikan Pengisian
                </flux:button>
            @else
                <p class="text-sm text-zinc-500 dark:text-zinc-400 self-center py-2">
                    Raport sudah selesai. Klik <strong>Edit / Koreksi</strong> di atas untuk mengubah nilai.
                </p>
            @endif
        </div>
    </div>
</div>
