<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        User::firstOrCreate(
            ['email' => 'pemilik@salaras.test'],
            [
                'name' => 'Pemilik Salaras',
                'password' => Hash::make('SalarasTest123!'),
                'role' => 'pemilik',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'persediaan@salaras.test'],
            [
                'name' => 'Bagian Persediaan',
                'password' => Hash::make('SalarasTest123!'),
                'role' => 'persediaan',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'produksi@salaras.test'],
            [
                'name' => 'Bagian Produksi',
                'password' => Hash::make('SalarasTest123!'),
                'role' => 'produksi',
                'is_active' => true,
            ]
        );
    }
}
