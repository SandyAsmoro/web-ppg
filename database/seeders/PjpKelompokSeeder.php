<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PjpKelompokSeeder extends Seeder
{
    public function run(): void
    {
        // Mengambil semua data dari table locations
        $locations = DB::table('locations')->get();

        foreach ($locations as $location) {
            // Sanitasi nama: Menghilangkan karakter khusus dan spasi untuk email/password
            $cleanName = Str::of($location->name)
                ->lower()
                ->replaceMatches('/[^a-z0-0]/', '') // Hanya ambil huruf dan angka
                ->toString();

            // Format Email: pjp.[nama_lokasi_kecil]@ppg.com
            $email = "pjp." . $cleanName . "@ppg.com";

            // Format Password: [nama_lokasi_kecil]354
            $passwordRaw = $cleanName . "354";

            // Insert ke table users
            DB::table('users')->updateOrInsert(
                ['email' => $email], // Cek agar tidak duplikat berdasarkan email
                [
                    'name' => 'PJP Kelompok ' . $location->name,
                    'email' => $email,
                    'password' => Hash::make($passwordRaw), // Laravel Bcrypt Hash
                    'scope_bidang' => null,
                    'location_id' => $location->id,
                    'pjp_level' => 'kelompok',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('Berhasil membuat akun PJP Kelompok berdasarkan data lokasi.');
    }
}
