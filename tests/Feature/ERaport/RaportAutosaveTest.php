<?php

require_once __DIR__.'/Support/ActivePeriodFixture.php';

use App\Exceptions\ERaport\RaportException;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use App\Models\User;
use App\Services\ERaport\RaportEntryService;

/** 1 template (item angka + item huruf), 1 entry. Kolom `section` adalah enum. */
function autosaveFixture(string $status = 'belum-diisi'): array
{
    $pjp = User::factory()->create();
    $location = Location::create(['name' => 'Kelompok A', 'village' => 'Desa A', 'address' => '-']);
    $generus = Generus::create([
        'name' => 'Ananda', 'gender' => 'Laki-laki', 'level' => 'Caberawit', 'location_id' => $location->id,
    ]);

    $template = RaportTemplate::create([
        'jenjang' => 'CB-A', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
        'status' => 'aktif', 'created_by' => $pjp->id,
    ]);
    $sA = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'alim-faqih', 'sort_order' => 1]);
    $sB = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'akhlaqul-karimah', 'sort_order' => 2]);
    $angka = RaportTemplateItem::create(['section_id' => $sA->id, 'nama_materi' => 'Hafalan', 'tipe_nilai' => 'angka', 'sort_order' => 1]);
    $huruf = RaportTemplateItem::create(['section_id' => $sB->id, 'nama_materi' => 'Akhlak', 'tipe_nilai' => 'huruf', 'sort_order' => 2]);

    $period = activePeriodForTemplate($template);

    $entry = RaportEntry::create([
        'template_id' => $template->id, 'generus_id' => $generus->id, 'location_id' => $location->id,
        'status' => $status, 'pjp_id' => $pjp->id, 'academic_period_id' => $period->id,
    ]);

    return compact('pjp', 'template', 'entry', 'angka', 'huruf', 'location');
}

it('autosave item hanya menulis baris item yang berubah', function () {
    $f = autosaveFixture();
    $service = app(RaportEntryService::class);

    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '85']);

    expect(RaportEntryValue::count())->toBe(1)
        ->and(RaportEntryValue::where('template_item_id', $f['angka']->id)->value('nilai'))->toBe('85')
        ->and($f['entry']->fresh()->status)->toBe('sedang-diisi');

    // Item lain tidak tersentuh saat item pertama diubah lagi.
    $service->saveItem($f['entry'], $f['template'], $f['huruf']->id, ['nilai' => 'B']);
    $before = RaportEntryValue::where('template_item_id', $f['huruf']->id)->first()->updated_at;

    $this->travel(5)->seconds();
    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '90']);

    expect(RaportEntryValue::where('template_item_id', $f['angka']->id)->value('nilai'))->toBe('90')
        ->and(RaportEntryValue::where('template_item_id', $f['huruf']->id)->first()->updated_at->equalTo($before))->toBeTrue();
});

it('autosave capaian tidak mengubah nilai yang sudah ada', function () {
    $f = autosaveFixture();
    $service = app(RaportEntryService::class);

    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '80']);
    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['capaian_target' => 'Ananda mampu menghafal']);

    $row = RaportEntryValue::where('template_item_id', $f['angka']->id)->first();

    expect($row->nilai)->toBe('80')
        ->and($row->capaian_target)->toBe('Ananda mampu menghafal');
});

it('autosave menolak nilai di luar rentang dan tidak menyimpannya', function () {
    $f = autosaveFixture();
    $service = app(RaportEntryService::class);

    expect(fn () => $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '50']))
        ->toThrow(RaportException::class);
    expect(fn () => $service->saveItem($f['entry'], $f['template'], $f['huruf']->id, ['nilai' => 'Z']))
        ->toThrow(RaportException::class);

    expect(RaportEntryValue::count())->toBe(0)
        ->and($f['entry']->fresh()->status)->toBe('belum-diisi');
});

it('autosave dengan nilai kosong mengosongkan nilai (bukan menyimpan string kosong)', function () {
    $f = autosaveFixture();
    $service = app(RaportEntryService::class);

    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '80']);
    $service->saveItem($f['entry'], $f['template'], $f['angka']->id, ['nilai' => '']);

    expect(RaportEntryValue::where('template_item_id', $f['angka']->id)->value('nilai'))->toBeNull();
});

it('autosave ditolak pada raport yang sudah selesai (mis. diselesaikan dari tab lain)', function () {
    $f = autosaveFixture('selesai');

    expect(fn () => app(RaportEntryService::class)->saveItem(
        $f['entry'], $f['template'], $f['angka']->id, ['nilai' => '90'],
    ))->toThrow(RaportException::class);

    expect(RaportEntryValue::count())->toBe(0)
        ->and($f['entry']->fresh()->status)->toBe('selesai');
});

it('autosave menolak item yang bukan milik template entry', function () {
    $f = autosaveFixture();

    $other = RaportTemplate::create([
        'jenjang' => 'CB-B', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
        'status' => 'aktif', 'created_by' => $f['pjp']->id,
    ]);
    $section = RaportTemplateSection::create(['template_id' => $other->id, 'section' => 'alim-faqih', 'sort_order' => 1]);
    $foreign = RaportTemplateItem::create(['section_id' => $section->id, 'nama_materi' => 'Lain', 'tipe_nilai' => 'angka', 'sort_order' => 1]);

    expect(fn () => app(RaportEntryService::class)->saveItem(
        $f['entry'], $f['template'], $foreign->id, ['nilai' => '90'],
    ))->toThrow(RaportException::class);

    expect(RaportEntryValue::count())->toBe(0);
});

it('autosave header menyimpan field dan mengubah string kosong menjadi null', function () {
    $f = autosaveFixture();

    app(RaportEntryService::class)->saveHeader($f['entry'], [
        'nama_guru_kelas' => 'Ustadz A',
        'nama_kepala_tpa' => '',
        'tanggal_tanda_tangan' => '2026-12-01',
        'catatan_guru' => 'Perlu bimbingan membaca.',
    ]);

    $entry = $f['entry']->fresh();

    expect($entry->nama_guru_kelas)->toBe('Ustadz A')
        ->and($entry->nama_kepala_tpa)->toBeNull()
        ->and($entry->tanggal_tanda_tangan->format('Y-m-d'))->toBe('2026-12-01')
        ->and($entry->catatan_guru)->toBe('Perlu bimbingan membaca.')
        ->and($entry->status)->toBe('sedang-diisi');
});

it('autosave header ditolak pada raport yang sudah selesai', function () {
    $f = autosaveFixture('selesai');

    expect(fn () => app(RaportEntryService::class)->saveHeader($f['entry'], ['nama_guru_kelas' => 'X']))
        ->toThrow(RaportException::class);

    expect($f['entry']->fresh()->nama_guru_kelas)->toBeNull();
});
