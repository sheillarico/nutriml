<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@nutriml.test')]);

        $admin->forceFill([
            'name'     => 'Administrator',
            'password' => Hash::make(env('ADMIN_PASSWORD', 'ChangeMe!2026')),
            'role'     => 'admin',
        ])->save();
    }
}
