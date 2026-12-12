<?php

require_once __DIR__.'/Support/ActivePeriodFixture.php';

use App\Exceptions\ERaport\RaportException;
use App\Exceptions\ERaport\RaportIncompleteException;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use App\Models\User;
use App\Services\ERaport\RaportCompletionService;
use App\Services\ERaport\RaportEntryService;

/**
 * Menyiapkan 1 template (1 item angka + 1 item huruf), 1 generus, 1 entry.
 */
function raportFixture(string $status = 'belum-diisi'): array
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
    $section = RaportTemplateSection::create([
        'template_id' => $template->id,
        'section' => 'alim-faqih',
        'sort_order' => 1,
    ]);
    // $section = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'Umum', 'sort_order' => 1]);
    $angka = RaportTemplateItem::create(['section_id' => $section->id, 'nama_materi' => 'Hafalan', 'tipe_nilai' => 'angka', 'sort_order' => 1]);
    $huruf = RaportTemplateItem::create(['section_id' => $section->id, 'nama_materi' => 'Akhlak', 'tipe_nilai' => 'huruf', 'sort_order' => 2]);

    $period = activePeriodForTemplate($template);

    $entry = RaportEntry::create([
        'template_id' => $template->id, 'generus_id' => $generus->id, 'location_id' => $location->id,
        'status' => $status, 'pjp_id' => $pjp->id, 'academic_period_id' => $period->id,
    ]);

    return compact('pjp', 'template', 'entry', 'angka', 'huruf');
}

function validHeader(): array
{
    return [
        'nama_guru_kelas' => 'Ustadz A',
        'nama_kepala_tpa' => 'Ustadz B',
        'nama_orang_tua_wali' => 'Bapak C',
        'tempat_tanda_tangan' => 'Kediri',
        'tanggal_tanda_tangan' => '2026-12-01',
        'catatan_guru' => null,
    ];
}

it('menyimpan draf dan mengubah status menjadi sedang-diisi', function () {
    $f = raportFixture();

    app(RaportEntryService::class)->saveDraft(
        $f['entry'], $f['template'], ['nama_guru_kelas' => 'Ustadz A'],
        [$f['angka']->id => '85'], [],
    );

    expect($f['entry']->fresh()->status)->toBe('sedang-diisi')
        ->and(RaportEntryValue::where('entry_id', $f['entry']->id)->count())->toBe(1);
});

it('menolak nilai di luar rentang dan tidak menyimpan apa pun', function () {
    $f = raportFixture();

    expect(fn () => app(RaportEntryService::class)->saveDraft(
        $f['entry'], $f['template'], [],
        [$f['angka']->id => '50', $f['huruf']->id => 'A'], [],
    ))->toThrow(RaportException::class);

    expect(RaportEntryValue::count())->toBe(0)
        ->and($f['entry']->fresh()->status)->toBe('belum-diisi');
});

it('menolak penyimpanan draf pada raport yang sudah selesai', function () {
    $f = raportFixture('selesai');

    expect(fn () => app(RaportEntryService::class)->saveDraft(
        $f['entry'], $f['template'], [], [$f['angka']->id => '90'], [],
    ))->toThrow(RaportException::class);

    expect($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportEntryValue::count())->toBe(0);
});

it('menyelesaikan raport: nilai tersimpan dan status selesai dalam satu langkah', function () {
    $f = raportFixture();

    $done = app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], validHeader(),
        [$f['angka']->id => '90', $f['huruf']->id => 'B'], [], $f['pjp']->id,
    );

    expect($done)->toBeTrue()
        ->and($f['entry']->fresh()->status)->toBe('selesai')
        ->and(RaportEntryValue::where('entry_id', $f['entry']->id)->count())->toBe(2);
});

it('tidak menyelesaikan raport yang belum lengkap dan status tetap', function () {
    $f = raportFixture();

    expect(fn () => app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], validHeader(),
        [$f['angka']->id => '90'], [], $f['pjp']->id, // item huruf kosong
    ))->toThrow(RaportIncompleteException::class);

    expect($f['entry']->fresh()->status)->toBe('belum-diisi')
        ->and(RaportEntryValue::count())->toBe(0);
});

it('menolak penyelesaian jika header wajib kosong', function () {
    $f = raportFixture();
    $header = array_merge(validHeader(), ['tempat_tanda_tangan' => '']);

    expect(fn () => app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], $header,
        [$f['angka']->id => '90', $f['huruf']->id => 'B'], [], $f['pjp']->id,
    ))->toThrow(RaportIncompleteException::class);

    expect($f['entry']->fresh()->status)->not->toBe('selesai');
});

it('rollback penuh jika penyimpanan gagal di tengah transaksi', function () {
    $f = raportFixture();

    // Simulasikan kegagalan DB saat menulis nilai kedua.
    $inserts = 0;
    RaportEntryValue::creating(function () use (&$inserts) {
        if (++$inserts === 2) {
            throw new RuntimeException('simulasi gagal tulis');
        }
    });

    expect(fn () => app(RaportCompletionService::class)->complete(
        $f['entry'], $f['template'], validHeader(),
        [$f['angka']->id => '90', $f['huruf']->id => 'B'], [], $f['pjp']->id,
    ))->toThrow(RuntimeException::class);

    expect($f['entry']->fresh()->status)->toBe('belum-diisi')
        ->and(RaportEntryValue::count())->toBe(0);

    RaportEntryValue::flushEventListeners();
});

it('idempoten: penyelesaian berulang tidak mengubah apa pun dan tidak error', function () {
    $f = raportFixture();
    $values = [$f['angka']->id => '90', $f['huruf']->id => 'B'];
    $service = app(RaportCompletionService::class);

    expect($service->complete($f['entry'], $f['template'], validHeader(), $values, [], $f['pjp']->id))->toBeTrue();

    $updatedAt = $f['entry']->fresh()->updated_at;

    // Request kedua membawa nilai berbeda: harus diabaikan karena sudah selesai.
    $second = $service->complete(
        $f['entry'], $f['template'], validHeader(),
        [$f['angka']->id => '70', $f['huruf']->id => 'D'], [], $f['pjp']->id,
    );

    expect($second)->toBeFalse()
        ->and(RaportEntryValue::where('template_item_id', $f['angka']->id)->value('nilai'))->toBe('90')
        ->and($f['entry']->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

it('menolak jika template tidak sesuai dengan entry', function () {
    $f = raportFixture();
    $other = RaportTemplate::create([
        'jenjang' => 'CB-B', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
        'status' => 'aktif', 'created_by' => $f['pjp']->id,
    ]);

    expect(fn () => app(RaportEntryService::class)->saveDraft($f['entry'], $other, [], [], []))
        ->toThrow(RaportException::class);
});
