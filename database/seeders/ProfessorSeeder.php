<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProfessorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /* role = 1 mahasiswa
           role = 2 dosen
           role = 3 admin */
        /*User::create([
            'name' => 'Dr. Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('password123'),
            'role' => 2, 
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Prof. Siti Nurhaliza',
            'email' => 'siti@example.com',
            'password' => Hash::make('password123'),
            'role' => 2, 
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Dr. Ahmad Wijaya',
            'email' => 'ahmad@example.com',
            'password' => Hash::make('password123'),
            'role' => 2, 
            'email_verified_at' => now(),
        ]);

        // Create admin user
        User::create([
            'name' => 'Admin',
            'email' => 'admin@cryptic.com',
            'password' => Hash::make('Sl0w@living'),
            'role' => 3, 
            'email_verified_at' => now(),
        ]);*/
    }
}
