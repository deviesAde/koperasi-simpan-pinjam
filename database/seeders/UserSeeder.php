<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@koperasi.com',
            'password' => Hash::make('password'),
            'phone' => '081234567890',
            'address' => 'Jl. Administrasi No. 1',
            'status' => 'active',
        ]);
        $admin->assignRole('admin');

        // Create regular user
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'user@koperasi.com',
            'password' => Hash::make('password'),
            'phone' => '081234567891',
            'address' => 'Jl. User No. 2',
            'status' => 'active',
            'NIK' => 1234567890123456,
        ]);
        $user->assignRole('user');

        // Create more users
        User::factory(10)->create()->each(function ($user) {
            $user->assignRole('user');
        });
    }
}
