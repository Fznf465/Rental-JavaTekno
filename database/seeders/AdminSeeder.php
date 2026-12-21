<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@javatekno.test');
        $password = env('ADMIN_PASSWORD');

        if (blank($password)) {
            throw new \RuntimeException('Isi ADMIN_PASSWORD di .env sebelum menjalankan seeder.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->forceFill([
            'name' => 'Administrator',
            'password' => Hash::make($password),
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}