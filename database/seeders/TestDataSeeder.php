<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Pinjaman;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Buat user test
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@koperasi.com',
            'password' => Hash::make('password'),
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'status' => 'active',
        ]);
        $user->assignRole('user');

        // Buat pinjaman test
        Pinjaman::create([
            'user_id' => $user->id,
            'jumlah_pinjaman' => 1000000,
            'sisa_pinjaman' => 1000000,
            'tenor' => 12,
            'bunga' => 1.5,
            'angsuran_per_bulan' => 91667,
            'tujuan_pinjaman' => 'Modal usaha',
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_disetujui' => now(),
        ]);

        $this->command->info('Test data created successfully!');
    }
}
