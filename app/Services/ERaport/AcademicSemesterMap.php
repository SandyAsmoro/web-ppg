<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\AcademicCalendarException;

/**
 * SATU-SATUNYA sumber aturan pemetaan semester.
 *
 * Dua konsep berbeda yang tidak boleh disamakan:
 *  - semester MATERI raport (1–6): tingkat materi menurut jenjang dan kelas
 *    (kolom raport_templates.semester);
 *  - periode AKADEMIK (1–2): paruh tahun ajaran (tabel academic_periods).
 *
 * Aturan: materi ganjil (1, 3, 5) → periode 1; materi genap (2, 4, 6) → periode 2.
 */
final class AcademicSemesterMap
{
    public const MIN_MATERIAL = 1;
    public const MAX_MATERIAL = 6;

    public static function getAcademicSemesterFromMaterialSemester(int $materialSemester): int
    {
        if ($materialSemester < self::MIN_MATERIAL || $materialSemester > self::MAX_MATERIAL) {
            throw AcademicCalendarException::invalidMaterialSemester($materialSemester);
        }

        return $materialSemester % 2 === 1 ? 1 : 2;
    }

    /** Semester materi yang termasuk satu periode akademik. @return int[] */
    public static function materialSemestersFor(int $academicSemester): array
    {
        return match ($academicSemester) {
            1 => [1, 3, 5],
            2 => [2, 4, 6],
            default => throw AcademicCalendarException::invalidAcademicSemester($academicSemester),
        };
    }

    /** Apakah semester materi boleh masuk periode akademik ini? (tidak pernah melempar) */
    public static function isCompatible(int $materialSemester, int $academicSemester): bool
    {
        if ($materialSemester < self::MIN_MATERIAL || $materialSemester > self::MAX_MATERIAL) {
            return false;
        }

        return self::getAcademicSemesterFromMaterialSemester($materialSemester) === $academicSemester;
    }
}
