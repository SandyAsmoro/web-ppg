<?php

require_once __DIR__.'/Support/AcademicFixtures.php';

use App\Models\Generus;
use App\Models\RaportEntry;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

const PERIOD_LIST = 'pjp-wilayah.e-raport.raport-list';

/** Dua entry selesai untuk satu generus di dua periode: Semester 1 (lama) dan Semester 2 (baru). */
function twoPeriodEntries(): array
{
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = $year->periods()->where('semester', 1)->first();
    $s2 = $year->periods()->where('semester', 2)->first();
    $setup = acadSetup();

    $e1 = acadEntry(acadTemplate($admin, ['semester' => 1]), $setup['generus'], 'selesai', $s1->id);
    $e2 = acadEntry(acadTemplate($admin, ['semester' => 2]), $setup['generus'], 'selesai', $s2->id);

    // Entry Semester 1 sengaja dibuat "lebih baru" menurut created_at agar latest() menyesatkan.
    DB::table('raport_entries')->where('id', $e1->id)->update(['created_at' => now()->addDay()]);
    DB::table('raport_entries')->where('id', $e2->id)->update(['created_at' => now()->subDay()]);

    return compact('admin', 'year', 's1', 's2', 'setup', 'e1', 'e2');
}

// ─── Pemilihan raport untuk Full Raport ─────────────────────────────────

it('Full Raport memilih raport periode aktif, bukan yang created_at terbaru', function () {
    $t = twoPeriodEntries();
    acadService()->activateYear($t['admin'], $t['year']);
    acadService()->activatePeriod($t['admin'], $t['s2']);

    $picked = acadService()->entryForFullRaport($t['setup']['generus']);

    expect($picked->id)->toBe($t['e2']->id);
});

it('Full Raport dapat diminta untuk periode tertentu tanpa tertukar', function () {
    $t = twoPeriodEntries();

    expect(acadService()->entryForFullRaport($t['setup']['generus'], $t['s1']->id)->id)->toBe($t['e1']->id)
        ->and(acadService()->entryForFullRaport($t['setup']['generus'], $t['s2']->id)->id)->toBe($t['e2']->id);
});

it('tanpa periode aktif, Full Raport memilih periode terbaru berdasarkan tanggal periode', function () {
    $t = twoPeriodEntries();   // tidak ada yang aktif

    expect(acadService()->entryForFullRaport($t['setup']['generus'])->id)->toBe($t['e2']->id);
});

it('Full Raport tidak menampilkan raport dari periode lain atau yang belum selesai', function () {
    $t = twoPeriodEntries();
    $t['e2']->update(['status' => 'sedang-diisi']);

    expect(acadService()->entryForFullRaport($t['setup']['generus'], $t['s2']->id))->toBeNull()
        ->and(acadService()->entryForFullRaport($t['setup']['generus'], $t['s1']->id)->id)->toBe($t['e1']->id);
});

it('raport lama tanpa periode hanya menjadi cadangan terakhir', function () {
    $admin = acadAdmin();
    $setup = acadSetup();
    $legacy = acadEntry(acadTemplate($admin, ['tahun_ajaran' => '2019/2020']), $setup['generus'], 'selesai', null);

    expect(acadService()->entryForFullRaport($setup['generus'])->id)->toBe($legacy->id);

    $year = acadYear($admin);
    $s1 = $year->periods()->where('semester', 1)->first();
    $modern = acadEntry(acadTemplate($admin, ['jenjang' => 'CB-B']), $setup['generus'], 'selesai', $s1->id);

    expect(acadService()->entryForFullRaport($setup['generus'])->id)->toBe($modern->id);
});

it('Full Raport menolak periode yang tidak ada dan tetap menjaga otorisasi', function () {
    $t = twoPeriodEntries();
    $outsider = acadUser('pjp-wilayah', ['pjp_level' => 'kelompok', 'location_id' => \App\Models\Location::create(['name' => 'Lain', 'village' => 'Desa Z', 'address' => '-'])->id]);

    $this->actingAs($outsider)
        ->get(route('pjp-wilayah.e-raport.full.pdf', ['generusId' => $t['setup']['generus']->id, 'periode' => $t['s1']->id]))
        ->assertForbidden();

    $this->actingAs($t['setup']['pjp'])
        ->get(route('pjp-wilayah.e-raport.full.pdf', ['generusId' => $t['setup']['generus']->id, 'periode' => 999999]))
        ->assertNotFound();
});

// ─── Daftar raport ──────────────────────────────────────────────────────

