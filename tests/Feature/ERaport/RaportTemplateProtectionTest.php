<?php

use App\Exceptions\ERaport\TemplateProtectedException;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use App\Models\User;
use App\Services\ERaport\RaportTemplateService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;

const TPL_COMPONENT = 'super-admin.e-raport.template-management';

function tplUser(string $role, array $attributes = []): User
{
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/** Template lengkap: 2 section, 3 item. */
function tplMake(User $creator, array $attributes = []): array
{
    $template = RaportTemplate::create(array_merge([
        'jenjang' => 'SD Kelas 1', 'semester' => 1, 'tahun_ajaran' => '2026/2027',
        'deskripsi' => 'Template uji', 'status' => 'draft', 'created_by' => $creator->id,
    ], $attributes));

    $s1 = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'alim-faqih', 'sort_order' => 0]);
    $s2 = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'akhlaqul-karimah', 'sort_order' => 1]);

    $i1 = RaportTemplateItem::create(['section_id' => $s1->id, 'nama_materi' => 'Hafalan', 'tipe_nilai' => 'angka', 'sort_order' => 1]);
    $i2 = RaportTemplateItem::create(['section_id' => $s1->id, 'nama_materi' => 'Bacaan', 'tipe_nilai' => 'angka', 'sort_order' => 2]);
    $i3 = RaportTemplateItem::create(['section_id' => $s2->id, 'nama_materi' => 'Akhlak', 'tipe_nilai' => 'huruf', 'sort_order' => 1]);

    return compact('template', 's1', 's2', 'i1', 'i2', 'i3');
}

/** Menandai template sebagai "sudah digunakan": entry + (opsional) nilai pada item. */
function tplUse(array $t, ?RaportTemplateItem $valueOn = null, string $status = 'selesai'): RaportEntry
{
    $pjp = User::factory()->create();
    $location = Location::create(['name' => 'Kelompok A', 'village' => 'Desa A', 'address' => '-']);
    $generus = Generus::create([
        'name' => 'Ananda', 'gender' => 'Laki-laki', 'level' => 'Caberawit', 'location_id' => $location->id,
    ]);

    $entry = RaportEntry::create([
        'template_id' => $t['template']->id, 'generus_id' => $generus->id, 'location_id' => $location->id,
        'status' => $status, 'pjp_id' => $pjp->id,
    ]);

    if ($valueOn) {
        RaportEntryValue::create([
            'entry_id' => $entry->id, 'template_item_id' => $valueOn->id,
            'nilai' => '85', 'capaian_target' => 'Ananda mampu',
        ]);
    }

    return $entry;
}

function tplSnapshot(RaportTemplate $template): array
{
    return [
        'template' => $template->fresh()->only(['jenjang', 'semester', 'tahun_ajaran', 'deskripsi', 'status']),
        'sections' => RaportTemplateSection::where('template_id', $template->id)->orderBy('id')->get(['id', 'section', 'sort_order'])->toArray(),
        'items' => RaportTemplateItem::whereIn('section_id', RaportTemplateSection::where('template_id', $template->id)->select('id'))
            ->orderBy('id')->get(['id', 'section_id', 'nama_materi', 'tipe_nilai', 'sort_order'])->toArray(),
    ];
}

// ─── 1. Template yang belum digunakan boleh diedit ──────────────────────

it('mengizinkan template yang belum digunakan diedit', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    $service = app(RaportTemplateService::class);

    $service->updateTemplate($t['template'], ['tahun_ajaran' => '2027/2028', 'semester' => 2], $admin->id);
    $service->updateItem($t['i1'], ['nama_materi' => 'Hafalan Surat', 'tipe_nilai' => 'huruf']);
    $new = $service->createItem($t['s1'], 'Materi Baru', 'angka');
    $service->moveItem($t['i2'], 'up');

    expect($t['template']->fresh()->tahun_ajaran)->toBe('2027/2028')
        ->and($t['i1']->fresh()->nama_materi)->toBe('Hafalan Surat')
        ->and($new->exists)->toBeTrue()
        ->and($t['i2']->fresh()->sort_order)->toBe(1);
});

// ─── 2. Template yang sudah digunakan tidak boleh diedit langsung ───────

