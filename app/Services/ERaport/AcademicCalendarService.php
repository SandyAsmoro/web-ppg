<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\RaportAuditLog;
use App\Models\Generus;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Pengelolaan tahun ajaran dan periode akademik E-Raport.
 *
 * Seluruh perubahan melewati service ini: otorisasi, validasi, transaksi,
 * dan locking dilakukan di backend. "Hanya satu aktif" dijaga tiga lapis:
 * pemeriksaan di dalam transaksi, kunci baris (lockForUpdate), dan unique
 * index pada kolom active_slot di database.
 */
class AcademicCalendarService
{
    private const NAME_PATTERN = '/^(\d{4})\/(\d{4})$/';

    public function __construct(private RaportAccess $access)
    {
    }

    // ─── Tahun ajaran ───────────────────────────────────────────────────

    public function createYear(User $actor, array $data): AcademicYear
    {
        $this->authorize($actor);
        $data = $this->validateYearData($data);

        return DB::transaction(function () use ($actor, $data) {
            $this->assertNameAvailable($data['name']);

            try {
                return AcademicYear::create([
                    'name' => $data['name'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'status' => AcademicYear::STATUS_DRAFT,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw AcademicCalendarException::because("Tahun ajaran {$data['name']} sudah ada.");
            }
        });
    }

    public function updateYear(User $actor, AcademicYear $year, array $data): AcademicYear
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $year, $data) {
            $locked = $this->lockYear($year);

            $merged = $this->validateYearData(array_merge([
                'name' => $locked->name,
                'start_date' => $locked->start_date,
                'end_date' => $locked->end_date,
            ], array_intersect_key($data, array_flip(['name', 'start_date', 'end_date']))));

            if ($merged['name'] !== $locked->name) {
                $this->assertNameAvailable($merged['name'], $locked->id);

                if ($this->isReferenced($locked)) {
                    throw AcademicCalendarException::because(
                        "Nama tahun ajaran {$locked->name} tidak dapat diganti karena sudah dirujuk template atau raport."
                    );
                }
            }

            foreach ($locked->periods as $period) {
                if ($period->start_date->lt($merged['start_date']) || $period->end_date->gt($merged['end_date'])) {
                    throw AcademicCalendarException::because(
                        "Rentang tahun ajaran baru tidak mencakup {$period->name}. Ubah tanggal periode terlebih dahulu."
                    );
                }
            }

            $locked->update([
                'name' => $merged['name'],
                'start_date' => $merged['start_date'],
                'end_date' => $merged['end_date'],
                'updated_by' => $actor->id,
            ]);

            return $locked;
        });
    }

    public function deleteYear(User $actor, AcademicYear $year): void
    {
        $this->authorize($actor);

        DB::transaction(function () use ($year) {
            $locked = $this->lockYear($year);

            if ($locked->isActive()) {
                throw AcademicCalendarException::because('Tahun ajaran aktif tidak dapat dihapus. Tutup terlebih dahulu.');
            }

            if ($this->isReferenced($locked)) {
                throw AcademicCalendarException::because(
                    "Tahun ajaran {$locked->name} sudah memiliki template atau raport terkait sehingga tidak dapat dihapus."
                );
            }

            $locked->delete(); // periode ikut terhapus; raport (RESTRICT) mustahil ada di sini
        });
    }