it('daftar raport secara bawaan menyaring template sesuai periode aktif', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $setup = acadSetup();

    $odd = acadTemplate($admin, ['semester' => 1]);
    $even = acadTemplate($admin, ['semester' => 2]);
    $lastYear = acadTemplate($admin, ['semester' => 1, 'tahun_ajaran' => '2025/2026', 'jenjang' => 'CB-B']);

    $component = Volt::actingAs($setup['pjp'])->test(PERIOD_LIST)->assertSet('periodFilter', (string) $s1->id);

    expect($component->instance()->activeTemplates->pluck('id')->all())->toBe([$odd->id]);
});

it('daftar raport dapat difilter ke periode lain, semua periode, atau data lama', function () {
    $admin = acadAdmin();
    $year = acadYear($admin);
    $s1 = acadActivate($admin, $year, 1);
    $s2 = $year->periods()->where('semester', 2)->first();
    $setup = acadSetup();

    $odd = acadTemplate($admin, ['semester' => 1]);
    $even = acadTemplate($admin, ['semester' => 2, 'jenjang' => 'CB-B']);
    $legacy = acadTemplate($admin, ['semester' => 1, 'tahun_ajaran' => '2019/2020', 'jenjang' => 'CB-C']);

    $component = Volt::actingAs($setup['pjp'])->test(PERIOD_LIST);

    $ids = fn () => $component->instance()->activeTemplates->pluck('id')->sort()->values()->all();

    $component->set('periodFilter', (string) $s2->id);
    expect($ids())->toBe([$even->id]);

    $component->set('periodFilter', 'legacy');
    expect($ids())->toBe([$legacy->id]);

    $component->set('periodFilter', '');
    expect($ids())->toBe(collect([$odd->id, $even->id, $legacy->id])->sort()->values()->all());
});

it('daftar raport tanpa banner peringatan tetap menolak memulai raport baru tanpa periode aktif', function () {
    $admin = acadAdmin();
    $setup = acadSetup();
    $template = acadTemplate($admin);

    // Banner "Belum ada periode akademik aktif" sengaja dihilangkan dari
    // tampilan (atas permintaan pengguna); penolakan tetap ditegakkan backend.
    Volt::actingAs($setup['pjp'])->test(PERIOD_LIST)
        ->assertDontSee('Belum ada periode akademik aktif')
        ->set('selectedTemplateId', $template->id)
        ->call('startFilling', $setup['generus']->id)
        ->assertNoRedirect()
        ->assertDispatched('notify');
});

it('memulai raport dengan periode aktif tetap mengarahkan ke halaman entry', function () {
    $admin = acadAdmin();
    acadActivate($admin, acadYear($admin), 1);
    $setup = acadSetup();
    $template = acadTemplate($admin, ['semester' => 1]);

    Volt::actingAs($setup['pjp'])->test(PERIOD_LIST)
        ->set('selectedTemplateId', $template->id)
        ->call('startFilling', $setup['generus']->id)
        ->assertRedirect();
});

// ─── Konteks periode pada dokumen raport ────────────────────────────────

it('PDF raport menampilkan konteks periode akademik yang benar', function () {
    $t = twoPeriodEntries();
    $entry = RaportEntry::with(['template', 'academicPeriod.academicYear'])->find($t['e2']->id);

    $html = view('pjp-wilayah.e-raport.raport-pdf', [
        'entry' => $entry,
        'generus' => $t['setup']['generus'],
        'template' => $entry->template,
        'sections' => $entry->template->sections()->with('items')->orderBy('sort_order')->get(),
        'logoPath' => '',
    ])->render();

    expect($html)->toContain('Periode Akademik')
        ->and($html)->toContain('Semester 2')
        ->and($html)->toContain('2026/2027');
});

it('PDF raport lama tanpa periode tetap dapat dirender tanpa baris periode akademik', function () {
    $admin = acadAdmin();
    $setup = acadSetup();
    $entry = acadEntry(acadTemplate($admin, ['tahun_ajaran' => '2019/2020']), $setup['generus'], 'selesai', null);
    $entry->load(['template', 'academicPeriod.academicYear']);

    $html = view('pjp-wilayah.e-raport.raport-pdf', [
        'entry' => $entry, 'generus' => $setup['generus'], 'template' => $entry->template,
        'sections' => $entry->template->sections()->with('items')->orderBy('sort_order')->get(), 'logoPath' => '',
    ])->render();

    expect($html)->not->toContain('Periode Akademik')->and($html)->toContain('2019/2020');
});
