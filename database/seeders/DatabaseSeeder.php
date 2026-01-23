<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // 1. Role & Permission harus paling dulu
            // (Gunakan RbacSeeder atau RoleSeeder sesuai nama file Anda)
            // RoleSeeder::class,

            // 2. Location harus dijalankan SEBELUM UserSeeder
            // agar saat User dibuat, ID lokasi (foreign key) sudah ada di database.
            // LocationSeeder::class,

            // 3. UserSeeder dijalankan terakhir
            UserSeeder::class,
        ]);
    }
}
