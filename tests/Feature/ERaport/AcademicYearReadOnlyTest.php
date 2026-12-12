<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Services\ERaport\AcademicCalendarService;
use App\Services\ERaport\RaportCompletionService;
use App\Services\ERaport\RaportCorrectionService;
use App\Services\ERaport\RaportEntryService;

/** Entry 'sedang-diisi' terikat periode AKTIF (tahun ajaran aktif). */
function readonlySetupActive(): array
{
    $admin = acadAdmin();
    $year = acadYear($admin, '2026/2027');
    $period = acadActivate($admin, $year, 1);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['tahun_ajaran' => '2026/2027', 'semester' => 1]);
    $entry = acadEntry($template, $setup['generus'], 'sedang-diisi', $period->id);
    RaportEntryValue::create(['entry_id' => $entry->id, 'template_item_id' => $template->getAllItems()->first()->id, 'nilai' => '80']);

    return compact('admin', 'year', 'period', 'setup', 'template', 'entry');
}

/** Sama seperti di atas, tapi tahun ajarannya sudah DITUTUP (nonaktif). */
function readonlySetupInactive(string $status = 'sedang-diisi'): array
{
    $f = readonlySetupActive();
    $f['entry']->update(['status' => $status]);

    // Tutup paksa: skenario realistis di mana raport belum selesai saat
    // tahun ajaran/periodenya ditutup (closePeriod biasa akan menolak
    // selama masih ada raport yang belum selesai).
    acadService()->forceClosePeriod($f['admin'], $f['period'], 'Ditutup untuk pengujian.');
    acadService()->forceCloseYear($f['admin'], $f['year']->fresh(), 'Ditutup untuk pengujian.');

    return $f;
}

/** Entry legacy: tidak punya academic_period_id sama sekali. */
function readonlySetupLegacy(string $status = 'sedang-diisi'): array
{
    $admin = acadAdmin();
    $setup = acadSetup();
    $template = acadTemplate($admin, ['tahun_ajaran' => '2019/2020']);
    $entry = acadEntry($template, $setup['generus'], $status, null);
    RaportEntryValue::create(['entry_id' => $entry->id, 'template_item_id' => $template->getAllItems()->first()->id, 'nilai' => '80']);

    return compact('admin', 'setup', 'template', 'entry');
}

// ─── isEntryEditable / assertEntryEditable ──────────────────────────────

it('entry pada tahun ajaran aktif dapat diedit', function () {
    $f = readonlySetupActive();

    expect(acadService()->isEntryEditable($f['entry']))->toBeTrue();
    expect(fn () => acadService()->assertEntryEditable($f['entry']))->not->toThrow(AcademicCalendarException::class);
});

it('entry pada tahun ajaran yang sudah ditutup tidak dapat diedit', function () {
    $f = readonlySetupInactive();

    expect(acadService()->isEntryEditable($f['entry']))->toBeFalse();
    expect(fn () => acadService()->assertEntryEditable($f['entry']))->toThrow(AcademicCalendarException::class);
});

it('entry legacy tanpa academic_period_id dianggap tidak dapat diedit', function () {
    $f = readonlySetupLegacy();

    expect(acadService()->isEntryEditable($f['entry']))->toBeFalse();
});

// ─── Autosave (saveItem / saveHeader) ────────────────────────────────────

it('saveItem ditolak pada entry tahun ajaran nonaktif, nilai lama tidak berubah', function () {
    $f = readonlySetupInactive();
    $itemId = $f['template']->getAllItems()->first()->id;

    expect(fn () => app(RaportEntryService::class)->saveItem($f['entry'], $f['template'], $itemId, ['nilai' => '95']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntryValue::where('entry_id', $f['entry']->id)->value('nilai'))->toBe('80')
        ->and($f['entry']->fresh()->status)->toBe('sedang-diisi');
});

it('saveItem ditolak pada entry legacy', function () {
    $f = readonlySetupLegacy();
    $itemId = $f['template']->getAllItems()->first()->id;

    expect(fn () => app(RaportEntryService::class)->saveItem($f['entry'], $f['template'], $itemId, ['nilai' => '95']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntryValue::where('entry_id', $f['entry']->id)->value('nilai'))->toBe('80');
});

it('saveHeader ditolak pada entry tahun ajaran nonaktif', function () {
    $f = readonlySetupInactive();

    expect(fn () => app(RaportEntryService::class)->saveHeader($f['entry'], ['nama_guru_kelas' => 'Diubah']))
        ->toThrow(AcademicCalendarException::class);

    expect($f['entry']->fresh()->nama_guru_kelas)->toBeNull();
});

it('skenario kunci: tahun ajaran dinonaktifkan setelah halaman entry dibuka, autosave berikutnya ditolak', function () {
    // PJP membuka halaman saat tahun ajaran masih aktif.
    $f = readonlySetupActive();
    $itemId = $f['template']->getAllItems()->first()->id;

    // Super Admin menonaktifkan tahun ajaran SEBELUM autosave berikutnya.
    acadService()->forceClosePeriod($f['admin'], $f['period'], 'Ditutup untuk pengujian.');
    acadService()->forceCloseYear($f['admin'], $f['year']->fresh(), 'Ditutup untuk pengujian.');

    expect(fn () => app(RaportEntryService::class)->saveItem($f['entry'], $f['template'], $itemId, ['nilai' => '95']))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportEntryValue::where('entry_id', $f['entry']->id)->value('nilai'))->toBe('80')
        ->and($f['entry']->fresh()->status)->toBe('sedang-diisi');
});

// ─── Completion ───────────────────────────────────────────────────────────

it('complete() ditolak pada entry tahun ajaran nonaktif', function () {
    $f = readonlySetupInactive();
    $header = [
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ];

    expect(fn () => app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], $header, [$f['template']->getAllItems()->first()->id => '90'], [], $f['admin']->id,
    ))->toThrow(AcademicCalendarException::class);

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi');
});

