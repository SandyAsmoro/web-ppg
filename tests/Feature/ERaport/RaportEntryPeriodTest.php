<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\RaportEntry;
use App\Services\ERaport\RaportEntryService;
use Livewire\Livewire;
use Livewire\Volt\Volt;

const PERIOD_ENTRY = 'pjp-wilayah.e-raport.entry';

function periodEntryService(): RaportEntryService
{
    return app(RaportEntryService::class);
}

it('entry baru otomatis terikat ke periode aktif', function () {
    $admin = acadAdmin();
    $s1 = acadActivate($admin, acadYear($admin), 1);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => 1]);

    $entry = periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']);

    expect($entry->academic_period_id)->toBe($s1->id)
        ->and($entry->template_id)->toBe($template->id)
        ->and($entry->pjp_id)->toBe($setup['pjp']->id)
        ->and($entry->status)->toBe('sedang-diisi');
});

it('semester materi ganjil hanya dapat masuk Periode Akademik Semester 1', function (int $materialSemester) {
    $admin = acadAdmin();
    $year = acadYear($admin);

    // Periode aktif = Semester 2 → semester materi ganjil harus ditolak
    $s2 = acadActivate($admin, $year, 2);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => $materialSemester]);

    expect(fn () => periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntry::count())->toBe(0);
})->with([1, 3, 5]);

it('semester materi genap hanya dapat masuk Periode Akademik Semester 2', function (int $materialSemester) {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 1);   // aktif = Semester 1
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => $materialSemester]);

    expect(fn () => periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntry::count())->toBe(0);
})->with([2, 4, 6]);

it('semester materi 3, 4, 5, 6 diterima pada periode akademik yang sesuai', function (int $material, int $academic) {
    $admin = acadAdmin();
    $period = acadActivate($admin, acadYear($admin), $academic);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => $material]);

    $entry = periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']);

    expect($entry->academic_period_id)->toBe($period->id);
})->with([[3, 1], [4, 2], [5, 1], [6, 2]]);

it('menolak template yang tahun ajarannya tidak sesuai dengan periode aktif', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin, '2026/2027'), 1);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['tahun_ajaran' => '2025/2026', 'semester' => 1]);

    expect(fn () => periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntry::count())->toBe(0);
});

it('tanpa periode aktif, raport baru ditolak dengan pesan informatif', function () {
    $admin = acadAdmin();
    acadYear($admin);                        // ada tahun ajaran, tetapi tidak ada yang aktif
    $setup = acadSetup();
    $template = acadTemplate($admin);

    try {
        periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']);
        $this->fail('Seharusnya ditolak');
    } catch (AcademicCalendarException $e) {
        expect($e->getMessage())->toContain('periode akademik aktif');
    }

    expect(RaportEntry::count())->toBe(0);
});

it('tahun ajaran aktif tanpa periode aktif juga menolak raport baru', function () {
    $admin = acadAdmin();
    acadService()->activateYear($admin, acadYear($admin));
    $setup = acadSetup();

    expect(fn () => periodEntryService()->findOrCreateEntry($setup['generus'], acadTemplate($admin), $setup['pjp']))
        ->toThrow(AcademicCalendarException::class);
});

it('entry yang sudah ada dikembalikan apa adanya meski tidak ada periode aktif', function () {
    $admin = acadAdmin();
    $setup = acadSetup();
    $template = acadTemplate($admin);
    $existing = acadEntry($template, $setup['generus'], 'sedang-diisi', null);   // data lama

    $entry = periodEntryService()->findOrCreateEntry($setup['generus'], $template, $setup['pjp']);

    expect($entry->is($existing))->toBeTrue()
        ->and($entry->academic_period_id)->toBeNull()
        ->and(RaportEntry::count())->toBe(1);
});

it('pergantian periode aktif tidak mengubah entry lama', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $entry = periodEntryService()->findOrCreateEntry($setup['generus'], acadTemplate($admin, ['semester' => 1]), $setup['pjp']);
    $entry->update(['status' => 'selesai']);

    acadService()->closePeriod($admin, $s1);
    $s2 = $year->periods()->where('semester', 2)->first();
    acadService()->activatePeriod($admin, $s2);

    // Membuka lagi entry lama tidak memindahkannya ke periode baru.
    $again = periodEntryService()->findOrCreateEntry($setup['generus'], $entry->template, $setup['pjp']);

    expect($again->is($entry))->toBeTrue()
        ->and($entry->fresh()->academic_period_id)->toBe($s1->id)
        ->and(RaportEntry::count())->toBe(1);
});