it('menolak edit template, item, dan penambahan item pada template yang sudah digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, $t['i1']);
    $before = tplSnapshot($t['template']);
    $service = app(RaportTemplateService::class);

    expect(fn () => $service->updateTemplate($t['template'], ['tahun_ajaran' => '2030/2031'], $admin->id))
        ->toThrow(TemplateProtectedException::class);
    expect(fn () => $service->updateItem($t['i1'], ['tipe_nilai' => 'huruf']))
        ->toThrow(TemplateProtectedException::class);
    expect(fn () => $service->createItem($t['s1'], 'Item Baru', 'angka'))
        ->toThrow(TemplateProtectedException::class);
    expect(fn () => $service->moveItem($t['i2'], 'up'))
        ->toThrow(TemplateProtectedException::class);

    expect(tplSnapshot($t['template']))->toEqual($before);
});

it('menganggap template yang entry-nya baru dibuka (belum ada nilai) sudah digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, null, 'belum-diisi');

    expect(app(RaportTemplateService::class)->isUsed($t['template']))->toBeTrue()
        ->and(fn () => app(RaportTemplateService::class)->updateTemplate($t['template'], ['deskripsi' => 'x']))
        ->toThrow(TemplateProtectedException::class);
});

// ─── 3. Template yang sudah digunakan tidak boleh dihapus ───────────────

it('menolak penghapusan template yang sudah digunakan dan tidak menghapus raport historis', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'nonaktif']);
    $entry = tplUse($t, $t['i1']);

    expect(fn () => app(RaportTemplateService::class)->deleteTemplate($t['template']))
        ->toThrow(TemplateProtectedException::class);

    expect(RaportTemplate::find($t['template']->id))->not->toBeNull()
        ->and(RaportEntry::find($entry->id))->not->toBeNull()
        ->and(RaportEntryValue::where('entry_id', $entry->id)->count())->toBe(1);
});

it('tetap mengizinkan penghapusan template draft yang belum pernah digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);

    app(RaportTemplateService::class)->deleteTemplate($t['template']);

    expect(RaportTemplate::find($t['template']->id))->toBeNull()
        ->and(RaportTemplateSection::where('template_id', $t['template']->id)->count())->toBe(0)
        ->and(RaportTemplateItem::where('id', $t['i1']->id)->exists())->toBeFalse();
});

it('tetap menolak penghapusan template aktif meski belum digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);

    expect(fn () => app(RaportTemplateService::class)->deleteTemplate($t['template']))
        ->toThrow(TemplateProtectedException::class);
});

// ─── 4 & 5. Item dan section yang sudah digunakan tidak boleh dihapus ───

it('menolak penghapusan item yang sudah memiliki nilai raport', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    $entry = tplUse($t, $t['i1']);

    expect(fn () => app(RaportTemplateService::class)->deleteItem($t['i1']))
        ->toThrow(TemplateProtectedException::class);

    expect(RaportTemplateItem::find($t['i1']->id))->not->toBeNull()
        ->and(RaportEntryValue::where('entry_id', $entry->id)->where('template_item_id', $t['i1']->id)->exists())->toBeTrue();
});

it('menolak penghapusan item lain pada template yang sudah digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    tplUse($t, $t['i1']);

    expect(fn () => app(RaportTemplateService::class)->deleteItem($t['i3']))
        ->toThrow(TemplateProtectedException::class);
});

it('menolak penghapusan section yang item-nya sudah memiliki nilai', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    tplUse($t, $t['i1']);

    expect(fn () => app(RaportTemplateService::class)->deleteSection($t['s1']))
        ->toThrow(TemplateProtectedException::class);

    expect(RaportTemplateSection::find($t['s1']->id))->not->toBeNull()
        ->and(RaportTemplateItem::where('section_id', $t['s1']->id)->count())->toBe(2);
});

it('mengizinkan penghapusan item dan section pada template yang belum digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    $service = app(RaportTemplateService::class);

    $service->deleteItem($t['i3']);
    $service->deleteSection($t['s2']);

    expect(RaportTemplateItem::find($t['i3']->id))->toBeNull()
        ->and(RaportTemplateSection::find($t['s2']->id))->toBeNull();
});

// ─── Foreign key: penghapusan induk tidak boleh menghapus raport historis ─

it('database menolak penghapusan template, section, atau item yang dirujuk raport (RESTRICT)', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin);
    $entry = tplUse($t, $t['i1']);

    expect(fn () => DB::table('raport_templates')->where('id', $t['template']->id)->delete())
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('raport_template_sections')->where('id', $t['s1']->id)->delete())
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('raport_template_items')->where('id', $t['i1']->id)->delete())
        ->toThrow(QueryException::class);

    expect(RaportEntry::find($entry->id))->not->toBeNull()
        ->and(RaportEntryValue::where('entry_id', $entry->id)->count())->toBe(1);
});

