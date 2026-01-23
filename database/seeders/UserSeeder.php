<?php

namespace Database\Seeders;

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
        // 2. GENERATE ADMIN PER BIDANG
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

            // BUAT ADMIN BIDANG (Full Access di Bidangnya)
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
        }
    }
}
