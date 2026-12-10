<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

it('perintah raport:map-periods secara bawaan adalah dry-run dan tidak mengubah data', function () {
    $admin = acadAdmin();
    acadYear($admin);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin, ['semester' => 1]), $setup['generus'], 'selesai');

    $this->artisan('raport:map-periods')
        ->expectsOutputToContain('DRY-RUN')
        ->assertExitCode(0);

    expect($entry->fresh()->academic_period_id)->toBeNull();
});

it('perintah raport:map-periods --apply memetakan dan melaporkan hasilnya', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin, ['semester' => 2]), $setup['generus'], 'selesai');
    acadEntry(acadTemplate($admin, ['tahun_ajaran' => '2001/2002', 'jenjang' => 'RMJ']), $setup['generus'], 'selesai');

    $this->artisan('raport:map-periods --apply')
        ->expectsOutputToContain('DITERAPKAN')
        ->expectsOutputToContain('Tidak dapat dipetakan')
        ->assertExitCode(0);

    expect($entry->fresh()->academic_period_id)->toBe($year->periods()->where('semester', 2)->first()->id);
});
