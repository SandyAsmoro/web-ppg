<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Models\AcademicYear;
use App\Models\AcademicPeriod;
use Livewire\Volt\Volt;

const ACAD_PAGE = 'super-admin.e-raport.academic-years';

it('halaman tahun ajaran ditolak untuk PJP dan admin bidang non-Kurikulum', function () {
    foreach ([
        acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']),
        acadUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']),
    ] as $user) {
        Volt::actingAs($user)->test(ACAD_PAGE)->assertForbidden();
    }
});

it('rute halaman tahun ajaran tersedia untuk super-admin dan admin bidang Kurikulum, tertutup untuk PJP', function () {
    $this->actingAs(acadAdmin())->get(route('admin.e-raport.academic-years'))->assertOk();
    $this->actingAs(acadUser('admin-bidang', ['scope_bidang' => 'Kurikulum']))->get(route('bidang.e-raport.academic-years'))->assertOk();
    $this->actingAs(acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']))->get(route('admin.e-raport.academic-years'))->assertForbidden();
});

it('admin dapat membuat tahun ajaran dari halaman', function () {
    $admin = acadAdmin();

    Volt::actingAs($admin)->test(ACAD_PAGE)
        ->call('createYear')
        ->set('name', '2026/2027')
        ->set('start_date', '2026-07-01')
        ->set('end_date', '2027-06-30')
        ->call('saveYear')
        ->assertHasNoErrors()
        ->assertSee('2026/2027');

    expect(AcademicYear::sole()->created_by)->toBe($admin->id);
});

it('halaman menampilkan pesan kesalahan untuk nama duplikat tanpa membuat data', function () {
    $admin = acadAdmin();
    acadYear($admin);

    Volt::actingAs($admin)->test(ACAD_PAGE)
        ->call('createYear')
        ->set('name', '2026/2027')->set('start_date', '2026-07-01')->set('end_date', '2027-06-30')
        ->call('saveYear')
        ->assertDispatched('notify');

    expect(AcademicYear::count())->toBe(1);
});

it('admin mengelola periode, mengaktifkan, dan menutupnya dari halaman', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = $year->periods()->where('semester', 1)->first();

    $page = Volt::actingAs($admin)->test(ACAD_PAGE)
        ->call('selectYear', $year->id)
        ->call('activateYear', $year->id)
        ->call('activatePeriod', $s1->id);

    expect($s1->fresh()->status)->toBe('active');

    $page->assertSee('Periode aktif')->call('closePeriod', $s1->id);

    expect($s1->fresh()->status)->toBe('closed');
});

it('mengubah tanggal periode dari halaman', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);

    Volt::actingAs($admin)->test(ACAD_PAGE)
        ->call('selectYear', $year->id)
        ->call('editPeriod', $year->id, 1)
        ->set('period_start', '2026-07-10')->set('period_end', '2026-12-20')
        ->call('savePeriod');

    expect($year->periods()->where('semester', 1)->first()->start_date->format('Y-m-d'))->toBe('2026-07-10');
});

it('aksi langsung oleh pengguna tanpa hak akses ditolak meski komponen sudah termuat', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $intruder = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    foreach (['activateYear', 'closeYear', 'deleteYear'] as $method) {
        $this->actingAs($admin);
        $component = Volt::test(ACAD_PAGE);
        $this->actingAs($intruder);
        $component->call($method, $year->id)->assertForbidden();
    }

    expect($year->fresh()->status)->toBe('draft')->and(AcademicYear::count())->toBe(1);
});

it('periode aktif ditampilkan jelas pada halaman', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 2);

    Volt::actingAs($admin)->test(ACAD_PAGE)
        ->assertSee('Periode aktif')
        ->assertSee('Semester 2')
        ->assertSee('2026/2027');
});

it('halaman menyediakan tutup paksa dengan alasan wajib, dan menolak alasan kosong', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);

    $page = Volt::actingAs($admin)->test(ACAD_PAGE)->call('selectYear', $year->id);

    $page->call('confirmForceClosePeriod', $s1->id)
        ->set('forceCloseReason', '   ')
        ->call('forceClosePeriod')
        ->assertHasErrors(['forceCloseReason']);

    expect($s1->fresh()->status)->toBe('active');

    $page->set('forceCloseReason', 'Semester berakhir, sebagian raport belum selesai.')
        ->call('forceClosePeriod');

    expect($s1->fresh()->status)->toBe('closed')
        ->and(\App\Models\RaportAuditLog::where('raport_entry_id', $entry->id)->sole()->action)->toBe('period_force_closed');
});

it('tutup paksa dari halaman tetap memeriksa otorisasi pada pemanggilan langsung', function () {
    $admin = acadAdmin();
    $s1 = acadActivate($admin, acadYear($admin), 1);
    $intruder = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    $component = Volt::actingAs($admin)->test(ACAD_PAGE)->call('confirmForceClosePeriod', $s1->id);
    $this->actingAs($intruder);
    $component->set('forceCloseReason', 'Mencoba.')->call('forceClosePeriod')->assertForbidden();

    expect($s1->fresh()->status)->toBe('active');
});

it('halaman menyediakan tutup paksa tahun ajaran dengan alasan wajib', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);

    $page = Volt::actingAs($admin)->test(ACAD_PAGE);

    $page->call('confirmForceCloseYear', $year->id)
        ->set('forceCloseYearReason', '   ')
        ->call('forceCloseYear')
        ->assertHasErrors(['forceCloseYearReason']);

    expect($year->fresh()->status)->toBe('active');

    $page->set('forceCloseYearReason', 'Tahun ajaran berakhir, sebagian raport belum selesai.')
        ->call('forceCloseYear');

    expect($year->fresh()->status)->toBe('closed')
        ->and($s1->fresh()->status)->toBe('closed')
        ->and(\App\Models\RaportAuditLog::where('raport_entry_id', $entry->id)->sole()->action)->toBe('period_force_closed');
});

it('tutup paksa tahun ajaran dari halaman tetap memeriksa otorisasi pada pemanggilan langsung', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadActivate($admin, $year, 1);
    $intruder = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    $component = Volt::actingAs($admin)->test(ACAD_PAGE)->call('confirmForceCloseYear', $year->id);
    $this->actingAs($intruder);
    $component->set('forceCloseYearReason', 'Mencoba.')->call('forceCloseYear')->assertForbidden();

    expect($year->fresh()->status)->toBe('active');
});

it('tombol Aktifkan tetap tersedia untuk tahun ajaran dan periode yang sudah ditutup, dan bisa aktif berdampingan', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    acadService()->closePeriod($admin, $s1);
    acadService()->closeYear($admin, $year->fresh());

    $page = Volt::actingAs($admin)->test(ACAD_PAGE)
        ->assertSee('Aktifkan')
        ->call('activateYear', $year->id);

    expect($year->fresh()->status)->toBe('active');

    $page->call('selectYear', $year->id)
        ->call('activatePeriod', $s1->id);
    expect($s1->fresh()->status)->toBe('active');

    $s2 = $year->periods()->where('semester', 2)->first();
    $page->call('activatePeriod', $s2->id);   // S1 masih aktif, tetap boleh

    expect(\App\Models\AcademicPeriod::where('status', 'active')->count())->toBe(2);
});
