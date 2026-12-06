<?php

require_once __DIR__.'/Support/CorrectionFixtures.php';

use App\Exceptions\ERaport\RaportCorrectionException;
use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Services\ERaport\RaportCompletionService;
use App\Services\ERaport\RaportCorrectionService;
use Illuminate\Auth\Access\AuthorizationException;

function pjpKelompok(array $f, string $loc = 'k1'): \App\Models\User
{
    return corrUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f[$loc]->id]);
}

// ─── Otorisasi ──────────────────────────────────────────────────────────

it('super-admin dapat membuka kembali raport yang selesai', function () {
    $f = corrFixture();
    $admin = corrUser('super-admin');

    $log = app(RaportCorrectionService::class)->reopen($admin, $f['entry'], 'Salah input nilai Hafalan.');

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi')
        ->and($log->user_id)->toBe($admin->id);
});

it('PJP kelompok dapat membuka kembali raport kelompoknya', function () {
    $f = corrFixture();

    app(RaportCorrectionService::class)->reopen(pjpKelompok($f), $f['entry'], 'Perbaikan nilai.');

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi');
});

it('PJP desa dapat membuka kembali raport dalam cakupan desanya', function () {
    $f = corrFixture();
    $desa = corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa A']);

    app(RaportCorrectionService::class)->reopen($desa, $f['entry'], 'Koreksi dari PJP desa.');

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi');
});

