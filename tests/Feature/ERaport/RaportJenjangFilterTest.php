<?php

namespace Tests\Feature\ERaport;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RaportJenjangFilterTest extends TestCase
{
    use RefreshDatabase;

    protected Location $location;
    protected User $pjpKelompok;
    protected AcademicPeriod $activePeriod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->create([
            'name' => 'Kelompok Timur',
            'village' => 'Desa Utara',
        ]);

        $this->pjpKelompok = User::factory()->create([
            'pjp_level' => 'kelompok',
            'location_id' => $this->location->id,
        ]);

        // Sesuaikan jika menggunakan spatie/laravel-permission
        if (method_exists($this->pjpKelompok, 'assignRole')) {
            $this->pjpKelompok->assignRole('pjp-wilayah');
        }

        $year = AcademicYear::create([
            'name' => '2026/2027',
            'status' => 'active',
        ]);

        $this->activePeriod = AcademicPeriod::create([
            'academic_year_id' => $year->id,
            'name' => 'Semester Ganjil',
            'semester' => 1,
            'is_active' => true,
        ]);
    }

    /** @test */
    public function template_sma_kelas_11_hanya_menampilkan_generus_kelas_11_dan_tidak_menampilkan_kelas_10(): void
    {
        $generusKelas10 = Generus::factory()->create([
            'name' => 'Ahmad Kelas 10',
            'location_id' => $this->location->id,
            'level' => 'Remaja',
            'caberawit_level' => 'SMA Kelas 10',
        ]);

        $generusKelas11 = Generus::factory()->create([
            'name' => 'Budi Kelas 11',
            'location_id' => $this->location->id,
            'level' => 'Remaja',
            'caberawit_level' => 'SMA Kelas 11',
        ]);

        $generusKelas12 = Generus::factory()->create([
            'name' => 'Citra Kelas 12',
            'location_id' => $this->location->id,
            'level' => 'Remaja',
            'caberawit_level' => 'SMA Kelas 12',
        ]);

        $templateKelas11 = RaportTemplate::create([
            'jenjang' => 'SMA Kelas 11',
            'semester' => 3,
            'tahun_ajaran' => '2026/2027',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->pjpKelompok);

        Volt::test('pjp-wilayah.e-raport.raport-list')
            ->call('selectTemplate', $templateKelas11->id)
            ->assertSee('Budi Kelas 11')
            ->assertDontSee('Ahmad Kelas 10')
            ->assertDontSee('Citra Kelas 12');
    }

    /** @test */
    public function filter_generus_bekerja_akurat_untuk_jenjang_caberawit_dan_praremaja(): void
    {
        Generus::factory()->create([
            'name' => 'Zaki SD 1',
            'location_id' => $this->location->id,
            'level' => 'Caberawit',
            'caberawit_level' => 'SD Kelas 1',
        ]);

        Generus::factory()->create([
            'name' => 'Rina SD 2',
            'location_id' => $this->location->id,
            'level' => 'Caberawit',
            'caberawit_level' => 'SD Kelas 2',
        ]);

        Generus::factory()->create([
            'name' => 'Dina SMP 7',
            'location_id' => $this->location->id,
            'level' => 'Pra-Remaja',
            'caberawit_level' => 'SMP Kelas 7',
        ]);

        $templateSd1 = RaportTemplate::create([
            'jenjang' => 'SD Kelas 1',
            'semester' => 1,
            'tahun_ajaran' => '2026/2027',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->pjpKelompok);

        Volt::test('pjp-wilayah.e-raport.raport-list')
            ->call('selectTemplate', $templateSd1->id)
            ->assertSee('Zaki SD 1')
            ->assertDontSee('Rina SD 2')
            ->assertDontSee('Dina SMP 7');
    }

    /** @test */
    public function helper_jenjang_from_generus_memetakan_kelas_dengan_benar(): void
    {
        $generusSma11 = new Generus([
            'level' => 'Remaja',
            'caberawit_level' => 'SMA Kelas 11',
        ]);

        $generusLegacy = new Generus([
            'level' => 'Caberawit',
            'caberawit_level' => 'PAUD',
        ]);

        $this->assertEquals('SMA Kelas 11', RaportTemplate::jenjangFromGenerus($generusSma11));
        $this->assertEquals('CB-PAUD', RaportTemplate::jenjangFromGenerus($generusLegacy));
    }
}
