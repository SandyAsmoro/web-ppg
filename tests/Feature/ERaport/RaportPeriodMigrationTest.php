<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Services\ERaport\RaportPeriodMapper;
use Illuminate\Support\Facades\DB;

function legacySetup(): array
{
    $admin = acadAdmin();
    $setup = acadSetup();

    return [$admin, $setup];
}

function mapper(): RaportPeriodMapper
{
    return app(RaportPeriodMapper::class);
}

it('memetakan entry lama ke periode berdasarkan tahun ajaran dan semester template', function () {
    [$admin, $setup] = legacySetup();
    $year = acadYear($admin, '2026/2027');
    $s1 = $year->periods()->where('semester', 1)->first();
    $s2 = $year->periods()->where('semester', 2)->first();

    $t3 = acadTemplate($admin, ['semester' => 3]);                    // → Semester 1
    $t4 = acadTemplate($admin, ['semester' => 4, 'jenjang' => 'CB-B']);   // → Semester 2
    $e3 = acadEntry($t3, $setup['generus'], 'selesai');
    $e4 = acadEntry($t4, $setup['generus'], 'sedang-diisi');

    $report = mapper()->run(apply: true, createMissing: false);

    expect($e3->fresh()->academic_period_id)->toBe($s1->id)
        ->and($e4->fresh()->academic_period_id)->toBe($s2->id)
        ->and($report['mapped'])->toBe(2)
        ->and($report['unmapped'])->toBe(0)
        ->and($report['applied'])->toBeTrue();
});

it('dry-run tidak mengubah database', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');
    $entry = acadEntry(acadTemplate($admin, ['semester' => 1]), $setup['generus'], 'selesai');

    $report = mapper()->run(apply: false, createMissing: false);

    expect($report['applied'])->toBeFalse()
        ->and($report['mapped'])->toBe(1)                     // yang AKAN dipetakan
        ->and($entry->fresh()->academic_period_id)->toBeNull();
});

it('dry-run dengan create-missing juga tidak membuat tahun ajaran', function () {
    [$admin, $setup] = legacySetup();
    acadEntry(acadTemplate($admin, ['tahun_ajaran' => '2024/2025']), $setup['generus'], 'selesai');

    $report = mapper()->run(apply: false, createMissing: true);

    expect(AcademicYear::count())->toBe(0)
        ->and($report['created_years'])->toBe(['2024/2025']);
});

it('semester dan tahun ajaran legacy pada template tetap utuh', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');
    $template = acadTemplate($admin, ['semester' => 3]);
    acadEntry($template, $setup['generus'], 'selesai');

    mapper()->run(apply: true, createMissing: false);

    expect($template->fresh()->semester)->toBe(3)
        ->and($template->fresh()->tahun_ajaran)->toBe('2026/2027');
});

it('entry dengan tahun ajaran atau semester tidak valid tidak dipaksakan dan dilaporkan', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');

    $badYear = acadTemplate($admin, ['tahun_ajaran' => '2026-2027', 'jenjang' => 'CB-B']);
    $badSemester = acadTemplate($admin, ['semester' => 9, 'jenjang' => 'CB-C']);
    $noYear = acadTemplate($admin, ['tahun_ajaran' => '2020/2021', 'jenjang' => 'RMJ']);
    $good = acadTemplate($admin, ['semester' => 1]);

    $e1 = acadEntry($badYear, $setup['generus'], 'selesai');
    $e2 = acadEntry($badSemester, $setup['generus'], 'selesai');
    $e3 = acadEntry($noYear, $setup['generus'], 'selesai');
    $e4 = acadEntry($good, $setup['generus'], 'selesai');

    $report = mapper()->run(apply: true, createMissing: false);

    expect($e1->fresh()->academic_period_id)->toBeNull()
        ->and($e2->fresh()->academic_period_id)->toBeNull()
        ->and($e3->fresh()->academic_period_id)->toBeNull()
        ->and($e4->fresh()->academic_period_id)->not->toBeNull()
        ->and($report['mapped'])->toBe(1)
        ->and($report['unmapped'])->toBe(3)
        ->and(array_sum($report['reasons']))->toBe(3)
        ->and(array_keys($report['reasons']))->toHaveCount(3);

    // Tidak ada tahun ajaran yang dibuat diam-diam untuk data yang tidak valid.
    expect(AcademicYear::pluck('name')->all())->toBe(['2026/2027']);
});

