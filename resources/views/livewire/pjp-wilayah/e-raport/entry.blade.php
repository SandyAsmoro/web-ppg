<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use App\Exceptions\ERaport\RaportCorrectionException;
use App\Exceptions\ERaport\RaportException;
use App\Exceptions\ERaport\RaportIncompleteException;
use App\Services\ERaport\RaportAccess;
use App\Services\ERaport\AcademicCalendarService;
use App\Exceptions\ERaport\AcademicCalendarException;
use App\Services\ERaport\RaportCompletionService;
use App\Services\ERaport\RaportCorrectionService;
use App\Services\ERaport\RaportEntryService;
use App\Services\ERaport\RaportValidationService;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\Generus;
use App\Models\Teacher;
use App\Models\TpaHead;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

new #[Layout('components.layouts.app')] #[Title('Form Pengisian Raport')] class extends Component {
    #[Locked]
    public $generusId;
    #[Locked]
    public $entry;
    #[Locked]
    public $generus;
    #[Locked]
    public $template;

    // Form Data
    public $values = []; // ['template_item_id' => 'nilai']
    public $capaian = []; // ['template_item_id' => 'capaian_target']
    public $nama_guru_kelas = '';
    public $nama_kepala_tpa = '';
    public $nama_orang_tua_wali = '';
    public $parent_name_source = ''; // 'ayah' | 'ibu' | 'manual'
    public $tempat_tanda_tangan = '';
    public $tanggal_tanda_tangan = '';
    public $catatan_guru = '';

    // UI State
    public $saving = false;
    public $successMessage = '';
    #[Locked]
    public bool $isLocked = false; // true jika status entry sudah 'selesai'

    // true jika raport ini berasal dari tahun ajaran nonaktif atau data
    // legacy tanpa periode akademik — mengunci form TERLEPAS dari status
    // 'selesai'-nya sendiri, dan menyembunyikan tombol Edit/Koreksi.
    public bool $yearReadOnly = false;
    public bool $yearReadOnlyLegacy = false; // true khusus untuk data legacy (pesan berbeda)
    public bool $confirmUnlock = false; // tampilkan modal konfirmasi buka kunci
    public string $reopenReason = '';   // alasan koreksi (wajib)
    public bool $showCompletionErrors = false; // true setelah tombol Selesaikan ditekan & ada yang kosong

    // Status penyimpanan otomatis — hanya diisi server setelah hasil benar-benar diketahui
    #[Locked]
    public string $saveStatus = 'idle'; // idle | saved | failed
    #[Locked]
    public string $saveMessage = '';
    #[Locked]
    public string $lastSavedAt = '';

    /**
     * Bagian yang terakhir gagal disimpan: kunci => pesan.
     * Kunci: 'item:{id}', 'header', 'save'. Sebuah kunci hanya hilang ketika
     * bagian itu sendiri berhasil tersimpan, sehingga keberhasilan item lain
     * tidak menutupi kegagalan yang belum diperbaiki.
     */
    #[Locked]
    public array $saveFailures = [];

    // true jika item yang dikirim browser tidak ada di template (template berubah
    // setelah halaman dibuka) — pengguna diminta memuat ulang halaman.
    #[Locked]
    public bool $needsReload = false;

    // private function jenjangToLevel(string $jenjang): array
    // {
    //     return match ($jenjang) {
    //         'CB-PAUD' => ['level' => 'Caberawit', 'caberawit_level' => 'PAUD'],
    //         'CB-A' => ['level' => 'Caberawit', 'caberawit_level' => 'A'],
    //         'CB-B' => ['level' => 'Caberawit', 'caberawit_level' => 'B'],
    //         'CB-C' => ['level' => 'Caberawit', 'caberawit_level' => 'C'],
    //         'PRA-RMJ' => ['level' => 'Pra-Remaja', 'caberawit_level' => null],
    //         'RMJ' => ['level' => 'Remaja', 'caberawit_level' => null],
    //         default => ['level' => $jenjang, 'caberawit_level' => null],
    //     };
    // }

    // Kebalikan: dari kolom generus → kode jenjang template
    /** Template aktif, sesuai jenjang, dan cocok dengan periode akademik aktif. */
    // private function matchingTemplates(AcademicCalendarService $calendar, string $jenjang)
    // {
    //     $period = $calendar->activePeriod();
    //     if (! $period) {
    //         abort(422, 'Belum ada periode akademik aktif, sehingga raport belum dapat dibuat.');
    //     }

    //     return RaportTemplate::active()
    //         ->where('jenjang', $jenjang)
    //         ->get()
    //         ->filter(fn (RaportTemplate $t) => $calendar->templateMatchesPeriod($t, $period))
    //         ->values();
    // }

    // private function generusToJenjang(Generus $generus): string
    // {
    //     if ($generus->level === 'Caberawit') {
    //         return match ($generus->caberawit_level) {
    //             'PAUD' => 'CB-PAUD',
    //             'A' => 'CB-A',
    //             'B' => 'CB-B',
    //             'C' => 'CB-C',
    //             default => 'CB-' . $generus->caberawit_level,
    //         };
    //     }
    //     return match ($generus->level) {
    //         'Pra-Remaja' => 'PRA-RMJ',
    //         'Remaja' => 'RMJ',
    //         default => $generus->level,
    //     };
    // }

    private function matchingTemplates(AcademicCalendarService $calendar, array $jenjang)
    {
        $period = $calendar->activePeriod();
        if (! $period) {
            abort(422, 'Belum ada periode akademik aktif, sehingga raport belum dapat dibuat.');
        }

        return RaportTemplate::active()
            ->whereIn('jenjang', $jenjang)
            ->get()
            ->filter(fn (RaportTemplate $t) => $calendar->templateMatchesPeriod($t, $period))
            ->values();
    }

    private function generusToJenjang(Generus $generus): array
    {
        return RaportTemplate::jenjangCodesFromGenerus($generus);
    }

    public function mount(int $generusId): void
    {
        $this->generusId = $generusId;
        $user = Auth::user();

        // Load generus dulu — validasi template & akses generus butuh lokasi generus ini,
        // bukan lokasi user (untuk PJP desa, location_id user selalu null).
        $this->generus = Generus::findOrFail($generusId);

        // Otorisasi terpusat: PJP hanya boleh mengisi generus dalam cakupannya.
        // PJP tanpa level/lokasi/desa yang jelas ditolak (bukan dilewatkan).
        abort_unless(app(RaportAccess::class)->canFillGenerus($user, $this->generus), 403, 'Anda tidak memiliki akses ke generus ini.');

        // templateId dikirim sebagai query string (?templateId=X), bukan route segment
        $templateId = (int) request()->query('templateId', 0);

        // Jika templateId ada, validasi aksesnya sebelum lanjut
        if ($templateId) {
            $template = RaportTemplate::findOrFail($templateId);

            // Cek apakah template ini boleh diakses untuk kelompok generus yang sedang diisi
            if (!$template->isAccessibleByLocation($this->generus->location_id)) {
                abort(403, 'Anda tidak memiliki akses ke template raport ini.');
            }
        }

        $calendar = app(AcademicCalendarService::class);

        // Template: dari templateId (divalidasi terhadap periode aktif di backend),
        // atau otomatis HANYA jika tepat satu template aktif yang cocok. Ambigu = ditolak.
        //
        // PENGECUALIAN: jika entry UNTUK TEMPLATE INI sudah ada (raport historis),
        // template dimuat apa adanya terlepas dari status aktif/nonaktifnya —
        // raport historis harus tetap bisa dibuka untuk dilihat meski template
        // atau periode akademiknya sudah tidak aktif.
        $existingEntry = $templateId
            ? RaportEntry::where('template_id', $templateId)->where('generus_id', $generusId)->first()
            : null;

        if ($existingEntry) {
            $this->template = RaportTemplate::find($templateId);
            $this->entry = $existingEntry;
        } elseif ($templateId) {
            $this->template = RaportTemplate::where('id', $templateId)->where('status', 'aktif')->first();
        } else {
            $candidates = $this->matchingTemplates($calendar, $this->generusToJenjang($this->generus));
            if ($candidates->count() > 1) {
                abort(422, 'Lebih dari satu template raport cocok untuk periode aktif. Pilih template dari daftar raport.');
            }
            $this->template = $candidates->first();
        }

        if (!$this->template) {
            abort(422, 'Template raport aktif untuk periode akademik ini tidak ditemukan.');
        }

        if (!$this->entry) {
            // Entry baru wajib terikat ke periode aktif yang sesuai; ditentukan backend, bukan browser.
            try {
                $this->entry = app(RaportEntryService::class)->findOrCreateEntry($this->generus, $this->template, $user);
            } catch (AcademicCalendarException $e) {
                abort(422, $e->getMessage());
            }
        }

        // Load existing values
        $this->loadExistingValues();

        // ═════════════════════════════════════════════════════════════════
        // DANditambahkan DI SINI: INISIALISASI DATA FORM & DEFAULT KEDIRI
        // ═════════════════════════════════════════════════════════════════
        // $this->nama_guru_kelas = $this->entry->nama_guru_kelas;
        // $this->nama_kepala_tpa = $this->entry->nama_kepala_tpa;
        // $this->nama_orang_tua_wali = $this->entry->nama_orang_tua_wali;
        // $this->parent_name_source = $this->entry->parent_name_source ?? 'manual';
        // $this->catatan_guru = $this->entry->catatan_guru;

        // Format tanggal ke string Y-m-d agar didukung penuh oleh komponen html date picker
        $this->tanggal_tanda_tangan = $this->entry->tanggal_tanda_tangan ? ($this->entry->tanggal_tanda_tangan instanceof \Carbon\Carbon ? $this->entry->tanggal_tanda_tangan->format('Y-m-d') : date('Y-m-d', strtotime($this->entry->tanggal_tanda_tangan))) : '';

        // Set otomatis "Kediri" jika tempat_tanda_tangan di database bernilai null / kosong
        $this->tempat_tanda_tangan = $this->entry->tempat_tanda_tangan ?? 'Kediri';

        // Cek status kuncian form
        $this->isLocked = $this->entry->status === 'selesai';

        // Tahun ajaran nonaktif / data legacy → form terkunci TOTAL, tidak
        // peduli status 'selesai'-nya sendiri, dan TANPA tombol Edit/Koreksi.
        if (!$calendar->isEntryEditable($this->entry)) {
            $this->yearReadOnly = true;
            $this->yearReadOnlyLegacy = !$this->entry->academic_period_id;
            $this->isLocked = true;
        }
    }

    private function loadExistingValues()
    {
        // Isi semua id item dengan null agar values/capaian selalu berbentuk OBJEK di
        // browser. Array kosong menjadi [] di JS sehingga update berbentuk seluruh array
        // (kunci kosong) dan autosave menolaknya sebagai "materi tidak ditemukan".
        foreach ($this->template->getAllItems() as $item) {
            $this->values[$item->id] = null;
            $this->capaian[$item->id] = null;
        }

        $entryValues = $this->entry->values()->get();

        foreach ($entryValues as $val) {
            $this->values[$val->template_item_id] = $val->nilai;
            $this->capaian[$val->template_item_id] = $val->capaian_target;
        }

        $this->tempat_tanda_tangan = $this->entry->tempat_tanda_tangan;
        $this->tanggal_tanda_tangan = $this->entry->tanggal_tanda_tangan?->format('Y-m-d');
        $this->catatan_guru = $this->entry->catatan_guru;

        // // ✅ Nama Orang Tua / Wali — deteksi sumber (ayah / ibu / manual)
        // $savedName = $this->entry->nama_orang_tua_wali ?? '';
        // $parents = $this->parsedParentNames;

        // if (!empty($savedName)) {
        //     $this->nama_orang_tua_wali = $savedName;
        //     // Cocokkan dengan nama ayah/ibu untuk menentukan source-nya
        //     if ($parents['ayah'] && $savedName === $parents['ayah']) {
        //         $this->parent_name_source = 'ayah';
        //     } elseif ($parents['ibu'] && $savedName === $parents['ibu']) {
        //         $this->parent_name_source = 'ibu';
        //     } else {
        //         $this->parent_name_source = 'manual';
        //     }
        // } else {
        //     // Default: autofill nama ayah jika tersedia (bagian pertama dari parent_name)
        //     $resolved = $this->resolveParentName();
        //     $this->nama_orang_tua_wali = $resolved;
        //     $this->parent_name_source = $resolved ? 'ayah' : 'manual';
        // }

        // ✅ Nama Orang Tua / Wali — deteksi sumber (ayah / ibu / manual)
        $savedName = $this->entry->nama_orang_tua_wali ?? '';
        $parents = $this->parsedParentNames;

        if (!empty($savedName)) {
            $this->nama_orang_tua_wali = $savedName;

            if (!empty($parents['ayah']) && $savedName === $parents['ayah']) {
                $this->parent_name_source = 'ayah';
            } elseif (!empty($parents['ibu']) && $savedName === $parents['ibu']) {
                $this->parent_name_source = 'ibu';
            } else {
                $this->parent_name_source = 'manual';
            }
        } else {
            // JIKA DATA BARU: Kosongkan agar dropdown mengarah ke "-- Pilih --"
            $this->nama_orang_tua_wali = '';
            $this->parent_name_source = '';
        }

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

    // private function resolveParentName(): string
    // {
    //     $raw = $this->generus->parent_name ?? '';

    //     if (empty(trim($raw))) {
    //         return '';
    //     }

    //     // Ambil bagian sebelum pemisah & , / -
    //     $name = preg_split('/[&,\/\-]/', $raw)[0];
    //     $name = trim($name);

    //     if (empty($name)) {
    //         return '';
    //     }

    //     // Pecah menjadi kata-kata, buang yang kosong
    //     $words = array_values(array_filter(explode(' ', $name), fn($w) => $w !== ''));

    //     // Jika 3 kata atau kurang, langsung kembalikan
    //     if (count($words) <= 3) {
    //         return implode(' ', $words);
    //     }

    //     // Lebih dari 3 kata: 2 kata pertama penuh, sisanya disingkat
    //     // Kata yang sudah singkatan (1 huruf + titik, misal "M.") tidak diubah
    //     $result = [$words[0], $words[1]];

    //     for ($i = 2; $i < count($words); $i++) {
    //         $word = $words[$i];
    //         // Sudah singkatan jika panjang <= 2 dan diakhiri titik
    //         $alreadyAbbr = strlen($word) <= 2 && str_ends_with($word, '.');
    //         $result[] = $alreadyAbbr ? $word : strtoupper($word[0]) . '.';
    //     }

    //     return implode(' ', $result);
    // }

    /**
     * Parse parent_name generus menjadi nama Ayah dan Ibu secara terpisah.
     * Mendukung separator: & / dan
     * Contoh: "Ahmad Sugianto & Ervin" → ['ayah' => 'Ahmad Sugianto', 'ibu' => 'Ervin']
     */
    // #[Computed]
    // public function parsedParentNames(): array
    // {
    //     $raw = trim($this->generus->parent_name ?? '');

    //     if (empty($raw)) {
    //         return ['ayah' => null, 'ibu' => null];
    //     }

    //     // Pisahkan berdasarkan separator umum: & / dan
    //     $parts = preg_split('/\s*[&\/]\s*|\s+dan\s+/i', $raw, 2);

    //     $ayah = trim($parts[0] ?? '');
    //     $ibu = trim($parts[1] ?? '');

    //     return [
    //         'ayah' => $ayah ?: null,
    //         'ibu' => $ibu ?: null,
    //     ];
    // }

    #[Computed]
    public function parsedParentNames()
    {
        return [
            'ayah' => $this->generus->father_name ?? '',
            'ibu' => $this->generus->mother_name ?? '',
        ];
    }

    /**
     * Reaktif: saat dropdown source berubah, update nama_orang_tua_wali secara otomatis.
     */
    // public function updatedParentNameSource(string $value): void
    // {
    //     if ($this->isLocked) {
    //         return;
    //     }

    //     $parents = $this->parsedParentNames;

    //     $this->nama_orang_tua_wali = match ($value) {
    //         'ayah' => $parents['ayah'] ?? '',
    //         'ibu' => $parents['ibu'] ?? '',
    //         'manual' => '',
    //         default => '',
    //     };
    // }

    public function updatedParentNameSource($value)
    {
        $parents = $this->parsedParentNames;

        if ($value === 'ayah') {
            $this->nama_orang_tua_wali = $parents['ayah'];
        } elseif ($value === 'ibu') {
            $this->nama_orang_tua_wali = $parents['ibu'];
        } elseif ($value === 'manual') {
            // Pertahankan isi saat ini supaya bisa diedit; tidak ada yang dihapus.
            return;
        } else {
            $this->nama_orang_tua_wali = ''; // kembali ke "-- Pilih --"
        }

        // Mengubah properti dari PHP tidak memicu hook updated(), jadi simpan eksplisit.
        $this->autosaveHeader();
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

    // ─── AUTOSAVE ───────────────────────────────────────────────────────
    // Hanya item/field yang berubah yang disimpan. Hasilnya SELALU dilaporkan
    // ke UI (Tersimpan / Gagal) — kegagalan tidak pernah ditelan.

    /** Dipanggil saat satu nilai berubah: $key = id item (values.{id}). */
    public function updatedValues($value, $key = null): void
    {
        $this->autosaveItem($key, ['nilai' => $value]);
    }

    /** Dipanggil saat satu capaian berubah: $key = id item (capaian.{id}). */
    public function updatedCapaian($value, $key = null): void
    {
        $this->autosaveItem($key, ['capaian_target' => $value]);
    }

    /** Field header yang ikut tersimpan otomatis. */
    public function updated($property): void
    {
        if (in_array($property, ['nama_guru_kelas', 'nama_kepala_tpa', 'nama_orang_tua_wali', 'tempat_tanda_tangan', 'tanggal_tanda_tangan', 'catatan_guru'], true)) {
            $this->autosaveHeader();
        }
    }

    private function autosaveItem($key, array $fields): void
    {
        if ($this->isLocked) {
            return;
        }

        // Tanpa kunci (seluruh array terkirim sekaligus): simpan semuanya lewat saveDraft.
        if ($key === null || $key === '') {
            $this->runAutosave(
                fn() => app(RaportEntryService::class)->saveDraft($this->entry, $this->template, $this->headerPayload(), $this->values, $this->capaian),
                'save',
            );

            return;
        }

        $itemId = ctype_digit((string) $key) ? (int) $key : 0;

        if ($itemId === 0 || ! $this->template->getAllItems()->contains('id', $itemId)) {
            logger()->warning('Autosave raport: item tidak dikenal', [
                'key' => $key, 'entry' => $this->entry->id, 'template' => $this->template->id,
            ]);
            $this->needsReload = true;
            $this->markFailed('Template raport berubah sejak halaman dibuka. Muat ulang halaman, lalu isi kembali.', "item:{$key}");

            return;
        }

        $this->runAutosave(
            fn() => app(RaportEntryService::class)->saveItem($this->entry, $this->template, $itemId, $fields),
            "item:{$itemId}",
        );
    }

    private function autosaveHeader(): void
    {
        if ($this->isLocked) {
            return;
        }

        $this->runAutosave(function () {
            $this->validateHeader();
            app(RaportEntryService::class)->saveHeader($this->entry, $this->headerPayload());
        }, 'header');
    }

    /**
     * Jalankan satu operasi autosave dan perbarui status penyimpanan.
     * $key mengidentifikasi bagian yang disimpan (lihat $saveFailures).
     */
    private function runAutosave(\Closure $operation, string $key): void
    {
        try {
            $operation();
            $this->entry->refresh();

            // Bagian ini berhasil: hapus kegagalannya (dan kegagalan simpan-penuh yang umum).
            unset($this->saveFailures[$key], $this->saveFailures['save']);
            $this->refreshSaveStatus();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->markFailed(collect($e->errors())->flatten()->first() ?? 'Data tidak valid.', $key);
        } catch (RaportException $e) {
            // Raport sudah diselesaikan dari tab/perangkat lain → kunci form.
            if (RaportEntry::whereKey($this->entry->id)->value('status') === 'selesai') {
                $this->isLocked = true;
            }
            $this->markFailed($e->getMessage(), $key);
        } catch (\Throwable $e) {
            report($e);
            $this->markFailed('Perubahan belum tersimpan. Periksa koneksi lalu klik "Coba lagi".', $key);
        }
    }

    /** Status mengikuti kegagalan yang tersisa: Tersimpan hanya jika tidak ada lagi. */
    private function refreshSaveStatus(): void
    {
        if ($this->saveFailures === []) {
            $this->saveStatus = 'saved';
            $this->saveMessage = '';
            $this->lastSavedAt = now()->format('H:i');

            return;
        }

        $this->saveStatus = 'failed';
        $this->saveMessage = (string) reset($this->saveFailures);
    }

    /** Simpan penuh berhasil: semua bagian tersimpan, kegagalan lama dibersihkan. */
    private function markSaved(): void
    {
        $this->saveFailures = [];
        $this->refreshSaveStatus();
    }

    private function markFailed(string $message, string $key = 'save'): void
    {
        $this->saveFailures[$key] = $message;
        $this->saveStatus = 'failed';
        $this->saveMessage = $message;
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

    /** Payload header yang dikirim ke service. */
    private function headerPayload(): array
    {
        return [
            'nama_guru_kelas' => $this->nama_guru_kelas,
            'nama_kepala_tpa' => $this->nama_kepala_tpa,
            'nama_orang_tua_wali' => $this->nama_orang_tua_wali,
            'tempat_tanda_tangan' => $this->tempat_tanda_tangan,
            'tanggal_tanda_tangan' => $this->tanggal_tanda_tangan,
            'catatan_guru' => $this->catatan_guru,
        ];
    }

    private function validateHeader(): void
    {
        // Semua nullable agar draf tetap bisa disimpan sebelum field tanda tangan lengkap
        $this->validate([
            'nama_guru_kelas' => 'nullable|string|max:100',
            'nama_kepala_tpa' => 'nullable|string|max:100',
            'nama_orang_tua_wali' => 'nullable|string|max:100',
            'tempat_tanda_tangan' => 'nullable|string|max:100',
            'tanggal_tanda_tangan' => 'nullable|date',
            'catatan_guru' => 'nullable|string',
        ]);
    }

    /**
     * Simpan draf secara atomik lewat service.
     * Mengembalikan true hanya jika benar-benar tersimpan.
     */
    public function save(): bool
    {
        if ($this->saving) {
            return false;
        }

        $this->saving = true;

        try {
            $this->validateHeader();

            app(RaportEntryService::class)->saveDraft($this->entry, $this->template, $this->headerPayload(), $this->values, $this->capaian);

            $this->entry->refresh();
            $this->successMessage = '✅ Raport berhasil disimpan!';
            $this->markSaved();
            $this->dispatch('notify-success', 'Raport berhasil disimpan!');

            return true;
        } catch (\Illuminate\Validation\ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Data tidak valid.';
            $this->markFailed($message);
            $this->dispatch('notify-error', $message);
        } catch (RaportException $e) {
            $this->markFailed($e->getMessage());
            $this->dispatch('notify-error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            $this->markFailed('Raport gagal disimpan. Silakan coba lagi.');
            $this->dispatch('notify-error', 'Raport gagal disimpan. Silakan coba lagi.');
        } finally {
            $this->saving = false;
        }

        return false;
    }

    public function markAsComplete()
    {
        if ($this->saving || $this->isLocked) {
            return;
        }

        $this->saving = true;

        try {
            $this->validateHeader();

            // Simpan nilai + ubah status dalam satu transaksi.
            // Jika gagal, status TIDAK berubah dan tidak ada redirect.
            app(RaportCompletionService::class)->complete($this->entry, $this->template, $this->headerPayload(), $this->values, $this->capaian, Auth::id());

            $this->entry->refresh();
            $this->isLocked = true;
            $this->showCompletionErrors = false;
            session()->flash('success', 'Raport ditetapkan sebagai selesai!');

            return redirect()->route('pjp-wilayah.e-raport.list');
        } catch (RaportIncompleteException $e) {
            $this->showCompletionErrors = true;
            $this->dispatch('notify-error', 'Harap lengkapi semua field sebelum menyelesaikan raport.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('notify-error', collect($e->errors())->flatten()->first() ?? 'Data tidak valid.');
        } catch (RaportException $e) {
            $this->dispatch('notify-error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify-error', 'Raport gagal diselesaikan. Tidak ada perubahan yang tersimpan, silakan coba lagi.');
        } finally {
            $this->saving = false;
        }
    }

    // Buka kunci untuk koreksi — SATU-SATUNYA jalur lewat RaportCorrectionService:
    // otorisasi, alasan wajib, perubahan status, dan audit log dalam satu transaksi.
    public function unlockForEdit(): void
    {
        $this->authorizeReopen();

        $this->validate(
            ['reopenReason' => ['required', 'string', 'max:1000']],
            [
                'reopenReason.required' => 'Alasan koreksi wajib diisi.',
                'reopenReason.max' => 'Alasan koreksi maksimal 1000 karakter.',
            ],
        );

        try {
            app(RaportCorrectionService::class)->reopen(Auth::user(), $this->entry, $this->reopenReason);
        } catch (RaportCorrectionException $e) {
            // Mis. sudah dibuka pengguna lain: selaraskan tampilan dengan keadaan sebenarnya.
            $this->entry->refresh();
            $this->isLocked = $this->entry->status === 'selesai';
            $this->confirmUnlock = false;
            $this->reopenReason = '';
            $this->dispatch('notify-error', $e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify-error', 'Raport gagal dibuka kembali. Tidak ada perubahan yang tersimpan, silakan coba lagi.');

            return;
        }

        $this->entry->refresh();
        $this->isLocked = false;
        $this->confirmUnlock = false;
        $this->reopenReason = '';
        $this->saveFailures = [];
        $this->saveStatus = 'idle';
        $this->saveMessage = '';
        $this->dispatch('notify-success', 'Raport dibuka kembali. Silakan lakukan koreksi.');
    }

    // Tampilkan modal konfirmasi buka kunci (hanya untuk pengguna berwenang)
    public function requestUnlock(): void
    {
        $this->authorizeReopen();

        $this->reopenReason = '';
        $this->resetErrorBag('reopenReason');
        $this->confirmUnlock = true;
    }

    private function authorizeReopen(): void
    {
        abort_unless(
            Gate::allows('reopen', $this->entry),
            403,
            'Anda tidak memiliki hak untuk membuka kembali raport ini.'
        );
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

    /**
     * Cek apakah semua field wajib sudah terisi dan semua nilai valid.
     * Field wajib: semua nilai (angka/huruf), nama_guru_kelas, nama_kepala_tpa,
     *              nama_orang_tua_wali, tempat_tanda_tangan, tanggal_tanda_tangan.
     * Catatan guru dikecualikan.
     */
    #[Computed]
    public function canComplete(): bool
    {
        return app(RaportValidationService::class)->completionErrors($this->template->getAllItems(), $this->values, $this->headerPayload()) === [];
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
                {{ $this->generus->name }} ({{ $this->template->jenjang_label }}) - Semester {{ $this->template->semester }}
            </p>
        </div>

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
            {{-- STATUS PENYIMPANAN — mencerminkan hasil nyata dari server --}}
            <div class="shrink-0 text-[11px] text-right min-w-[7rem]" aria-live="polite"
                x-data="{ unsent: false, retry() { this.unsent = false; if (!this.$wire.isLocked) this.$wire.save(); } }"
                x-init="if (!window.__raportHook) { window.__raportHook = true; Livewire.hook('request', ({ succeed, fail }) => { fail(() => window.dispatchEvent(new CustomEvent('raport-send-fail'))); succeed(() => window.dispatchEvent(new CustomEvent('raport-send-ok'))); }); }
                    window.addEventListener('beforeunload', (e) => { if (unsent || $wire.saveStatus === 'failed') { e.preventDefault(); e.returnValue = ''; } })"
                @raport-send-fail.window="unsent = true"
                @raport-send-ok.window="if (unsent) retry()"
                @online.window="if (unsent) retry()">
                <span x-show="unsent" x-cloak class="text-red-600 dark:text-red-400">
                    ⚠ Belum terkirim
                    <button type="button" class="underline ml-1" @click="retry()">Kirim ulang</button>
                </span>
                <span wire:offline class="text-amber-600 dark:text-amber-400">
                    ⚠ Offline — belum tersimpan
                </span>
                <span wire:loading wire:offline.class="hidden" class="text-zinc-500 dark:text-zinc-400">
                    ⏳ Menyimpan…
                </span>
                <span wire:loading.remove wire:offline.class="hidden">
                    @if ($this->saveStatus === 'saved')
                        <span class="text-emerald-600 dark:text-emerald-400">
                            ✓ Tersimpan{{ $this->lastSavedAt ? ' ' . $this->lastSavedAt : '' }}
                        </span>
                    @elseif ($this->saveStatus === 'failed')
                        <span class="text-red-600 dark:text-red-400">
                            ⚠ Gagal menyimpan
                        </span>
                        <button type="button" wire:click="save" class="underline ml-1 text-red-600 dark:text-red-400">
                            Coba lagi
                        </button>
                    @else
                        <span class="text-zinc-400 dark:text-zinc-500">Perubahan disimpan otomatis</span>
                    @endif
                </span>
            </div>
        </div>
    @endif

    @if ($this->saveStatus === 'failed' && $this->saveMessage !== '' && !$this->isLocked)
        <div class="rounded-lg border border-red-300 dark:border-red-700 bg-red-50 dark:bg-red-900/20
                    text-red-700 dark:text-red-300 text-sm px-4 py-2"
            role="alert">
            {{ $this->saveMessage }}
            @if ($this->needsReload)
                <button type="button" onclick="location.reload()" class="underline font-semibold ml-2">Muat ulang halaman</button>
            @endif
        </div>
    @endif

    {{-- SUCCESS MESSAGE --}}
    @if ($this->successMessage)
        <flux:toast>
            {{ $this->successMessage }}
        </flux:toast>
    @endif

    {{-- BANNER TAHUN AJARAN NONAKTIF / DATA LEGACY (read-only, tanpa Edit/Koreksi) --}}
    @if ($this->yearReadOnly)
        <div
            class="flex items-start gap-3
            bg-zinc-100 dark:bg-zinc-800
            border border-zinc-300 dark:border-zinc-600
            rounded-xl p-4 shadow-sm" role="status">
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
    {{-- BANNER STATUS SELESAI (raport aktif yang sudah diselesaikan — tidak berubah) --}}
    @elseif ($this->isLocked)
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
            @can('reopen', $this->entry)
            <flux:button wire:click="requestUnlock" icon="pencil-square" variant="ghost"
                class="w-full sm:w-auto justify-center text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-600
                       hover:bg-emerald-100 dark:hover:bg-emerald-900/40 shrink-0">
                Edit / Koreksi
            </flux:button>
            @endcan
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
                    <h2 class="font-bold text-zinc-900 dark:text-white">Buka Kembali Raport?</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Raport yang sudah diselesaikan akan dibuka kembali agar dapat diperbaiki.
                        Status menjadi <strong>Sedang Diisi</strong>; tindakan ini dicatat dalam riwayat.
                    </p>
                </div>
            </div>
            <flux:textarea wire:model="reopenReason" label="Alasan Koreksi" rows="3" maxlength="1000"
                placeholder="Jelaskan apa yang perlu dikoreksi…" />
            @error('reopenReason')
                <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror
            <div
                class="flex flex-col-reverse sm:flex-row gap-2 sm:justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('confirmUnlock', false)" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button wire:click="unlockForEdit" wire:loading.attr="disabled" wire:target="unlockForEdit"
                    variant="primary" icon="lock-open" class="w-full sm:w-auto justify-center">
                    Konfirmasi Buka Kembali
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- RIWAYAT PERUBAHAN (read-only) --}}
    <x-raport-audit-history :entry="$this->entry" />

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
                    <p class="text-zinc-900 dark:text-zinc-100 text-sm sm:text-base">{{ $this->template->jenjang_label }}</p>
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

                            {{--
                                Satu Alpine scope per item — mengelola:
                                - predikat (dari nilai angka/huruf)
                                - isOutOfRange (angka di luar 70-100)
                                - capaian otomatis: 'Ananda mampu [nama_materi] dengan [predikat]'
                                - editedManually: flag agar capaian tidak ditimpa jika sudah diedit manual

                                nama_materi dikirim via PHP ke Alpine lewat atribut x-data.
                            --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4" x-data="itemBlock({
                                itemId: {{ $item->id }},
                                tipeNilai: '{{ $item->tipe_nilai }}',
                                namaMateriFull: '{{ addslashes($item->nama_materi) }}',
                                initialCapaian: '{{ addslashes($this->capaian[$item->id] ?? '') }}',
                            })">

                                {{-- NILAI INPUT --}}
                                @if ($item->tipe_nilai === 'angka')
                                    <div>
                                        <flux:input type="number" min="70" max="100"
                                            placeholder="Nilai (70-100)" :disabled="$this->isLocked" class="w-full"
                                            @wheel.prevent wire:model.live.debounce.700ms="values.{{ $item->id }}"
                                            x-model="$wire.values[{{ $item->id }}]" @input="onNilaiChange" />
                                        <div class="flex items-center gap-2 mt-1">
                                            <span x-show="predikat !== ''" x-text="predikat"
                                                class="text-xs text-zinc-500 dark:text-zinc-400">
                                            </span>
                                            <span x-show="isOutOfRange" class="text-xs text-red-500 dark:text-red-400">
                                                ⚠ Nilai harus antara 70 – 100
                                            </span>
                                        </div>
                                        @if ($this->showCompletionErrors && ($this->values[$item->id] ?? '') === '')
                                            <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Nilai wajib diisi
                                            </p>
                                        @endif
                                    </div>
                                @elseif ($item->tipe_nilai === 'huruf')
                                    <div>
                                        <flux:select :disabled="$this->isLocked"
                                            wire:model.live="values.{{ $item->id }}"
                                            x-model="$wire.values[{{ $item->id }}]" @change="onNilaiChange">
                                            <option value="">-- Pilih --</option>
                                            <option value="A">A (Sangat Baik)</option>
                                            <option value="B">B (Baik)</option>
                                            <option value="C">C (Cukup)</option>
                                            <option value="D">D (Kurang)</option>
                                        </flux:select>
                                        @if ($this->showCompletionErrors && ($this->values[$item->id] ?? '') === '')
                                            <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Nilai wajib dipilih
                                            </p>
                                        @endif
                                    </div>
                                @endif

                                {{-- CAPAIAN TARGET — autofill + bisa diedit manual --}}
                                <div>
                                    <textarea x-model="capaianText" @input="editedManually = true" wire:model.blur="capaian.{{ $item->id }}"
                                        rows="2" placeholder="Capaian target / Catatan" {{ $this->isLocked ? 'disabled' : '' }}
                                        class="w-full rounded-lg border border-zinc-300 dark:border-zinc-600
                                               bg-white dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100
                                               text-sm px-3 py-2 resize-none
                                               focus:outline-none focus:ring-2 focus:ring-zinc-400
                                               placeholder:text-zinc-400 dark:placeholder:text-zinc-500
                                               disabled:opacity-50 disabled:cursor-not-allowed">
                                    </textarea>
                                    <p class="text-[10px] text-zinc-400 dark:text-zinc-500 mt-1">
                                        Terisi otomatis · bisa diedit manual
                                    </p>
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
                                        <td class="px-3 py-1.5 font-medium text-lime-600 dark:text-lime-400">Sangat
                                            Baik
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
                    <flux:textarea wire:model.blur="catatan_guru" label="Catatan Guru"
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

            {{-- BARIS 1: Tempat dan Tanggal Tanda Tangan (Didahulukan) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                <div>
                    <flux:input wire:model.live.debounce.500ms="tempat_tanda_tangan" label="Tempat"
                        placeholder="Contoh: Kediri" :disabled="$this->isLocked" />
                    @if ($this->showCompletionErrors && empty($this->tempat_tanda_tangan))
                        <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Tempat wajib diisi</p>
                    @endif
                </div>

                <div>
                    <flux:input wire:model.live="tanggal_tanda_tangan" type="date" label="Tanggal"
                        :disabled="$this->isLocked" />
                    @if ($this->showCompletionErrors && empty($this->tanggal_tanda_tangan))
                        <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Tanggal wajib diisi</p>
                    @endif
                </div>
            </div>

            {{-- BARIS 2: Nama Guru Kelas & Nama Kepala TPA --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                {{-- ✅ Nama Guru Kelas --}}
                <div>
                    <flux:select wire:model.live="nama_guru_kelas" label="Nama Guru Kelas"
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
                    @if ($this->showCompletionErrors && empty($this->nama_guru_kelas))
                        <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Nama Guru Kelas wajib dipilih</p>
                    @endif
                </div>

                {{-- ✅ Nama Kepala TPA --}}
                <div>
                    <flux:select wire:model.live="nama_kepala_tpa" label="Nama Kepala TPA"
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
                    @if ($this->showCompletionErrors && empty($this->nama_kepala_tpa))
                        <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Nama Kepala TPA wajib dipilih</p>
                    @endif
                </div>
            </div>

            {{-- BARIS 3: Nama Orang Tua / Wali Murid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                {{-- ✅ Nama Orang Tua / Wali Murid --}}
                <div>
                    <flux:select wire:model.live="parent_name_source" label="Nama Orang Tua / Wali Murid"
                        :disabled="$this->isLocked">
                        <option value="">-- Pilih --</option>

                        @if ($this->parsedParentNames['ayah'])
                            <option value="ayah">
                                Ayah: {{ $this->parsedParentNames['ayah'] }}
                            </option>
                        @endif

                        @if ($this->parsedParentNames['ibu'])
                            <option value="ibu">
                                Ibu: {{ $this->parsedParentNames['ibu'] }}
                            </option>
                        @endif

                        <option value="manual">Lainnya (Isi Manual)</option>
                    </flux:select>

                    {{-- Input teks muncul hanya jika pilihan "Lainnya (Isi Manual)" --}}
                    @if ($parent_name_source === 'manual')
                        <flux:input wire:model.live.debounce.500ms="nama_orang_tua_wali" class="mt-2"
                            placeholder="Ketik nama wali murid..." :disabled="$this->isLocked" />
                    @elseif ($parent_name_source && $nama_orang_tua_wali)
                        {{-- Preview nama yang terpilih dari dropdown --}}
                        <p class="mt-1.5 text-sm text-zinc-600 dark:text-zinc-400">
                            → <span
                                class="font-medium text-zinc-800 dark:text-zinc-200">{{ $nama_orang_tua_wali }}</span>
                        </p>
                    @endif

                    @if (!$this->parsedParentNames['ayah'] && !$this->parsedParentNames['ibu'])
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                            ⚠️ Data nama orang tua tidak tersedia untuk generus ini.
                        </p>
                    @endif
                    @if ($this->showCompletionErrors && empty($this->nama_orang_tua_wali))
                        <p class="text-xs text-red-500 dark:text-red-400 mt-1">⚠ Nama Orang Tua / Wali wajib diisi</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- <pre class="text-xs text-red-400">{{ json_encode(
            app(\App\Services\ERaport\RaportValidationService::class)->completionErrors(
                $this->template->getAllItems(),
                $this->values,
                [
                    'nama_guru_kelas' => $this->nama_guru_kelas,
                    'nama_kepala_tpa' => $this->nama_kepala_tpa,
                    'nama_orang_tua_wali' => $this->nama_orang_tua_wali,
                    'tempat_tanda_tangan' => $this->tempat_tanda_tangan,
                    'tanggal_tanda_tangan' => $this->tanggal_tanda_tangan,
                ],
            ),
            JSON_PRETTY_PRINT,
        ) }}</pre> --}}

        {{-- ACTION BUTTONS --}}
        <div class="flex flex-col sm:flex-row gap-3 justify-end">
            @if (!$this->isLocked)
                <flux:button icon="arrow-left" href="{{ route('pjp-wilayah.e-raport.list') }}" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Kembali
                </flux:button>

                {{-- <flux:button wire:click="save" wire:loading.attr="disabled" wire:target="save"
                    icon="arrow-down-tray" variant="ghost" class="w-full sm:w-auto justify-center">
                    Simpan Draf
                </flux:button> --}}

                <flux:button wire:click="markAsComplete" wire:loading.attr="disabled" wire:target="markAsComplete"
                    icon="check-circle" variant="primary" class="w-full sm:w-auto justify-center"
                    :disabled="!$this->canComplete">
                    ✅ Selesaikan Pengisian
                </flux:button>
            @else
                <flux:button icon="arrow-left" href="{{ route('pjp-wilayah.e-raport.list') }}" variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Kembali
                </flux:button>
            @endif
        </div>
    </div>
</div>

<script>
    /**
     * Alpine component factory untuk setiap item nilai raport.
     *
     * Mengelola:
     *  - predikat (label teks dari nilai angka/huruf)
     *  - isOutOfRange (validasi rentang 70-100 untuk angka)
     *  - capaianText (autofill "Ananda mampu ... dengan ...")
     *  - editedManually (flag agar autofill tidak menimpa edit manual)
     */
    function itemBlock({
        itemId,
        tipeNilai,
        namaMateriFull,
        initialCapaian
    }) {
        return {
            itemId,
            tipeNilai,
            namaMateriFull,
            editedManually: initialCapaian !== '',
            capaianText: initialCapaian,

            // ── Helpers ─────────────────────────────────────────────

            getPredikatAngka(n) {
                if (isNaN(n) || n < 70 || n > 100) return '';
                if (n >= 91) return 'Sangat Baik';
                if (n >= 81) return 'Baik';
                if (n >= 71) return 'Cukup';
                return 'Kurang';
            },

            getPredikatHuruf(v) {
                const map = {
                    A: 'Sangat Baik',
                    B: 'Baik',
                    C: 'Cukup',
                    D: 'Kurang'
                };
                return map[v] ?? '';
            },

            buildCapaian(predikat) {
                if (!predikat) return '';
                return `Ananda mampu ${this.namaMateriFull} dengan ${predikat}`;
            },

            // ── Computed ─────────────────────────────────────────────

            get rawNilai() {
                return this.$wire.values[this.itemId] ?? '';
            },

            get parsed() {
                return parseInt(this.rawNilai);
            },

            get isOutOfRange() {
                const n = this.parsed;
                return !isNaN(n) && String(this.rawNilai).trim() !== '' && (n < 70 || n > 100);
            },

            get predikat() {
                if (this.tipeNilai === 'angka') {
                    return this.isOutOfRange ? '' : this.getPredikatAngka(this.parsed);
                }
                if (this.tipeNilai === 'huruf') {
                    return this.getPredikatHuruf(this.rawNilai);
                }
                return '';
            },

            // ── Event handler dipanggil saat nilai berubah ───────────

            onNilaiChange() {
                if (this.$wire.isLocked || this.editedManually) return; // terkunci / sudah diedit manual
                const generated = this.buildCapaian(this.predikat);
                if (generated) {
                    this.capaianText = generated;
                    // Sinkronkan ke state Livewire TANPA request sendiri (live=false);
                    // ikut terkirim bersama simpan nilai berikutnya.
                    this.$wire.$set(`capaian.${this.itemId}`, generated, false);
                }
            },

            // ── Init: jika capaian masih kosong, generate sekali ─────

            init() {
                this.$nextTick(() => {
                    if (!this.editedManually) {
                        this.onNilaiChange();
                    }
                });
            },
        };
    }
</script>
