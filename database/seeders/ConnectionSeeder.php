<?php

namespace Database\Seeders;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Database\Seeder;

class ConnectionSeeder extends Seeder
{
    public function run(): void
    {
        $aung  = User::where('username', 'aungkyawthet')->first();
        $maya  = User::where('username', 'maya')->first();
        $zaw   = User::where('username', 'zaw')->first();
        $su    = User::where('username', 'su')->first();
        $kyaw  = User::where('username', 'kyaw')->first();
        $thida = User::where('username', 'thida')->first();

        $friends = [$maya, $zaw, $su, $kyaw, $thida];

        foreach ($friends as $friend) {
            // Aung -> Friend
            Connection::create([
                'user_id'           => $aung->id,
                'connected_user_id' => $friend->id,
                'status'            => 'accepted',
            ]);

            // Friend -> Aung (bidirectional)
            Connection::create([
                'user_id'           => $friend->id,
                'connected_user_id' => $aung->id,
                'status'            => 'accepted',
            ]);
        }
    }
}