it('tahun ajaran legacy yang belum ada hanya dibuat jika create-missing diminta', function () {
    [$admin, $setup] = legacySetup();
    $template = acadTemplate($admin, ['tahun_ajaran' => '2025/2026', 'semester' => 2]);
    $entry = acadEntry($template, $setup['generus'], 'selesai');

    $report = mapper()->run(apply: true, createMissing: false);
    expect($entry->fresh()->academic_period_id)->toBeNull()
        ->and($report['unmapped'])->toBe(1)
        ->and(AcademicYear::count())->toBe(0);

    $report = mapper()->run(apply: true, createMissing: true);
    $period = AcademicPeriod::find($entry->fresh()->academic_period_id);

    expect($report['mapped'])->toBe(1)
        ->and($period->semester)->toBe(2)
        ->and($period->academicYear->name)->toBe('2025/2026')
        ->and($period->academicYear->status)->toBe('draft')            // tidak otomatis aktif
        ->and($period->academicYear->periods()->count())->toBe(2);
});

it('pemetaan idempoten: dijalankan ulang tidak menggandakan atau mengubah relasi', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');
    $entry = acadEntry(acadTemplate($admin, ['semester' => 1]), $setup['generus'], 'selesai');

    mapper()->run(apply: true, createMissing: false);
    $first = $entry->fresh()->academic_period_id;
    $second = mapper()->run(apply: true, createMissing: false);

    expect($entry->fresh()->academic_period_id)->toBe($first)
        ->and($second['mapped'])->toBe(0)
        ->and($second['already_mapped'])->toBe(1)
        ->and(RaportEntry::count())->toBe(1);
});

it('entry yang sudah punya periode tidak ditimpa', function () {
    [$admin, $setup] = legacySetup();
    $year = acadYear($admin, '2026/2027');
    $s2 = $year->periods()->where('semester', 2)->first();
    $entry = acadEntry(acadTemplate($admin, ['semester' => 1]), $setup['generus'], 'selesai', $s2->id);   // sengaja berbeda

    mapper()->run(apply: true, createMissing: false);

    expect($entry->fresh()->academic_period_id)->toBe($s2->id);
});

it('pemetaan mempertahankan nilai, status, waktu pembaruan, dan audit log entry selesai', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');
    $template = acadTemplate($admin, ['semester' => 1]);
    $entry = acadEntry($template, $setup['generus'], 'selesai');
    $item = $template->getAllItems()->first();
    RaportEntryValue::create(['entry_id' => $entry->id, 'template_item_id' => $item->id, 'nilai' => '88']);
    RaportAuditLog::create(['raport_entry_id' => $entry->id, 'action' => 'completed', 'old_status' => 'sedang-diisi', 'new_status' => 'selesai']);
    DB::table('raport_entries')->where('id', $entry->id)->update(['updated_at' => '2026-01-02 03:04:05']);

    mapper()->run(apply: true, createMissing: false);

    $fresh = $entry->fresh();

    expect($fresh->status)->toBe('selesai')
        ->and($fresh->updated_at->format('Y-m-d H:i:s'))->toBe('2026-01-02 03:04:05')
        ->and(RaportEntryValue::where('entry_id', $entry->id)->value('nilai'))->toBe('88')
        ->and(RaportAuditLog::where('raport_entry_id', $entry->id)->count())->toBe(1);
});

it('semua entry diperiksa, termasuk yang belum selesai', function () {
    [$admin, $setup] = legacySetup();
    acadYear($admin, '2026/2027');
    $template = acadTemplate($admin, ['semester' => 1]);
    $g2 = \App\Models\Generus::create(['name' => 'B', 'gender' => 'Perempuan', 'level' => 'Caberawit', 'caberawit_level' => 'A', 'location_id' => $setup['location']->id]);
    $g3 = \App\Models\Generus::create(['name' => 'C', 'gender' => 'Perempuan', 'level' => 'Caberawit', 'caberawit_level' => 'A', 'location_id' => $setup['location']->id]);

    acadEntry($template, $setup['generus'], 'selesai');
    acadEntry($template, $g2, 'sedang-diisi');
    acadEntry($template, $g3, 'belum-diisi');

    $report = mapper()->run(apply: true, createMissing: false);

    expect($report['entries_total'])->toBe(3)
        ->and($report['mapped'])->toBe(3)
        ->and(RaportEntry::whereNull('academic_period_id')->count())->toBe(0);
});
