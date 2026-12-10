<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\AcademicYear;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('membuat tahun ajaran dengan status draft dan mencatat pembuatnya', function () {
    $admin = acadAdmin();

    $year = acadService()->createYear($admin, ['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']);

    expect($year->name)->toBe('2026/2027')
        ->and($year->status)->toBe('draft')
        ->and($year->created_by)->toBe($admin->id)
        ->and($year->start_date->format('Y-m-d'))->toBe('2026-07-01');
});

it('menolak nama tahun ajaran duplikat', function () {
    $admin = acadAdmin();
    acadYear($admin);

    expect(fn () => acadService()->createYear($admin, ['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']))
        ->toThrow(AcademicCalendarException::class);

    expect(AcademicYear::count())->toBe(1);
});

it('menolak format nama yang tidak valid atau bukan tahun berurutan', function (string $name) {
    expect(fn () => acadService()->createYear(acadAdmin(), ['name' => $name, 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']))
        ->toThrow(AcademicCalendarException::class);
})->with(['2026-2027', '2026/2028', '26/27', 'abc', '2027/2026', '']);

it('menolak tanggal mulai yang tidak lebih awal dari tanggal selesai', function () {
    $admin = acadAdmin();

    foreach ([['2027-06-30', '2026-07-01'], ['2026-07-01', '2026-07-01']] as [$start, $end]) {
        expect(fn () => acadService()->createYear($admin, ['name' => '2026/2027', 'start_date' => $start, 'end_date' => $end]))
            ->toThrow(AcademicCalendarException::class);
    }

    expect(AcademicYear::count())->toBe(0);
});

it('lebih dari satu tahun ajaran boleh aktif sekaligus', function () {
    $admin = acadAdmin();
    $a = acadYear($admin, '2026/2027');
    $b = acadYear($admin, '2027/2028');

    acadService()->activateYear($admin, $a);
    acadService()->activateYear($admin, $b);   // tahun ajaran A TIDAK perlu ditutup lebih dulu

    expect(AcademicYear::where('status', 'active')->pluck('name')->sort()->values()->all())
        ->toBe(['2026/2027', '2027/2028']);
});

it('database kini mengizinkan dua tahun ajaran berstatus aktif sekaligus', function () {
    $admin = acadAdmin();
    $a = acadYear($admin, '2026/2027');
    $b = acadYear($admin, '2027/2028');
    acadService()->activateYear($admin, $a);

    DB::table('academic_years')->where('id', $b->id)->update(['status' => 'active']);

    expect(AcademicYear::where('status', 'active')->count())->toBe(2);
});

it('tahun ajaran yang sudah ditutup (biasa maupun paksa) dapat diaktifkan kembali berkali-kali', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);

    acadService()->closePeriod($admin, $s1);
    acadService()->closeYear($admin, $year->fresh());
    acadService()->activateYear($admin, $year->fresh());
    expect($year->fresh()->status)->toBe('active');

    acadActivate($admin, $year->fresh(), 1);
    $setup = acadSetup();
    acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $year->fresh()->periods()->where('semester', 1)->first()->id);
    acadService()->forceCloseYear($admin, $year->fresh(), 'Ditutup paksa untuk uji.');
    expect($year->fresh()->status)->toBe('closed');

    acadService()->activateYear($admin, $year->fresh());
    expect($year->fresh()->status)->toBe('active');
});

it('menutup tahun ajaran hanya jika tidak ada periode aktif', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $period = acadActivate($admin, $year, 1);

    expect(fn () => acadService()->closeYear($admin, $year->fresh()))->toThrow(AcademicCalendarException::class);

    acadService()->closePeriod($admin, $period);
    acadService()->closeYear($admin, $year->fresh());

    expect($year->fresh()->status)->toBe('closed');
});

it('tidak menutup tahun ajaran selama masih ada raport yang belum selesai', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $period = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $period->id);

    // Periode pun tidak boleh ditutup sebelum raportnya selesai.
    expect(fn () => acadService()->closePeriod($admin, $period))->toThrow(AcademicCalendarException::class);
    expect($period->fresh()->status)->toBe('active');
});

it('mengubah tanggal tahun ajaran ditolak jika periode keluar dari rentang baru', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);

    expect(fn () => acadService()->updateYear($admin, $year, ['start_date' => '2026-09-01']))
        ->toThrow(AcademicCalendarException::class);

    acadService()->updateYear($admin, $year, ['start_date' => '2026-06-15']);
    expect($year->fresh()->start_date->format('Y-m-d'))->toBe('2026-06-15');
});

it('tidak mengizinkan mengganti nama tahun ajaran yang sudah dirujuk template atau raport', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadTemplate($admin, ['tahun_ajaran' => '2026/2027']);

    expect(fn () => acadService()->updateYear($admin, $year, ['name' => '2027/2028']))
        ->toThrow(AcademicCalendarException::class);

    expect($year->fresh()->name)->toBe('2026/2027');
});

it('tahun ajaran yang belum dipakai dapat dihapus beserta periodenya', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);

    acadService()->deleteYear($admin, $year);

    expect(AcademicYear::count())->toBe(0)
        ->and(DB::table('academic_periods')->count())->toBe(0);
});

