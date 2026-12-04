<?php

use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use App\Models\User;
use App\Services\ERaport\RaportAccess;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

/** Buat user dengan role tertentu. */
function makeRaportUser(string $role, array $attributes = []): User
{
    Role::findOrCreate($role, 'web');

    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/**
 * Desa A: kelompok 1 & 2. Desa B: kelompok 3.
 * Satu entry milik generus di kelompok 1 (diisi oleh PJP yang sudah tidak bertugas).
 */
function authFixture(): array
{
    $creator = User::factory()->create();

    $k1 = Location::create(['name' => 'Kelompok 1', 'village' => 'Desa A', 'address' => '-']);
    $k2 = Location::create(['name' => 'Kelompok 2', 'village' => 'Desa A', 'address' => '-']);
    $k3 = Location::create(['name' => 'Kelompok 3', 'village' => 'Desa B', 'address' => '-']);

    $generus = Generus::create([
        'name' => 'Ananda', 'gender' => 'Laki-laki', 'level' => 'Caberawit', 'location_id' => $k1->id,
    ]);

    $template = RaportTemplate::create([
        'jenjang' => 'CB-A', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
        'status' => 'aktif', 'created_by' => $creator->id,
    ]);

    $entry = RaportEntry::create([
        'template_id' => $template->id, 'generus_id' => $generus->id, 'location_id' => $k1->id,
        'status' => 'selesai', 'pjp_id' => $creator->id,
    ]);

    return compact('k1', 'k2', 'k3', 'generus', 'entry');
}

// ─── Policy: view (detail / preview / PDF) ──────────────────────────────

it('mengizinkan super-admin melihat entry mana pun', function () {
    $f = authFixture();
    $user = makeRaportUser('super-admin');

    expect(Gate::forUser($user)->allows('view', $f['entry']))->toBeTrue();
});

it('mengizinkan PJP kelompok hanya untuk kelompoknya sendiri', function () {
    $f = authFixture();

    $own = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);
    $other = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k2']->id]);

    expect(Gate::forUser($own)->allows('view', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $f['entry']))->toBeFalse();
});

it('mengizinkan PJP desa untuk semua kelompok di desanya, bukan desa lain', function () {
    $f = authFixture();

    $sameVillage = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa A']);
    $otherVillage = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']);

    expect(Gate::forUser($sameVillage)->allows('view', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($otherVillage)->allows('view', $f['entry']))->toBeFalse();
});

it('tidak mensyaratkan PJP yang sama dengan pengisi untuk melihat (bukan lagi pjp_id)', function () {
    $f = authFixture();
    // entry diisi $creator; PJP kelompok lain yang bertugas sekarang tetap boleh melihat.
    $current = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);

    expect($f['entry']->pjp_id)->not->toBe($current->id)
        ->and(Gate::forUser($current)->allows('view', $f['entry']))->toBeTrue();
});

it('menolak PJP tanpa level, tanpa lokasi, atau tanpa desa yang jelas', function () {
    $f = authFixture();

    $noLevel = makeRaportUser('pjp-wilayah', ['pjp_level' => null, 'location_id' => $f['k1']->id]);
    $kelompokNoLocation = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => null]);
    $desaNoScope = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => null]);

    foreach ([$noLevel, $kelompokNoLocation, $desaNoScope] as $user) {
        expect(Gate::forUser($user)->allows('view', $f['entry']))->toBeFalse();
    }
});

it('mengizinkan admin-bidang Kurikulum melihat, dan menolak bidang lain', function () {
    $f = authFixture();

    $kurikulum = makeRaportUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);
    $bidangKurikulum = makeRaportUser('admin-bidang', ['scope_bidang' => 'Bidang Kurikulum']);
    $lain = makeRaportUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']);
    $kosong = makeRaportUser('admin-bidang', ['scope_bidang' => null]);

    expect(Gate::forUser($kurikulum)->allows('view', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($bidangKurikulum)->allows('view', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($lain)->allows('view', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($kosong)->allows('view', $f['entry']))->toBeFalse();
});

it('menolak pengguna tanpa role yang relevan', function () {
    $f = authFixture();
    $user = User::factory()->create(['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);

    expect(Gate::forUser($user)->allows('view', $f['entry']))->toBeFalse();
});

// ─── Policy: fill ───────────────────────────────────────────────────────

it('hanya PJP dalam cakupan (atau super-admin) yang boleh mengisi; admin-bidang tidak', function () {
    $f = authFixture();

    $pjp = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);
    $outside = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k3']->id]);
    $bidang = makeRaportUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);
    $super = makeRaportUser('super-admin');

    expect(Gate::forUser($pjp)->allows('fill', $f['entry']))->toBeTrue()
        ->and(Gate::forUser($outside)->allows('fill', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($bidang)->allows('fill', $f['entry']))->toBeFalse()
        ->and(Gate::forUser($super)->allows('fill', $f['entry']))->toBeTrue();
});

// ─── Akses berbasis generus (form pengisian & Full Raport) ──────────────

it('canFillGenerus dan canViewGenerus konsisten dengan cakupan', function () {
    $f = authFixture();
    $access = app(RaportAccess::class);

    $own = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);
    $otherVillage = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']);
    $noLevel = makeRaportUser('pjp-wilayah', ['pjp_level' => null]);
    $bidang = makeRaportUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);

    expect($access->canFillGenerus($own, $f['generus']))->toBeTrue()
        ->and($access->canFillGenerus($otherVillage, $f['generus']))->toBeFalse()
        ->and($access->canFillGenerus($noLevel, $f['generus']))->toBeFalse()
        ->and($access->canViewGenerus($bidang, $f['generus']))->toBeTrue()
        ->and($access->canFillGenerus($bidang, $f['generus']))->toBeFalse();
});

// ─── Endpoint HTTP: akses lintas wilayah harus 403 ──────────────────────

it('preview dan PDF menolak PJP kelompok lain (403)', function () {
    $f = authFixture();
    $outsider = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k2']->id]);

    $this->actingAs($outsider)->get(route('pjp-wilayah.e-raport.preview', $f['entry']->id))->assertForbidden();
    $this->actingAs($outsider)->get(route('pjp-wilayah.e-raport.preview.pdf', $f['entry']->id))->assertForbidden();
});

it('preview menolak PJP desa lain (403)', function () {
    $f = authFixture();
    $outsider = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => 'Desa B']);

    $this->actingAs($outsider)->get(route('pjp-wilayah.e-raport.preview', $f['entry']->id))->assertForbidden();
});

it('preview admin-bidang menolak bidang selain Kurikulum (403)', function () {
    $f = authFixture();
    $lain = makeRaportUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']);

    $this->actingAs($lain)->get(route('bidang.e-raport.entry.preview', $f['entry']->id))->assertForbidden();
});

it('Full Raport menolak PJP di luar cakupan, termasuk PJP tanpa level (403)', function () {
    $f = authFixture();

    $outsider = makeRaportUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k3']->id]);
    $noLevel = makeRaportUser('pjp-wilayah', ['pjp_level' => null]);
    $desaNoScope = makeRaportUser('pjp-wilayah', ['pjp_level' => 'desa', 'scope_bidang' => null]);

    foreach ([$outsider, $noLevel, $desaNoScope] as $user) {
        $this->actingAs($user)
            ->get(route('pjp-wilayah.e-raport.full.pdf', $f['generus']->id))
            ->assertForbidden();
    }
});
