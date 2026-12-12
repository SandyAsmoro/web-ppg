<?php

require_once __DIR__.'/ActivePeriodFixture.php';

use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use App\Models\User;
use Spatie\Permission\Models\Role;

if (! function_exists('corrUser')) {
    function corrUser(string $role, array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }
}

if (! function_exists('corrFixture')) {
    /**
     * Desa A: kelompok 1 & 2. Desa B: kelompok 3.
     * Satu template aktif (1 item), satu generus di kelompok 1, satu entry.
     */
    function corrFixture(string $status = 'selesai'): array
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
        $section = RaportTemplateSection::create(['template_id' => $template->id, 'section' => 'alim-faqih', 'sort_order' => 0]);
        $item = RaportTemplateItem::create(['section_id' => $section->id, 'nama_materi' => 'Hafalan', 'tipe_nilai' => 'angka', 'sort_order' => 1]);

        $period = activePeriodForTemplate($template);

        $entry = RaportEntry::create([
            'template_id' => $template->id, 'generus_id' => $generus->id, 'location_id' => $k1->id,
            'status' => $status, 'pjp_id' => $creator->id, 'academic_period_id' => $period->id,
        ]);

        RaportEntryValue::create(['entry_id' => $entry->id, 'template_item_id' => $item->id, 'nilai' => '85']);

        return compact('creator', 'k1', 'k2', 'k3', 'generus', 'template', 'item', 'entry');
    }
}
