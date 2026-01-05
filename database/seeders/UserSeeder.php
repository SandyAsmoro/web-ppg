<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Setup Password Default
        $password = Hash::make('password');

        // ==========================================
        // 1. SUPER ADMIN (Akses Penuh)
        // ==========================================
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@arsip.test'],
            [
                'name' => 'Super Admin',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('super-admin');

        // ==========================================
        // 2. PEMBINA (Read Only Global)
        // ==========================================
        $pembina = User::firstOrCreate(
            ['email' => 'pembina@arsip.test'],
            [
                'name' => 'Bapak Pembina Daerah',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );
        $pembina->assignRole('pembina');

        // ==========================================
        // 3 & 4. GENERATE ADMIN & ANGGOTA PER BIDANG
        // ==========================================
        $daftarBidang = [
            'Kurikulum',
            'Tenaga Pendidik',
            'Penggalang Dana',
            'Sarana Prasarana',
            'KMM',
            'Olahraga dan Seni',
            'Kemandirian',
            'Keputrian',
            'Bimbingan Konseling',
            'Tahfidz',
        ];

        foreach ($daftarBidang as $bidang) {
            $emailSlug = Str::slug($bidang);

            // A. BUAT ADMIN BIDANG (Full Access di Bidangnya)
            $admin = User::firstOrCreate(
                ['email' => "admin.{$emailSlug}@arsip.test"],
                [
                    'name' => "Admin Bidang {$bidang}",
                    'password' => $password,
                    'scope_bidang' => $bidang, // <--- Scope Kunci
                    'email_verified_at' => now(),
                ]
            );
            $admin->assignRole('admin-bidang');

            // B. BUAT ANGGOTA BIDANG (Read Only di Bidangnya)
            $anggota = User::firstOrCreate(
                ['email' => "anggota.{$emailSlug}@arsip.test"],
                [
                    'name' => "Anggota {$bidang}",
                    'password' => $password,
                    'scope_bidang' => $bidang, // <--- Scope Kunci (Sama dengan Adminnya)
                    'email_verified_at' => now(),
                ]
            );
            $anggota->assignRole('anggota-bidang');
        }

        // ==========================================
        // 5. PJP DESA (Contoh: Desa Mrican)
        // ==========================================
        // Kita cari ID lokasi 'Mrican' yang dibuat oleh LocationSeeder
        $lokasiMrican = Location::where('name', 'Mrican')->first();

        if ($lokasiMrican) {
            $pjpDesa = User::firstOrCreate(
                ['email' => 'pjp.mrican@arsip.test'],
                [
                    'name' => 'PJP Desa Mrican',
                    'password' => $password,
                    'pjp_level' => 'desa',           // Level Desa
                    'location_id' => $lokasiMrican->id, // ID dari Database
                    'email_verified_at' => now(),
                ]
            );
            $pjpDesa->assignRole('pjp-wilayah');
        }

        // ==========================================
        // 6. PJP KELOMPOK (Contoh: Kelompok Templek)
        // ==========================================
        // Templek berada di bawah naungan Desa Mrican (sesuai LocationSeeder)
        $lokasiTemplek = Location::where('name', 'Templek')->first();

        if ($lokasiTemplek) {
            $pjpKelompok = User::firstOrCreate(
                ['email' => 'pjp.templek@arsip.test'],
                [
                    'name' => 'PJP Kelompok Templek',
                    'password' => $password,
                    'pjp_level' => 'kelompok',       // Level Kelompok
                    'location_id' => $lokasiTemplek->id, // ID dari Database
                    'email_verified_at' => now(),
                ]
            );
            $pjpKelompok->assignRole('pjp-wilayah');
        }
    }
}