it('complete() yang sudah selesai tetap idempoten (tidak error) meski tahun ajaran nonaktif', function () {
    $f = readonlySetupInactive('selesai');
    $header = [
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ];

    $result = app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], $header, [$f['template']->getAllItems()->first()->id => '90'], [], $f['admin']->id,
    );

    expect($result)->toBeFalse();
});

// ─── Correction / reopen ──────────────────────────────────────────────────

it('reopen() ditolak pada entry selesai dari tahun ajaran nonaktif', function () {
    $f = readonlySetupInactive('selesai');

    expect(fn () => app(RaportCorrectionService::class)->reopen($f['admin'], $f['entry'], 'Mencoba koreksi.'))
        ->toThrow(AcademicCalendarException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportAuditLog::count())->toBe(0);
});

it('reopen() ditolak pada entry legacy', function () {
    $f = readonlySetupLegacy('selesai');

    expect(fn () => app(RaportCorrectionService::class)->reopen($f['admin'], $f['entry'], 'Mencoba koreksi.'))
        ->toThrow(AcademicCalendarException::class);

    expect(RaportAuditLog::count())->toBe(0);
});

// ─── Hapus raport ─────────────────────────────────────────────────────────

it('PJP tidak dapat menghapus raport dari tahun ajaran nonaktif (daftar raport)', function () {
    $f = readonlySetupInactive('selesai');

    Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->call('confirmDeleteEntry', $f['entry']->id)
        ->call('deleteEntry');

    expect(RaportEntry::find($f['entry']->id))->not->toBeNull();
});

it('PJP tetap dapat menghapus raport dari tahun ajaran aktif (regresi)', function () {
    $f = readonlySetupActive();
    $f['entry']->update(['status' => 'selesai']);

    Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->call('confirmDeleteEntry', $f['entry']->id)
        ->call('deleteEntry');

    expect(RaportEntry::find($f['entry']->id))->toBeNull();
});

it('Admin Bidang tidak dapat menghapus raport dari tahun ajaran nonaktif (entry-status)', function () {
    $f = readonlySetupInactive('selesai');
    $kurikulum = acadUser('admin-bidang', ['scope_bidang' => 'Kurikulum']);

    Livewire\Volt\Volt::actingAs($kurikulum)
        ->test('admin-bidang.e-raport.entry-status')
        ->call('confirmDeleteEntry', $f['entry']->id)
        ->call('deleteEntry');

    expect(RaportEntry::find($f['entry']->id))->not->toBeNull();
});

// ─── Filter tahun ajaran pada daftar raport ──────────────────────────────

it('dropdown periode mendaftar SEMUA tahun ajaran (aktif maupun nonaktif) untuk difilter', function () {
    $f = readonlySetupInactive();   // menghasilkan 1 tahun ajaran nonaktif: 2026/2027
    $activeYear = acadYear($f['admin'], '2027/2028');
    acadActivate($f['admin'], $activeYear, 1);

    Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->assertSee('2026/2027')
        ->assertSee('Nonaktif')
        ->assertSee('2027/2028')
        ->assertSee('Aktif');
});

it('memfilter ke tahun ajaran NONAKTIF tetap menampilkan template meski template itu sendiri berstatus nonaktif', function () {
    $f = readonlySetupInactive();
    $f['template']->update(['status' => 'nonaktif']);   // template historis dinonaktifkan

    $component = Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->set('periodFilter', 'year:'.$f['year']->id);

    expect($component->instance()->activeTemplates->pluck('id')->all())->toBe([$f['template']->id]);
});