it('tahun ajaran dengan data terkait atau berstatus aktif tidak dapat dihapus', function () {
    $admin = acadAdmin();
    $setup = acadSetup();

    // a) aktif
    $active = acadYear($admin, '2026/2027');
    $period = acadActivate($admin, $active, 1);
    expect(fn () => acadService()->deleteYear($admin, $active->fresh()))->toThrow(AcademicCalendarException::class);

    // b) punya raport
    acadEntry(acadTemplate($admin), $setup['generus'], 'selesai', $period->id);
    acadService()->closePeriod($admin, $period->fresh());
    acadService()->closeYear($admin, $active->fresh());
    expect(fn () => acadService()->deleteYear($admin, $active->fresh()))->toThrow(AcademicCalendarException::class);

    // c) dirujuk template (tanpa raport)
    $other = acadYear($admin, '2030/2031');
    acadTemplate($admin, ['tahun_ajaran' => '2030/2031', 'jenjang' => 'CB-B']);
    expect(fn () => acadService()->deleteYear($admin, $other))->toThrow(AcademicCalendarException::class);

    expect(AcademicYear::count())->toBe(2);
});

it('hanya super-admin dan admin bidang Kurikulum yang boleh mengelola kalender akademik', function () {
    $data = ['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30'];

    $denied = [
        acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']),
        acadUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa A']),
        acadUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']),
        User::factory()->create(),
    ];

    foreach ($denied as $user) {
        expect(fn () => acadService()->createYear($user, $data))->toThrow(AuthorizationException::class);
    }

    expect(AcademicYear::count())->toBe(0);

    $kurikulum = acadUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);
    expect(acadService()->createYear($kurikulum, $data)->created_by)->toBe($kurikulum->id);
});

// ─── Tutup paksa tahun ajaran ────────────────────────────────────────────

it('tutup paksa menutup tahun ajaran beserta periode aktifnya, meski ada raport belum selesai', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);

    acadService()->forceCloseYear($admin, $year, 'Tahun ajaran berakhir, sebagian raport belum selesai.');

    expect($year->fresh()->status)->toBe('closed')
        ->and($s1->fresh()->status)->toBe('closed')
        ->and($entry->fresh()->status)->toBe('sedang-diisi')
        ->and($entry->fresh()->academic_period_id)->toBe($s1->id);
});

it('tutup paksa tahun ajaran mencatat riwayat hanya untuk raport yang belum selesai', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $unfinished = acadEntry(acadTemplate($admin, ['jenjang' => 'CB-A']), $setup['generus'], 'sedang-diisi', $s1->id);
    $done = acadEntry(acadTemplate($admin, ['jenjang' => 'CB-B']), $setup['generus'], 'selesai', $s1->id);

    acadService()->forceCloseYear($admin, $year, 'Ditutup paksa akhir tahun ajaran.');

    $log = \App\Models\RaportAuditLog::where('raport_entry_id', $unfinished->id)->sole();

    expect($log->action)->toBe('period_force_closed')
        ->and($log->reason)->toBe('Ditutup paksa akhir tahun ajaran.')
        ->and(\App\Models\RaportAuditLog::where('raport_entry_id', $done->id)->count())->toBe(0);
});

it('tutup paksa tahun ajaran tidak membuat log ganda untuk periode yang sudah ditutup biasa', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    acadEntry(acadTemplate($admin, ['jenjang' => 'CB-A']), $setup['generus'], 'selesai', $s1->id);
    acadService()->closePeriod($admin, $s1->fresh());   // ditutup normal: tidak ada raport belum selesai

    $s2 = $year->periods()->where('semester', 2)->first();
    acadService()->activatePeriod($admin, $s2);
    $unfinished = acadEntry(acadTemplate($admin, ['jenjang' => 'CB-B', 'semester' => 2]), $setup['generus'], 'sedang-diisi', $s2->id);

    acadService()->forceCloseYear($admin, $year->fresh(), 'Akhir tahun ajaran.');

    expect($s1->fresh()->status)->toBe('closed')
        ->and($s2->fresh()->status)->toBe('closed')
        ->and(\App\Models\RaportAuditLog::where('raport_entry_id', $unfinished->id)->count())->toBe(1)
        ->and(\App\Models\RaportAuditLog::count())->toBe(1);
});

it('tutup paksa tahun ajaran menolak alasan kosong dan tidak mengubah apa pun', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi', $s1->id);

    expect(fn () => acadService()->forceCloseYear($admin, $year, '   '))
        ->toThrow(AcademicCalendarException::class);

    expect($year->fresh()->status)->toBe('active')
        ->and($s1->fresh()->status)->toBe('active')
        ->and(\App\Models\RaportAuditLog::count())->toBe(0);
});

it('tutup paksa tahun ajaran tetap menolak tahun ajaran yang tidak sedang aktif', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);   // draft

    expect(fn () => acadService()->forceCloseYear($admin, $year, 'Alasan apa pun'))
        ->toThrow(AcademicCalendarException::class);
});

it('tutup paksa tahun ajaran tetap memeriksa otorisasi', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadActivate($admin, $year, 1);
    $pjp = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    expect(fn () => acadService()->forceCloseYear($pjp, $year, 'Mencoba.'))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);

    expect($year->fresh()->status)->toBe('active');
});

it('tutup biasa tahun ajaran tetap diblokir seperti sebelumnya (regresi)', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    acadActivate($admin, $year, 1);
    $setup = acadSetup();
    acadEntry(acadTemplate($admin), $setup['generus'], 'sedang-diisi');

    expect(fn () => acadService()->closeYear($admin, $year->fresh()))
        ->toThrow(AcademicCalendarException::class);

    expect($year->fresh()->status)->toBe('active');
});
