<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'Admin Sistem',
            'email' => 'admin@gmail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        User::create([
            'name' => 'Rizky & Lesti (Mempelai)',
            'email' => 'mempelai@gmail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'), 
            'role' => 'user',
        ]);
    }
}