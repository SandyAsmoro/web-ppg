<?php

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\RaportTemplate;
use App\Services\ERaport\AcademicSemesterMap;

if (! function_exists('activePeriodForTemplate')) {
    /**
     * Buat (atau pakai yang sudah ada) tahun ajaran + periode AKTIF yang
     * cocok dengan tahun_ajaran dan semester materi template ini.
     *
     * Dipakai oleh fixture-fixture lama (dari sebelum ada konsep tahun
     * ajaran) agar entry yang dibuatnya tetap dianggap "aktif" — dapat
     * diisi/diedit — sesuai aturan Sprint 2B, bukan data legacy yang
     * sekarang otomatis read-only.
     */
    function activePeriodForTemplate(RaportTemplate $template): AcademicPeriod
    {
        $year = AcademicYear::firstOrCreate(
            ['name' => $template->tahun_ajaran],
            ['start_date' => '2000-01-01', 'end_date' => '2099-12-31', 'status' => 'active'],
        );
        if (! $year->isActive()) {
            $year->update(['status' => 'active']);
        }

        $academicSemester = AcademicSemesterMap::getAcademicSemesterFromMaterialSemester((int) $template->semester);

        $period = AcademicPeriod::firstOrCreate(
            ['academic_year_id' => $year->id, 'semester' => $academicSemester],
            ['name' => "Semester {$academicSemester}", 'start_date' => '2000-01-01', 'end_date' => '2099-12-31', 'status' => 'active'],
        );
        if (! $period->isActive()) {
            $period->update(['status' => 'active']);
        }

        return $period;
    }
}
