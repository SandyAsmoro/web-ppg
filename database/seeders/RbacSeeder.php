<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RbacSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // Arsip
            'arsip.view',
            'arsip.view.all',
            'arsip.create',
            'arsip.edit',
            'arsip.delete',

            // User
            'user.view',
            'user.create',
            'user.edit',
            'user.delete',
            'user.assign-role',

            // Content
            'content.view',
            'content.create',
            'content.edit',
            'content.delete',

            // Wilayah
            'desa.view.own',
            'desa.manage.own',
            'bidang.view.own',
            'bidang.manage.own',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $adminBidang = Role::firstOrCreate(['name' => 'admin-bidang']);
        $petugasDesa = Role::firstOrCreate(['name' => 'petugas-desa']);

        // Assign permissions
        $superAdmin->givePermissionTo(Permission::all());

        $adminBidang->givePermissionTo([
            'arsip.view',
            'arsip.create',
            'arsip.edit',
            'bidang.view.own',
            'bidang.manage.own',
        ]);

        $petugasDesa->givePermissionTo([
            'arsip.view',
            'arsip.create',
            'desa.view.own',
            'desa.manage.own',
        ]);
    }
}
