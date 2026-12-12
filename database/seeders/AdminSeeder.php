<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seed the default admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name'        => 'Admin',
                'password'    => Hash::make('Admin123'),
                'isAdmin'     => true,
                'is_vip'      => false,
                'userBalance' => 10000,
            ]
        );
    }
}