// ─── 6, 7, 8. Duplikasi ─────────────────────────────────────────────────

it('duplikasi menghasilkan template draft baru dengan struktur lengkap', function () {
    $admin = tplUser('super-admin');
    $other = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, $t['i1']);

    $copy = app(RaportTemplateService::class)->duplicate($t['template'], $other->id);

    expect($copy->id)->not->toBe($t['template']->id)
        ->and($copy->status)->toBe('draft')
        ->and($copy->created_by)->toBe($other->id)
        ->and($copy->jenjang)->toBe('SD Kelas 1')
        ->and($copy->semester)->toBe(1)
        ->and($copy->deskripsi)->toBe('Template uji');

    $sections = $copy->sections()->orderBy('sort_order')->get();
    expect($sections->pluck('section')->all())->toBe(['alim-faqih', 'akhlaqul-karimah'])
        ->and($sections->pluck('id')->intersect([$t['s1']->id, $t['s2']->id]))->toBeEmpty();

    $items = $copy->getAllItems();
    expect($items->count())->toBe(3)
        ->and($items->pluck('nama_materi')->sort()->values()->all())->toBe(['Akhlak', 'Bacaan', 'Hafalan'])
        ->and($items->firstWhere('nama_materi', 'Akhlak')->tipe_nilai)->toBe('huruf')
        ->and($items->pluck('id')->intersect([$t['i1']->id, $t['i2']->id, $t['i3']->id]))->toBeEmpty()
        ->and($copy->entries()->count())->toBe(0);

    // Salinan belum digunakan → boleh diedit bebas.
    app(RaportTemplateService::class)->updateTemplate($copy, ['tahun_ajaran' => '2027/2028']);
    expect($copy->fresh()->tahun_ajaran)->toBe('2027/2028');
});

it('duplikasi menerima perubahan identitas versi baru (tahun ajaran, semester, deskripsi)', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);

    $copy = app(RaportTemplateService::class)->duplicate($t['template'], $admin->id, [
        'tahun_ajaran' => '2027/2028', 'semester' => 2, 'deskripsi' => 'Revisi',
    ]);

    expect($copy->tahun_ajaran)->toBe('2027/2028')
        ->and($copy->semester)->toBe(2)
        ->and($copy->deskripsi)->toBe('Revisi')
        ->and($t['template']->fresh()->tahun_ajaran)->toBe('2026/2027');
});

it('duplikasi tidak mengubah template sumber', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, $t['i1']);
    $before = tplSnapshot($t['template']);

    app(RaportTemplateService::class)->duplicate($t['template'], $admin->id);

    expect(tplSnapshot($t['template']))->toEqual($before)
        ->and($t['template']->fresh()->updated_at->equalTo($t['template']->updated_at))->toBeTrue();
});

it('data raport historis tetap utuh dan terhubung ke struktur lama setelah duplikasi', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    $entry = tplUse($t, $t['i1']);

    app(RaportTemplateService::class)->duplicate($t['template'], $admin->id);

    $entry = $entry->fresh();
    $value = RaportEntryValue::where('entry_id', $entry->id)->first();

    expect($entry->template_id)->toBe($t['template']->id)
        ->and($entry->status)->toBe('selesai')
        ->and($value->template_item_id)->toBe($t['i1']->id)
        ->and($value->nilai)->toBe('85')
        ->and($value->capaian_target)->toBe('Ananda mampu')
        ->and(RaportEntry::count())->toBe(1)
        ->and(RaportEntryValue::count())->toBe(1);
});

// ─── Alur status: tarik ke draft tidak boleh membuka template terpakai ──

it('template yang sudah punya entry (termasuk sedang diisi) tidak dapat ditarik ke draft', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, null, 'sedang-diisi');

    Volt::actingAs($admin)->test(TPL_COMPONENT)
        ->call('retractToDraft', $t['template']->id);

    expect($t['template']->fresh()->status)->toBe('aktif');
});

// ─── 9. Pemanggilan Livewire langsung ───────────────────────────────────

it('komponen menolak pengguna tanpa hak akses sejak awal (403)', function () {
    $user = tplUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    Volt::actingAs($user)->test(TPL_COMPONENT)->assertForbidden();
});