it('dua semester untuk satu generus menghasilkan dua entry di dua periode berbeda', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $t1 = acadTemplate($admin, ['semester' => 1]);
    $t2 = acadTemplate($admin, ['semester' => 2]);

    $e1 = periodEntryService()->findOrCreateEntry($setup['generus'], $t1, $setup['pjp']);
    $e1->update(['status' => 'selesai']);
    acadService()->closePeriod($admin, $s1);
    $s2 = $year->periods()->where('semester', 2)->first();
    acadService()->activatePeriod($admin, $s2);
    $e2 = periodEntryService()->findOrCreateEntry($setup['generus'], $t2, $setup['pjp']);

    expect($e1->fresh()->academic_period_id)->toBe($s1->id)
        ->and($e2->academic_period_id)->toBe($s2->id)
        ->and($e1->id)->not->toBe($e2->id);
});

// ─── Komponen entry (browser) ───────────────────────────────────────────

it('halaman entry menentukan periode di backend dan mengabaikan input periode dari browser', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => 1]);

    // Browser mencoba menyisipkan periode lain lewat query string.
    Livewire::withQueryParams(['templateId' => $template->id, 'academicPeriodId' => $s2->id, 'academic_period_id' => $s2->id]);
    Volt::actingAs($setup['pjp'])->test(PERIOD_ENTRY, ['generusId' => $setup['generus']->id])->assertOk();

    expect(RaportEntry::sole()->academic_period_id)->toBe($s1->id);
});

it('halaman entry menolak template yang tidak cocok dengan periode aktif', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 1);
    $setup = acadSetup();
    $evenTemplate = acadTemplate($admin, ['semester' => 2]);

    Livewire::withQueryParams(['templateId' => $evenTemplate->id]);
    Volt::actingAs($setup['pjp'])->test(PERIOD_ENTRY, ['generusId' => $setup['generus']->id])->assertStatus(422);

    expect(RaportEntry::count())->toBe(0);
});

it('halaman entry tanpa periode aktif ditolak dan tidak membuat raport', function () {
    $admin = acadAdmin();
    $setup = acadSetup();
    $template = acadTemplate($admin);

    Livewire::withQueryParams(['templateId' => $template->id]);
    Volt::actingAs($setup['pjp'])->test(PERIOD_ENTRY, ['generusId' => $setup['generus']->id])->assertStatus(422);

    expect(RaportEntry::count())->toBe(0);
});

it('tanpa templateId, template dipilih otomatis hanya jika tepat satu yang cocok dengan periode', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 1);
    $setup = acadSetup();
    $setup['generus']->update(['caberawit_level' => 'SD Kelas 1']);

    $odd = acadTemplate($admin, ['jenjang' => 'SD Kelas 1', 'semester' => 1]);
    $even = acadTemplate($admin, ['jenjang' => 'SD Kelas 1', 'semester' => 2]); // tidak cocok dengan Semester 1

    Volt::actingAs($setup['pjp'])->test(PERIOD_ENTRY, ['generusId' => $setup['generus']->id])->assertOk();

    expect(RaportEntry::sole()->template_id)->toBe($odd->id);
});

it('tanpa templateId, beberapa template yang cocok tidak dipilih otomatis (ambigu)', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 1);
    $setup = acadSetup();
    $setup['generus']->update(['caberawit_level' => 'SD Kelas 1']);

    acadTemplate($admin, ['jenjang' => 'SD Kelas 1', 'semester' => 1]);
    acadTemplate($admin, ['jenjang' => 'SD Kelas 1', 'semester' => 3]); // keduanya cocok dengan Semester 1

    Volt::actingAs($setup['pjp'])->test(PERIOD_ENTRY, ['generusId' => $setup['generus']->id])->assertStatus(422);

    expect(RaportEntry::count())->toBe(0);
});
