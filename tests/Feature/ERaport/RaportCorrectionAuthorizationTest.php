<?php

require_once __DIR__.'/Support/CorrectionFixtures.php';

use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Services\ERaport\RaportCorrectionService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Livewire\Volt\Volt;

const CORR_ENTRY = 'pjp-wilayah.e-raport.entry';
const CORR_LIST = 'pjp-wilayah.e-raport.raport-list';

function corrKelompok(array $f, string $loc = 'k1'): \App\Models\User
{
    return corrUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f[$loc]->id]);
}

function corrOpenEntry(\App\Models\User $user, array $f)
{
    Livewire::withQueryParams(['templateId' => $f['template']->id]);

    return Volt::actingAs($user)->test(CORR_ENTRY, ['generusId' => $f['generus']->id]);
}

// ─── Policy / Gate ──────────────────────────────────────────────────────

it('policy reopen: super-admin dan PJP dalam cakupan saja', function () {
    $f = corrFixture();

    $super = corrUser('super-admin');
    $own = corrKelompok($f);
    $otherGroup = corrKelompok($f, 'k2');
    $desaSame = corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa A']);
    $desaOther = corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']);
    $noLevel = corrUser('pjp-wilayah', ['pjp_level' => null]);
    $kurikulum = corrUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);
    $noRole = \App\Models\User::factory()->create();

    expect(Gate::forUser($super)->allows('reopen', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($own)->allows('reopen', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($desaSame)->allows('reopen', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($otherGroup)->allows('reopen', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($desaOther)->allows('reopen', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($noLevel)->allows('reopen', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($kurikulum)->allows('reopen', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($noRole)->allows('reopen', $f['entry']))->toBeFalse();
});

it('hak melihat raport tidak sama dengan hak koreksi', function () {
    $f = corrFixture();
    $kurikulum = corrUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);

    expect(Gate::forUser($kurikulum)->allows('view', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($kurikulum)->allows('viewHistory', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($kurikulum)->allows('reopen', $f['entry']))->toBeFalse();
});

it('policy viewHistory mengikuti cakupan raport', function () {
    $f = corrFixture();

    expect(Gate::forUser(corrKelompok($f))->allows('viewHistory', $f['entry']))->toBeTrue()
        ->and(Gate::forUser(corrKelompok($f, 'k2'))->allows('viewHistory', $f['entry']))->toBeFalse()
        ->and(Gate::forUser(corrUser('admin-bidang', ['scope_bidang' => 'Sarana']))->allows('viewHistory', $f['entry']))->toBeFalse()
        ->and(Gate::forUser(corrUser('super-admin'))->allows('viewHistory', $f['entry']))->toBeTrue();
});

// ─── Livewire: halaman entry ────────────────────────────────────────────

it('PJP yang berwenang membuka kembali raport lewat halaman entry dengan alasan', function () {
    $f = corrFixture();
    $pjp = corrKelompok($f);

    $component = corrOpenEntry($pjp, $f)
        ->assertSet('isLocked', true)
        ->call('requestUnlock')
        ->set('reopenReason', 'Salah input nilai Hafalan.')
        ->call('unlockForEdit')
        ->assertSet('isLocked', false);

    $log = RaportAuditLog::first();

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi')
        ->and(RaportAuditLog::count())->toBe(1)
        ->and($log->user_id)->toBe($pjp->id)       // dari pengguna terautentikasi
        ->and($log->reason)->toBe('Salah input nilai Hafalan.');
});

it('halaman entry menolak pembukaan tanpa alasan atau dengan alasan spasi', function () {
    $f = corrFixture();

    foreach (['', '     '] as $reason) {
        corrOpenEntry(corrKelompok($f), $f)
            ->set('reopenReason', $reason)
            ->call('unlockForEdit')
            ->assertHasErrors(['reopenReason'])
            ->assertSet('isLocked', true);
    }

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('pemanggilan langsung unlockForEdit/requestUnlock tidak dapat melewati otorisasi', function () {
    $f = corrFixture();
    $legit = corrKelompok($f);
    $intruders = [
        corrKelompok($f, 'k2'),
        corrUser('admin-bidang', ['scope_bidang' => 'Kurikulum']),
        corrUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']),
    ];

    foreach ($intruders as $intruder) {
        // Komponen termuat oleh PJP berwenang; sesi lalu berganti pengguna.
        $component = corrOpenEntry($legit, $f);
        $this->actingAs($intruder);
        $component->set('reopenReason', 'Mencoba melewati otorisasi.')->call('unlockForEdit')->assertForbidden();

        $component = corrOpenEntry($legit, $f);
        $this->actingAs($intruder);
        $component->call('requestUnlock')->assertForbidden();
    }

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('halaman entry menangani raport yang sudah dibuka pengguna lain', function () {
    $f = corrFixture();
    $pjp = corrKelompok($f);

    $component = corrOpenEntry($pjp, $f)->set('reopenReason', 'Dari tab A.');

    // Pengguna lain membuka lebih dulu.
    app(RaportCorrectionService::class)->reopen(corrUser('super-admin'), $f['entry'], 'Dari pengguna lain.');

    $component->call('unlockForEdit')->assertDispatched('notify-error');

    expect(RaportAuditLog::where('action', 'reopened')->count())->toBe(1)
        ->and(RaportAuditLog::first()->reason)->toBe('Dari pengguna lain.');
});

it('tombol Edit / Koreksi tampil untuk pengguna berwenang pada raport selesai', function () {
    $f = corrFixture();

    corrOpenEntry(corrKelompok($f), $f)->assertSee('Edit / Koreksi');
});

// ─── Livewire: daftar raport (jalur kedua) ──────────────────────────────

it('daftar raport: pembukaan memerlukan alasan dan melewati service (audit tercatat)', function () {
    $f = corrFixture();
    $pjp = corrKelompok($f);

    Volt::actingAs($pjp)->test(CORR_LIST)
        ->call('confirmUnlockEntry', $f['entry']->id)
        ->set('unlockReason', '   ')
        ->call('unlockAndEdit')
        ->assertHasErrors(['unlockReason']);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);

    Volt::actingAs($pjp)->test(CORR_LIST)
        ->call('confirmUnlockEntry', $f['entry']->id)
        ->set('unlockReason', 'Koreksi dari daftar.')
        ->call('unlockAndEdit')
        ->assertRedirect();

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi')
        ->and(RaportAuditLog::first()->reason)->toBe('Koreksi dari daftar.')
        ->and(RaportAuditLog::first()->user_id)->toBe($pjp->id);
});

it('daftar raport: pemanggilan langsung oleh pengguna di luar cakupan ditolak', function () {
    $f = corrFixture();
    $legit = corrKelompok($f);
    $intruder = corrKelompok($f, 'k2');

    $component = Volt::actingAs($legit)->test(CORR_LIST)->call('confirmUnlockEntry', $f['entry']->id);
    $this->actingAs($intruder);
    $component->set('unlockReason', 'Mencoba.')->call('unlockAndEdit')->assertForbidden();

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

// ─── Tidak ada jalur lain tanpa audit ───────────────────────────────────

it('tidak ada kode aplikasi di luar service yang mengubah status entry menjadi sedang-diisi secara langsung', function () {
    $roots = [app_path(), resource_path('views'), base_path('routes')];
    $offenders = [];

    foreach ($roots as $root) {
        foreach (File::allFiles($root) as $file) {
            if (! in_array($file->getExtension(), ['php'], true)) {
                continue;
            }

            $path = str_replace('\\', '/', $file->getPathname());

            // Service E-Raport adalah satu-satunya tempat yang sah mengubah status.
            if (str_contains($path, 'app/Services/ERaport/')) {
                continue;
            }

            $code = file_get_contents($file->getPathname());

            if (preg_match("/update\(\s*\[\s*'status'\s*=>\s*'sedang-diisi'\s*\]\s*\)/", $code)
                && (str_contains($code, 'RaportEntry') || str_contains($path, 'e-raport'))
                && ! str_contains($path, 'template-management')) {
                $offenders[] = $path;
            }
        }
    }

    expect($offenders)->toBe([]);
});
