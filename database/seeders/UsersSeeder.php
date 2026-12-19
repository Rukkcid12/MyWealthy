<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Dicky Kurniawan',
            'email' => 'dicky45.dm@gmail.com',
            // Password wajib di-hash agar tidak error "Bcrypt algorithm"
            'password' => Hash::make('dickkur12'),
        ]);

        User::updateOrCreate([
            'email' => 'luciadwiyuliawati@gmail.com'],
            [
                'name' => 'Lucia Dwi Yuliawatiningtyas',
                'password' => Hash::make('luciadwi123'),
            ]
        );
    }
}
