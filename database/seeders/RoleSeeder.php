<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run()
    {
        // 1. Reset Cached Roles/Permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Daftar Permission (Generic based on Function)
        $permissions = [
            // Dashboard & Global
            'dashboard.view',     // Melihat statistik dashboard

            // Manajemen Arsip (Dokumen)
            'archive.view_all',   // Melihat SEMUA arsip (untuk Pembina/Super Admin)
            'archive.view',       // Melihat arsip (terbatas scope bidangnya)
            'archive.create',     // Upload arsip
            'archive.edit',       // Edit arsip sendiri
            'archive.delete',     // Hapus arsip sendiri

            // Manajemen Inputan Musyawarah (Anggota)
            'musyawarah.create',  // Mengisi form inputan
            'musyawarah.view_own', // Melihat inputan sendiri

            // Manajemen Data PJP (Generus/Warga)
            'pjp.view_all',       // Lihat semua data (Super Admin)
            'pjp.manage_own',     // CRUD data wilayahnya sendiri (Desa/Kelompok)

            // Manajemen User (Khusus Super Admin)
            'user.manage',
        ];

        // Create Permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 3. Create Roles & Assign Permissions

        // A. ROLE SUPER ADMIN (Role 1)
        // Akses mutlak, biasanya di handle via Gate::before, tapi kita assign all for safety
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $superAdmin->givePermissionTo(Permission::all());

        // B. ROLE PEMBINA (Role 2)
        // Read Only ke semua bidang
        $pembina = Role::firstOrCreate(['name' => 'pembina']);
        $pembina->givePermissionTo([
            'dashboard.view',
            'archive.view_all',
            'pjp.view_all',
        ]);

        // C. ROLE ADMIN BIDANG (Role 3-12)
        // Satu role untuk 10 jenis admin. Pembedanya ada di kolom 'users.scope_bidang'
        $adminBidang = Role::firstOrCreate(['name' => 'admin-bidang']);
        $adminBidang->givePermissionTo([
            'dashboard.view',
            'archive.view',   // Nanti dibatasi Policy: hanya lihat bidangnya
            'archive.create', // Otomatis masuk kategori bidangnya
            'archive.edit',
            'archive.delete',
        ]);

        // D. ROLE ANGGOTA BIDANG (Role 13)
        // Hanya input data
        $anggota = Role::firstOrCreate(['name' => 'anggota-bidang']);
        $anggota->givePermissionTo([
            'musyawarah.create',   // Tetap bisa input
            'musyawarah.view_own', // Lihat inputan sendiri
            'archive.view',        // <--- TAMBAHAN: Bisa lihat arsip (Read Only)
            'dashboard.view',      // Opsional: Bisa lihat dashboard statistik
        ]);

        // E. ROLE PJP (Role 14-15)
        // Satu role untuk Desa & Kelompok. Pembedanya di kolom 'users.pjp_level'
        $pjp = Role::firstOrCreate(['name' => 'pjp-wilayah']);
        $pjp->givePermissionTo([
            'dashboard.view',
            'pjp.manage_own', // Create/Read/Update/Delete data di wilayahnya
        ]);
    }
}
