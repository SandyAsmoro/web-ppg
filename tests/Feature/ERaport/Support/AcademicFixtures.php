<?php

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use App\Models\User;
use App\Services\ERaport\AcademicCalendarService;
use Spatie\Permission\Models\Role;

if (! function_exists('acadUser')) {
    function acadUser(string $role, array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }
}

if (! function_exists('acadAdmin')) {
    function acadAdmin(): User
    {
        return acadUser('super-admin');
    }
}

if (! function_exists('acadService')) {
    function acadService(): AcademicCalendarService
    {
        return app(AcademicCalendarService::class);
    }
}

if (! function_exists('acadYear')) {
    /** Tahun ajaran (draft) dengan dua periode draft: Juli–Des dan Jan–Juni. */
    function acadYear(User $admin, string $name = '2026/2027'): AcademicYear
    {
        [$y1, $y2] = array_map('intval', explode('/', $name));

        $year = acadService()->createYear($admin, [
            'name' => $name, 'start_date' => "$y1-07-01", 'end_date' => "$y2-06-30",
        ]);
        acadService()->savePeriod($admin, $year, 1, ['start_date' => "$y1-07-01", 'end_date' => "$y1-12-31"]);
        acadService()->savePeriod($admin, $year, 2, ['start_date' => "$y2-01-01", 'end_date' => "$y2-06-30"]);

        return $year->fresh();
    }
}

if (! function_exists('acadActivate')) {
    /** Aktifkan tahun ajaran beserta periode semester tertentu. */
    function acadActivate(User $admin, AcademicYear $year, int $semester = 1): AcademicPeriod
    {
        acadService()->activateYear($admin, $year);
        $period = $year->periods()->where('semester', $semester)->firstOrFail();
        acadService()->activatePeriod($admin, $period);

        return $period->fresh();
    }
}

if (! function_exists('acadTemplate')) {
    /** Template aktif dengan 1 item. */
    function acadTemplate(User $creator, array $attributes = []): RaportTemplate
    {
        $template = RaportTemplate::create(array_merge([
            'jenjang' => 'CB-A', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
            'status' => 'aktif', 'created_by' => $creator->id,
        ], $attributes));

        $section = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'alim-faqih', 'sort_order' => 0]);
        RaportTemplateItem::create(['section_id' => $section->id, 'nama_materi' => 'Hafalan', 'tipe_nilai' => 'angka', 'sort_order' => 1]);

        return $template;
    }
}

if (! function_exists('acadSetup')) {
    /** PJP kelompok + generus Caberawit kelas A di kelompoknya. */
    function acadSetup(): array
    {
        $location = Location::create(['name' => 'Kelompok 1', 'village' => 'Desa A', 'address' => '-']);
        $pjp = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $location->id]);
        $generus = Generus::create([
            'name' => 'Ananda', 'gender' => 'Laki-laki', 'level' => 'Caberawit',
            'caberawit_level' => 'A', 'location_id' => $location->id,
        ]);

        return compact('location', 'pjp', 'generus');
    }
}

if (! function_exists('acadEntry')) {
    function acadEntry(RaportTemplate $template, Generus $generus, string $status = 'sedang-diisi', ?int $periodId = null): RaportEntry
    {
        return RaportEntry::create([
            'template_id' => $template->id, 'generus_id' => $generus->id,
            'location_id' => $generus->location_id, 'status' => $status,
            'pjp_id' => User::factory()->create()->id, 'academic_period_id' => $periodId,
        ]);
    }
}