it('PJP desa tidak dapat membuka raport dari desa lain', function () {
    $f = corrFixture();
    $other = corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']);

    expect(fn () => app(RaportCorrectionService::class)->reopen($other, $f['entry'], 'Mencoba.'))
        ->toThrow(AuthorizationException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('PJP kelompok tidak dapat membuka raport dari kelompok lain', function () {
    $f = corrFixture();

    expect(fn () => app(RaportCorrectionService::class)->reopen(pjpKelompok($f, 'k2'), $f['entry'], 'Mencoba.'))
        ->toThrow(AuthorizationException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('admin bidang (termasuk Kurikulum) tidak otomatis dapat membuka kembali raport', function () {
    $f = corrFixture();
    $kurikulum = corrUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);

    expect(fn () => app(RaportCorrectionService::class)->reopen($kurikulum, $f['entry'], 'Mencoba.'))
        ->toThrow(AuthorizationException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('pengguna tanpa role yang relevan ditolak', function () {
    $f = corrFixture();
    $user = \App\Models\User::factory()->create(['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);

    expect(fn () => app(RaportCorrectionService::class)->reopen($user, $f['entry'], 'Mencoba.'))
        ->toThrow(AuthorizationException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai');
});

// ─── Alasan koreksi ─────────────────────────────────────────────────────

it('alasan koreksi wajib diisi', function () {
    $f = corrFixture();

    expect(fn () => app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], ''))
        ->toThrow(RaportCorrectionException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('alasan yang hanya berisi spasi, tab, atau baris baru ditolak', function () {
    $f = corrFixture();
    $admin = corrUser('super-admin');

    foreach (['   ', "\t", "\n \r\n", "  \u{00A0}  "] as $reason) {
        expect(fn () => app(RaportCorrectionService::class)->reopen($admin, $f['entry'], $reason))
            ->toThrow(RaportCorrectionException::class);
    }

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('alasan yang terlalu panjang ditolak', function () {
    $f = corrFixture();

    expect(fn () => app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], str_repeat('a', 1001)))
        ->toThrow(RaportCorrectionException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai');
});

// ─── Status ─────────────────────────────────────────────────────────────

it('raport yang belum selesai tidak dapat dibuka kembali', function () {
    $admin = corrUser('super-admin');

    foreach (['belum-diisi', 'sedang-diisi'] as $status) {
        $f = corrFixture($status);

        expect(fn () => app(RaportCorrectionService::class)->reopen($admin, $f['entry'], 'Tidak perlu.'))
            ->toThrow(RaportCorrectionException::class);

        expect($f['entry']->fresh()->status)->toBe($status);
    }

    expect(RaportAuditLog::count())->toBe(0);
});

it('pembukaan kembali mengubah status menjadi sedang-diisi tanpa mengubah nilai', function () {
    $f = corrFixture();

    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Perbaikan.');

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi')
        ->and(RaportEntryValue::where('entry_id', $f['entry']->id)->value('nilai'))->toBe('85');
});

// ─── Audit log ──────────────────────────────────────────────────────────

it('pembukaan kembali menghasilkan tepat satu audit log lengkap', function () {
    $f = corrFixture();
    $pjp = pjpKelompok($f);

    $log = app(RaportCorrectionService::class)->reopen($pjp, $f['entry'], '  Salah input nilai Hafalan.  ');

    expect(RaportAuditLog::count())->toBe(1);

    $stored = RaportAuditLog::first();

    expect($stored->raport_entry_id)->toBe($f['entry']->id)
        ->and($stored->user_id)->toBe($pjp->id)
        ->and($stored->action)->toBe('reopened')
        ->and($stored->reason)->toBe('Salah input nilai Hafalan.')   // dipangkas
        ->and($stored->old_status)->toBe('selesai')
        ->and($stored->new_status)->toBe('sedang-diisi')
        ->and($stored->created_at)->not->toBeNull()                    // diisi database
        ->and($stored->metadata['generus_id'])->toBe($f['generus']->id)
        ->and($stored->metadata['template_id'])->toBe($f['template']->id)
        ->and($log->is($stored))->toBeTrue();
});

it('kegagalan membuat audit log membatalkan perubahan status (rollback)', function () {
    $f = corrFixture();

    RaportAuditLog::creating(function () {
        throw new RuntimeException('simulasi gagal tulis audit');
    });

    expect(fn () => app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Perbaikan.'))
        ->toThrow(RuntimeException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);

    RaportAuditLog::flushEventListeners();
});

it('pembukaan kembali berulang: yang kedua ditolak dan tidak menambah audit', function () {
    $f = corrFixture();
    $admin = corrUser('super-admin');
    $service = app(RaportCorrectionService::class);

    $service->reopen($admin, $f['entry'], 'Pertama.');

    expect(fn () => $service->reopen($admin, $f['entry'], 'Kedua.'))
        ->toThrow(RaportCorrectionException::class);

    expect(RaportAuditLog::where('action', 'reopened')->count())->toBe(1)
        ->and(RaportAuditLog::first()->reason)->toBe('Pertama.');
});

it('dua permintaan bersamaan: instance basi tidak menghasilkan audit yang tidak valid', function () {
    $f = corrFixture();
    $a = corrUser('super-admin');
    $b = pjpKelompok($f);

    // Dua "tab" memegang model yang sama-sama masih berstatus selesai.
    $staleForB = RaportEntry::find($f['entry']->id);
    expect($staleForB->status)->toBe('selesai');

    app(RaportCorrectionService::class)->reopen($a, $f['entry'], 'Dari pengguna A.');

    // B bertindak dengan model basi: service harus membaca ulang baris terkunci.
    expect($staleForB->status)->toBe('selesai');
    expect(fn () => app(RaportCorrectionService::class)->reopen($b, $staleForB, 'Dari pengguna B.'))
        ->toThrow(RaportCorrectionException::class);

    $logs = RaportAuditLog::where('action', 'reopened')->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->user_id)->toBe($a->id)
        ->and($logs->first()->old_status)->toBe('selesai');
});

// ─── Penyelesaian ulang ─────────────────────────────────────────────────

it('penyelesaian ulang setelah koreksi tercatat dan terhubung ke pembukaan', function () {
    $f = corrFixture();
    $pjp = pjpKelompok($f);

    $opened = app(RaportCorrectionService::class)->reopen($pjp, $f['entry'], 'Perbaikan nilai.');

    $header = [
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ];

    app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], $header, [$f['item']->id => '90'], [], $pjp->id,
    );

    $logs = RaportAuditLog::orderBy('id')->get();

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and($logs->pluck('action')->all())->toBe(['reopened', 'completed'])
        ->and($logs[1]->user_id)->toBe($pjp->id)
        ->and($logs[1]->old_status)->toBe('sedang-diisi')
        ->and($logs[1]->new_status)->toBe('selesai')
        ->and($logs[1]->metadata['after_correction'])->toBeTrue()
        ->and($logs[1]->metadata['reopen_log_id'])->toBe($opened->id);
});

it('penyelesaian pertama tercatat tanpa penanda koreksi, dan request berulang tidak menambah audit', function () {
    $f = corrFixture('sedang-diisi');
    $pjp = pjpKelompok($f);
    $header = [
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ];
    $service = app(RaportCompletionService::class);

    $service->complete($f['entry'], $f['template'], $header, [$f['item']->id => '90'], [], $pjp->id);
    $service->complete($f['entry'], $f['template'], $header, [$f['item']->id => '90'], [], $pjp->id);

    $logs = RaportAuditLog::all();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->action)->toBe('completed')
        ->and($logs->first()->metadata['after_correction'])->toBeFalse();
});

it('gagal menulis audit penyelesaian membatalkan penyelesaian', function () {
    $f = corrFixture('sedang-diisi');
    $header = [
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ];

    RaportAuditLog::creating(fn () => throw new RuntimeException('simulasi'));

    expect(fn () => app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], $header, [$f['item']->id => '90'], [], null,
    ))->toThrow(RuntimeException::class);

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi');

    RaportAuditLog::flushEventListeners();
});
