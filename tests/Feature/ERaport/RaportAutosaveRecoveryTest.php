<?php

require_once __DIR__.'/Support/CorrectionFixtures.php';

use App\Models\RaportEntryValue;
use App\Models\RaportTemplateItem;
use Livewire\Livewire;
use Livewire\Volt\Volt;

const RECOVERY_ENTRY = 'pjp-wilayah.e-raport.entry';

/** Raport sedang diisi, header lengkap, 2 item angka. */
function recoveryOpen(): array
{
    $f = corrFixture('sedang-diisi');
    $f['entry']->update([
        'nama_guru_kelas' => 'A', 'nama_kepala_tpa' => 'B', 'nama_orang_tua_wali' => 'C',
        'tempat_tanda_tangan' => 'Kediri', 'tanggal_tanda_tangan' => '2026-12-01',
    ]);
    $f['item2'] = RaportTemplateItem::create([
        'section_id' => $f['item']->section_id, 'nama_materi' => 'Bacaan', 'tipe_nilai' => 'angka', 'sort_order' => 2,
    ]);

    $pjp = corrUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => $f['k1']->id]);
    Livewire::withQueryParams(['templateId' => $f['template']->id]);

    $f['c'] = Volt::actingAs($pjp)->test(RECOVERY_ENTRY, ['generusId' => $f['generus']->id]);

    return $f;
}

it('setelah gagal menyimpan, nilai yang benar tersimpan otomatis dan status kembali Tersimpan', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set("values.{$f['item']->id}", '50')
        ->assertSet('saveStatus', 'failed');

    $c->set("values.{$f['item']->id}", '88')
        ->assertSet('saveStatus', 'saved')
        ->assertSet('saveMessage', '');

    expect(RaportEntryValue::where('template_item_id', $f['item']->id)->value('nilai'))->toBe('88');
});

it('status tidak kembali Tersimpan selama masih ada item lain yang gagal', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set("values.{$f['item']->id}", '50')->assertSet('saveStatus', 'failed');

    // Item lain berhasil disimpan, tetapi item pertama masih bernilai tidak valid.
    $c->set("values.{$f['item2']->id}", '90')->assertSet('saveStatus', 'failed');
    expect(RaportEntryValue::where('template_item_id', $f['item']->id)->value('nilai'))->toBe('85'); // nilai lama utuh

    // Setelah item pertama diperbaiki, barulah status kembali Tersimpan.
    $c->set("values.{$f['item']->id}", '77')->assertSet('saveStatus', 'saved');
});

it('mengosongkan nilai yang gagal juga memulihkan status', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set("values.{$f['item']->id}", '50')->assertSet('saveStatus', 'failed');
    $c->set("values.{$f['item']->id}", '')->assertSet('saveStatus', 'saved');
});

it('kegagalan header (tanggal tidak valid) pulih setelah diperbaiki', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set('tanggal_tanda_tangan', 'bukan-tanggal')->assertSet('saveStatus', 'failed');
    $c->set('tanggal_tanda_tangan', '2026-12-02')->assertSet('saveStatus', 'saved');

    expect($f['entry']->fresh()->tanggal_tanda_tangan->format('Y-m-d'))->toBe('2026-12-02');
});

it('tombol Selesaikan Pengisian aktif kembali setelah nilai diperbaiki, tanpa klik Coba lagi', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set("values.{$f['item']->id}", '50')->set("values.{$f['item2']->id}", '90');
    expect($c->instance()->canComplete)->toBeFalse();

    $c->set("values.{$f['item']->id}", '88');

    expect($c->instance()->canComplete)->toBeTrue();
    $c->assertSet('saveStatus', 'saved');
});

it('Coba lagi (simpan penuh) memulihkan status setelah nilai diperbaiki', function () {
    $f = recoveryOpen();
    $c = $f['c'];

    $c->set("values.{$f['item']->id}", '50')->assertSet('saveStatus', 'failed');
    $c->call('save')->assertSet('saveStatus', 'failed');   // masih tidak valid

    $c->set("values.{$f['item']->id}", '88');
    $c->call('save')->assertSet('saveStatus', 'saved');
});

it('input nilai angka tersinkron saat mengetik (debounce), bukan hanya saat blur', function () {
    $f = recoveryOpen();
    $id = $f['item']->id;

    $html = $f['c']->html();

    expect($html)->toContain("wire:model.live.debounce.500ms=\"values.{$id}\"")
        ->and($html)->not->toContain("wire:model.blur=\"values.{$id}\"");
});