    /**
     * Aktifkan tahun ajaran. Boleh dipanggil berkali-kali, termasuk pada
     * tahun ajaran yang sudah aktif (menyegarkan updated_at) atau yang sudah
     * ditutup. TIDAK ADA batasan "hanya satu aktif" — beberapa tahun ajaran
     * boleh aktif bersamaan sesuai kebutuhan.
     */
    public function activateYear(User $actor, AcademicYear $year): AcademicYear
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $year) {
            $locked = $this->lockYear($year);

            $locked->update(['status' => AcademicYear::STATUS_ACTIVE, 'updated_by' => $actor->id]);

            return $locked;
        });
    }

    public function closeYear(User $actor, AcademicYear $year): AcademicYear
    {
        return $this->closeYearInternal($actor, $year, force: false, reason: null);
    }

    /**
     * Tutup tahun ajaran meski masih ada periode aktif dan/atau raport yang
     * belum selesai di dalamnya.
     *
     * Periode yang masih aktif TURUT ditutup sebagai bagian dari aksi yang
     * sama (satu langkah, bukan "tutup periode dulu, baru tutup tahun
     * ajaran"). Periode yang sudah ditutup secara normal (tidak punya raport
     * belum selesai) tidak tersentuh dan tidak menghasilkan log baru.
     * Raport yang belum selesai TIDAK diubah (nilai, status, academic_period_id
     * tetap) dan tetap bisa dilanjutkan; setiap raport yang belum selesai
     * mendapat satu catatan di riwayatnya, sama seperti forceClosePeriod().
     *
     * @throws AcademicCalendarException jika alasan kosong atau tahun ajaran tidak aktif
     */
    public function forceCloseYear(User $actor, AcademicYear $year, string $reason): AcademicYear
    {
        $reason = $this->normalizeCloseReason($reason);

        return $this->closeYearInternal($actor, $year, force: true, reason: $reason);
    }

    private function closeYearInternal(User $actor, AcademicYear $year, bool $force, ?string $reason): AcademicYear
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $year, $force, $reason) {
            $this->serializeActivations();
            $locked = $this->lockYear($year);

            if (! $locked->isActive()) {
                throw AcademicCalendarException::because("Tahun ajaran {$locked->name} tidak sedang aktif.");
            }

            if ($force) {
                foreach ($locked->periods as $period) {
                    if ($period->isActive()) {
                        // Periode aktif ikut ditutup paksa dalam transaksi yang sama.
                        $this->logForceClosure($period, $actor, $reason);
                        $period->update(['status' => AcademicPeriod::STATUS_CLOSED, 'updated_by' => $actor->id]);
                    }
                }
            } else {
                if ($locked->periods->contains(fn ($p) => $p->isActive())) {
                    throw AcademicCalendarException::because('Masih ada periode akademik aktif. Tutup periode tersebut terlebih dahulu.');
                }

                $this->assertNoIncompleteEntries(
                    $locked->periods->pluck('id')->all(),
                    "tahun ajaran {$locked->name}"
                );
            }

            $locked->update(['status' => AcademicYear::STATUS_CLOSED, 'updated_by' => $actor->id]);

            return $locked;
        });
    }

    // ─── Periode akademik ───────────────────────────────────────────────

    /** Buat atau perbarui periode untuk semester 1 atau 2 pada satu tahun ajaran. */
    public function savePeriod(User $actor, AcademicYear $year, int $semester, array $data): AcademicPeriod
    {
        $this->authorize($actor);

        if (! in_array($semester, [1, 2], true)) {
            throw AcademicCalendarException::invalidAcademicSemester($semester);
        }

        [$start, $end] = $this->validateDateRange($data['start_date'] ?? null, $data['end_date'] ?? null, 'Periode');

        return DB::transaction(function () use ($actor, $year, $semester, $start, $end) {
            $locked = $this->lockYear($year);

            if ($start->lt($locked->start_date) || $end->gt($locked->end_date)) {
                throw AcademicCalendarException::because(
                    "Tanggal periode harus berada dalam rentang tahun ajaran {$locked->name} "
                    .'('.$locked->start_date->format('d-m-Y').' s/d '.$locked->end_date->format('d-m-Y').').'
                );
            }

            // Semester 1 harus selesai sebelum Semester 2 dimulai (tidak boleh tumpang tindih / terbalik).
            $sibling = $locked->periods->firstWhere('semester', $semester === 1 ? 2 : 1);
            if ($sibling) {
                $s1End = $semester === 1 ? $end : $sibling->end_date;
                $s2Start = $semester === 2 ? $start : $sibling->start_date;

                if (! $s1End->lt($s2Start)) {
                    throw AcademicCalendarException::because(
                        'Semester 1 harus berakhir sebelum Semester 2 dimulai; tanggal tidak boleh tumpang tindih atau terbalik.'
                    );
                }
            }

            $existing = $locked->periods->firstWhere('semester', $semester);

            if ($existing) {
                $existing->update(['start_date' => $start, 'end_date' => $end, 'updated_by' => $actor->id]);

                return $existing;
            }

            try {
                return AcademicPeriod::create([
                    'academic_year_id' => $locked->id,
                    'semester' => $semester,
                    'name' => "Semester {$semester}",
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => AcademicPeriod::STATUS_DRAFT,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw AcademicCalendarException::concurrentChange();
            }
        });
    }

    public function deletePeriod(User $actor, AcademicPeriod $period): void
    {
        $this->authorize($actor);

        DB::transaction(function () use ($period) {
            $locked = AcademicPeriod::whereKey($period->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isActive()) {
                throw AcademicCalendarException::because('Periode aktif tidak dapat dihapus. Tutup terlebih dahulu.');
            }

            if ($locked->entries()->exists()) {
                throw AcademicCalendarException::because("{$locked->name} sudah memiliki raport sehingga tidak dapat dihapus.");
            }

            $locked->delete();
        });
    }

    /**
     * Aktifkan periode. Boleh dipanggil berkali-kali, termasuk pada periode
     * yang sudah aktif (menyegarkan updated_at, yang menentukan periode mana
     * yang dipakai bila lebih dari satu aktif — lihat activePeriod()) atau
     * yang sudah ditutup. TIDAK ADA batasan "hanya satu aktif" — beberapa
     * periode boleh aktif bersamaan. Satu-satunya syarat: tahun ajarannya
     * sendiri harus berstatus aktif.
     */
    public function activatePeriod(User $actor, AcademicPeriod $period): AcademicPeriod
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $period) {
            // Status dibaca ulang dari baris terkunci; model dari pemanggil bisa basi.
            $locked = AcademicPeriod::with('academicYear')->whereKey($period->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->academicYear->isActive()) {
                throw AcademicCalendarException::because(
                    "Periode hanya dapat diaktifkan jika tahun ajaran {$locked->academicYear->name} sudah aktif."
                );
            }

            // Dinaikkan SELALU, apa pun status sebelumnya — ini yang menentukan
            // periode mana yang "paling terakhir diaktifkan" (lihat activePeriod()),
            // dan tidak boleh diam-diam dilewati oleh Eloquent hanya karena status
            // tidak berubah (mis. mengaktifkan ulang periode yang sudah aktif).
            $nextSequence = ((int) AcademicPeriod::max('activation_sequence')) + 1;

            $locked->update([
                'status' => AcademicPeriod::STATUS_ACTIVE,
                'activation_sequence' => $nextSequence,
                'updated_by' => $actor->id,
            ]);

            return $locked;
        });
    }

    public function closePeriod(User $actor, AcademicPeriod $period): AcademicPeriod
    {
        return $this->closePeriodInternal($actor, $period, force: false, reason: null);
    }

    /**
     * Tutup periode meskipun masih ada raport yang belum selesai.
     *
     * Dipakai saat semester sudah berakhir di lapangan tetapi sebagian PJP
     * belum menyelesaikan raportnya — menunggu sampai semua selesai tidak
     * realistis. Raport yang masih berjalan TIDAK diubah (nilai, status, dan
     * academic_period_id tetap) dan tetap bisa diedit; hanya periodenya yang
     * ditutup (tidak bisa diaktifkan lagi). Setiap raport yang belum selesai
     * mendapat satu catatan di riwayatnya sendiri, sehingga saat raport itu
     * dibuka kembali, PJP dan admin bisa melihat alasan periodenya ditutup.
     *
     * Ini sengaja TIDAK membuka jalan bagi closeYear(): tahun ajaran tetap
     * tidak bisa ditutup selama ada raport yang belum selesai pada periode
     * mana pun, sesuai ketentuan eksplisit untuk tahun ajaran.
     *
     * @throws AcademicCalendarException jika alasan kosong atau periode tidak aktif
     */
    public function forceClosePeriod(User $actor, AcademicPeriod $period, string $reason): AcademicPeriod
    {
        $reason = $this->normalizeCloseReason($reason);

        return $this->closePeriodInternal($actor, $period, force: true, reason: $reason);
    }

    private function closePeriodInternal(User $actor, AcademicPeriod $period, bool $force, ?string $reason): AcademicPeriod
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $period, $force, $reason) {
            $this->serializeActivations();
            $locked = AcademicPeriod::with('academicYear')->whereKey($period->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                throw AcademicCalendarException::because("{$locked->name} tidak sedang aktif.");
            }

            if ($force) {
                $this->logForceClosure($locked, $actor, $reason);
            } else {
                $this->assertNoIncompleteEntries([$locked->id], $locked->label);
            }

            $locked->update(['status' => AcademicPeriod::STATUS_CLOSED, 'updated_by' => $actor->id]);

            return $locked;
        });
    }

    /** Catat satu riwayat per raport yang belum selesai; status raport tidak diubah. */
    private function logForceClosure(AcademicPeriod $period, User $actor, string $reason): void
    {
        $incomplete = RaportEntry::where('academic_period_id', $period->id)->where('status', '!=', 'selesai')->get();

        foreach ($incomplete as $entry) {
            RaportAuditLog::create([
                'raport_entry_id' => $entry->id,
                'user_id' => $actor->id,
                'action' => RaportAuditLog::ACTION_PERIOD_FORCE_CLOSED,
                'reason' => $reason,
                'old_status' => $entry->status,
                'new_status' => $entry->status,
                'metadata' => [
                    'academic_period_id' => $period->id,
                    'period_label' => $period->label,
                    'actor_name' => $actor->name,
                ],
            ]);
        }
    }

    /** Alasan wajib untuk tutup paksa — aturan sama dengan alasan koreksi raport. */
    private function normalizeCloseReason(string $reason): string
    {
        $reason = preg_replace('/^[\s\p{Z}\p{C}]+|[\s\p{Z}\p{C}]+$/u', '', $reason) ?? '';

        if ($reason === '') {
            throw AcademicCalendarException::because('Alasan tutup paksa wajib diisi.');
        }

        return $reason;
    }

    // ─── Pembacaan & aturan pembuatan raport ────────────────────────────

    /**
     * Periode yang berlaku untuk raport baru.
     *
     * Beberapa periode (bahkan dari tahun ajaran berbeda) boleh berstatus
     * aktif sekaligus. Supaya raport baru tidak pernah ambigu soal periode
     * mana yang dipakai, aturan deterministiknya: periode yang paling
     * TERAKHIR diaktifkan (updated_at terbaru) di antara yang aktif dan
     * tahun ajarannya juga aktif. Mengaktifkan ulang sebuah periode
     * (meski sudah aktif) menjadikannya yang terbaru lagi.
     */
    public function activePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::with('academicYear')
            ->where('status', AcademicPeriod::STATUS_ACTIVE)
            ->whereHas('academicYear', fn ($q) => $q->where('status', AcademicYear::STATUS_ACTIVE))
            ->orderByDesc('activation_sequence')
            ->first();
    }

    /** @throws AcademicCalendarException jika tidak ada periode aktif */
    public function requireActivePeriod(): AcademicPeriod
    {
        return $this->activePeriod() ?? throw AcademicCalendarException::noActivePeriod();
    }

    /** Apakah template ini boleh dipakai pada periode tersebut? (tidak melempar) */
    public function templateMatchesPeriod(RaportTemplate $template, AcademicPeriod $period): bool
    {
        $period->loadMissing('academicYear');

        return $template->tahun_ajaran === $period->academicYear->name
            && AcademicSemesterMap::isCompatible((int) $template->semester, (int) $period->semester);
    }

    /** @throws AcademicCalendarException */
    public function assertTemplateMatchesPeriod(RaportTemplate $template, AcademicPeriod $period): void
    {
        $period->loadMissing('academicYear');

        if ($template->tahun_ajaran !== $period->academicYear->name) {
            throw AcademicCalendarException::because(
                "Template ini untuk tahun ajaran {$template->tahun_ajaran}, sedangkan periode aktif adalah {$period->label}."
            );
        }

        $expected = AcademicSemesterMap::getAcademicSemesterFromMaterialSemester((int) $template->semester);

        if ($expected !== (int) $period->semester) {
            throw AcademicCalendarException::because(
                "Template semester materi {$template->semester} hanya dapat dipakai pada Periode Akademik Semester {$expected}, "
                ."sedangkan periode aktif adalah {$period->name}."
            );
        }
    }

    /** Periode yang seharusnya memuat raport dari template ini (null jika tidak dapat ditentukan). */
    public function periodForTemplate(RaportTemplate $template): ?AcademicPeriod
    {
        $year = AcademicYear::where('name', $template->tahun_ajaran)->first();

        if (! $year || ! AcademicSemesterMap::isCompatible((int) $template->semester, 1) && ! AcademicSemesterMap::isCompatible((int) $template->semester, 2)) {
            return null;
        }

        return $year->periods()
            ->where('semester', AcademicSemesterMap::getAcademicSemesterFromMaterialSemester((int) $template->semester))
            ->first();
    }

    /**
     * Raport selesai yang dipakai Full Raport — deterministik per periode, tidak
     * lagi "terbaru menurut created_at":
     *   1. periode yang diminta; atau bila tidak diminta,
     *   2. periode aktif, lalu periode terbaru (menurut tanggal periode),
     *   3. raport lama tanpa periode sebagai cadangan terakhir.
     */
    public function entryForFullRaport(Generus $generus, ?int $periodId = null): ?RaportEntry
    {
        $base = fn () => RaportEntry::with(['template.sections.items', 'values', 'academicPeriod.academicYear'])
            ->where('generus_id', $generus->id)
            ->where('status', 'selesai');

        if ($periodId) {
            return $base()->where('academic_period_id', $periodId)->orderByDesc('id')->first();
        }

        if ($active = $this->activePeriod()) {
            $entry = $base()->where('academic_period_id', $active->id)->orderByDesc('id')->first();
            if ($entry) {
                return $entry;
            }
        }

        $latestPeriod = $base()
            ->whereNotNull('academic_period_id')
            ->orderByDesc(AcademicPeriod::select('start_date')->whereColumn('academic_periods.id', 'raport_entries.academic_period_id'))
            ->orderByDesc('id')
            ->first();

        return $latestPeriod ?? $base()->whereNull('academic_period_id')->orderByDesc('id')->first();
    }

    /** Semua tahun ajaran (aktif maupun nonaktif), terbaru dulu — untuk filter riwayat. */
    public function allYears(): \Illuminate\Support\Collection
    {
        return AcademicYear::orderByDesc('start_date')->get();
    }

    /**
     * Apakah entry ini masih boleh diubah (autosave, selesaikan, koreksi,
     * hapus)? Hanya true jika entry terikat periode akademik DAN tahun
     * ajaran periode itu masih berstatus aktif. Entry legacy (tanpa
     * academic_period_id sama sekali) SELALU dianggap tidak dapat diedit —
     * data legacy tidak pernah diam-diam dianggap tahun ajaran aktif.
     */
    public function isEntryEditable(RaportEntry $entry): bool
    {
        if (! $entry->academic_period_id) {
            return false;
        }

        $entry->loadMissing('academicPeriod.academicYear');

        return (bool) $entry->academicPeriod?->academicYear?->isActive();
    }

    /** @throws AcademicCalendarException */
    public function assertEntryEditable(RaportEntry $entry): void
    {
        if ($this->isEntryEditable($entry)) {
            return;
        }

        throw $entry->academic_period_id
            ? AcademicCalendarException::entryNotEditable()
            : AcademicCalendarException::entryLegacy();
    }

    // ─── internal ───────────────────────────────────────────────────────

    private function authorize(User $actor): void
    {
        if (! $this->access->canManageAcademicCalendar($actor)) {
            throw new AuthorizationException('Anda tidak berwenang mengelola kalender akademik.');
        }
    }

    /** Serialkan semua perubahan status aktif: kunci seluruh baris yang relevan. */
    private function serializeActivations(): void
    {
        AcademicYear::query()->lockForUpdate()->get(['id']);
        AcademicPeriod::query()->lockForUpdate()->get(['id']);
    }

    private function lockYear(AcademicYear $year): AcademicYear
    {
        return AcademicYear::with('periods')->whereKey($year->getKey())->lockForUpdate()->firstOrFail();
    }

    private function assertNoIncompleteEntries(array $periodIds, string $label): void
    {
        $count = RaportEntry::whereIn('academic_period_id', $periodIds)->where('status', '!=', 'selesai')->count();

        if ($count > 0) {
            throw AcademicCalendarException::because(
                "Masih ada {$count} raport di {$label} yang belum selesai. Selesaikan atau tindak lanjuti terlebih dahulu."
            );
        }
    }

    /** Tahun ajaran dirujuk jika ada raport pada periodenya atau template memakai namanya. */
    private function isReferenced(AcademicYear $year): bool
    {
        return RaportEntry::whereIn('academic_period_id', $year->periods()->select('id'))->exists()
            || RaportTemplate::where('tahun_ajaran', $year->name)->exists();
    }

    private function assertNameAvailable(string $name, ?int $exceptId = null): void
    {
        $taken = AcademicYear::where('name', $name)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();

        if ($taken) {
            throw AcademicCalendarException::because("Tahun ajaran {$name} sudah ada.");
        }
    }

    /** @return array{name: string, start_date: Carbon, end_date: Carbon} */
    private function validateYearData(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        if (! preg_match(self::NAME_PATTERN, $name, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            throw AcademicCalendarException::because('Nama tahun ajaran harus berformat TTTT/TTTT dengan tahun berurutan, misalnya 2026/2027.');
        }

        [$start, $end] = $this->validateDateRange($data['start_date'] ?? null, $data['end_date'] ?? null, 'Tahun ajaran');

        return ['name' => $name, 'start_date' => $start, 'end_date' => $end];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function validateDateRange(mixed $start, mixed $end, string $subject): array
    {
        $start = $this->toDate($start, "Tanggal mulai {$subject}");
        $end = $this->toDate($end, "Tanggal selesai {$subject}");

        if (! $start->lt($end)) {
            throw AcademicCalendarException::because("Tanggal mulai {$subject} harus lebih awal daripada tanggal selesai.");
        }

        return [$start, $end];
    }

    private function toDate(mixed $value, string $label): Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        $value = is_string($value) ? trim($value) : '';
        $date = Carbon::createFromFormat('!Y-m-d', $value);

        // createFromFormat menerima tanggal "meluap" (2026-02-31); tolak yang tidak persis sama.
        if (! $date || $date->format('Y-m-d') !== $value) {
            throw AcademicCalendarException::because("{$label} wajib diisi dengan tanggal valid (TTTT-BB-HH).");
        }

        return $date;
    }
}
