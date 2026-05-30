<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Main test user — use this to log in
        User::create([
            'username'     => 'aungkyawthet',
            'display_name' => 'Aung Kyaw Thet',
            'email'        => 'aung@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Founder of Orbit 🪐',
        ]);

        // Friend 1 — inner orbit
        User::create([
            'username'     => 'maya',
            'display_name' => 'Maya Lin',
            'email'        => 'maya@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Designer & dreamer',
        ]);

        // Friend 2 — inner orbit
        User::create([
            'username'     => 'zaw',
            'display_name' => 'Zaw Myint',
            'email'        => 'zaw@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Developer at heart',
        ]);

        // Friend 3 — middle orbit
        User::create([
            'username'     => 'su',
            'display_name' => 'Su Nandar',
            'email'        => 'su@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Photographer',
        ]);

        // Friend 4 — outer orbit
        User::create([
            'username'     => 'kyaw',
            'display_name' => 'Kyaw Zin',
            'email'        => 'kyaw@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Old friend from university',
        ]);

        // Friend 5 — outer orbit
        User::create([
            'username'     => 'thida',
            'display_name' => 'Thida Oo',
            'email'        => 'thida@orbit.test',
            'password'     => Hash::make('password'),
            'bio'          => 'Acquaintance',
        ]);
    }
}
