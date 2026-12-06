<?php

require_once __DIR__.'/Support/CorrectionFixtures.php';

use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Services\ERaport\RaportCorrectionService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

function auditKelompok(array $f, string $loc = 'k1', array $extra = []): \App\Models\User
{
    return corrUser('pjp-wilayah', array_merge(['pjp_level' => 'kelompok', 'location_id' => $f[$loc]->id], $extra));
}

/** Render komponen riwayat sebagai pengguna tertentu; mengembalikan HTML. */
function auditHistoryHtml($test, \App\Models\User $viewer, RaportEntry $entry): string
{
    $test->actingAs($viewer);

    return Blade::render('<x-raport-audit-history :entry="$entry" />', ['entry' => $entry]);
}

it('audit log mencatat user terautentikasi, alasan, status, dan waktu dari database', function () {
    $f = corrFixture();
    $pjp = auditKelompok($f, 'k1', ['name' => 'PJP Kelompok Satu']);

    app(RaportCorrectionService::class)->reopen($pjp, $f['entry'], 'Perbaikan nilai.');

    $log = RaportAuditLog::first();

    expect($log->user->is($pjp))->toBeTrue()
        ->and($log->entry->is($f['entry']))->toBeTrue()
        ->and($log->action)->toBe('reopened')
        ->and($log->reason)->toBe('Perbaikan nilai.')
        ->and($log->old_status)->toBe('selesai')
        ->and($log->new_status)->toBe('sedang-diisi')
        ->and($log->created_at)->not->toBeNull()
        ->and($log->metadata['actor_name'])->toBe('PJP Kelompok Satu');
});

it('metadata hanya memuat data yang diperlukan (tanpa nilai raport atau catatan guru)', function () {
    $f = corrFixture();
    $f['entry']->update(['catatan_guru' => 'Catatan pribadi guru.', 'nama_orang_tua_wali' => 'Bapak Rahasia']);

    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Perbaikan.');

    $json = json_encode(RaportAuditLog::first()->metadata);

    expect(array_keys(RaportAuditLog::first()->metadata))->toEqualCanonicalizing(['generus_id', 'template_id', 'location_id', 'actor_name'])
        ->and($json)->not->toContain('Catatan pribadi')
        ->and($json)->not->toContain('Bapak Rahasia');
});

it('riwayat tidak dapat diubah atau dihapus melalui model aplikasi', function () {
    $f = corrFixture();
    $log = app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Perbaikan.');

    expect(fn () => $log->update(['reason' => 'Diubah']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
    expect(fn () => $log->forceDelete())->toThrow(LogicException::class);
    expect(fn () => RaportAuditLog::destroy($log->id))->toThrow(LogicException::class);

    $fresh = RaportAuditLog::first();

    expect(RaportAuditLog::count())->toBe(1)
        ->and($fresh->reason)->toBe('Perbaikan.');
});

it('tidak ada aksi Livewire untuk mengubah atau menghapus riwayat', function () {
    $f = corrFixture();
    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Perbaikan.');
    $pjp = auditKelompok($f);

    $this->expectException(\Livewire\Exceptions\MethodNotFoundException::class);

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    Volt::actingAs($pjp)->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['generus']->id])
        ->call('deleteAuditLog', RaportAuditLog::first()->id);
});

it('riwayat tampil read-only, terbaru lebih dulu, dengan alasan dan status', function () {
    $f = corrFixture();
    $pjp = auditKelompok($f, 'k1', ['name' => 'Ustadz Pengoreksi']);
    $service = app(RaportCorrectionService::class);

    $service->reopen($pjp, $f['entry'], 'Alasan pertama.');
    RaportEntry::whereKey($f['entry']->id)->update(['status' => 'selesai']);
    $service->reopen($pjp, $f['entry']->fresh(), 'Alasan kedua.');

    $html = auditHistoryHtml($this, $pjp, $f['entry']);

    expect(strpos($html, 'Alasan kedua.'))->toBeLessThan(strpos($html, 'Alasan pertama.'))   // terbaru dulu
        ->and($html)->toContain('Ustadz Pengoreksi')
        ->and($html)->toContain('Selesai')
        ->and($html)->toContain('Sedang Diisi')
        ->and($html)->not->toContain('Hapus')
        ->and($html)->not->toContain('wire:click')
        ->and($html)->not->toContain('<button')
        ->and($html)->not->toContain('<form');
});

it('riwayat ditampilkan untuk admin bidang Kurikulum dan super-admin (read-only)', function () {
    $f = corrFixture();
    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Alasan terlihat.');

    expect(auditHistoryHtml($this, corrUser('admin-bidang', ['scope_bidang' => 'Kurikulum']), $f['entry']))->toContain('Alasan terlihat.');
    expect(auditHistoryHtml($this, corrUser('super-admin'), $f['entry']))->toContain('Alasan terlihat.');
});

it('riwayat raport lain tidak dapat diakses di luar cakupan pengguna', function () {
    $f = corrFixture();
    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Alasan rahasia.');

    $outsiders = [
        auditKelompok($f, 'k2'),
        corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']),
        corrUser('pjp-wilayah', ['pjp_level' => null]),
        corrUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']),
        \App\Models\User::factory()->create(),
    ];

    foreach ($outsiders as $user) {
        expect(auditHistoryHtml($this, $user, $f['entry']))->not->toContain('Alasan rahasia.');
    }
});

it('riwayat tetap tersimpan ketika entry atau pengguna dihapus (tidak ikut terhapus)', function () {
    $f = corrFixture();
    $pjp = auditKelompok($f);

    app(RaportCorrectionService::class)->reopen($pjp, $f['entry'], 'Perbaikan.');

    DB::table('users')->where('id', $pjp->id)->delete();
    $f['entry']->delete();

    $log = RaportAuditLog::first();

    expect(RaportAuditLog::count())->toBe(1)
        ->and($log->raport_entry_id)->toBeNull()
        ->and($log->user_id)->toBeNull()
        ->and($log->reason)->toBe('Perbaikan.')
        ->and($log->metadata['generus_id'])->toBe($f['generus']->id)
        ->and($log->metadata['actor_name'])->toBe($pjp->name);
});
