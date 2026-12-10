<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\RaportEntry;
use Illuminate\Support\Facades\DB;

/**
 * Memetakan raport lama (tanpa academic_period_id) ke periode akademik.
 *
 * Sumber kebenaran: tahun ajaran dan semester MATERI pada template (kolom legacy).
 * created_at TIDAK dipakai. Data yang tidak valid tidak dipaksakan: entry dibiarkan
 * NULL dan alasannya dilaporkan. Mode dry-run tidak menulis apa pun.
 */
class RaportPeriodMapper
{
    private const NAME_PATTERN = '/^(\d{4})\/(\d{4})$/';

    /**
     * @return array{
     *   applied: bool, entries_total: int, already_mapped: int, mapped: int,
     *   unmapped: int, reasons: array<string,int>, created_years: string[]
     * }
     */
    public function run(bool $apply, bool $createMissing): array
    {
        $report = [
            'applied' => $apply,
            'entries_total' => 0,
            'already_mapped' => 0,
            'mapped' => 0,
            'unmapped' => 0,
            'reasons' => [],
            'created_years' => [],
        ];

        $work = function () use (&$report, $apply, $createMissing) {
            $entries = RaportEntry::with('template:id,tahun_ajaran,semester')
                ->orderBy('id')
                ->get(['id', 'template_id', 'academic_period_id']);

            // Cache periode per nama tahun ajaran agar tidak query berulang.
            $periodCache = [];

            foreach ($entries as $entry) {
                $report['entries_total']++;

                if ($entry->academic_period_id !== null) {
                    $report['already_mapped']++;
                    continue;
                }

                try {
                    $periodId = $this->resolvePeriodId($entry->template, $createMissing, $apply, $periodCache, $report);
                } catch (AcademicCalendarException $e) {
                    $this->reject($report, $e->getMessage());
                    $report['unmapped']++;
                    continue;
                }

                if ($periodId === null) {
                    // Tahun ajaran belum ada (dry-run atau tanpa create-missing); sudah dilaporkan.
                    $report['unmapped']++;
                    continue;
                }

                if ($apply) {
                    // Hanya kolom periode yang ditulis: updated_at dan nilai tidak tersentuh.
                    DB::table('raport_entries')
                        ->where('id', $entry->id)
                        ->whereNull('academic_period_id')
                        ->update(['academic_period_id' => $periodId]);
                }

                $report['mapped']++;
            }
        };

        // Transaksi tunggal: bila ada kegagalan di tengah, seluruh pemetaan dibatalkan.
        $apply ? DB::transaction($work) : $work();

        return $report;
    }

    /** @return int|null id periode; null jika tidak dapat dipetakan (alasan dicatat) */
    private function resolvePeriodId($template, bool $createMissing, bool $apply, array &$cache, array &$report): ?int
    {
        $name = trim((string) $template->tahun_ajaran);

        if (! preg_match(self::NAME_PATTERN, $name, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            $this->reject($report, "Format tahun ajaran tidak valid: \"{$name}\"");

            return null;
        }

        $academicSemester = AcademicSemesterMap::getAcademicSemesterFromMaterialSemester((int) $template->semester);

        if (! array_key_exists($name, $cache)) {
            $year = AcademicYear::where('name', $name)->first();

            if (! $year) {
                if (! $createMissing) {
                    $this->reject($report, "Tahun ajaran {$name} belum ada");

                    return null;
                }

                if (! in_array($name, $report['created_years'], true)) {
                    $report['created_years'][] = $name;
                }

                $year = $apply ? $this->createYearWithPeriods($name) : null;
            }

            $cache[$name] = $year;
        }

        $year = $cache[$name];

        if ($year === null) {
            // dry-run dengan create-missing: dianggap akan terpetakan
            return null;
        }

        $period = AcademicPeriod::where('academic_year_id', $year->id)
            ->where('semester', $academicSemester)
            ->first();

        return $period?->id;
    }

    /** Buat tahun ajaran (draft, 1 Juli – 30 Juni) beserta dua periode draft. */
    private function createYearWithPeriods(string $name): AcademicYear
    {
        [$y1, $y2] = array_map('intval', explode('/', $name));

        $year = AcademicYear::create([
            'name' => $name,
            'start_date' => "{$y1}-07-01",
            'end_date' => "{$y2}-06-30",
            'status' => AcademicYear::STATUS_DRAFT,
        ]);

        AcademicPeriod::create([
            'academic_year_id' => $year->id, 'semester' => 1, 'name' => 'Semester 1',
            'start_date' => "{$y1}-07-01", 'end_date' => "{$y1}-12-31", 'status' => AcademicPeriod::STATUS_DRAFT,
        ]);
        AcademicPeriod::create([
            'academic_year_id' => $year->id, 'semester' => 2, 'name' => 'Semester 2',
            'start_date' => "{$y2}-01-01", 'end_date' => "{$y2}-06-30", 'status' => AcademicPeriod::STATUS_DRAFT,
        ]);

        return $year;
    }

    private function reject(array &$report, string $reason): void
    {
        $report['reasons'][$reason] = ($report['reasons'][$reason] ?? 0) + 1;
    }
}
