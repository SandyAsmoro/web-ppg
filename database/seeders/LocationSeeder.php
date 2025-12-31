<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Data Kelompok diurutkan sesuai permintaan
        $data = [
            'Pondok Pesantren' => [
                'Pondok Pesantren Nurul Hakim Al-Fatah',
                "Pondok Pesantren Ummul Qur'an"
            ],
            'Bandar' => [
                'Brojoguno',
                'Bandar Anyar',
                'Bandar Lor',
                'Wakhid Hasyim',
                'Ploso',
                'Maesan'
            ],
            'Karangsono' => [
                'Muning',
                'Pulosari',
                'Campurejo Barat',
                'Campurejo Timur',
                'Bujel'
            ],
            'Mrican' => [
                'Mrican',
                'Templek',
                'Banyakan'
            ],
            'Bagol' => [
                'Bagol 1',
                'Bagol 2',
                'Combre'
            ],
            'Pojok' => [
                'Pojok Timur',
                'Pojok Barat',
                'Pojok Utara',
                'Pojok Raya',
                'Bedrek',
                'Pilangbango',
                'Sarasehan',
                'Gambyok',
                'Sagi'
            ],
        ];

        foreach ($data as $village => $groups) {
            foreach ($groups as $groupName) {
                // Gunakan updateOrCreate agar tidak terjadi duplikasi data
                Location::updateOrCreate(
                    ['name' => $groupName],
                    [
                        'village' => $village,
                        'address' => 'Alamat lengkap ' . $groupName . ', Kediri',
                        'map_link' => null,
                    ]
                );
            }
        }
    }
}
