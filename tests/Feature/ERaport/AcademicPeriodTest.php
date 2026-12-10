<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use App\Models\RaportEntry;

function acadBareYear(\App\Models\User $admin, string $name = '2026/2027'): AcademicYear
{
    [$y1, $y2] = array_map('intval', explode('/', $name));

    return acadService()->createYear($admin, ['name' => $name, 'start_date' => "$y1-07-01", 'end_date' => "$y2-06-30"]);
}

it('membuat Semester 1 dan Semester 2 untuk satu tahun ajaran', function () {
    $admin = acadAdmin();
    $year = acadBareYear($admin);

    $s1 = acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-07-01', 'end_date' => '2026-12-31']);
    $s2 = acadService()->savePeriod($admin, $year, 2, ['start_date' => '2027-01-01', 'end_date' => '2027-06-30']);

    expect($s1->name)->toBe('Semester 1')
        ->and($s2->name)->toBe('Semester 2')
        ->and($s1->status)->toBe('draft')
        ->and($s1->created_by)->toBe($admin->id)
        ->and($year->periods()->count())->toBe(2);
});

it('menyimpan ulang semester yang sama memperbarui periode, bukan menggandakan', function () {
    $admin = acadAdmin();
    $year = acadBareYear($admin);

    acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-07-01', 'end_date' => '2026-12-31']);
    acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-07-15', 'end_date' => '2026-12-20']);

    $period = $year->periods()->where('semester', 1)->sole();

    expect($year->periods()->count())->toBe(1)
        ->and($period->start_date->format('Y-m-d'))->toBe('2026-07-15');
});

it('menolak semester selain 1 atau 2 sehingga maksimal dua periode per tahun', function (int $semester) {
    $admin = acadAdmin();
    $year = acadBareYear($admin);

    expect(fn () => acadService()->savePeriod($admin, $year, $semester, ['start_date' => '2026-07-01', 'end_date' => '2026-12-31']))
        ->toThrow(AcademicCalendarException::class);

    expect($year->periods()->count())->toBe(0);
})->with([0, 3, 4, -1]);

it('database menolak periode duplikat untuk tahun dan semester yang sama', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);

    expect(fn () => DB::table('academic_periods')->insert([
        'academic_year_id' => $year->id, 'semester' => 1, 'name' => 'Semester 1',
        'start_date' => '2026-07-01', 'end_date' => '2026-12-31', 'status' => 'draft',
    ]))->toThrow(QueryException::class);
});

it('menolak tanggal periode di luar rentang tahun ajaran', function (string $start, string $end) {
    $admin = acadAdmin();
    $year = acadBareYear($admin);

    expect(fn () => acadService()->savePeriod($admin, $year, 1, ['start_date' => $start, 'end_date' => $end]))
        ->toThrow(AcademicCalendarException::class);
})->with([
    'mulai sebelum tahun ajaran' => ['2026-06-30', '2026-12-31'],
    'selesai setelah tahun ajaran' => ['2026-07-01', '2027-07-01'],
]);

it('menolak tanggal mulai yang tidak lebih awal dari tanggal selesai periode', function () {
    $admin = acadAdmin();
    $year = acadBareYear($admin);

    expect(fn () => acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-12-31', 'end_date' => '2026-07-01']))
        ->toThrow(AcademicCalendarException::class);
});

it('menolak Semester 1 dan 2 yang tumpang tindih', function () {
    $admin = acadAdmin();
    $year = acadBareYear($admin);
    acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-07-01', 'end_date' => '2026-12-31']);

    // Mulai tepat di hari terakhir Semester 1 = tumpang tindih
    expect(fn () => acadService()->savePeriod($admin, $year, 2, ['start_date' => '2026-12-31', 'end_date' => '2027-06-30']))
        ->toThrow(AcademicCalendarException::class);

    // Memperpanjang Semester 1 hingga menabrak Semester 2
    acadService()->savePeriod($admin, $year, 2, ['start_date' => '2027-01-01', 'end_date' => '2027-06-30']);
    expect(fn () => acadService()->savePeriod($admin, $year, 1, ['start_date' => '2026-07-01', 'end_date' => '2027-01-01']))
        ->toThrow(AcademicCalendarException::class);
});

it('menolak Semester 2 yang mendahului Semester 1', function () {
    $admin = acadAdmin();
    $year = acadBareYear($admin);
    acadService()->savePeriod($admin, $year, 1, ['start_date' => '2027-01-01', 'end_date' => '2027-06-30']);

    expect(fn () => acadService()->savePeriod($admin, $year, 2, ['start_date' => '2026-07-01', 'end_date' => '2026-12-31']))
        ->toThrow(AcademicCalendarException::class);
});

it('lebih dari satu periode boleh aktif sekaligus', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();

    acadService()->activatePeriod($admin, $s2);   // Semester 1 TIDAK ditutup lebih dulu

    expect(AcademicPeriod::where('status', 'active')->pluck('id')->sort()->values()->all())
        ->toBe(collect([$s1->id, $s2->id])->sort()->values()->all());
});