it('memfilter ke tahun ajaran AKTIF tertentu menampilkan template yang sesuai', function () {
    $f = readonlySetupActive();

    $component = Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->set('periodFilter', 'year:'.$f['year']->id);

    expect($component->instance()->activeTemplates->pluck('id')->all())->toBe([$f['template']->id]);
});

it('filter tahun ajaran tidak menampilkan data di luar cakupan wilayah PJP', function () {
    $f = readonlySetupInactive();
    $outsider = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => \App\Models\Location::create(['name' => 'Lain', 'village' => 'Desa Z', 'address' => '-'])->id]);

    // Template punya penugasan lokasi spesifik: PJP di luar lokasi itu tidak melihatnya
    // lewat relasi assignedLocations, konsisten dengan filter lain yang sudah ada.
    $f['template']->assignedLocations()->sync([$f['setup']['location']->id]);

    $component = Livewire\Volt\Volt::actingAs($outsider)
        ->test('pjp-wilayah.e-raport.raport-list')
        ->set('periodFilter', 'year:'.$f['year']->id);

    expect($component->instance()->activeTemplates->pluck('id')->all())->toBe([]);
});

it('raport yang sudah selesai tetap tampil saat difilter ke tahun ajaran nonaktif', function () {
    $f = readonlySetupInactive('selesai');

    $component = Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->set('periodFilter', 'year:'.$f['year']->id)
        ->set('selectedTemplateId', $f['template']->id);

    $row = collect($component->instance()->generusData)->firstWhere('generus.id', $f['setup']['generus']->id);

    expect($row['status'])->toBe('selesai');
});

it('data legacy (tanpa academic_period_id) tetap tertangani lewat filter "legacy" seperti sebelumnya', function () {
    $f = readonlySetupLegacy();

    $component = Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.raport-list')
        ->set('periodFilter', 'legacy');

    expect($component->instance()->activeTemplates->pluck('id')->all())->toBe([$f['template']->id]);
});

// ─── Halaman entry: read-only untuk tahun ajaran nonaktif ───────────────

it('halaman entry raport nonaktif: terkunci, tanpa tombol koreksi, dengan banner yang jelas', function () {
    $f = readonlySetupInactive('selesai');

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['setup']['generus']->id])
        ->assertSet('isLocked', true)
        ->assertSee('tahun ajaran yang sudah tidak aktif')
        ->assertDontSee('Edit / Koreksi')
        ->assertSee('80'); // nilai historis tetap tampil
});

it('halaman entry raport nonaktif yang BELUM selesai tetap read-only (bukan karena sudah selesai)', function () {
    $f = readonlySetupInactive('sedang-diisi');

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['setup']['generus']->id])
        ->assertSet('isLocked', true)
        ->assertSee('tahun ajaran yang sudah tidak aktif');
});

it('halaman entry raport legacy (tanpa periode) tetap dapat dibuka dan bersifat read-only', function () {
    $f = readonlySetupLegacy('sedang-diisi');

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['setup']['generus']->id])
        ->assertOk()
        ->assertSet('isLocked', true)
        ->assertSee('data historis');
});

it('halaman entry raport AKTIF tidak terpengaruh (regresi): tetap dapat diedit, tombol koreksi normal', function () {
    $f = readonlySetupActive();
    $f['entry']->update(['status' => 'selesai']);

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['setup']['generus']->id])
        ->assertSet('isLocked', true)
        ->assertSee('Edit / Koreksi')
        ->assertDontSee('tahun ajaran yang sudah tidak aktif');
});

it('template historis yang sudah nonaktif tidak menyebabkan raport historis gagal dibuka (bukan 422)', function () {
    $f = readonlySetupInactive('selesai');
    $f['template']->update(['status' => 'nonaktif']);

    \Livewire\Livewire::withQueryParams(['templateId' => $f['template']->id]);
    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.entry', ['generusId' => $f['setup']['generus']->id])
        ->assertOk();
});

// ─── Halaman detail: banner read-only ────────────────────────────────────

it('halaman detail raport nonaktif menampilkan banner read-only', function () {
    $f = readonlySetupInactive('selesai');

    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.detail', ['entryId' => $f['entry']->id])
        ->assertOk()
        ->assertSee('tahun ajaran yang sudah tidak aktif');
});

it('halaman detail raport aktif tidak menampilkan banner read-only (regresi)', function () {
    $f = readonlySetupActive();
    $f['entry']->update(['status' => 'selesai']);

    \Livewire\Volt\Volt::actingAs($f['setup']['pjp'])
        ->test('pjp-wilayah.e-raport.detail', ['entryId' => $f['entry']->id])
        ->assertOk()
        ->assertDontSee('tahun ajaran yang sudah tidak aktif');
});
