<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Administrator', 'admin@elektrostok.test', User::ROLE_ADMIN, '081200000001'],
            ['Rina Kasir', 'kasir@elektrostok.test', User::ROLE_KASIR, '081200000002'],
            ['Sari Kasir', 'kasir2@elektrostok.test', User::ROLE_KASIR, '081200000003'],
            ['Budi Gudang', 'gudang@elektrostok.test', User::ROLE_GUDANG, '081200000004'],
            ['Dina Keuangan', 'keuangan@elektrostok.test', User::ROLE_KEUANGAN, '081200000005'],
        ];

        foreach ($users as [$name, $email, $role, $phone]) {
            // Hanya membuat akun demo yang belum ada; jangan menimpa password atau data akun aktif.
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'phone' => $phone,
                    'is_active' => true,
                    'password' => 'password', // otomatis di-hash oleh cast 'hashed' pada model User
                ]
            );
        }
    }
}