it('activePeriod() mengembalikan periode yang PALING TERAKHIR diaktifkan saat lebih dari satu aktif', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();
    acadService()->activatePeriod($admin, $s2);

    expect(acadService()->activePeriod()->id)->toBe($s2->id);

    // Mengaktifkan lagi Semester 1 (meski sudah aktif) menjadikannya yang "terbaru" lagi.
    acadService()->activatePeriod($admin, $s1->fresh());

    expect(acadService()->activePeriod()->id)->toBe($s1->id);
});

it('periode yang sudah ditutup (biasa maupun paksa) dapat diaktifkan kembali berkali-kali', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);

    acadService()->closePeriod($admin, $s1);
    acadService()->activatePeriod($admin, $s1->fresh());
    expect($s1->fresh()->status)->toBe('active');

    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);
    acadService()->forceClosePeriod($admin, $s1->fresh(), 'Ditutup paksa untuk uji.');
    expect($s1->fresh()->status)->toBe('closed');

    acadService()->activatePeriod($admin, $s1->fresh());
    expect($s1->fresh()->status)->toBe('active');

    // ... dan bisa diaktifkan lagi tanpa batas, setelah ditutup biasa kali berikutnya.
    $entry->update(['status' => 'selesai']);
    acadService()->closePeriod($admin, $s1->fresh());
    acadService()->activatePeriod($admin, $s1->fresh());
    expect($s1->fresh()->status)->toBe('active');
});

it('periode aktif harus berasal dari tahun ajaran yang aktif', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);          // masih draft
    $s1 = $year->periods()->where('semester', 1)->first();

    expect(fn () => acadService()->activatePeriod($admin, $s1))->toThrow(AcademicCalendarException::class);

    expect(AcademicPeriod::where('status', 'active')->count())->toBe(0);
});

it('mengaktifkan periode yang sudah aktif tetap boleh dan tidak error (dan memperbarui "terakhir diaktifkan")', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $before = $s1->fresh()->updated_at;

    $this->travel(5)->seconds();
    acadService()->activatePeriod($admin, $s1->fresh());

    expect($s1->fresh()->status)->toBe('active')
        ->and($s1->fresh()->updated_at->gt($before))->toBeTrue();
});

it('database kini mengizinkan dua periode berstatus aktif sekaligus', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();

    DB::table('academic_periods')->where('id', $s2->id)->update(['status' => 'active']);

    expect(AcademicPeriod::where('status', 'active')->count())->toBe(2);
});

it('dua permintaan aktivasi bersamaan untuk periode berbeda sama-sama berhasil (tidak saling menghalangi)', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadService()->activateYear($admin, $year);

    $staleA = AcademicPeriod::where('academic_year_id', $year->id)->where('semester', 1)->first();
    $staleB = AcademicPeriod::where('academic_year_id', $year->id)->where('semester', 2)->first();

    acadService()->activatePeriod($admin, $staleA);
    acadService()->activatePeriod($admin, $staleB);

    expect(AcademicPeriod::where('status', 'active')->count())->toBe(2);
});

it('periode tidak dapat ditutup selama ada raport belum selesai, dan dapat ditutup jika semua selesai', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);

    expect(fn () => acadService()->closePeriod($admin, $s1))->toThrow(AcademicCalendarException::class);

    $entry->update(['status' => 'selesai']);
    acadService()->closePeriod($admin, $s1->fresh());

    expect($s1->fresh()->status)->toBe('closed');
});

it('periode yang punya raport tidak dapat dihapus, yang kosong dapat', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();
    $setup = acadSetup();
    acadEntry(acadTemplate($admin), $setup['generus'], 'selesai', $s1->id);

    acadService()->closePeriod($admin, $s1);

    expect(fn () => acadService()->deletePeriod($admin, $s1->fresh()))->toThrow(AcademicCalendarException::class);

    acadService()->deletePeriod($admin, $s2);
    expect(AcademicPeriod::count())->toBe(1);
});

it('database menolak penghapusan periode yang dirujuk raport (RESTRICT)', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    acadEntry(acadTemplate($admin), acadSetup()['generus'], 'selesai', $s1->id);

    expect(fn () => DB::table('academic_periods')->where('id', $s1->id)->delete())->toThrow(QueryException::class);
    expect(fn () => DB::table('academic_years')->where('id', $year->id)->delete())->toThrow(QueryException::class);
});

it('periode aktif global dapat dibaca lewat service dan memuat tahun ajarannya', function () {
    $admin = acadAdmin();
    expect(acadService()->activePeriod())->toBeNull();

    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);

    $active = acadService()->activePeriod();

    expect($active->is($s1))->toBeTrue()
        ->and($active->relationLoaded('academicYear'))->toBeTrue()
        ->and($active->academicYear->name)->toBe('2026/2027');
});
