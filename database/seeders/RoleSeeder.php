<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'view_simpanan',
            'create_simpanan',
            'edit_simpanan',
            'delete_simpanan',
            'view_pinjaman',
            'create_pinjaman',
            'edit_pinjaman',
            'delete_pinjaman',
            'view_transaksi',
            'create_transaksi',
            'edit_transaksi',
            'delete_transaksi',
            'approve_simpanan',
            'approve_pinjaman',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        $adminRole = Role::create(['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());

        $userRole = Role::create(['name' => 'user']);
        $userRole->givePermissionTo([
            'view_simpanan',
            'create_simpanan',
            'view_pinjaman',
            'create_pinjaman',
            'view_transaksi',
        ]);
    }
}