it('komponen menolak admin-bidang selain Kurikulum (403)', function () {
    $user = tplUser('admin-bidang', ['scope_bidang' => 'Sarana Prasarana']);

    Volt::actingAs($user)->test(TPL_COMPONENT)->assertForbidden();
});

it('aksi Livewire langsung ditolak untuk pengguna tanpa hak akses meski komponen sudah termuat', function () {
    $admin = tplUser('super-admin');
    $intruder = tplUser('pjp-wilayah', ['pjp_level' => 'kelompok']);

    $draft = tplMake($admin);
    $before = tplSnapshot($draft['template']);

    // Setiap aksi memakai instance baru: respons 403 tidak menyisakan snapshot yang valid.
    // Sesi berganti pengguna setelah komponen termuat (mis. snapshot dipakai ulang).
    $attempt = function (callable $action) use ($admin, $intruder) {
        $this->actingAs($admin);
        $component = Volt::test(TPL_COMPONENT);
        $this->actingAs($intruder);
        $action($component)->assertForbidden();
    };

    $attempt(fn ($c) => $c->call('confirmDelete', $draft['template']->id));
    $attempt(fn ($c) => $c->set('deleteId', $draft['template']->id)->call('deleteTemplate'));
    $attempt(fn ($c) => $c->set('deleteItemId', $draft['i1']->id)->call('deleteItem'));
    $attempt(fn ($c) => $c->set('templateId', $draft['template']->id)->set('jenjang', 'SD Kelas 1')->set('semester', 1)
        ->set('tahun_ajaran', '2099/2100')->call('saveTemplate'));
    $attempt(fn ($c) => $c->call('duplicateTemplate', $draft['template']->id));
    $attempt(fn ($c) => $c->call('moveItemDown', $draft['i1']->id));
    $attempt(fn ($c) => $c->call('publishTemplate', $draft['template']->id));

    expect(tplSnapshot($draft['template']))->toEqual($before)
        ->and(RaportTemplate::count())->toBe(1);
});

it('admin yang berwenang pun tidak dapat melewati proteksi lewat pemanggilan langsung', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'nonaktif']);
    tplUse($t, $t['i1']);
    $before = tplSnapshot($t['template']);

    $component = Volt::actingAs($admin)->test(TPL_COMPONENT);

    $component->call('confirmDelete', $t['template']->id)->call('deleteTemplate');
    $component->call('confirmDelete', $t['template']->id)->call('deleteTemplate'); // konfirmasi dua langkah lama
    $component->call('confirmDeleteItem', $t['i1']->id)->call('deleteItem');
    $component->call('editItem', $t['i1']->id)->set('tipe_nilai', 'huruf')->call('saveItem');
    $component->call('editTemplate', $t['template']->id)->set('tahun_ajaran', '2099/2100')->call('saveTemplate');
    $component->call('moveItemDown', $t['i1']->id);

    expect(tplSnapshot($t['template']))->toEqual($before)
        ->and(RaportEntry::count())->toBe(1)
        ->and(RaportEntryValue::count())->toBe(1);
});

it('admin yang berwenang dapat menduplikasi dan mengedit template yang belum digunakan lewat komponen', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'aktif']);
    tplUse($t, $t['i1']);

    Volt::actingAs($admin)->test(TPL_COMPONENT)->call('duplicateTemplate', $t['template']->id);

    $copy = RaportTemplate::where('id', '!=', $t['template']->id)->first();

    expect($copy)->not->toBeNull()
        ->and($copy->status)->toBe('draft')
        ->and($copy->getAllItems()->count())->toBe(3);

    Volt::actingAs($admin)->test(TPL_COMPONENT)
        ->call('editTemplate', $copy->id)->set('tahun_ajaran', '2027/2028')->call('saveTemplate');

    expect($copy->fresh()->tahun_ajaran)->toBe('2027/2028');
});

it('UI menampilkan tombol Duplikat dan pesan penolakan hapus untuk template yang sudah digunakan', function () {
    $admin = tplUser('super-admin');
    $t = tplMake($admin, ['status' => 'nonaktif']);
    tplUse($t, $t['i1']);

    Volt::actingAs($admin)->test(TPL_COMPONENT)
        ->assertSee('Duplikat')
        ->call('confirmDelete', $t['template']->id)
        ->assertSee('Template tidak dapat dihapus')
        ->assertDontSee('Ya, Hapus Semua Data');
});
